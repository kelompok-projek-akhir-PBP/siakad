<?php

namespace App\Services\Lms;

use App\Models\LmsTask;
use App\Models\LmsTaskAnswer;
use App\Models\LmsTaskSubmission;
use Illuminate\Support\Facades\DB;

class TaskGrader
{
    public function grade(LmsTask $task, int $studentId, array $answers): LmsTaskSubmission
    {
        return DB::transaction(function () use ($task, $studentId, $answers) {
            $questions = $task->questions()->with('options')->get();
            $total = $questions->count();
            $correctCount = 0;
            $rows = [];

            foreach ($questions as $question) {
                $selectedId = isset($answers[$question->id]) ? (int) $answers[$question->id] : null;
                $option = $selectedId ? $question->options->firstWhere('id', $selectedId) : null;
                $isCorrect = (bool) ($option?->is_correct ?? false);

                if ($isCorrect) {
                    $correctCount++;
                }

                $rows[] = [
                    'lms_task_question_id' => $question->id,
                    'selected_option_id' => $option?->id,
                    'is_correct' => $isCorrect,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $submission = LmsTaskSubmission::create([
                'lms_task_id' => $task->id,
                'student_id' => $studentId,
                'submitted_at' => now(),
                'correct_count' => $correctCount,
                'total_questions' => $total,
                'score' => $total > 0 ? round($correctCount / $total * 100, 2) : 0,
            ]);

            LmsTaskAnswer::insert(array_map(
                fn ($row) => $row + ['lms_task_submission_id' => $submission->id],
                $rows
            ));

            return $submission;
        });
    }

    public function version(LmsTask $task): string
    {
        return md5($task->questions()->orderBy('id')->pluck('id')->implode(','));
    }
}