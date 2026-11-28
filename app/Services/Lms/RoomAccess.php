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
    public function query(User $user): Builder
    {
        $semester = Semester::where('is_active', true)->first();

        $query = TeachingAssignment::query()
            ->with(['subject', 'classroom.major', 'teacher']);

        if (! $semester) {
            return $query->whereRaw('1 = 0');
        }

        $query->where('semester_id', $semester->id);

        if ($user->hasRole('admin')) {
            return $query;
        }

        if ($user->hasRole('teacher')) {
            $teacherId = Teacher::where('user_id', $user->id)->value('id');
            return $query->where('teacher_id', $teacherId ?? 0);
        }

        if ($user->hasRole('student')) {
            $studentId = Student::where('user_id', $user->id)->value('id');
            $classroomId = ClassEnrollment::where('student_id', $studentId ?? 0)
                ->where('academic_year_id', $semester->academic_year_id)
                ->value('classroom_id');
            return $query->where('classroom_id', $classroomId ?? 0);
        }

        return $query->whereRaw('1 = 0');
    }

    public function canManage(User $user, TeachingAssignment $room): bool
    {
        if (! $user->hasRole('teacher')) {
            return false;
        }

        $teacherId = Teacher::where('user_id', $user->id)->value('id');
        return $teacherId !== null
            && (int) $room->teacher_id === (int) $teacherId
            && (bool) $room->semester()->value('is_active');
    }

    public function canAccess(User $user, TeachingAssignment $room): bool
    {
        return $this->query($user)->whereKey($room->id)->exists();
    }
}