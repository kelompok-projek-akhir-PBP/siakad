<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\GradeAssessment;
use App\Models\GradeAssessmentScore;
use App\Models\Major;
use App\Models\PeriodSlot;
use App\Models\ReportCard;
use App\Models\Schedules;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Academic\GradebookService;
use App\Services\Academic\PromotionService;
use App\Services\Academic\ReportCardService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class AcademicDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            if (Major::where('abbrevation', 'AKD')->exists()) {
                $this->command?->info('Data demo akademik sudah tersedia; perubahan pengujian tetap dipertahankan.');

                return;
            }

            foreach (['admin', 'teacher', 'student'] as $role) {
                Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
            }
            $admin = $this->user('admin.akademik@example.com', 'Admin Demo Akademik', 'admin');
            $teacherUser = $this->user('guru.akademik@example.com', 'Guru Demo Akademik', 'teacher');
            $teacher = Teacher::create(['user_id' => $teacherUser->id, 'nip' => '990000000000001',
                'name' => $teacherUser->name, 'gender' => 'P', 'birth_place' => 'Bandung',
                'birth_date' => '1985-01-01', 'phone' => '089990000001', 'status' => 'aktif']);
            $major = Major::create(['name' => 'Demo Akademik', 'abbrevation' => 'AKD', 'is_active' => true]);
            $year = AcademicYear::firstOrCreate(['name' => '2026/2027'], [
                'start_date' => '2026-07-01', 'end_date' => '2027-06-30', 'is_active' => false]);
            $nextYear = AcademicYear::firstOrCreate(['name' => '2027/2028'], [
                'start_date' => '2027-07-01', 'end_date' => '2028-06-30', 'is_active' => false]);
            $semesters = [];
            foreach (['ganjil', 'genap'] as $type) {
                $semesters[$type] = Semester::firstOrCreate(['academic_year_id' => $year->id, 'type' => $type], [
                    'start_date' => $type === 'ganjil' ? '2026-07-13' : '2027-01-04',
                    'end_date' => $type === 'ganjil' ? '2026-12-19' : '2027-06-26', 'is_active' => false]);
            }
            $subjects = [];
            foreach (['Matematika', 'Bahasa Indonesia', 'Informatika'] as $name) {
                $subjects[] = Subject::firstOrCreate(['name' => $name.' (Demo Akademik)'], [
                    'kkm' => 70, 'weight_activity' => 20, 'weight_lesson' => 40, 'weight_exam' => 40, 'is_active' => true]);
            }
            $slot = PeriodSlot::where('is_break', false)->orderBy('slot_number')->first();
            $slot ??= PeriodSlot::create(['slot_number' => (PeriodSlot::max('slot_number') ?? 0) + 1,
                'start_time' => '07:00', 'end_time' => '07:45', 'is_break' => false, 'label' => 'Jam Demo Akademik']);

            foreach ([10, 11, 12] as $level) {
                $classroom = Classroom::create(['academic_year_id' => $year->id, 'major_id' => $major->id,
                    'grade_level' => $level, 'class_number' => 1, 'teacher_id' => $teacher->id]);
                $targets = [];
                foreach (array_unique([$level, min(12, $level + 1)]) as $targetLevel) {
                    $targets[$targetLevel] = Classroom::firstOrCreate(['academic_year_id' => $nextYear->id,
                        'major_id' => $major->id, 'grade_level' => $targetLevel, 'class_number' => 1], ['teacher_id' => $teacher->id]);
                }
                $students = [];
                $scenarios = $level === 10
                    ? ['Nilai Lengkap', 'Belum Lengkap', 'Nilai Nol', 'Remedial']
                    : ['Prestasi Baik', 'Di Bawah KKM', 'Alpa Tinggi', 'Siap Terbit', 'Keputusan Final', 'Sudah Diterapkan'];
                foreach ($scenarios as $index => $scenario) {
                    $number = $index + 1;
                    $user = $this->user("siswa.akademik.{$level}.{$number}@example.com", "Demo {$level} {$scenario}", 'student');
                    $student = Student::create(['user_id' => $user->id, 'nis' => "9900{$level}0{$number}",
                        'name' => $user->name, 'gender' => $number % 2 === 0 ? 'P' : 'L', 'birth_place' => 'Bandung',
                        'birth_date' => '2010-01-01', 'phone' => "089990{$level}00{$number}", 'major_id' => $major->id, 'status' => 'aktif']);
                    $students[$index] = ClassEnrollment::create(['student_id' => $student->id,
                        'classroom_id' => $classroom->id, 'academic_year_id' => $year->id]);
                }
                foreach ($semesters as $type => $semester) {
                    foreach ($subjects as $subjectIndex => $subject) {
                        $assignment = TeachingAssignment::create(['classroom_id' => $classroom->id, 'semester_id' => $semester->id,
                            'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'weekly_jp_target' => 1]);
                        app(GradebookService::class)->policy($assignment);
                        foreach (['activity' => 'Keaktifan', 'lesson' => 'Tugas Harian', 'uts' => 'UTS', 'uas' => 'UAS'] as $category => $title) {
                            $assessment = GradeAssessment::create(['teaching_assignment_id' => $assignment->id,
                                'title' => $title.' Demo', 'category' => $category, 'weight' => 1, 'is_included' => true]);
                            foreach ($students as $index => $enrollment) {
                                if ($level === 10 && $index === 1 && $category === 'uas') {
                                    continue;
                                }
                                $score = $level === 10 && $index === 2 ? 0
                                    : ($index === 1 || ($level === 10 && $index === 3) ? 45 + $subjectIndex : 82 + $index + $subjectIndex);
                                GradeAssessmentScore::create(['grade_assessment_id' => $assessment->id,
                                    'student_id' => $enrollment->student_id, 'score' => $score,
                                    'is_exempt' => false, 'reason' => 'Data dummy akademik', 'updated_by_user_id' => $admin->id]);
                            }
                        }
                        $schedule = Schedules::create(['teaching_assignment_id' => $assignment->id,
                            'day_of_week' => ($level - 10) * 3 + $subjectIndex > 4 ? 5 : ($level - 10) * 3 + $subjectIndex + 1,
                            'start_slot_id' => $slot->id, 'end_slot_id' => $slot->id]);
                        foreach (range(0, 9) as $meeting) {
                            $session = AttendanceSession::create(['schedule_id' => $schedule->id,
                                'session_date' => Carbon::parse($semester->start_date)->addDays(7 * $meeting + $subjectIndex)->format('Y-m-d'),
                                'teacher_id' => $teacher->id]);
                            foreach ($students as $index => $enrollment) {
                                AttendanceRecord::create(['attendance_session_id' => $session->id, 'student_id' => $enrollment->student_id,
                                    'status' => $level > 10 && $index === 2 && $meeting < 4 ? 'alpa' : ($meeting === 9 ? 'izin' : 'hadir'),
                                    'updated_by_user_id' => $admin->id, 'note' => 'Data dummy akademik']);
                            }
                        }
                        if ($level > 10) {
                            app(GradebookService::class)->submit($assignment, $admin->id);
                        }
                    }
                    if ($level > 10) {
                        foreach ($students as $index => $enrollment) {
                            if ($type === 'genap' && $index === 3) {
                                ReportCard::create(['class_enrollment_id' => $enrollment->id, 'semester_id' => $semester->id, 'status' => 'draft']);

                                continue;
                            }
                            app(ReportCardService::class)->publish($enrollment, $semester, $admin->id,
                                $index === 1 ? 'Perlu meningkatkan penguasaan materi.' : 'Pertahankan semangat belajar dan kedisiplinan.');
                        }
                    }
                }
                if ($level > 10) {
                    foreach ([4, 5] as $index) {
                        $decision = app(PromotionService::class)->decide($students[$index], $semesters['genap'], $admin,
                            $level === 12 ? 'lulus' : 'naik_kelas', 'Keputusan rapat demo akademik.', $level === 12 ? null : $targets[12]);
                        if ($index === 5) {
                            app(PromotionService::class)->apply($decision, $admin->id);
                        }
                    }
                }
            }
            $this->command?->info('Demo akademik dibuat: 16 siswa, 3 kelas asal, 18 penugasan, 22 rapor terbit, dan 4 keputusan.');
            $this->command?->info('Login admin.akademik@example.com / guru.akademik@example.com dengan password: password');
        });
    }

    private function user(string $email, string $name, string $role): User
    {
        $user = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => 'password']);
        $user->assignRole($role);

        return $user;
    }
}
