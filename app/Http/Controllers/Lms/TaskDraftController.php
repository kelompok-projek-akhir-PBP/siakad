<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\LmsTask;
use App\Models\LmsTaskDraft;
use App\Models\LmsTaskSubmission;
use App\Services\Lms\RoomAccess;
use App\Services\Lms\TaskGrader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaskDraftController extends Controller
{
    public function __construct(
        private RoomAccess $access,
        private TaskGrader $grader,
    ) {
    }

    public function save(Request $request, LmsTask $lmsTask): JsonResponse
    {
        $data = $request->validate([
            'version' => ['required', 'string', 'max:64'],
            'answers' => ['nullable', 'array', 'max:100'],
            'answers.*' => ['nullable', 'integer'],
            'flags' => ['nullable', 'array', 'max:100'],
            'flags.*' => ['integer'],
            'updated_at' => ['required', 'integer', 'min:0'],
        ]);

        $studentId = $this->access->studentId($request->user());
        abort_if($studentId === null, 403);

        $allowed = DB::table('teaching_assignments as ta')
            ->join('semesters as s', 's.id', '=', 'ta.semester_id')
            ->join('class_enrollments as ce', function ($join) {
                $join->on('ce.classroom_id', '=', 'ta.classroom_id')
                    ->on('ce.academic_year_id', '=', 's.academic_year_id');
            })
            ->where('ta.id', $lmsTask->teaching_assignment_id)
            ->where('s.is_active', true)
            ->where('ce.student_id', $studentId)
            ->exists();
        abort_unless($allowed, 403);

        if ($lmsTask->published_at === null) {
            return $this->reply($lmsTask, 'hidden');
        }

        if ($lmsTask->due_at->isPast()) {
            return $this->reply($lmsTask, 'closed');
        }

        if (LmsTaskSubmission::where('lms_task_id', $lmsTask->id)->where('student_id', $studentId)->exists()) {
            return $this->reply($lmsTask, 'submitted');
        }

        if ($data['version'] !== $this->grader->version($lmsTask)) {
            return $this->reply($lmsTask, 'version');
        }

        $answers = array_filter($data['answers'] ?? [], fn ($optionId) => $optionId !== null);

        LmsTaskDraft::upsert(
            [[
                'lms_task_id' => $lmsTask->id,
                'student_id' => $studentId,
                'version' => $data['version'],
                'answers' => json_encode((object) $answers),
                'flags' => json_encode(array_values($data['flags'] ?? [])),
                'client_updated_at' => $data['updated_at'],
                'created_at' => now(),
                'updated_at' => now(),
            ]],
            ['lms_task_id', 'student_id'],
            ['version', 'answers', 'flags', 'client_updated_at', 'updated_at']
        );

        return $this->reply($lmsTask, 'ok');
    }

    private function reply(LmsTask $task, string $status): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'server_time' => now()->toIso8601String(),
            'remaining_seconds' => max(0, $task->due_at->getTimestamp() - now()->getTimestamp()),
        ]);
    }
}