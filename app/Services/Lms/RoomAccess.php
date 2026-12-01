<?php

namespace App\Services\Lms;

use App\Models\ClassEnrollment;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class RoomAccess
{
    private array $teacherIds = [];
    private array $studentIds = [];
    private ?Semester $semester = null;
    private bool $semesterLoaded = false;

    public function teacherId(User $user): ?int
    {
        if (! array_key_exists($user->id, $this->teacherIds)) {
            $id = Teacher::where('user_id', $user->id)->value('id');
            $this->teacherIds[$user->id] = $id === null ? null : (int) $id;
        }
        return $this->teacherIds[$user->id];
    }

    public function studentId(User $user): ?int
    {
        if (! array_key_exists($user->id, $this->studentIds)) {
            $id = Student::where('user_id', $user->id)->value('id');
            $this->studentIds[$user->id] = $id === null ? null : (int) $id;
        }
        return $this->studentIds[$user->id];
    }

    public function isStudent(User $user): bool
    {
        return $this->studentId($user) !== null;
    }

    public function teachingQuery(User $user): Builder
    {
        $teacherId = $this->teacherId($user);
        if ($teacherId === null) {
            return $this->none();
        }
        return $this->activeSemesterRooms()->where('teacher_id', $teacherId);
    }

    public function learningQuery(User $user): Builder
    {
        $studentId = $this->studentId($user);
        $semester = $this->activeSemester();
        if ($studentId === null || $semester === null) {
            return $this->none();
        }

        $classroomId = ClassEnrollment::where('student_id', $studentId)
            ->where('academic_year_id', $semester->academic_year_id)
            ->value('classroom_id');
        return $this->activeSemesterRooms()->where('classroom_id', $classroomId ?? 0);
    }

    public function canAccess(User $user, TeachingAssignment $room): bool
    {
        if ($this->teacherId($user) === null && $this->studentId($user) === null) {
            return $this->activeSemesterRooms()->whereKey($room->id)->exists();
        }
        return $this->teachingQuery($user)->whereKey($room->id)->exists()
            || $this->learningQuery($user)->whereKey($room->id)->exists();
    }

    public function canManage(User $user, TeachingAssignment $room): bool
    {
        $teacherId = $this->teacherId($user);
        return $teacherId !== null
            && (int) $room->teacher_id === $teacherId
            && (bool) $room->semester()->value('is_active');
    }

    private function activeSemester(): ?Semester
    {
        if (! $this->semesterLoaded) {
            $this->semester = Semester::where('is_active', true)->first();
            $this->semesterLoaded = true;
        }
        return $this->semester;
    }

    private function activeSemesterRooms(): Builder
    {
        $semester = $this->activeSemester();
        return $semester === null
            ? $this->none()
            : TeachingAssignment::query()->where('semester_id', $semester->id);
    }

    private function none(): Builder
    {
        return TeachingAssignment::query()->whereRaw('1 = 0');
    }
}