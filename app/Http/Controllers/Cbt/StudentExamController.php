<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Services\Cbt\ExamAccess;
use App\Services\Cbt\ExamFinalizer;
use Illuminate\Http\Request;

class StudentExamController extends Controller
{
    public function __construct(
        private ExamAccess $access,
        private ExamFinalizer $finalizer,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $studentId = $this->access->studentId($user);

        $exams = $this->access->participantQuery($user)
            ->with('subject')
            ->withCount('questions')
            ->orderByDesc('open_at')
            ->get();

        $attempts = $studentId
            ? ExamAttempt::where('student_id', $studentId)
                ->whereIn('exam_id', $exams->pluck('id'))
                ->get()
                ->keyBy('exam_id')
            : collect();

        $rows = $exams->map(function (Exam $exam) use ($attempts) {
            $attempt = $attempts->get($exam->id);

            if ($attempt) {
                $attempt = $this->finalizer->finalizeIfOverdue($attempt);
            }

            return [
                'exam' => $exam,
                'attempt' => $attempt,
                'state' => $this->stateOf($exam, $attempt),
            ];
        });

        return view('pages.cbt.exams.index', compact('rows'));
    }

    public function show(Request $request, Exam $exam)
    {
        $user = $request->user();
        abort_unless($this->access->isParticipant($user, $exam), 404);

        $attempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $this->access->studentId($user))
            ->first();

        if ($attempt) {
            $attempt = $this->finalizer->finalizeIfOverdue($attempt);
        }

        $exam->load('subject')->loadCount('questions');

        return view('pages.cbt.exams.show', [
            'exam' => $exam,
            'attempt' => $attempt,
            'state' => $this->stateOf($exam, $attempt),
            'durationMinutes' => $exam->durationInMinutes(),
        ]);
    }

    private function stateOf(Exam $exam, ?ExamAttempt $attempt): string
    {
        if ($attempt?->isSubmitted()) {
            return $exam->resultsAnnounced() ? 'result' : 'submitted';
        }

        if ($attempt) {
            return $exam->hasClosed() ? 'submitted' : 'in_progress';
        }

        if ($exam->hasClosed()) {
            return 'missed';
        }

        return $exam->isOpen() ? 'can_start' : 'upcoming';
    }
}