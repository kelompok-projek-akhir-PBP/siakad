<?php

namespace App\Services\Cbt;

use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamQuestionOption;

class ExamAnswerSaver
{
    public function save(ExamAttempt $attempt, Exam $exam, array $answers): int
    {
        $optionIds = collect($answers)
            ->filter(fn ($optionId) => $optionId !== null && $optionId !== '')
            ->map(fn ($optionId) => (int) $optionId)
            ->unique()
            ->values();

        if ($optionIds->isEmpty()) {
            return 0;
        }

        $valid = ExamQuestionOption::query()
            ->join('exam_questions', 'exam_questions.id', '=', 'exam_question_options.exam_question_id')
            ->where('exam_questions.exam_id', $exam->id)
            ->whereIn('exam_question_options.id', $optionIds)
            ->pluck('exam_question_options.exam_question_id', 'exam_question_options.id');

        $now = now();
        $rows = [];

        foreach ($answers as $questionId => $optionId) {
            $questionId = (int) $questionId;
            $optionId = (int) $optionId;

            if ($optionId === 0 || (int) ($valid[$optionId] ?? 0) !== $questionId) {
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

        if ($rows === []) {
            return 0;
        }

        ExamAnswer::upsert(
            $rows,
            ['exam_attempt_id', 'exam_question_id'],
            ['selected_option_id', 'answered_at', 'updated_at']
        );
        return count($rows);
    }
}