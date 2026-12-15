<?php

namespace Database\Seeders\Simulation;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\GradeAssessment;
use App\Models\GradeAssessmentScore;
use App\Models\LearningMaterial;
use App\Models\LmsTask;
use App\Models\LmsTaskDraft;
use App\Models\PeriodSlot;
use App\Models\ReportCard;
use App\Models\Schedules;
use App\Models\Semester;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Academic\GradebookService;
use App\Services\Academic\ReportCardService;
use App\Services\Lms\TaskGrader;
use App\Services\Notification\NotificationService;
use Database\Seeders\Concerns\SeedsWithRetry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

/** Mengisi penugasan, jadwal, presensi, LMS, nilai, dan rapor yang masih kosong. */
class AcademicFillSeeder extends Seeder
{
    use SeedsWithRetry;

    /** Siswa ini sengaja dibiarkan belum mengerjakan tugas aktif (lihat ringkasan seeder). */
    private const UNTOUCHED = 'siswa.10rpl1.01@gmail.com';

    public function run(): void
    {
        $year = FillData::year();
        $semester = FillData::semester();

        if (! $year || ! $semester) {
            $this->command?->warn('Tahun ajaran/semester aktif belum ada, AcademicFillSeeder dilewati.');

            return;
        }

        $classrooms = FillData::classrooms($year);

        $this->step('Penugasan mengajar dan wali kelas yang kosong', fn () => $this->assignments($classrooms, $semester));
        $this->step('Jadwal yang kosong', fn () => $this->schedules($classrooms, $semester));
        $this->step('Presensi yang kosong', fn () => $this->attendance($classrooms, $semester));
        $this->step('Materi dan tugas yang kosong', fn () => $this->lms($classrooms, $semester));
        $this->step('Nilai yang kosong', fn () => $this->grades($classrooms, $semester));
        $this->step('Rapor kelas 10 RPL 3 (UNESA)', fn () => $this->reports($semester));
    }

    private function teachers(): Collection
    {
        Role::findOrCreate('teacher', 'web');

        $names = ['Rina Kartikasari', 'Bagus Prakoso', 'Sari Wulandari', 'Hendra Gunawan', 'Dewi Lestari'];

        return collect($names)->map(function (string $name, int $i) {
            $number = $i + 1;
            $user = User::firstOrCreate(
                ['email' => "guru.unesa{$number}@gmail.com"],
                ['name' => $name, 'password' => SimulationData::passwordHash()]
            );
            $user->assignRole('teacher');

            return Teacher::firstOrCreate(['user_id' => $user->id], [
                'nip' => '19880101201501'.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
                'name' => $name,
                'gender' => $i % 2 === 0 ? 'P' : 'L',
                'birth_place' => 'Surabaya',
                'birth_date' => '1988-0'.$number.'-10',
                'phone' => '0857000000'.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'status' => 'aktif',
            ]);
        });
    }

    private function assignments(Collection $classrooms, Semester $semester): void
    {
        $teachers = $this->teachers();
        $subjects = Subject::where('is_active', true)
            ->where('name', 'not like', '%(Demo Akademik)%')
            ->orderBy('id')->limit(5)->get();

        foreach ($classrooms as $classroom) {
            // Wali kelas UNESA: satu guru hanya untuk satu kelas.
            if ($this->isUnesa($classroom)) {
                $classroom->update(['teacher_id' => $teachers->first()->id]);
            }

            $exists = TeachingAssignment::where('classroom_id', $classroom->id)
                ->where('semester_id', $semester->id)->exists();

            if ($exists) {
                continue;
            }

            foreach ($subjects->values() as $i => $subject) {
                TeachingAssignment::create([
                    'semester_id' => $semester->id,
                    'classroom_id' => $classroom->id,
                    'subject_id' => $subject->id,
                    'teacher_id' => $teachers[$i % $teachers->count()]->id,
                    'weekly_jp_target' => 2,
                ]);
            }
        }
    }

    private function schedules(Collection $classrooms, Semester $semester): void
    {
        $slots = PeriodSlot::orderBy('slot_number')->get();
        $numberOf = $slots->pluck('slot_number', 'id');

        // Blok 2 JP berurutan, tidak boleh menyentuh istirahat.
        $blocks = [];
        for ($i = 0; $i < $slots->count() - 1; $i++) {
            if (! $slots[$i]->is_break && ! $slots[$i + 1]->is_break) {
                $blocks[] = [$slots[$i], $slots[$i + 1]];
                $i++;
            }
        }

        foreach ($this->assignmentsOf($classrooms, $semester) as $index => $assignment) {
            if ($assignment->schedules()->exists()) {
                continue;
            }

            $placed = false;

            for ($d = 0; $d < 6 && ! $placed; $d++) {
                $day = (($index + $d) % 6) + 1;

                $busy = Schedules::where('day_of_week', $day)
                    ->whereHas('teaching_assignment', fn ($q) => $q
                        ->where('semester_id', $semester->id)
                        ->where(fn ($q) => $q
                            ->where('classroom_id', $assignment->classroom_id)
                            ->orWhere('teacher_id', $assignment->teacher_id)))
                    ->get();

                foreach ($blocks as [$start, $end]) {
                    $clash = $busy->contains(fn ($s) => $start->slot_number <= $numberOf[$s->end_slot_id]
                        && $end->slot_number >= $numberOf[$s->start_slot_id]);

                    if ($clash) {
                        continue;
                    }

                    Schedules::create([
                        'teaching_assignment_id' => $assignment->id,
                        'day_of_week' => $day,
                        'start_slot_id' => $start->id,
                        'end_slot_id' => $end->id,
                    ]);
                    $placed = true;

                    break;
                }
            }
        }
    }

