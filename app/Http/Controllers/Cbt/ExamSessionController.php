<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamViolation;
use App\Services\Cbt\ExamAccess;
use App\Services\Cbt\ExamAnswerSaver;
use App\Services\Cbt\ExamFinalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ExamSessionController extends Controller
{
    public function __construct(
        private ExamAccess $access,
        private ExamFinalizer $finalizer,
        private ExamAnswerSaver $saver,
    ) {
    }

    public function save(Request $request, Exam $exam): JsonResponse
    {
        $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'integer'],
        ]);

        $user = $request->user();

        if (! $this->access->isParticipant($user, $exam)) {
            return $this->reply($exam, 'stopped');
        }

        $attempt = $this->findAttempt($exam, $this->access->studentId($user));

        if ($attempt === null) {
            return $this->reply($exam, 'stopped');
        }

        if ($attempt->isSubmitted()) {
            return $this->reply($exam, $attempt->submit_type === 'otomatis' ? 'closed' : 'submitted');
        }

        if ($exam->hasClosed()) {
            $grace = (int) config('siakad.cbt.submit_grace_seconds', 30);
            $answers = now()->lessThanOrEqualTo($exam->close_at->copy()->addSeconds($grace))
                ? $request->input('answers', [])
                : [];

            $this->finalizer->finalize($attempt, 'otomatis', $answers);
            return $this->reply($exam, 'closed');
        }

        if ($attempt->is_locked) {
            return $this->reply($exam, 'locked');
        }

        $this->saver->save($attempt, $exam, $request->input('answers', []));
        return $this->reply($exam, 'ok');
    }

    public function violation(Request $request, Exam $exam): JsonResponse
    {
        $request->validate([
            'type' => ['required', Rule::in(['halaman_tersembunyi', 'keluar_fullscreen'])],
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        if (! $this->access->isParticipant($user, $exam)) {
            return $this->reply($exam, 'stopped');
        }

        $attempt = $this->findAttempt($exam, $this->access->studentId($user));
        if ($attempt === null) {
            return $this->reply($exam, 'stopped');
        }

        if ($attempt->isSubmitted()) {
            return $this->reply($exam, $attempt->submit_type === 'otomatis' ? 'closed' : 'submitted');
        }

        if ($exam->hasClosed()) {
            $this->finalizer->finalize($attempt, 'otomatis');
            return $this->reply($exam, 'closed');
        }

        $limit = max(1, (int) config('siakad.cbt.warning_limit', 5));
        [$status, $count] = DB::transaction(function () use ($request, $exam, $attempt, $limit) {
            $fresh = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($fresh->isSubmitted()) {
                return ['submitted', $fresh->violations()->count()];
            }

            if ($fresh->is_locked) {
                return ['locked', $fresh->violations()->count()];
            }

            $this->saver->save($fresh, $exam, $request->input('answers', []));
            ExamViolation::create([
                'exam_attempt_id' => $fresh->id,
                'type' => $request->input('type'),
                'occurred_at' => now(),
            ]);

            $count = $fresh->violations()->count();

            if ($count % $limit === 0) {
                $fresh->update(['is_locked' => true]);

                return ['locked', $count];
            }
            return ['ok', $count];
        });

        return $this->reply($exam, $status, ['warnings' => $count, 'limit' => $limit]);
    }

    private function findAttempt(Exam $exam, ?int $studentId): ?ExamAttempt
    {
        if ($studentId === null) {
            return null;
        }

        return ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $studentId)
            ->first();
    }

    private function reply(Exam $exam, string $status, array $extra = []): JsonResponse
    {
        return response()->json($extra + [
            'status' => $status,
            'server_time' => now()->toIso8601String(),
            'remaining_seconds' => max(0, $exam->close_at->getTimestamp() - now()->getTimestamp()),
        ]);
    }
}