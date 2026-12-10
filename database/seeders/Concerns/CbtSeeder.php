<?php

namespace Database\Seeders\Simulation;

use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamQuestionOption;
use App\Models\ExamViolation;
use App\Models\User;
use Carbon\CarbonInterface;
use Database\Seeders\Concerns\SeedsWithRetry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Skenario ujian (index siswa 0 = siswa .01):
 * - finished : .10 tidak ikut (nilai 0 di rapor), .09 dikumpulkan otomatis + 3 pelanggaran,
 *              .06 1 pelanggaran, .07 2 pelanggaran, sisanya kumpul manual.
 * - pending  : seperti finished, tapi .08 belum dikumpulkan walau ujian sudah tutup
 *              (uji penyelesaian otomatis saat admin buka hasil / umumkan).
 * - running  : hanya kelas pertama: .02 sedang mengerjakan, .03 dikeluarkan (5 pelanggaran),
 *              .04 sudah kumpul. Siswa lain (termasuk .01) belum mulai.
 */
class CbtSeeder extends Seeder
{
    use SeedsWithRetry;

    public function run(): void
    {
        mt_srand(4242);

        foreach ($this->definitions() as $def) {
            $this->step("Ujian: {$def['title']}", fn () => $this->seedExam($def));
        }
    }

    private function definitions(): array
    {
        $grade10 = ['10rpl1', '10rpl2', '10tkj1'];
        $grade11 = ['11rpl1', '11tkj1'];
        $at = fn (int $days, int $hour, int $minute = 0) => now()->addDays($days)->setTime($hour, $minute);

        return [
            ['title' => 'UTS Ganjil Matematika Kelas 10', 'subject' => 'mtk', 'category' => 'UTS', 'classes' => $grade10,
                'open' => $at(-14, 8), 'close' => $at(-14, 10), 'status' => 'diterbitkan', 'announced' => $at(-12, 9),
                'token' => 'MTK10UTS', 'bank' => 'mtk', 'scenario' => 'finished'],

            ['title' => 'UTS Ganjil Informatika Kelas 10', 'subject' => 'info', 'category' => 'UTS', 'classes' => $grade10,
                'open' => $at(-2, 8), 'close' => $at(-2, 10), 'status' => 'diterbitkan', 'announced' => null,
                'token' => 'INF10UTS', 'bank' => 'info', 'scenario' => 'pending'],

            ['title' => 'UAS Ganjil Matematika Kelas 10', 'subject' => 'mtk', 'category' => 'UAS', 'classes' => $grade10,
                'open' => now()->subMinutes(30)->startOfMinute(), 'close' => $at(2, 16), 'status' => 'diterbitkan', 'announced' => null,
                'token' => 'MTK10UAS', 'bank' => 'mtk', 'scenario' => 'running'],

            ['title' => 'UTS Ganjil Matematika Kelas 11', 'subject' => 'mtk', 'category' => 'UTS', 'classes' => $grade11,
                'open' => $at(-20, 8), 'close' => $at(-20, 10), 'status' => 'diterbitkan', 'announced' => $at(-18, 9),
                'token' => 'MTK11UTS', 'bank' => 'mtk', 'scenario' => 'finished'],

            ['title' => 'UAS Ganjil Matematika Kelas 11', 'subject' => 'mtk', 'category' => 'UAS', 'classes' => $grade11,
                'open' => $at(-6, 8), 'close' => $at(-6, 10), 'status' => 'diterbitkan', 'announced' => $at(-5, 9),
                'token' => 'MTK11UAS', 'bank' => 'mtk', 'scenario' => 'finished'],

            ['title' => 'UTS Ganjil Bahasa Inggris Kelas 11', 'subject' => 'bing', 'category' => 'UTS', 'classes' => $grade11,
                'open' => $at(3, 8), 'close' => $at(3, 10), 'status' => 'diterbitkan', 'announced' => null,
                'token' => 'BING11', 'bank' => 'bing', 'scenario' => 'none'],

            ['title' => 'UAS Ganjil Informatika Kelas 10', 'subject' => 'info', 'category' => 'UAS', 'classes' => $grade10,
                'open' => $at(10, 8), 'close' => $at(10, 10), 'status' => 'draf', 'announced' => null,
                'token' => 'INF10UAS', 'bank' => 'info', 'scenario' => 'none'],

            ['title' => 'Kuis Sejarah (draf tanpa soal)', 'subject' => 'sejarah', 'category' => 'LAINNYA', 'classes' => [...$grade10, ...$grade11],
                'open' => $at(14, 9), 'close' => $at(14, 10), 'status' => 'draf', 'announced' => null,
                'token' => 'SEJ001', 'bank' => null, 'scenario' => 'none'],
        ];
    }

