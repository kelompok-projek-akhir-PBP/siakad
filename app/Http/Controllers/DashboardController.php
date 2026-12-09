<?php

namespace App\Http\Controllers;

use App\Services\Dashboard\AdminDashboard;
use App\Services\Dashboard\StudentDashboard;
use App\Services\Dashboard\TeacherDashboard;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private AdminDashboard $admin,
        private TeacherDashboard $teacher,
        private StudentDashboard $student,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        [$role, $data] = match (true) {
            $user->hasRole('superadmin') => ['superadmin', $this->admin->build() + ['system' => $this->admin->system()]],
            $user->hasRole('admin') => ['admin', $this->admin->build()],
            $user->hasRole('teacher') => ['teacher', $this->teacher->build($user)],
            $user->hasRole('student') => ['student', $this->student->build($user)],
            default => ['other', []],
        };

        return view('pages.dashboard', compact('role', 'data'));
    }
}