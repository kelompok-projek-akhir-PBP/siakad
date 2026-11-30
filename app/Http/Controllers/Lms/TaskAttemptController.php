<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\LmsTask;
use App\Models\LmsTaskSubmission;
use App\Services\Lms\RoomAccess;
use App\Services\Lms\TaskGrader;
use App\Services\Lms\TaskShuffler;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

class TaskAttemptController extends Controller
{
    public function __construct(
        private RoomAccess $access,
        private TaskShuffler $shuffler,
        private TaskGrader $grader,
    ) {
    }

    public function show(Request $request, LmsTask $lmsTask)
    {
        [$room, $studentId] = $this->context($request, $lmsTask);

        if ($this->hasSubmitted($lmsTask, $studentId) || $lmsTask->due_at->isPast()) {
            return redirect()->route('lms.tasks.show', $lmsTask);
        }

        $seed = $this->shuffler->seed($lmsTask, $studentId);

        $questions = $this->shuffler
            ->shuffle($lmsTask->questions()->with('options')->get(), $seed)
            ->map(function ($question) use ($lmsTask, $studentId) {
                $optionSeed = $this->shuffler->seed($lmsTask, $studentId, $question->id);
                $question->setRelation('options', $this->shuffler->shuffle($question->options, $optionSeed));

                return $question;
            });

        return view('pages.lms.tasks.work', [
            'task' => $lmsTask,
            'room' => $room->load(['subject', 'classroom.major']),
            'questions' => $questions,
        ]);
    }

    public function submit(Request $request, LmsTask $lmsTask)
    {
        [, $studentId] = $this->context($request, $lmsTask);

        $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'integer'],
        ]);

        if ($lmsTask->due_at->isPast()) {
            toastr()->error('Tenggat sudah lewat, tugas tidak dapat dikumpulkan.');

            return redirect()->route('lms.tasks.show', $lmsTask);
        }

        try {
            $submission = $this->grader->grade($lmsTask, $studentId, $request->input('answers', []));
        } catch (UniqueConstraintViolationException) {
            toastr()->warning('Kamu sudah mengumpulkan tugas ini.');

            return redirect()->route('lms.tasks.show', $lmsTask);
        }

        toastr()->success('Tugas berhasil dikumpulkan. Nilaimu: '.(float) $submission->score);

        return redirect()->route('lms.tasks.show', $lmsTask);
    }

    private function context(Request $request, LmsTask $task): array
    {
        $room = $task->teaching_assignment()->first();
        abort_unless($this->access->canAccess($request->user(), $room), 403);

        $studentId = $this->access->studentId($request->user());
        abort_if($studentId === null, 403);
        abort_if($task->published_at === null, 404);

        return [$room, $studentId];
    }

    private function hasSubmitted(LmsTask $task, int $studentId): bool
    {
        return LmsTaskSubmission::where('lms_task_id', $task->id)
            ->where('student_id', $studentId)
            ->exists();
    }
}