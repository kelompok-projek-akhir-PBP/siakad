<?php

namespace Database\Seeders\Simulation;

use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamViolation;
use App\Models\Semester;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Cbt\ExamFinalizer;
use App\Services\Notification\NotificationService;
use App\Support\ClassroomName;
use Database\Seeders\Concerns\SeedsWithRetry;
use Illuminate\Database\Seeder;

/** Membuat ujian untuk kelas yang belum punya ujian sama sekali di semester aktif. */
class CbtFillSeeder extends Seeder
{
    use SeedsWithRetry;

    public function run(): void
    {
        $this->step('Ujian CBT untuk kelas yang kosong', function () {
            $year = FillData::year();
            $semester = FillData::semester();
            $admin = User::where('email', 'admin@gmail.com')->first();

            if (! $year || ! $semester || ! $admin) {
                return;
            }

            foreach (FillData::classrooms($year) as $classroom) {
                $hasExam = Exam::where('semester_id', $semester->id)
                    ->whereHas('classrooms', fn ($q) => $q->whereKey($classroom->id))
                    ->exists();

                if (! $hasExam) {
                    $this->examsFor($classroom, $semester, $admin);
                }
            }
        });
    }

    private function examsFor(Classroom $classroom, Semester $semester, User $admin): void
    {
        $subjects = TeachingAssignment::with('subject')
            ->where('classroom_id', $classroom->id)
            ->where('semester_id', $semester->id)
            ->orderBy('id')->limit(2)->get()->pluck('subject');

        foreach ($subjects->values() as $i => $subject) {
            // UTS: sudah selesai dan sudah diumumkan.
            $uts = $this->exam($classroom, $semester, $subject, $admin, 'UTS',
                now()->subDays(60 - $i)->setTime(8, 0), now()->subDays(60 - $i)->setTime(10, 0));
            $this->attempts($uts, $classroom, $semester);
            $uts->update(['results_announced_at' => now()->subDays(50)]);
            app(NotificationService::class)->examResultsAnnounced($uts);

            // UAS: yang pertama sedang dibuka, yang kedua terjadwal.
            [$open, $close] = $i === 0
                ? [now()->subHour(), now()->addDays(3)]
                : [now()->addDays(2)->setTime(8, 0), now()->addDays(2)->setTime(10, 0)];
            $this->exam($classroom, $semester, $subject, $admin, 'UAS', $open, $close);
        }
    }

    private function exam(Classroom $classroom, Semester $semester, $subject, User $admin, string $category, $open, $close): Exam
    {
        $exam = Exam::create([
            'semester_id' => $semester->id,
            'subject_id' => $subject->id,
            'title' => "{$category} {$subject->name} - ".ClassroomName::of($classroom),
            'category' => $category,
            'open_at' => $open,
            'close_at' => $close,
            'token' => 'UJIAN1',
            'token_updated_at' => now(),
            'status' => 'diterbitkan',
            'created_by_user_id' => $admin->id,
        ]);
        $exam->classrooms()->sync([$classroom->id]);

        foreach (FillData::questions($subject->name) as $qi => [$text, $options]) {
            $question = $exam->questions()->create(['question_text' => $text, 'sort_order' => $qi]);

            foreach ($options as $oi => $option) {
                $question->options()->create(['option_text' => $option, 'is_correct' => $oi === 0, 'sort_order' => $oi]);
            }
        }

        return $exam;
    }

    private function attempts(Exam $exam, Classroom $classroom, Semester $semester): void
    {
        $questions = $exam->questions()->with('options')->get();
        $students = ClassEnrollment::where('classroom_id', $classroom->id)
            ->where('academic_year_id', $semester->academic_year_id)
            ->whereHas('student', fn ($q) => $q->where('status', 'aktif'))
            ->pluck('student_id');

        foreach ($students as $n => $studentId) {
            // Sekitar 8% siswa tidak mengikuti ujian.
            if (FillData::pick("ikut-{$exam->id}-{$studentId}") < 8) {
                continue;
            }

            $startedAt = $exam->open_at->copy()->addMinutes($n % 15);
            $attempt = ExamAttempt::create([
                'exam_id' => $exam->id,
                'student_id' => $studentId,
                'shuffle_seed' => crc32("seed-{$exam->id}-{$studentId}"),
                'started_at' => $startedAt,
            ]);

            ExamAnswer::insert($questions->map(function ($question) use ($attempt, $studentId, $startedAt) {
                $correct = FillData::pick("cbt-{$question->id}-{$studentId}") < 75;

                return [
                    'exam_attempt_id' => $attempt->id,
                    'exam_question_id' => $question->id,
                    'selected_option_id' => $question->options->firstWhere('is_correct', $correct)->id,
                    'answered_at' => $startedAt->copy()->addMinutes(20),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->all());

            app(ExamFinalizer::class)->finalize($attempt, 'manual');
            ExamAttempt::whereKey($attempt->id)->update(['submitted_at' => $startedAt->copy()->addMinutes(45)]);

            if ($n < 3) {
                for ($v = 0; $v <= $n; $v++) {
                    ExamViolation::create([
                        'exam_attempt_id' => $attempt->id,
                        'type' => $v % 2 === 0 ? 'halaman_tersembunyi' : 'keluar_fullscreen',
                        'occurred_at' => $startedAt->copy()->addMinutes(5 + $v),
                    ]);
                }
            }
        }
    }
}