    private function seedExam(array $def): void
    {
        $semester = SimulationData::activeSemester();

        if (Exam::where('semester_id', $semester->id)->where('title', $def['title'])->exists()) {
            return;
        }

        $createdAt = $def['open']->copy()->subDays(3);
        if ($createdAt->greaterThan(now())) {
            $createdAt = now()->subHour();
        }

        $subject = SimulationData::subject($def['subject']);

        $exam = SimulationData::stamp(new Exam([
            'semester_id' => $semester->id,
            'subject_id' => $subject->id,
            'title' => $def['title'],
            'category' => $def['category'],
            'open_at' => $def['open'],
            'close_at' => $def['close'],
            'token' => $def['token'],
            'token_updated_at' => $createdAt,
            'status' => $def['status'],
            'results_announced_at' => $def['announced'],
            'created_by_user_id' => User::where('email', 'admin@gmail.com')->firstOrFail()->id,
        ]), $createdAt);

        $exam->classrooms()->sync(
            collect($def['classes'])->map(fn ($code) => SimulationData::classroom(SimulationData::classByCode($code))->id)->all()
        );

        if ($def['bank'] !== null) {
            foreach (SimulationData::QUESTION_BANKS[$def['bank']] as $qi => [$text, $options, $correct]) {
                $question = $exam->questions()->create(['question_text' => $text, 'sort_order' => $qi]);

                $rows = [];
                foreach ($options as $oi => $optionText) {
                    $rows[] = [
                        'exam_question_id' => $question->id,
                        'option_text' => $optionText,
                        'is_correct' => $oi === $correct,
                        'sort_order' => $oi,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ];
                }
                ExamQuestionOption::insert($rows);
            }
        }

        $questions = $exam->questions()->with('options')->orderBy('sort_order')->get();

        match ($def['scenario']) {
            'finished' => $this->finished($exam, $questions, $def['classes'], false),
            'pending' => $this->finished($exam, $questions, $def['classes'], true),
            'running' => $this->running($exam, $questions, $def['classes'][0]),
            default => null,
        };

        if ($def['announced'] !== null) {
            $userIds = collect($def['classes'])
                ->flatMap(fn ($code) => SimulationData::studentsOf($code)->where('status', 'aktif')->pluck('user_id'));

            SimulationData::notify(
                $userIds,
                'hasil_ujian',
                'Hasil ujian diumumkan: '.$exam->title,
                'Nilai '.$subject->name.' ('.$exam->category.') sudah bisa kamu lihat.',
                'exam',
                $exam->id,
                $def['announced'],
                0.6
            );
        }
    }

    private function finished(Exam $exam, Collection $questions, array $codes, bool $leavePending): void
    {
        foreach ($codes as $code) {
            foreach (SimulationData::studentsOf($code) as $idx => $student) {
                if ($idx === 9) {
                    continue; // tidak ikut ujian
                }

                $skill = 50 + ($idx % 5) * 10;
                $started = $exam->open_at->copy()->addMinutes(mt_rand(1, 10));

                if ($leavePending && $idx === 7) {
                    $this->attempt($exam, $questions, $student->id, $started, $skill, answerCount: 6);

                    continue;
                }

                if ($idx === 8) {
                    $this->attempt($exam, $questions, $student->id, $started, $skill,
                        submitType: 'otomatis', submittedAt: $exam->close_at->copy(), violations: 3);

                    continue;
                }

                $submitted = $started->copy()->addMinutes(mt_rand(40, 100));
                if ($submitted->greaterThanOrEqualTo($exam->close_at)) {
                    $submitted = $exam->close_at->copy()->subMinutes(2);
                }

                $this->attempt($exam, $questions, $student->id, $started, $skill,
                    submitType: 'manual', submittedAt: $submitted,
                    violations: match ($idx) { 5 => 1, 6 => 2, default => 0 });
            }
        }
    }

