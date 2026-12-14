<?php

namespace App\Services\Academic;

use App\Models\Classroom;
use App\Models\TeachingAssignment;
use App\Models\User;

class AcademicAccess
{
    /** Admin dan superadmin punya akses penuh pada modul akademik. */
    public function isAdmin(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'superadmin']);
    }

    public function assignment(User $user, TeachingAssignment $assignment): void
    {
        abort_unless($this->isAdmin($user) || ($user->teacher && $assignment->teacher_id === $user->teacher->id), 403);
    }

    public function classroom(User $user, Classroom $classroom): void
    {
        abort_unless($this->isAdmin($user) || ($user->teacher && $classroom->teacher_id === $user->teacher->id), 403);
    }
}
