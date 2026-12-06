<?php

namespace App\Services\Lms;

use App\Models\LearningMaterial;
use App\Models\LmsTask;
use App\Models\LmsTaskSubmission;
use Illuminate\Database\Eloquent\Collection;

class RoomSummary
{
    public function forRooms(Collection $rooms, bool $forStudent, ?int $studentId = null): array
    {
        $ids = $rooms->pluck('id');
        if ($ids->isEmpty()) {
            return [];
        }

        $materials = LearningMaterial::query()
            ->whereIn('teaching_assignment_id', $ids)
            ->when($forStudent, fn ($q) => $q->whereNotNull('published_at'))
            ->selectRaw('teaching_assignment_id, count(*) as total, sum(case when published_at is null then 1 else 0 end) as drafts')
            ->groupBy('teaching_assignment_id')
            ->get()
            ->keyBy('teaching_assignment_id');

        $allTasks = LmsTask::query()
            ->whereIn('teaching_assignment_id', $ids)
            ->when($forStudent, fn ($q) => $q->whereNotNull('published_at'))
            ->get(['id', 'teaching_assignment_id', 'due_at', 'published_at']);

        $submitted = collect();
        if ($forStudent && $studentId !== null && $allTasks->isNotEmpty()) {
            $submitted = LmsTaskSubmission::query()
                ->where('student_id', $studentId)
                ->whereIn('lms_task_id', $allTasks->pluck('id'))
                ->pluck('lms_task_id')
                ->flip();
        }

        $byRoom = $allTasks->groupBy('teaching_assignment_id');
        $now = now();
        $summary = [];

        foreach ($rooms as $room) {
            $roomTasks = $byRoom->get($room->id, collect());
            $published = $roomTasks->whereNotNull('published_at');
            $open = $published->filter(fn ($task) => $task->due_at->greaterThan($now));
            $pending = $forStudent ? $open->reject(fn ($task) => $submitted->has($task->id)) : collect();
            $focus = $forStudent ? $pending : $open;

            $row = $materials->get($room->id);
            $materialTotal = (int) ($row?->total ?? 0);
            $materialDrafts = (int) ($row?->drafts ?? 0);

            $summary[$room->id] = [
                'materials' => $materialTotal - $materialDrafts,
                'tasks' => $published->count(),
                'open' => $open->count(),
                'pending' => $pending->count(),
                'next_due' => $focus->sortBy(fn ($task) => $task->due_at->getTimestamp())->first()?->due_at,
                'drafts' => $materialDrafts + $roomTasks->whereNull('published_at')->count(),
            ];
        }

        return $summary;
    }
}