    private function attendance(Collection $classrooms, Semester $semester): void
    {
        $start = Carbon::parse($semester->start_date)->startOfDay();
        $last = Carbon::parse($semester->end_date)->startOfDay()->min(now()->subDay()->startOfDay());

        foreach ($this->assignmentsOf($classrooms, $semester) as $assignment) {
            $students = $this->studentIds($assignment->classroom_id, $semester);

            if ($students->isEmpty()) {
                continue;
            }

            foreach ($assignment->schedules()->get() as $schedule) {
                if ($schedule->attendance_sessions()->exists()) {
                    continue;
                }

                $date = $last->copy();
                while ($date->dayOfWeekIso !== (int) $schedule->day_of_week) {
                    $date->subDay();
                }

                for ($week = 0; $week < 6 && $date->gte($start); $week++, $date->subWeek()) {
                    $session = AttendanceSession::create([
                        'schedule_id' => $schedule->id,
                        'session_date' => $date->copy(),
                        'teacher_id' => $assignment->teacher_id,
                    ]);

                    AttendanceRecord::insert($students->map(function ($studentId) use ($session, $assignment) {
                        $roll = FillData::pick("hadir-{$session->id}-{$studentId}");

                        return [
                            'attendance_session_id' => $session->id,
                            'student_id' => $studentId,
                            'status' => $roll < 90 ? 'hadir' : ($roll < 94 ? 'sakit' : ($roll < 97 ? 'izin' : 'alpa')),
                            'updated_by_user_id' => $assignment->teacher->user_id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    })->all());
                }
            }
        }
    }

    private function lms(Collection $classrooms, Semester $semester): void
    {
        $notifications = app(NotificationService::class);
        $untouchedId = User::where('email', self::UNTOUCHED)->first()?->student?->id;

        foreach ($this->assignmentsOf($classrooms, $semester) as $assignment) {
            $subject = $assignment->subject->name;

            if (! LearningMaterial::where('teaching_assignment_id', $assignment->id)->exists()) {
                $material = LearningMaterial::create([
                    'teaching_assignment_id' => $assignment->id,
                    'title' => "Pengantar {$subject}",
                    'body' => "Rangkuman materi awal {$subject}.\nPelajari sebelum mengerjakan tugas.",
                    'created_by_teacher_id' => $assignment->teacher_id,
                    'published_at' => now()->subDays(14),
                ]);
                $material->attachments()->create([
                    'type' => 'link',
                    'title' => 'Referensi belajar',
                    'url' => 'https://id.wikipedia.org/wiki/Pendidikan',
                ]);
                $notifications->materialPublished($material);

                LearningMaterial::create([
                    'teaching_assignment_id' => $assignment->id,
                    'title' => "Materi lanjutan {$subject}",
                    'body' => 'Masih disusun.',
                    'created_by_teacher_id' => $assignment->teacher_id,
                    'published_at' => null,
                ]);
            }

            if (LmsTask::where('teaching_assignment_id', $assignment->id)->exists()) {
                continue;
            }

            $students = $this->studentIds($assignment->classroom_id, $semester);

            foreach ([['Latihan 1', -3, 85], ['Latihan 2', 7, 30]] as [$title, $dueInDays, $rate]) {
                $task = LmsTask::create([
                    'teaching_assignment_id' => $assignment->id,
                    'title' => "{$title} {$subject}",
                    'description' => 'Pilih satu jawaban yang paling tepat.',
                    'due_at' => now()->addDays($dueInDays)->setTime(23, 59),
                    'created_by_teacher_id' => $assignment->teacher_id,
                    'published_at' => now()->subDays(10),
                ]);
                $this->storeQuestions($task, $subject);
                $notifications->taskPublished($task);

                $questions = $task->questions()->with('options')->get();

                foreach ($students as $studentId) {
                    $skip = $dueInDays > 0 && $studentId === $untouchedId;

                    if ($skip || FillData::pick("kumpul-{$task->id}-{$studentId}") >= $rate) {
                        continue;
                    }

                    $answers = [];
                    foreach ($questions as $question) {
                        $correct = FillData::pick("jawab-{$question->id}-{$studentId}") < 78;
                        $answers[$question->id] = $question->options->firstWhere('is_correct', $correct)->id;
                    }

                    $submission = app(TaskGrader::class)->grade($task, $studentId, $answers);

                    if ($dueInDays < 0) {
                        $submission->update(['submitted_at' => $task->due_at->copy()->subHours(5)]);
                    }
                }

                // Contoh siswa yang sedang mengerjakan (jawaban tersimpan sementara).
                if ($dueInDays > 0) {
                    $working = $students
                        ->reject(fn ($id) => $id === $untouchedId || $task->submissions()->where('student_id', $id)->exists())
                        ->take(2);

                    foreach ($working as $studentId) {
                        $first = $questions->first();
                        LmsTaskDraft::create([
                            'lms_task_id' => $task->id,
                            'student_id' => $studentId,
                            'version' => app(TaskGrader::class)->version($task),
                            'answers' => [$first->id => $first->options->first()->id],
                            'flags' => [],
                            'client_updated_at' => now()->getTimestampMs(),
                        ]);
                    }
                }
            }
        }
    }

    private function storeQuestions(LmsTask $task, string $subject): void
    {
        foreach (FillData::questions($subject) as $qi => [$text, $options]) {
            $question = $task->questions()->create(['question_text' => $text, 'sort_order' => $qi]);

            foreach ($options as $oi => $option) {
                $question->options()->create(['option_text' => $option, 'is_correct' => $oi === 0, 'sort_order' => $oi]);
            }
        }
    }

    private function grades(Collection $classrooms, Semester $semester): void
    {
        $gradebook = app(GradebookService::class);

        foreach ($this->assignmentsOf($classrooms, $semester) as $assignment) {
            $students = $this->studentIds($assignment->classroom_id, $semester);

            if ($students->isEmpty()
                || GradeAssessment::where('teaching_assignment_id', $assignment->id)->exists()) {
                continue;
            }

            $gradebook->policy($assignment);
            $userId = $assignment->teacher->user_id;

            foreach (['activity' => 'Keaktifan', 'lesson' => 'Tugas Harian', 'uts' => 'UTS', 'uas' => 'UAS'] as $category => $title) {
                $assessment = GradeAssessment::create([
                    'teaching_assignment_id' => $assignment->id,
                    'title' => "Nilai {$title}",
                    'category' => $category,
                    'weight' => 1,
                    'is_included' => true,
                ]);

                foreach ($students as $studentId) {
                    GradeAssessmentScore::create([
                        'grade_assessment_id' => $assessment->id,
                        'student_id' => $studentId,
                        'score' => 65 + (FillData::pick("nilai-{$assignment->id}-{$category}-{$studentId}") % 33),
                        'reason' => 'Data simulasi',
                        'updated_by_user_id' => $userId,
                    ]);
                }
            }

            // Kelas UNESA diajukan (agar rapor bisa terbit), kelas lain tetap draf untuk demo input.
            if ($this->isUnesa($assignment->classroom)) {
                $gradebook->submit($assignment, $userId);

                StudentGrade::where('teaching_assignment_id', $assignment->id)
                    ->update(['description' => 'Menunjukkan pemahaman yang baik pada '.$assignment->subject->name.'.']);
            }
        }
    }

    private function reports(Semester $semester): void
    {
        $classroom = FillData::classrooms($semester->academic_year)->first(fn ($c) => $this->isUnesa($c));
        $admin = User::where('email', 'admin@gmail.com')->first();

        if (! $classroom || ! $admin) {
            return;
        }

        $assignmentIds = TeachingAssignment::where('classroom_id', $classroom->id)
            ->where('semester_id', $semester->id)->pluck('id');
        $enrollments = ClassEnrollment::with(['student', 'classroom.major', 'classroom.teacher'])
            ->where('classroom_id', $classroom->id)->orderBy('id')->get();

        // Tiga siswa terakhir dibiarkan belum terbit untuk demo tombol "Terbitkan".
        foreach ($enrollments->slice(0, -3) as $enrollment) {
            $submitted = StudentGrade::whereIn('teaching_assignment_id', $assignmentIds)
                ->where('student_id', $enrollment->student_id)->where('status', 'submitted')->count();
            $published = ReportCard::where('class_enrollment_id', $enrollment->id)
                ->where('semester_id', $semester->id)->where('status', 'published')->exists();

            if ($published || $assignmentIds->isEmpty() || $submitted < $assignmentIds->count()) {
                continue;
            }

            app(ReportCardService::class)->publish($enrollment, $semester, $admin->id, 'Pertahankan semangat belajar.');
        }
    }

    private function isUnesa(Classroom $classroom): bool
    {
        return $classroom->grade_level == 10 && $classroom->class_number == 3
            && $classroom->major->abbrevation === 'RPL';
    }

    private function assignmentsOf(Collection $classrooms, Semester $semester): Collection
    {
        return TeachingAssignment::with(['subject', 'teacher', 'classroom.major', 'semester'])
            ->whereIn('classroom_id', $classrooms->pluck('id'))
            ->where('semester_id', $semester->id)
            ->orderBy('classroom_id')->orderBy('id')
            ->get();
    }

    private function studentIds(int $classroomId, Semester $semester): Collection
    {
        return ClassEnrollment::where('classroom_id', $classroomId)
            ->where('academic_year_id', $semester->academic_year_id)
            ->pluck('student_id');
    }
}
