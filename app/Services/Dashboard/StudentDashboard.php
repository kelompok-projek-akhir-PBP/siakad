<?php

namespace App\Services\Dashboard;

use App\Models\AppNotification;
use App\Models\ClassEnrollment;
use App\Models\ExamAttempt;
use App\Models\LmsTask;
use App\Models\LmsTaskSubmission;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Cbt\ExamAccess;
use App\Support\ClassroomName;

class StudentDashboard
{
    public function __construct(
        private ExamAccess $exams,
        private ScheduleBoard $board,
    ) {
    }

    public function build(User $user): array
    {
        $semester = Semester::with('academic_year')->where('is_active', true)->first();
        $student = Student::where('user_id', $user->id)->first();

        if (! $student) {
            return ['ready' => false, 'reason' => 'profile', 'semester' => $semester];
        }

        if (! $semester) {
            return ['ready' => false, 'reason' => 'semester', 'semester' => null];
        }

        $enrollment = ClassEnrollment::with('classroom.major')
            ->where('student_id', $student->id)
            ->where('academic_year_id', $semester->academic_year_id)
            ->first();

        if (! $enrollment) {
            return ['ready' => false, 'reason' => 'class', 'semester' => $semester];
        }

        $classroom = $enrollment->classroom;

        $rooms = TeachingAssignment::query()
            ->where('semester_id', $semester->id)
            ->where('classroom_id', $classroom->id)
            ->with('subject')
            ->get();
        $roomsById = $rooms->keyBy('id');

        $tasks = LmsTask::query()
            ->whereIn('teaching_assignment_id', $rooms->pluck('id'))
            ->whereNotNull('published_at')
            ->get(['id', 'teaching_assignment_id', 'title', 'due_at']);

        $mine = LmsTaskSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('lms_task_id', $tasks->pluck('id'))
            ->get(['lms_task_id', 'score', 'submitted_at'])
            ->keyBy('lms_task_id');

        $pendingAll = $tasks->filter(fn ($t) => $t->due_at->isFuture() && ! $mine->has($t->id));
        $missed = $tasks->filter(fn ($t) => $t->due_at->isPast() && ! $mine->has($t->id))->count();

        $pending = $pendingAll
            ->sortBy(fn ($t) => $t->due_at->getTimestamp())
            ->take(6)
            ->map(fn ($t) => [
                'task' => $t,
                'subject' => $roomsById[$t->teaching_assignment_id]->subject->name,
            ])
            ->values();

        $exams = $this->exams->participantQuery($user)->with('subject')->orderBy('open_at')->get();
        $attempts = ExamAttempt::where('student_id', $student->id)
            ->whereIn('exam_id', $exams->pluck('id'))
            ->get()
            ->keyBy('exam_id');

        $examRows = $exams
            ->filter(fn ($e) => ! $e->hasClosed() && ! $attempts->get($e->id)?->isSubmitted())
            ->take(4)
            ->map(fn ($e) => [
                'exam' => $e,
                'state' => $attempts->has($e->id) ? 'in_progress' : ($e->isOpen() ? 'can_start' : 'upcoming'),
            ])
            ->values();

        $scores = collect();

        foreach ($tasks as $task) {
            if ($sub = $mine->get($task->id)) {
                $scores->push([
                    'type' => 'Tugas',
                    'title' => $task->title,
                    'subject' => $roomsById[$task->teaching_assignment_id]->subject->name,
                    'score' => (float) $sub->score,
                    'at' => $sub->submitted_at,
                    'url' => route('lms.tasks.show', $task->id),
                ]);
            }
        }

        foreach ($exams as $exam) {
            $attempt = $attempts->get($exam->id);

            if ($exam->resultsAnnounced() && $attempt?->isSubmitted()) {
                $scores->push([
                    'type' => 'Ujian',
                    'title' => $exam->title,
                    'subject' => $exam->subject->name,
                    'score' => (float) $attempt->score,
                    'at' => $attempt->submitted_at,
                    'url' => route('cbt.exams.show', $exam->id),
                ]);
            }
        }

        return [
            'ready' => true,
            'semester' => $semester,
            'student' => $student,
            'classroom' => ClassroomName::of($classroom),
            'major' => $classroom->major->name,
            'schedule' => $this->board->forClassroom($classroom->id, $semester),
            'pending' => $pending,
            'pendingCount' => $pendingAll->count(),
            'missed' => $missed,
            'exams' => $examRows,
            'scores' => $scores->sortByDesc(fn ($s) => $s['at']?->getTimestamp() ?? 0)->take(5)->values(),
            'notifications' => AppNotification::where('user_id', $user->id)->orderByDesc('id')->limit(3)->get(),
            'unread' => AppNotification::where('user_id', $user->id)->whereNull('read_at')->count(),
        ];
    }
}