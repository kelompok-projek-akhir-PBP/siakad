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
        $cleared = [];
        $chosen = [];

        foreach ($answers as $questionId => $optionId) {
            if ($optionId === null || $optionId === '') {
                $cleared[] = (int) $questionId;
            } elseif ((int) $optionId > 0) {
                $chosen[(int) $questionId] = (int) $optionId;
            }
        }

        if ($cleared !== []) {
            ExamAnswer::where('exam_attempt_id', $attempt->id)
                ->whereIn('exam_question_id', $cleared)
                ->delete();
        }

        if ($chosen === []) {
            return 0;
        }

        $valid = ExamQuestionOption::query()
            ->join('exam_questions', 'exam_questions.id', '=', 'exam_question_options.exam_question_id')
            ->where('exam_questions.exam_id', $exam->id)
            ->whereIn('exam_question_options.id', array_values($chosen))
            ->pluck('exam_question_options.exam_question_id', 'exam_question_options.id');

        $now = now();
        $rows = [];

        foreach ($chosen as $questionId => $optionId) {
            if ((int) ($valid[$optionId] ?? 0) !== $questionId) {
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