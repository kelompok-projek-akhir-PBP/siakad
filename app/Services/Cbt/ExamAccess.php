<?php

namespace App\Services\Cbt;

use App\Models\ClassEnrollment;
use App\Models\Exam;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ExamAccess
{
    /** @var array<int, array{id:int,status:string}|null> */
    private array $students = [];
    private ?Semester $semester = null;
    private bool $semesterLoaded = false;

    public function activeSemester(): ?Semester
    {
        if (! $this->semesterLoaded) {
            $this->semester = Semester::where('is_active', true)->first();
            $this->semesterLoaded = true;
        }

        return $this->semester;
    }

    public function studentId(User $user): ?int
    {
        return $this->student($user)['id'] ?? null;
    }

    public function isStudent(User $user): bool
    {
        return $this->studentId($user) !== null;
    }

    public function isActiveStudent(User $user): bool
    {
        return ($this->student($user)['status'] ?? null) === 'aktif';
    }

    public function classroomId(User $user): ?int
    {
        $studentId = $this->studentId($user);
        $semester = $this->activeSemester();

        if ($studentId === null || $semester === null) {
            return null;
        }

        $id = ClassEnrollment::where('student_id', $studentId)
            ->where('academic_year_id', $semester->academic_year_id)
            ->value('classroom_id');

        return $id === null ? null : (int) $id;
    }

    public function participantQuery(User $user): Builder
    {
        $semester = $this->activeSemester();
        $classroomId = $this->classroomId($user);

        if (! $this->isActiveStudent($user) || $semester === null || $classroomId === null) {
            return $this->none();
        }

        return Exam::query()
            ->where('semester_id', $semester->id)
            ->where('status', 'diterbitkan')
            ->whereHas('classrooms', fn (Builder $q) => $q->where('classrooms.id', $classroomId));
    }

    public function isParticipant(User $user, Exam $exam): bool
    {
        return $this->participantQuery($user)->whereKey($exam->id)->exists();
    }

    public function canTake(User $user, Exam $exam): bool
    {
        return $exam->isOpen() && $this->isParticipant($user, $exam);
    }

    public function canViewResult(User $user, Exam $exam): bool
    {
        return $exam->resultsAnnounced() && $this->isParticipant($user, $exam);
    }

    public function canManage(User $user, ?Exam $exam = null): bool
    {
        return $user->can('cbt.kelola');
    }

    public function canEditContent(User $user, Exam $exam): bool
    {
        return $this->canManage($user, $exam) && ! $exam->questionsLocked();
    }

    private function student(User $user): ?array
    {
        if (! array_key_exists($user->id, $this->students)) {
            $student = Student::where('user_id', $user->id)->first(['id', 'status']);
            $this->students[$user->id] = $student
                ? ['id' => (int) $student->id, 'status' => $student->status]
                : null;
        }

        return $this->students[$user->id];
    }

    private function none(): Builder
    {
        return Exam::query()->whereRaw('1 = 0');
    }
}