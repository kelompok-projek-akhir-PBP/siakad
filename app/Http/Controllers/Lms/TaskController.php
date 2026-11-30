<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lms\StoreTaskRequest;
use App\Models\LmsTask;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\LmsTaskSubmission;
use App\Services\Lms\RoomAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    public function __construct(private RoomAccess $access)
    {
    }

    public function create(Request $request, TeachingAssignment $teachingAssignment)
    {
        abort_unless($this->access->canManage($request->user(), $teachingAssignment), 403);
        $teachingAssignment->load(['subject', 'classroom.major']);
        return view('pages.lms.tasks.create', ['room' => $teachingAssignment]);
    }

    public function store(StoreTaskRequest $request, TeachingAssignment $teachingAssignment)
    {
        $teacher = Teacher::where('user_id', $request->user()->id)->firstOrFail();
        $task = DB::transaction(function () use ($request, $teachingAssignment, $teacher) {
            $task = LmsTask::create([
                'teaching_assignment_id' => $teachingAssignment->id,
                'title' => $request->input('title'),
                'description' => $request->input('description'),
                'due_at' => $request->date('due_at'),
                'created_by_teacher_id' => $teacher->id,
                'published_at' => $request->boolean('publish') ? now() : null,
            ]);

            foreach (array_values($request->input('questions')) as $qi => $q) {
                $question = $task->questions()->create([
                    'question_text' => $q['text'],
                    'sort_order' => $qi,
                ]);

                foreach (array_values($q['options']) as $oi => $text) {
                    $question->options()->create([
                        'option_text' => $text,
                        'is_correct' => $oi === (int) $q['correct'],
                        'sort_order' => $oi,
                    ]);
                }
            }

            return $task;
        });

        toastr()->success('Tugas berhasil disimpan');
        return redirect()->route('lms.tasks.show', $task);
    }

    public function show(Request $request, LmsTask $lmsTask)
    {
        $room = $lmsTask->teaching_assignment()->with(['subject', 'classroom.major'])->first();
        abort_unless($this->access->canAccess($request->user(), $room), 403);
        $studentId = $this->access->studentId($request->user());

        if ($studentId !== null && $lmsTask->published_at === null) {
            abort(404);
        }

        $submission = $studentId
            ? LmsTaskSubmission::where('lms_task_id', $lmsTask->id)->where('student_id', $studentId)->first()
            : null;

        $lmsTask->loadCount('questions');
        return view('pages.lms.tasks.show', [
            'task' => $lmsTask,
            'room' => $room,
            'canManage' => $this->access->canManage($request->user(), $room),
            'isStudent' => $studentId !== null,
            'submission' => $submission,
        ]);
    }
}