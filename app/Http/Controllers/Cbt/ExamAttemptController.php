<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Services\Cbt\ExamAccess;
use App\Services\Cbt\ExamFinalizer;
use App\Services\Cbt\ExamShuffler;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

class ExamAttemptController extends Controller
{
    public function __construct(
        private ExamAccess $access,
        private ExamFinalizer $finalizer,
        private ExamShuffler $shuffler,
    ) {
    }

    public function start(Request $request, Exam $exam)
    {
        $request->validate(
            ['token' => ['required', 'string', 'max:20']],
            ['token.required' => 'Token wajib diisi.']
        );

        $user = $request->user();
        abort_unless($this->access->isParticipant($user, $exam), 404);

        $studentId = $this->access->studentId($user);
        $attempt = $this->findAttempt($exam, $studentId);

        if ($attempt) {
            $attempt = $this->finalizer->finalizeIfOverdue($attempt);
        }

        if ($attempt?->isSubmitted()) {
            toastr()->info('Kamu sudah mengumpulkan ujian ini.');
            return redirect()->route('cbt.exams.show', $exam);
        }

        if (! $exam->isOpen()) {
            toastr()->error('Ujian belum dibuka atau sudah ditutup.');
            return redirect()->route('cbt.exams.show', $exam);
        }

        if (! $this->tokenMatches($exam, (string) $request->input('token'))) {
            toastr()->error('Token salah. Periksa kembali token yang kamu terima.');
            return back();
        }

        $attempt ??= $this->createAttempt($exam, $studentId);
        if ($attempt->is_locked) {
            $attempt->update(['is_locked' => false]);
        }

        $request->session()->put($this->sessionKey($exam), true);
        return redirect()->route('cbt.exams.work', $exam);
    }

    public function work(Request $request, Exam $exam)
    {
        $user = $request->user();
        if (! $this->access->isParticipant($user, $exam)) {
            toastr()->error('Ujian tidak tersedia atau sudah dihentikan oleh admin.');
            return redirect()->route('cbt.exams.index');
        }
        $attempt = $this->findAttempt($exam, $this->access->studentId($user));

        if (! $attempt || ! $request->session()->has($this->sessionKey($exam))) {
            toastr()->warning('Masukkan token untuk memulai atau melanjutkan ujian.');
            return redirect()->route('cbt.exams.show', $exam);
        }

        $attempt = $this->finalizer->finalizeIfOverdue($attempt);

        if ($attempt->isSubmitted()) {
            toastr()->info('Ujian ini sudah dikumpulkan.');
            return redirect()->route('cbt.exams.show', $exam);
        }

        if ($attempt->is_locked) {
            $request->session()->forget($this->sessionKey($exam));
            toastr()->warning('Kamu dikeluarkan dari sesi. Masukkan token terbaru untuk melanjutkan.');
            return redirect()->route('cbt.exams.show', $exam);
        }

        $questions = $exam->questions()
            ->select(['id', 'exam_id', 'question_text', 'sort_order'])
            ->orderBy('sort_order')
            ->with(['options' => fn ($q) => $q
                ->select(['id', 'exam_question_id', 'option_text', 'sort_order'])
                ->orderBy('sort_order')])
            ->get();

        $questions = $this->shuffler->arrange($questions, (int) $attempt->shuffle_seed);
        $saved = ExamAnswer::where('exam_attempt_id', $attempt->id)
            ->whereNotNull('selected_option_id')
            ->get(['exam_question_id', 'selected_option_id', 'answered_at'])
            ->mapWithKeys(fn ($a) => [
                $a->exam_question_id => [
                    'option' => (int) $a->selected_option_id,
                    'at' => $a->answered_at->getTimestamp() * 1000,
                ],
            ])
            ->all();

        return view('pages.cbt.exams.work', [
            'exam' => $exam->load('subject'),
            'questions' => $questions,
            'saved' => $saved,
            'attemptId' => $attempt->id,
            'warnings' => $attempt->violations()->count(),
            'warningLimit' => (int) config('siakad.cbt.warning_limit', 5),
            'remainingSeconds' => max(0, $exam->close_at->getTimestamp() - now()->getTimestamp()),
        ]);
    }

    public function submit(Request $request, Exam $exam)
    {
        $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'integer'],
        ]);

        $user = $request->user();

        if (! $this->access->isParticipant($user, $exam)) {
            toastr()->error('Ujian sudah dihentikan oleh admin, jawabanmu tidak dapat dikumpulkan.');
            return redirect()->route('cbt.exams.index');
        }

        $attempt = $this->findAttempt($exam, $this->access->studentId($user));
        abort_if($attempt === null, 403);

        if ($attempt->isSubmitted()) {
            toastr()->info('Kamu sudah mengumpulkan ujian ini.');
            return redirect()->route('cbt.exams.show', $exam);
        }

        if ($attempt->is_locked) {
            toastr()->warning('Kamu dikeluarkan dari sesi. Masukkan token terbaru untuk melanjutkan.');
            return redirect()->route('cbt.exams.show', $exam);
        }

        $grace = (int) config('siakad.cbt.submit_grace_seconds', 30);
        $inTime = now()->lessThanOrEqualTo($exam->close_at->copy()->addSeconds($grace));

        if ($inTime) {
            $type = $request->boolean('auto') ? 'otomatis' : 'manual';
            $this->finalizer->finalize($attempt, $type, $request->input('answers', []));
            toastr()->success('Ujian berhasil dikumpulkan. Nilai akan terlihat setelah diumumkan admin.');
        } else {
            $this->finalizer->finalize($attempt, 'otomatis');
            toastr()->warning('Waktu ujian sudah habis. Hanya jawaban yang sempat tersimpan yang dinilai.');
        }

        $request->session()->forget($this->sessionKey($exam));
        return redirect()->route('cbt.exams.show', $exam);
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

    private function createAttempt(Exam $exam, int $studentId): ExamAttempt
    {
        try {
            return ExamAttempt::create([
                'exam_id' => $exam->id,
                'student_id' => $studentId,
                'shuffle_seed' => random_int(1, 4294967295),
                'started_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return $this->findAttempt($exam, $studentId);
        }
    }

    private function tokenMatches(Exam $exam, string $input): bool
    {
        return hash_equals(strtoupper($exam->token), strtoupper(trim($input)));
    }

    private function sessionKey(Exam $exam): string
    {
        return 'cbt.entered.'.$exam->id;
    }
}