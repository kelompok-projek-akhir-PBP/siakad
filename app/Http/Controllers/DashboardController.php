<?php

namespace App\Http\Controllers;

use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\PeriodSlot;
use App\Models\ReportCard;
use App\Models\Schedules;
use App\Models\Semester;
use App\Models\SppBill;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Services\Dashboard\AdminDashboard;
use App\Services\Dashboard\StudentDashboard;
use App\Services\Dashboard\TeacherDashboard;
use App\Services\Dashboard\SuperadminDashboard;
use App\Support\ClassroomName;
use App\Support\IdentityCardPdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private SuperadminDashboard $superadmin,
        private AdminDashboard $admin,
        private TeacherDashboard $teacher,
        private StudentDashboard $student,
    ) {}

    public function index(Request $request): View
    {
        $request->validate(['day' => 'nullable|integer|between:1,7']);
        $user = $request->user();
        $semester = Semester::with('academic_year')->where('is_active', true)->first();
        $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $day = (int) ($request->input('day') ?? now()->isoWeekday());
        $enrollment = $user->student ? ClassEnrollment::with(['classroom.major', 'classroom.teacher', 'academic_year'])
            ->where('student_id', $user->student->id)->where('academic_year_id', $semester?->academic_year_id ?? 0)->first() : null;
        $common = compact('user', 'semester', 'days', 'day', 'enrollment');

        if ($user->hasRole('student')) {
            $student = $user->student?->load('major');
            $bills = SppBill::where('student_id', $student?->id ?? 0);
            $outstanding = $student ? (clone $bills)->where('status', 'unpaid')->sum('amount') : 0;
            $unpaidBills = $student ? (clone $bills)->where('status', 'unpaid')->orderBy('due_date')->limit(5)->get() : collect();
            $paidBills = $student ? (clone $bills)->where('status', 'paid')->orderByDesc('paid_at')->limit(5)->get() : collect();
            $schedules = $this->schedules($semester?->id, $day)
                ->whereHas('teaching_assignment', fn ($query) => $query->where('classroom_id', $enrollment?->classroom_id ?? 0))->get();

            return view('pages.dashboard', $common + compact('student', 'outstanding', 'unpaidBills', 'paidBills', 'schedules') + [
                'role' => 'student',
                'data' => $this->student->build($user),
            ]);
        }

        if ($user->hasRole('teacher')) {
            $teacher = $user->teacher;
            $assignments = TeachingAssignment::with(['subject', 'classroom.major'])
                ->where('semester_id', $semester?->id ?? 0)->where('teacher_id', $teacher?->id ?? 0)->get();
            $homerooms = Classroom::with('major')->withCount('class_enrollments')->where('academic_year_id', $semester?->academic_year_id ?? 0)
                ->where('teacher_id', $teacher?->id ?? 0)->get();
            $schedules = $this->schedules($semester?->id, $day)
                ->whereHas('teaching_assignment', fn ($query) => $query->where('teacher_id', $teacher?->id ?? 0))->get();

            return view('pages.dashboard', $common + compact('teacher', 'assignments', 'homerooms', 'schedules') + [
                'role' => 'teacher',
                'data' => $this->teacher->build($user),
            ]);
        }

        $counts = [
            'Siswa Aktif' => Student::where('status', 'aktif')->count(),
            'Guru Aktif' => Teacher::where('status', 'aktif')->count(),
            'Kelas' => Classroom::where('academic_year_id', $semester?->academic_year_id ?? 0)->count(),
            'Penugasan Mengajar' => TeachingAssignment::where('semester_id', $semester?->id ?? 0)->count(),
        ];
        $classrooms = Classroom::with(['major', 'teacher'])->withCount('class_enrollments')
            ->where('academic_year_id', $semester?->academic_year_id ?? 0)->orderBy('grade_level')->orderBy('class_number')->limit(8)->get();
        $publishedReports = ReportCard::where('semester_id', $semester?->id ?? 0)->where('status', 'published')->count();
        $canViewFinance = $user->hasAnyRole(['superadmin', 'admin']) || $user->can('finance.spp.view') || $user->can('finance.spp.manage');
        $finance = $canViewFinance ? [
            'Tagihan Belum Lunas' => SppBill::where('status', 'unpaid')->sum('amount'),
            'Tunggakan' => SppBill::where('status', 'unpaid')->whereDate('due_date', '<', today())->sum('amount'),
            'Pembayaran Bulan Ini' => SppBill::where('status', 'paid')->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
        ] : [];

        $data = match (true) {
            $user->hasRole('superadmin') => $this->superadmin->build(),
            $user->hasRole('admin') => $this->admin->build() + ['system' => $this->admin->system()],
            default => [],
        };

        return view('pages.dashboard', $common + compact('counts', 'classrooms', 'publishedReports', 'finance') + [
            'role' => $user->getRoleNames()->first(),
            'data' => $data,
        ]);
    }

    public function identity(Request $request, IdentityCardPdf $pdf): Response
    {
        $user = $request->user();
        $isStudent = $user->hasRole('student');
        abort_unless($isStudent || $user->hasRole('teacher'), 403);
        $person = $isStudent ? $user->student : $user->teacher;
        abort_unless($person, 404);
        $semester = Semester::where('is_active', true)->first();
        $enrollment = $isStudent ? ClassEnrollment::with('classroom.major')->where('student_id', $person->id)
            ->where('academic_year_id', $semester?->academic_year_id ?? 0)->first() : null;
        $details = [
            $isStudent ? 'NIS' : 'NIP' => $isStudent ? $person->nis : $person->nip,
            'Nama' => $person->name,
            'Jenis Kelamin' => $person->gender === 'L' ? 'Laki-laki' : 'Perempuan',
            'Tempat, Tanggal Lahir' => $person->birth_place.', '.Carbon::parse($person->birth_date)->format('d/m/Y'),
            'Status' => ucfirst(str_replace('_', ' ', $person->status)),
        ];
        if ($isStudent) {
            $details['Jurusan'] = $person->major?->name ?? '—';
            $details['Kelas'] = $enrollment ? ClassroomName::of($enrollment->classroom) : 'Belum ditempatkan';
        }

        $avatarPath = $user->avatar && is_file(public_path($user->avatar)) ? public_path($user->avatar) : null;

        return response($pdf->render($isStudent ? 'KARTU IDENTITAS SISWA' : 'KARTU IDENTITAS GURU', $details, $avatarPath), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="kartu-identitas-'.($isStudent ? 'siswa' : 'guru').'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function schedules(?int $semesterId, int $day): Builder
    {
        return Schedules::with(['teaching_assignment.subject', 'teaching_assignment.teacher', 'teaching_assignment.classroom.major', 'start_slot', 'end_slot'])
            ->where('day_of_week', $day)
            ->whereHas('teaching_assignment', fn ($query) => $query->where('semester_id', $semesterId ?? 0))
            ->orderBy(PeriodSlot::select('start_time')->whereColumn('period_slots.id', 'schedules.start_slot_id'));
    }
}
