<?php

namespace Database\Seeders;

use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamViolation;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CbtDemoSeeder extends Seeder
{
    public function run(): void
    {
        $semester = Semester::where('is_active', true)->first();
        $admin = User::where('email', 'admin@gmail.com')->first();
        $subjects = Subject::whereIn('name', ['Matematika', 'Informatika'])->get()->keyBy('name');

        if (! $semester || ! $admin || $subjects->count() < 2) {
            $this->command?->error('Data dasar belum ada. Jalankan PermissionSeeder dan LmsCbtDemoSeeder dulu.');

            return;
        }

        $classroom = Classroom::where('academic_year_id', $semester->academic_year_id)
            ->where('grade_level', 10)
            ->where('class_number', 1)
            ->first();

        if (! $classroom) {
            $this->command?->error('Kelas 10 RPL 1 belum ada. Jalankan LmsCbtDemoSeeder dulu.');

            return;
        }

        mt_srand(42);

        DB::transaction(function () use ($semester, $admin, $subjects, $classroom) {
            $running = $this->exam($semester, $admin, $subjects['Matematika'], $classroom, [
                'title' => 'UTS Ganjil Matematika',
                'category' => 'UTS',
                'open_at' => now()->subHour(),
                'close_at' => now()->addHours(3),
                'token' => 'MTK-UTS01',
                'status' => 'diterbitkan',
            ], $this->mathQuestions());

            $upcoming = $this->exam($semester, $admin, $subjects['Matematika'], $classroom, [
                'title' => 'UAS Ganjil Matematika',
                'category' => 'UAS',
                'open_at' => now()->addDays(7)->setTime(8, 0),
                'close_at' => now()->addDays(7)->setTime(10, 0),
                'token' => 'MTK-UAS01',
                'status' => 'diterbitkan',
            ], $this->mathQuestions());

            $this->exam($semester, $admin, $subjects['Informatika'], $classroom, [
                'title' => 'Quiz Draf Informatika',
                'category' => 'LAINNYA',
                'open_at' => now()->addDays(14)->setTime(9, 0),
                'close_at' => now()->addDays(14)->setTime(10, 0),
                'token' => 'INF-DRAF1',
                'status' => 'draf',
            ], $this->informaticsQuestions());

            $finished = $this->exam($semester, $admin, $subjects['Informatika'], $classroom, [
                'title' => 'UTS Ganjil Informatika',
                'category' => 'UTS',
                'open_at' => now()->subDays(3)->setTime(8, 0),
                'close_at' => now()->subDays(3)->setTime(10, 0),
                'token' => 'INF-UTS01',
                'status' => 'diterbitkan',
                'results_announced_at' => now()->subDays(2),
            ], $this->informaticsQuestions());

            $this->seedFinishedAttempts($finished, $classroom, $semester);
        });
    }

    private function exam(Semester $semester, User $admin, Subject $subject, Classroom $classroom, array $attrs, array $bank): Exam
    {
        $exam = Exam::firstOrCreate(
            ['semester_id' => $semester->id, 'subject_id' => $subject->id, 'title' => $attrs['title']],
            $attrs + [
                'token_updated_at' => now(),
                'created_by_user_id' => $admin->id,
            ]
        );

        $exam->classrooms()->syncWithoutDetaching([$classroom->id]);

        if (! $exam->questions()->exists()) {
            foreach ($bank as $qi => [$text, $options, $correct]) {
                $question = $exam->questions()->create(['question_text' => $text, 'sort_order' => $qi]);

                foreach ($options as $oi => $optionText) {
                    $question->options()->create([
                        'option_text' => $optionText,
                        'is_correct' => $oi === $correct,
                        'sort_order' => $oi,
                    ]);
                }
            }
        }

        return $exam;
    }

    private function seedFinishedAttempts(Exam $exam, Classroom $classroom, Semester $semester): void
    {
        if ($exam->attempts()->exists()) {
            return;
        }

        $studentIds = ClassEnrollment::where('classroom_id', $classroom->id)
            ->where('academic_year_id', $semester->academic_year_id)
            ->orderBy('student_id')
            ->pluck('student_id');

        $questions = $exam->questions()->with('options')->get();
        $total = $questions->count();

        foreach ($studentIds->take(6)->values() as $i => $studentId) {
            $attempt = ExamAttempt::create([
                'exam_id' => $exam->id,
                'student_id' => $studentId,
                'shuffle_seed' => mt_rand(1, 4_000_000_000),
                'started_at' => $exam->open_at->copy()->addMinutes(2 + $i),
            ]);

            $rows = [];
            $correctCount = 0;

            foreach ($questions as $question) {
                $roll = mt_rand(1, 100);
                if ($roll > 92) {
                    continue;
                }

                $option = $roll <= 70
                    ? $question->options->firstWhere('is_correct', true)
                    : $question->options->where('is_correct', false)->random();

                $isCorrect = (bool) $option->is_correct;
                $correctCount += $isCorrect ? 1 : 0;

                $rows[] = [
                    'exam_attempt_id' => $attempt->id,
                    'exam_question_id' => $question->id,
                    'selected_option_id' => $option->id,
                    'answered_at' => $attempt->started_at->copy()->addMinutes(mt_rand(5, 60)),
                    'is_correct' => $isCorrect,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            ExamAnswer::insert($rows);

            $autoSubmitted = $i === 5;
            $attempt->update([
                'submitted_at' => $autoSubmitted ? $exam->close_at : $attempt->started_at->copy()->addMinutes(50 + $i),
                'submit_type' => $autoSubmitted ? 'otomatis' : 'manual',
                'correct_count' => $correctCount,
                'total_questions' => $total,
                'score' => $total > 0 ? round($correctCount / $total * 100, 2) : 0,
            ]);

            if ($i === 5) {
                foreach (['halaman_tersembunyi', 'keluar_fullscreen'] as $n => $type) {
                    ExamViolation::create([
                        'exam_attempt_id' => $attempt->id,
                        'type' => $type,
                        'occurred_at' => $attempt->started_at->copy()->addMinutes(10 + $n * 5),
                    ]);
                }
            } elseif ($i === 3) {
                ExamViolation::create([
                    'exam_attempt_id' => $attempt->id,
                    'type' => 'halaman_tersembunyi',
                    'occurred_at' => $attempt->started_at->copy()->addMinutes(15),
                ]);
            }
        }
    }

    /** @return array<int, array{0: string, 1: string[], 2: int}> [teks, pilihan, index kunci] */
    private function mathQuestions(): array
    {
        return [
            ['Hasil dari 12 x 8 adalah ...', ['86', '96', '104', '108'], 1],
            ['Akar kuadrat dari 144 adalah ...', ['10', '11', '12', '14'], 2],
            ['Jika 3x + 5 = 20, maka nilai x adalah ...', ['3', '4', '5', '6'], 2],
            ['Keliling persegi dengan sisi 9 cm adalah ...', ['18 cm', '27 cm', '36 cm', '81 cm'], 2],
            ['Nilai dari 2^5 adalah ...', ['10', '16', '25', '32'], 3],
            ['Hasil dari 3/4 + 1/4 adalah ...', ['1/2', '1', '4/8', '3/8'], 1],
            ['Luas segitiga dengan alas 10 cm dan tinggi 6 cm adalah ...', ['16 cm2', '30 cm2', '60 cm2', '120 cm2'], 1],
            ['Median dari data 2, 4, 6, 8, 10 adalah ...', ['4', '5', '6', '8'], 2],
            ['25% dari 200 adalah ...', ['25', '40', '50', '75'], 2],
            ['Hasil dari -7 + 12 adalah ...', ['-19', '-5', '5', '19'], 2],
        ];
    }

    /** @return array<int, array{0: string, 1: string[], 2: int}> */
    private function informaticsQuestions(): array
    {
        return [
            ['Kepanjangan dari CPU adalah ...', ['Central Processing Unit', 'Computer Personal Unit', 'Central Program Utility', 'Control Processing Unit'], 0],
            ['Bilangan biner 1010 sama dengan desimal ...', ['8', '9', '10', '12'], 2],
            ['Perangkat yang berfungsi sebagai alat input adalah ...', ['Monitor', 'Printer', 'Keyboard', 'Speaker'], 2],
            ['Bahasa yang digunakan untuk menyusun struktur halaman web adalah ...', ['CSS', 'HTML', 'SQL', 'PHP'], 1],
            ['Protokol yang digunakan untuk mengakses web secara aman adalah ...', ['HTTP', 'FTP', 'HTTPS', 'SMTP'], 2],
            ['Perintah SQL untuk mengambil data dari tabel adalah ...', ['INSERT', 'SELECT', 'UPDATE', 'DELETE'], 1],
            ['Urutan langkah penyelesaian masalah secara logis disebut ...', ['Algoritma', 'Database', 'Jaringan', 'Kompilasi'], 0],
            ['Memori yang isinya hilang saat komputer dimatikan adalah ...', ['ROM', 'Hard disk', 'RAM', 'SSD'], 2],
            ['Alamat unik perangkat dalam jaringan disebut ...', ['MAC', 'IP Address', 'URL', 'Domain'], 1],
            ['Ekstensi file untuk dokumen PDF adalah ...', ['.doc', '.pdf', '.txt', '.xls'], 1],
        ];
    }
}
