<?php

namespace App\Services\Dashboard;

use App\Models\Schedules;
use App\Models\Semester;
use App\Support\ClassroomName;
use Closure;
use Illuminate\Support\Collection;

class ScheduleBoard
{
    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];

    public function forTeacher(int $teacherId, Semester $semester): Collection
    {
        return $this->build(fn ($query) => $query
            ->where('teacher_id', $teacherId)
            ->where('semester_id', $semester->id));
    }

    public function forClassroom(int $classroomId, Semester $semester): Collection
    {
        return $this->build(fn ($query) => $query
            ->where('classroom_id', $classroomId)
            ->where('semester_id', $semester->id));
    }

    private function build(Closure $filter): Collection
    {
        return Schedules::query()
            ->whereHas('teaching_assignment', $filter)
            ->with([
                'teaching_assignment.subject',
                'teaching_assignment.teacher:id,name',
                'teaching_assignment.classroom.major',
                'start_slot',
                'end_slot',
            ])
            ->get()
            ->map(function ($schedule) {
                $assignment = $schedule->teaching_assignment;

                return [
                    'day' => (int) $schedule->day_of_week,
                    'slot' => (int) $schedule->start_slot->slot_number,
                    'start' => substr((string) $schedule->start_slot->start_time, 0, 5),
                    'end' => substr((string) $schedule->end_slot->end_time, 0, 5),
                    'subject' => $assignment->subject->name,
                    'teacher' => $assignment->teacher->name,
                    'classroom' => ClassroomName::of($assignment->classroom),
                ];
            })
            ->sortBy(fn ($row) => $row['day'] * 100 + $row['slot'])
            ->values();
    }
}
