<?php

namespace App\Services\Dashboard;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminDashboard
{
    public function build(): array
    {
        $year = AcademicYear::where('is_active', true)->first();
        $semester = Semester::with('academic_year')->where('is_active', true)->first();

        return [
            'year' => $year,
            'semester' => $semester,
            'counts' => [
                'students' => Student::where('status', 'aktif')->count(),
                'teachers' => Teacher::where('status', 'aktif')->count(),
                'subjects' => Subject::where('is_active', true)->count(),
                'classrooms' => $year ? Classroom::where('academic_year_id', $year->id)->count() : 0,
            ],
            'checks' => ($year && $semester) ? $this->checks($year, $semester) : [],
            'exams' => $semester
                ? $this->exams($semester)
                : ['running' => collect(), 'upcoming' => collect(), 'awaiting' => collect(), 'drafts' => 0],
        ];
    }

    public function system(): array
    {
        return [
            'users' => User::count(),
            'roles' => Role::count(),
            'permissions' => Permission::count(),
            'byRole' => DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('model_has_roles.model_type', (new User)->getMorphClass())
                ->selectRaw('roles.name as role_name, count(*) as total')
                ->groupBy('roles.name')
                ->pluck('total', 'role_name'),
            'noRole' => User::whereDoesntHave('roles')->count(),
            'teacherNoProfile' => User::whereHas('roles', fn ($q) => $q->where('name', 'teacher'))
                ->whereDoesntHave('teacher')->count(),
            'studentNoProfile' => User::whereHas('roles', fn ($q) => $q->where('name', 'student'))
                ->whereDoesntHave('student')->count(),
            'latest' => User::with(['roles', 'student', 'teacher'])->latest()->limit(5)->get(),
        ];
    }

    private function checks(AcademicYear $year, Semester $semester): array
    {
        $unplaced = Student::where('status', 'aktif')
            ->whereDoesntHave('class_enrollments', fn ($q) => $q->where('academic_year_id', $year->id))
            ->count();

        $noHomeroom = Classroom::where('academic_year_id', $year->id)
            ->whereNull('teacher_id')
            ->count();

        $noAssignment = Classroom::where('academic_year_id', $year->id)
            ->whereDoesntHave('teaching_assignments', fn ($q) => $q->where('semester_id', $semester->id))
            ->count();

        $noSchedule = TeachingAssignment::where('semester_id', $semester->id)
            ->whereDoesntHave('schedules')
            ->count();

        return [
            [
                'label' => 'Siswa aktif belum masuk kelas',
                'hint' => 'Tempatkan lewat menu Kelas',
                'count' => $unplaced,
                'href' => route('classrooms.index'),
            ],
            [
                'label' => 'Kelas belum punya wali kelas',
                'hint' => 'Pilih wali lewat Edit Kelas',
                'count' => $noHomeroom,
                'href' => route('classrooms.index'),
            ],
            [
                'label' => 'Kelas belum punya penugasan mengajar',
                'hint' => 'Atur mapel dan guru pengampu',
                'count' => $noAssignment,
                'href' => route('teaching-assignments.index', ['status' => 'unassigned']),
            ],
            [
                'label' => 'Penugasan belum masuk jadwal',
                'hint' => 'Susun lewat menu Jadwal Pelajaran',
                'count' => $noSchedule,
                'href' => route('schedules.index'),
            ],
        ];
    }

    private function exams(Semester $semester): array
    {
        $exams = Exam::query()
            ->where('semester_id', $semester->id)
            ->with('subject:id,name')
            ->withCount('attempts')
            ->get();

        $published = $exams->where('status', 'diterbitkan');

        return [
            'running' => $published->filter(fn ($e) => $e->isOpen())->sortBy('close_at')->values(),
            'upcoming' => $published->filter(fn ($e) => now()->lessThan($e->open_at))->sortBy('open_at')->take(5)->values(),
            'awaiting' => $published->filter(fn ($e) => $e->hasClosed() && ! $e->resultsAnnounced())->sortByDesc('close_at')->take(5)->values(),
            'drafts' => $exams->where('status', 'draf')->count(),
        ];
    }
}
