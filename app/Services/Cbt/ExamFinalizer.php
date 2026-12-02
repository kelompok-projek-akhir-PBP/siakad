<?php

namespace App\Services\Cbt;

use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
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