<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lms\StoreTaskRequest;
use App\Http\Requests\Lms\UpdateTaskRequest;
use App\Services\Notification\NotificationService;
use App\Models\LmsTask;
use App\Models\LmsTaskSubmission;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\LmsTaskDraft;
use App\Services\Lms\RoomAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    public function __construct(private RoomAccess $access, private NotificationService $notifier,) 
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

            if ($task->published_at !== null) {
                $this->notifier->taskPublished($task);
            }

            $this->storeQuestions($task, $request->input('questions'));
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

        $canManage = $this->access->canManage($request->user(), $room);
        $submissionCount = $canManage ? $lmsTask->submissions()->count() : 0;
        $workingCount = $canManage ? LmsTaskDraft::where('lms_task_id', $lmsTask->id)->count() : 0;

        $lmsTask->loadCount('questions');

        return view('pages.lms.tasks.show', [
            'task' => $lmsTask,
            'room' => $room,
            'canManage' => $canManage,
            'isStudent' => $studentId !== null,
            'submission' => $submission,
            'questions' => $canManage ? $this->loadQuestions($lmsTask) : null,
            'locked' => $submissionCount > 0,
            'submissionCount' => $submissionCount,
            'workingCount' => $workingCount,
        ]);
    }

    public function edit(Request $request, LmsTask $lmsTask)
    {
        $room = $this->manageRoom($request, $lmsTask);
        $submissionCount = $lmsTask->submissions()->count();
        $lockReason = null;
        if ($submissionCount > 0) {
            $lockReason = "Sudah ada {$submissionCount} siswa yang mengumpulkan, jadi soal dan kunci jawaban tidak bisa diubah. Mau mengubahnya? Reset dulu semua pengerjaan di halaman rekap nilai.";
        } elseif ($lmsTask->published_at !== null) {
            $lockReason = 'Tugas ini sedang terbit, jadi soal dan kunci jawaban dikunci supaya siswa yang sedang mengerjakan tidak terganggu. Klik "Sembunyikan" di halaman tugas, lalu edit lagi.';
        }

        $questionsData = $this->loadQuestions($lmsTask)
            ->map(fn ($question) => [
                'text' => $question->question_text,
                'options' => $question->options->pluck('option_text')->all(),
                'correct' => (int) $question->options->search(fn ($option) => $option->is_correct),
            ])
            ->all();

        return view('pages.lms.tasks.edit', [
            'task' => $lmsTask,
            'room' => $room,
            'questionsData' => $questionsData,
            'locked' => $lockReason !== null,
            'lockReason' => $lockReason,
        ]);
    }

    public function update(UpdateTaskRequest $request, LmsTask $lmsTask)
    {
        $validated = $request->validated();
        DB::transaction(function () use ($validated, $lmsTask) {
            $task = LmsTask::whereKey($lmsTask->id)->lockForUpdate()->firstOrFail();

            $task->update([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'due_at' => $validated['due_at'],
            ]);

            $questionsEditable = $task->published_at === null && ! $task->submissions()->exists();
            if ($questionsEditable && isset($validated['questions'])) {
                $task->questions()->delete();
                $this->storeQuestions($task, $validated['questions']);
            }
        });
        toastr()->success('Tugas berhasil diperbarui');
        return redirect()->route('lms.tasks.show', $lmsTask);
    }

    public function destroy(Request $request, LmsTask $lmsTask)
    {
        $room = $this->manageRoom($request, $lmsTask);
        $deleted = DB::transaction(function () use ($lmsTask) {
            $task = LmsTask::whereKey($lmsTask->id)->lockForUpdate()->firstOrFail();

            if ($task->submissions()->exists()) {
                return false;
            }

            $task->delete();

            return true;
        });

        if (! $deleted) {
            toastr()->error('Tugas sudah memiliki pengumpulan, tidak dapat dihapus.');
            return back();
        }

        toastr()->success('Tugas berhasil dihapus');
        return redirect()->route('lms.rooms.show', $room);
    }

    public function publish(Request $request, LmsTask $lmsTask)
    {
        $this->manageRoom($request, $lmsTask);
        if ($lmsTask->published_at !== null) {
            return back();
        }

        if ($lmsTask->due_at->isPast()) {
            toastr()->error('Tenggat sudah lewat. Ubah tenggat lewat Edit sebelum menerbitkan.');
            return back();
        }

        $lmsTask->update(['published_at' => now()]);
        $this->notifier->taskPublished($lmsTask);
        toastr()->success('Tugas berhasil diterbitkan');

        return back();
    }

    private function manageRoom(Request $request, LmsTask $task): TeachingAssignment
    {
        $room = $task->teaching_assignment()->with(['subject', 'classroom.major'])->first();
        abort_unless($this->access->canManage($request->user(), $room), 403);
        return $room;
    }

    private function loadQuestions(LmsTask $task)
    {
        return $task->questions()
            ->orderBy('sort_order')
            ->with(['options' => fn ($query) => $query->orderBy('sort_order')])
            ->get();
    }

    private function storeQuestions(LmsTask $task, array $questions): void
    {
        foreach (array_values($questions) as $qi => $q) {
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
    }

    public function unpublish(Request $request, LmsTask $lmsTask)
    {
        $this->manageRoom($request, $lmsTask);
        if ($lmsTask->published_at !== null) {
            $lmsTask->update(['published_at' => null]);
            toastr()->success('Tugas disembunyikan dan disimpan sebagai draf');
        }
        return back();
    }
}