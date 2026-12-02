<?php

namespace App\Services\Cbt;

use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use Illuminate\Support\Facades\DB;

class ExamFinalizer
{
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
            $questions = $exam->questions()
                ->with('options:id,exam_question_id,is_correct')
                ->get(['id', 'exam_id']);

            if ($answers !== []) {
                $this->storeAnswers($locked, $questions, $answers);
            }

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

    private function storeAnswers(ExamAttempt $attempt, $questions, array $answers): void
    {
        $optionsByQuestion = $questions
            ->mapWithKeys(fn ($q) => [$q->id => $q->options->pluck('id')->all()])
            ->all();

        $now = now();
        $rows = [];

        foreach ($answers as $questionId => $optionId) {
            if ($optionId === null || $optionId === '') {
                continue;
            }

            $questionId = (int) $questionId;
            $optionId = (int) $optionId;

            if (! in_array($optionId, $optionsByQuestion[$questionId] ?? [], true)) {
                continue;
            }

            $rows[] = [
                'exam_attempt_id' => $attempt->id,
                'exam_question_id' => $questionId,
                'selected_option_id' => $optionId,
                'answered_at' => $now,
                'is_correct' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            ExamAnswer::upsert(
                $rows,
                ['exam_attempt_id', 'exam_question_id'],
                ['selected_option_id', 'answered_at', 'updated_at']
            );
        }
    }
}