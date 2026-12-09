<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\ClassEnrollment;
use App\Models\LmsTask;
use App\Models\LmsTaskDraft;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Services\Lms\RoomAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TaskSubmissionController extends Controller
{
    public function __construct(private RoomAccess $access)
    {
    }

    public function index(Request $request, LmsTask $lmsTask)
    {
        $room = $this->manageRoom($request, $lmsTask);

        $students = Student::query()
            ->whereIn('id', ClassEnrollment::query()
                ->where('classroom_id', $room->classroom_id)
                ->where('academic_year_id', $room->semester->academic_year_id)
                ->select('student_id'))
            ->orderBy('name')
            ->get(['id', 'nis', 'name']);

        $submissions = $lmsTask->submissions()->get()->keyBy('student_id');
        $working = LmsTaskDraft::where('lms_task_id', $lmsTask->id)->pluck('student_id')->flip();
        $closed = $lmsTask->due_at->isPast();

        $rows = $students->map(function ($student) use ($submissions, $working, $closed) {
            $submission = $submissions->get($student->id);

            $state = match (true) {
                $submission !== null => 'submitted',
                $working->has($student->id) => 'working',
                $closed => 'missed',
                default => 'not_started',
            };

            return ['student' => $student, 'submission' => $submission, 'state' => $state];
        });

        $scores = $rows->pluck('submission')->filter()->map(fn ($submission) => (float) $submission->score);
        $stats = [
            'total' => $students->count(),
            'submitted' => $scores->count(),
            'working' => $rows->where('state', 'working')->count(),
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
            'closed' => $closed,
        ]);
    }

    public function resetStudent(Request $request, LmsTask $lmsTask, Student $student)
    {
        $room = $this->manageRoom($request, $lmsTask);

        $inClass = ClassEnrollment::query()
            ->where('student_id', $student->id)
            ->where('classroom_id', $room->classroom_id)
            ->where('academic_year_id', $room->semester->academic_year_id)
            ->exists();
        abort_unless($inClass, 404);

        DB::transaction(function () use ($lmsTask, $student) {
            LmsTaskDraft::where('lms_task_id', $lmsTask->id)->where('student_id', $student->id)->delete();
            $lmsTask->submissions()->where('student_id', $student->id)->delete();
        });

        Log::info('LMS: pengerjaan tugas direset oleh guru', [
            'task_id' => $lmsTask->id,
            'student_id' => $student->id,
            'user_id' => $request->user()->id,
        ]);

        toastr()->success('Pengerjaan '.$student->name.' direset.'.$this->deadlineNote($lmsTask));

        return back();
    }

    public function resetAll(Request $request, LmsTask $lmsTask)
    {
        $this->manageRoom($request, $lmsTask);

        DB::transaction(function () use ($lmsTask) {
            LmsTaskDraft::where('lms_task_id', $lmsTask->id)->delete();
            $lmsTask->submissions()->delete();
        });

        Log::info('LMS: semua pengerjaan tugas direset oleh guru', [
            'task_id' => $lmsTask->id,
            'user_id' => $request->user()->id,
        ]);

        toastr()->success('Semua pengerjaan direset.'.$this->deadlineNote($lmsTask));
        return back();
    }

    private function deadlineNote(LmsTask $task): string
    {
        return $task->due_at->isPast()
            ? ' Tenggat sudah lewat'
            : ' Siswa bisa mengerjakan ulang selama tenggat belum lewat.';
    }

    private function manageRoom(Request $request, LmsTask $task): TeachingAssignment
    {
        $room = $task->teaching_assignment()->with(['subject', 'classroom.major', 'semester'])->first();
        abort_unless($this->access->canManage($request->user(), $room), 403);

        return $room;
    }
}