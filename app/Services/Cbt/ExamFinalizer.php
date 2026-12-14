<?php

namespace App\Services\Cbt;

use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamQuestionOption;
use Illuminate\Support\Facades\DB;

class ExamFinalizer
{
    public function __construct(private ExamAnswerSaver $saver)
    {
    }

    public function finalizeIfOverdue(ExamAttempt $attempt): ExamAttempt
    {
        if ($attempt->isSubmitted()) {
            return $attempt;
        }

        if (! $attempt->exam->hasClosed()) {
            return $attempt;
        }

        return $this->finalize($attempt, 'otomatis');
    }

    public function finalizeOverdue(Exam $exam): int
    {
        $grace = (int) config('siakad.cbt.submit_grace_seconds', 30);
        if (now()->lessThan($exam->close_at->copy()->addSeconds($grace))) {
            return 0;
        }

        $pendingIds = ExamAttempt::where('exam_id', $exam->id)->whereNull('submitted_at')->pluck('id');
        if ($pendingIds->isEmpty()) {
            return 0;
        }

        $correctIds = ExamQuestionOption::query()
            ->join('exam_questions', 'exam_questions.id', '=', 'exam_question_options.exam_question_id')
            ->where('exam_questions.exam_id', $exam->id)
            ->where('exam_question_options.is_correct', true)
            ->pluck('exam_question_options.id');
        $total = $exam->questions()->count();

        return DB::transaction(function () use ($exam, $pendingIds, $correctIds, $total) {
            $pending = ExamAttempt::whereIn('id', $pendingIds)
                ->whereNull('submitted_at')
                ->lockForUpdate()
                ->pluck('id');

            if ($pending->isEmpty()) {
                return 0;
            }

            ExamAnswer::whereIn('exam_attempt_id', $pending)->update(['is_correct' => false]);
            if ($correctIds->isNotEmpty()) {
                ExamAnswer::whereIn('exam_attempt_id', $pending)
                    ->whereIn('selected_option_id', $correctIds)
                    ->update(['is_correct' => true]);
            }

            $counts = ExamAnswer::whereIn('exam_attempt_id', $pending)
                ->where('is_correct', true)
                ->selectRaw('exam_attempt_id, count(*) as aggregate')
                ->groupBy('exam_attempt_id')
                ->pluck('aggregate', 'exam_attempt_id');

            foreach ($pending as $id) {
                $correct = (int) ($counts[$id] ?? 0);

                ExamAttempt::whereKey($id)->update([
                    'submitted_at' => $exam->close_at,
                    'submit_type' => 'otomatis',
                    'correct_count' => $correct,
                    'total_questions' => $total,
                    'score' => $total > 0 ? round($correct / $total * 100, 2) : 0,
                ]);
            }

            return $pending->count();
        });
    }

    public function finalize(ExamAttempt $attempt, string $type, array $answers = []): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $type, $answers) {
            $locked = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($locked->isSubmitted()) {
                return $locked;
            }

            $exam = Exam::findOrFail($locked->exam_id);

            if ($answers !== []) {
                $this->saver->save($locked, $exam, $answers);
            }

            $questions = $exam->questions()
                ->with('options:id,exam_question_id,is_correct')
                ->get(['id', 'exam_id']);

            $correctIds = $questions
                ->flatMap(fn ($q) => $q->options->where('is_correct', true)->pluck('id'))
                ->values()
                ->all();
            ExamAnswer::where('exam_attempt_id', $locked->id)->update(['is_correct' => false]);

            $correctCount = 0;
            if ($correctIds !== []) {
                ExamAnswer::where('exam_attempt_id', $locked->id)
                    ->whereIn('selected_option_id', $correctIds)
                    ->update(['is_correct' => true]);

                $correctCount = ExamAnswer::where('exam_attempt_id', $locked->id)
                    ->whereIn('selected_option_id', $correctIds)
                    ->count();
            }

            $total = $questions->count();
            $submittedAt = ($type === 'otomatis' && $exam->close_at->lt(now()))
                ? $exam->close_at
                : now();

            $locked->update([
                'submitted_at' => $submittedAt,
                'submit_type' => $type,
                'correct_count' => $correctCount,
                'total_questions' => $total,
                'score' => $total > 0 ? round($correctCount / $total * 100, 2) : 0,
            ]);

            return $locked;
        });
    }
}