    private function running(Exam $exam, Collection $questions, string $code): void
    {
        $students = SimulationData::studentsOf($code);

        // siswa .02: sedang mengerjakan, 4 jawaban sudah tersimpan
        $this->attempt($exam, $questions, $students[1]->id, now()->subMinutes(20), 70, answerCount: 4);

        // siswa .03: dikeluarkan dari sesi (5 pelanggaran), harus input token lagi
        $this->attempt($exam, $questions, $students[2]->id, now()->subMinutes(25), 60, answerCount: 3, violations: 5, locked: true);

        // siswa .04: sudah mengumpulkan
        $this->attempt($exam, $questions, $students[3]->id, now()->subMinutes(28), 80,
            submitType: 'manual', submittedAt: now()->subMinutes(5));
    }

    private function attempt(
        Exam $exam,
        Collection $questions,
        int $studentId,
        CarbonInterface $startedAt,
        int $skill,
        ?string $submitType = null,
        ?CarbonInterface $submittedAt = null,
        ?int $answerCount = null,
        int $violations = 0,
        bool $locked = false,
    ): void {
        $attempt = SimulationData::stamp(new ExamAttempt([
            'exam_id' => $exam->id,
            'student_id' => $studentId,
            'shuffle_seed' => mt_rand(1, 2147483647),
            'started_at' => $startedAt,
            'is_locked' => $locked,
        ]), $startedAt);

        $graded = $submittedAt !== null;
        $limitAt = $submittedAt ?? now();
        $rows = [];
        $correct = 0;

        foreach ($questions->take($answerCount ?? $questions->count())->values() as $i => $question) {
            $option = SimulationData::pickOption($question->options, $skill);
            if ($option === null) {
                continue; // tidak dijawab = tidak ada baris = salah
            }

            $answeredAt = $startedAt->copy()->addMinutes(2 + $i * 3);
            if ($answeredAt->greaterThan($limitAt)) {
                $answeredAt = $limitAt->copy();
            }

            $isCorrect = (bool) $option->is_correct;
            $correct += $isCorrect ? 1 : 0;

            $rows[] = [
                'exam_attempt_id' => $attempt->id,
                'exam_question_id' => $question->id,
                'selected_option_id' => $option->id,
                'answered_at' => $answeredAt,
                'is_correct' => $graded ? $isCorrect : null,
                'created_at' => $answeredAt,
                'updated_at' => $answeredAt,
            ];
        }

        if ($rows !== []) {
            ExamAnswer::insert($rows);
        }

        $types = ['halaman_tersembunyi', 'keluar_fullscreen'];
        $violationRows = [];
        for ($v = 0; $v < $violations; $v++) {
            $occurredAt = $startedAt->copy()->addMinutes(4 + $v * 3);
            if ($occurredAt->greaterThan($limitAt)) {
                $occurredAt = $limitAt->copy();
            }

            $violationRows[] = [
                'exam_attempt_id' => $attempt->id,
                'type' => $types[$v % 2],
                'occurred_at' => $occurredAt,
                'created_at' => $occurredAt,
                'updated_at' => $occurredAt,
            ];
        }

        if ($violationRows !== []) {
            ExamViolation::insert($violationRows);
        }

        if ($graded) {
            $total = $questions->count();

            $attempt->forceFill([
                'submitted_at' => $submittedAt,
                'submit_type' => $submitType,
                'correct_count' => $correct,
                'total_questions' => $total,
                'score' => $total > 0 ? round($correct / $total * 100, 2) : 0,
            ])->save();
        }
    }
}
