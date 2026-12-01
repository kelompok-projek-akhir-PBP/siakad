<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\ClassEnrollment;
use App\Models\LmsTask;
use App\Models\Student;
use App\Services\Lms\RoomAccess;
use Illuminate\Http\Request;

class TaskSubmissionController extends Controller
{
    public function __construct(private RoomAccess $access)
    {
    }

    public function index(Request $request, LmsTask $lmsTask)
    {
        $room = $lmsTask->teaching_assignment()
            ->with(['subject', 'classroom.major', 'semester'])
            ->first();
        abort_unless($this->access->canManage($request->user(), $room), 403);

        $students = Student::query()
            ->whereIn('id', ClassEnrollment::query()
                ->where('classroom_id', $room->classroom_id)
                ->where('academic_year_id', $room->semester->academic_year_id)
                ->select('student_id'))
            ->orderBy('name')
            ->get(['id', 'nis', 'name']);

        $submissions = $lmsTask->submissions()->get()->keyBy('student_id');
        $rows = $students->map(fn ($student) => [
            'student' => $student,
            'submission' => $submissions->get($student->id),
        ]);

        $scores = $rows
            ->pluck('submission')
            ->filter()
            ->map(fn ($submission) => (float) $submission->score);

        $stats = [
            'total' => $students->count(),
            'submitted' => $scores->count(),
            'average' => $scores->isNotEmpty() ? round($scores->avg(), 2) : null,
            'highest' => $scores->max(),
            'lowest' => $scores->min(),
        ];

        $lmsTask->loadCount('questions');
        return view('pages.lms.tasks.submissions', [
            'task' => $lmsTask,
            'room' => $room,
            'rows' => $rows,
            'stats' => $stats,
        ]);
    }
}