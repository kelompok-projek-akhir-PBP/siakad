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

    public function query(User $user): Builder
    {
        $semester = Semester::where('is_active', true)->first();
        $query = TeachingAssignment::query()
            ->with(['subject', 'classroom.major', 'teacher']);

        if (! $semester) {
            return $query->whereRaw('1 = 0');
        }

        $query->where('semester_id', $semester->id);

        if ($teacherId = $this->teacherId($user)) {
            return $query->where('teacher_id', $teacherId);
        }

        if ($studentId = $this->studentId($user)) {
            $classroomId = ClassEnrollment::where('student_id', $studentId)
                ->where('academic_year_id', $semester->academic_year_id)
                ->value('classroom_id');

            return $query->where('classroom_id', $classroomId ?? 0);
        }
        return $query;
    }

    public function canAccess(User $user, TeachingAssignment $room): bool
    {
        return $this->query($user)->whereKey($room->id)->exists();
    }

    public function canManage(User $user, TeachingAssignment $room): bool
    {
        $teacherId = $this->teacherId($user);
        return $teacherId !== null
            && (int) $room->teacher_id === $teacherId
            && (bool) $room->semester()->value('is_active');
    }
}