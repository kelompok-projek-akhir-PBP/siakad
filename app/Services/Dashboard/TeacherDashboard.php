<?php

namespace App\Services\Dashboard;

use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\LmsTask;
use App\Models\Semester;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Lms\RoomSummary;
use App\Support\ClassroomName;

class TeacherDashboard
{
    public function __construct(
        private RoomSummary $summary,
        private ScheduleBoard $board,
    ) {
    }

    public function build(User $user): array
    {
        $semester = Semester::with('academic_year')->where('is_active', true)->first();
        $teacher = Teacher::where('user_id', $user->id)->first();

        if (! $semester || ! $teacher) {
            return ['ready' => false, 'semester' => $semester, 'teacher' => $teacher];
        }

        $rooms = TeachingAssignment::query()
            ->where('semester_id', $semester->id)
            ->where('teacher_id', $teacher->id)
            ->with(['subject', 'classroom.major'])
            ->orderBy('classroom_id')
            ->orderBy('subject_id')
            ->get();

        $summary = $this->summary->forRooms($rooms, false);
        $schedule = $this->board->forTeacher($teacher->id, $semester);

        $studentTotals = ClassEnrollment::query()
            ->whereIn('classroom_id', $rooms->pluck('classroom_id')->unique())
            ->where('academic_year_id', $semester->academic_year_id)
            ->selectRaw('classroom_id, count(*) as total')
            ->groupBy('classroom_id')
            ->pluck('total', 'classroom_id');

        $roomsById = $rooms->keyBy('id');

        $openTasks = LmsTask::query()
            ->whereIn('teaching_assignment_id', $rooms->pluck('id'))
            ->whereNotNull('published_at')
            ->where('due_at', '>', now())
            ->withCount('submissions')
            ->orderBy('due_at')
            ->limit(5)
            ->get()
            ->map(function ($task) use ($roomsById, $studentTotals) {
                $room = $roomsById[$task->teaching_assignment_id];

                return [
                    'task' => $task,
                    'room' => $room,
                    'classroom' => ClassroomName::of($room->classroom),
                    'total' => (int) ($studentTotals[$room->classroom_id] ?? 0),
                ];
            });

        $homeroom = Classroom::query()
            ->where('teacher_id', $teacher->id)
            ->where('academic_year_id', $semester->academic_year_id)
            ->with('major')
            ->withCount('class_enrollments')
            ->get();

        return [
            'ready' => true,
            'semester' => $semester,
            'teacher' => $teacher,
            'rooms' => $rooms,
            'summary' => $summary,
            'schedule' => $schedule,
            'openTasks' => $openTasks,
            'homeroom' => $homeroom,
            'stats' => [
                'classes' => $rooms->pluck('classroom_id')->unique()->count(),
                'rooms' => $rooms->count(),
                'open_tasks' => (int) collect($summary)->sum('open'),
                'today' => $schedule->where('day', now()->dayOfWeekIso)->count(),
            ],
        ];
    }
}