<?php

namespace App\Services\Lms;

use App\Models\LearningMaterial;
use App\Models\LmsTask;
use App\Models\LmsTaskSubmission;
use App\Models\TeachingAssignment;
use Illuminate\Support\Collection;

class RoomFeed
{
    public function build(TeachingAssignment $room, bool $forStudent, ?int $studentId): Collection
    {
        $materials = LearningMaterial::query()
            ->where('teaching_assignment_id', $room->id)
            ->when($forStudent, fn ($q) => $q->whereNotNull('published_at'))
            ->withCount('attachments')
            ->get()
            ->map(fn ($material) => [
                'type' => 'material',
                'model' => $material,
                'at' => $material->published_at ?? $material->created_at,
                'submission' => null,
            ]);

        $tasks = LmsTask::query()
            ->where('teaching_assignment_id', $room->id)
            ->when($forStudent, fn ($q) => $q->whereNotNull('published_at'))
            ->withCount(['questions', 'submissions'])
            ->get();

        $mine = collect();
        if ($forStudent && $studentId !== null && $tasks->isNotEmpty()) {
            $mine = LmsTaskSubmission::query()
                ->where('student_id', $studentId)
                ->whereIn('lms_task_id', $tasks->pluck('id'))
                ->get(['lms_task_id', 'score'])
                ->keyBy('lms_task_id');
        }

        $taskItems = $tasks->map(fn ($task) => [
            'type' => 'task',
            'model' => $task,
            'at' => $task->published_at ?? $task->created_at,
            'submission' => $mine->get($task->id),
        ]);

        return $materials
            ->concat($taskItems)
            ->sortByDesc(fn ($item) => $item['at']->getTimestamp())
            ->values();
    }
}