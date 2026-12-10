<?php

namespace Database\Seeders\Simulation;

use App\Models\LearningMaterial;
use App\Models\LmsTask;
use App\Models\LmsTaskAnswer;
use App\Models\LmsTaskDraft;
use App\Models\LmsTaskOption;
use App\Models\LmsTaskSubmission;
use App\Models\TeachingAssignment;
use App\Services\Lms\TaskGrader;
use Carbon\CarbonInterface;
use Database\Seeders\Concerns\SeedsWithRetry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Skenario per kelas (index siswa 0 = siswa .01):
 * - Semua ruang: 1 materi terbit "Pengantar {mapel}" + 1 tautan.
 * - Matematika & Informatika:
 *     Latihan 1 (DITUTUP 3 hari lalu): siswa .03, .09, .10 tidak mengumpulkan.
 *     Latihan 2 (DIBUKA 7 hari lagi): .05-.07 sudah kumpul, .08-.09 sedang mengerjakan (draf),
 *                                     .01-.04 dan .10 belum mulai.
 * - Mapel kejuruan utama: 1 materi draf + 1 tugas draf.
 */
class LmsSeeder extends Seeder
{
    use SeedsWithRetry;

    public function run(): void
    {
        mt_srand(2026);

        foreach (SimulationData::CLASSES as $class) {
            $this->step("LMS {$class['label']} (materi, tugas, pengumpulan, notifikasi)", fn () => $this->seedClass($class));
        }
    }

    private function seedClass(array $class): void
    {
        $semester = SimulationData::activeSemester();
        $classroom = SimulationData::classroom($class);
        $students = SimulationData::studentsOf($class['code']);

        $rooms = TeachingAssignment::with('subject')
            ->where('semester_id', $semester->id)
            ->where('classroom_id', $classroom->id)
            ->get();

        foreach ($rooms as $room) {
            $key = SimulationData::subjectKeyByName($room->subject->name);

            $this->material($room, $class, $students, 'Pengantar '.$room->subject->name, now()->subDays(20)->setTime(7, 30));

            if (in_array($key, ['mtk', 'info'], true)) {
                $bank = SimulationData::QUESTION_BANKS[$key];
                $this->closedTask($room, $class, $students, array_slice($bank, 0, 5));
                $this->openTask($room, $class, $students, array_slice($bank, 5, 5));
            }

            if (in_array($key, SimulationData::MAIN_PRODUCTIVE, true)) {
                $this->material($room, $class, $students, 'Modul praktik minggu depan (draf)', null);
                $this->draftTask($room, strtolower($class['major']));
            }
        }
    }

    private function material(TeachingAssignment $room, array $class, Collection $students, string $title, ?CarbonInterface $publishedAt): void
    {
        if (LearningMaterial::where('teaching_assignment_id', $room->id)->where('title', $title)->exists()) {
            return;
        }

        $subject = $room->subject->name;
        $body = "Selamat datang di ruang {$subject} kelas {$class['label']}.\n\n"
            ."Pada bagian ini kita membahas:\n"
            ."1. Tujuan pembelajaran semester ganjil\n"
            ."2. Aturan kelas dan cara mengumpulkan tugas di LMS\n"
            ."3. Gambaran materi yang akan dipelajari\n\n"
            .'Silakan buka tautan di bawah dan siapkan pertanyaan untuk pertemuan berikutnya.';

        $material = SimulationData::stamp(new LearningMaterial([
            'teaching_assignment_id' => $room->id,
            'title' => $title,
            'body' => $body,
            'created_by_teacher_id' => $room->teacher_id,
            'published_at' => $publishedAt,
        ]), $publishedAt ?? now()->subDay());

        $material->attachments()->create([
            'type' => 'link',
            'title' => 'Referensi '.$subject,
            'url' => 'https://www.google.com/search?q='.urlencode($subject.' SMK'),
        ]);

        if ($publishedAt !== null) {
            SimulationData::notify(
                $students->pluck('user_id'),
                'materi_baru',
                'Materi baru: '.$title,
                "Materi baru di {$subject} ({$class['label']}).",
                'learning_material',
                $material->id,
                $publishedAt,
                0.7
            );
        }
    }

    private function closedTask(TeachingAssignment $room, array $class, Collection $students, array $bank): void
    {
        $title = 'Latihan 1 '.$room->subject->name;
        if ($this->taskExists($room, $title)) {
            return;
        }

        $published = now()->subDays(10)->setTime(8, 0);
        $due = now()->subDays(3)->setTime(23, 59);
        $task = $this->task($room, $title, 'Kerjakan secara mandiri. Satu kali kesempatan.', $published, $due, $bank);
        $questions = $task->questions()->with('options')->orderBy('id')->get();

        foreach ($students as $idx => $student) {
            if (in_array($idx, [2, 8, 9], true)) {
                continue; // siswa .03, .09, .10: Tidak Mengumpulkan
            }

            $at = $published->copy()->addDays(mt_rand(1, 6))->setTime(mt_rand(13, 21), mt_rand(0, 59));
            $this->submit($task, $questions, $student->id, $at, 55 + ($idx % 5) * 10);
        }

        $this->notifyTask($task, $room, $class, $students, $published, 0.8);
    }

    private function openTask(TeachingAssignment $room, array $class, Collection $students, array $bank): void
    {
        $title = 'Latihan 2 '.$room->subject->name;
        if ($this->taskExists($room, $title)) {
            return;
        }

        $published = now()->subDay()->setTime(9, 0);
        $due = now()->addDays(7)->setTime(23, 59);
        $task = $this->task($room, $title, "Baca materi pengantar dulu.\nJawaban tersimpan otomatis, jadi kamu bisa lanjut nanti sebelum tenggat.", $published, $due, $bank);
        $questions = $task->questions()->with('options')->orderBy('id')->get();
        $version = app(TaskGrader::class)->version($task);

        foreach ($students as $idx => $student) {
            if (in_array($idx, [4, 5, 6], true)) {
                $at = $published->copy()->addHours(mt_rand(1, 12));
                if ($at->greaterThan(now())) {
                    $at = now()->subMinutes(5);
                }
                $this->submit($task, $questions, $student->id, $at, 60 + ($idx % 5) * 10);
            } elseif (in_array($idx, [7, 8], true)) {
                $this->draft($task, $questions, $student->id, $version);
            }
        }

        $this->notifyTask($task, $room, $class, $students, $published, 0.0);
    }

    private function draftTask(TeachingAssignment $room, string $bankKey): void
    {
        $title = 'Kuis '.$room->subject->name.' (draf)';
        if ($this->taskExists($room, $title)) {
            return;
        }

        $this->task($room, $title, 'Tugas ini masih draf, belum terlihat oleh siswa.', null, now()->addDays(14)->setTime(23, 59), SimulationData::QUESTION_BANKS[$bankKey]);
    }

    private function taskExists(TeachingAssignment $room, string $title): bool
    {
        return LmsTask::where('teaching_assignment_id', $room->id)->where('title', $title)->exists();
    }

    private function task(TeachingAssignment $room, string $title, string $description, ?CarbonInterface $publishedAt, CarbonInterface $dueAt, array $bank): LmsTask
    {
        $task = SimulationData::stamp(new LmsTask([
            'teaching_assignment_id' => $room->id,
            'title' => $title,
            'description' => $description,
            'due_at' => $dueAt,
            'created_by_teacher_id' => $room->teacher_id,
            'published_at' => $publishedAt,
        ]), $publishedAt ?? now()->subDay());

        foreach (array_values($bank) as $qi => [$text, $options, $correct]) {
            $question = $task->questions()->create(['question_text' => $text, 'sort_order' => $qi]);

            $rows = [];
            foreach ($options as $oi => $optionText) {
                $rows[] = [
                    'lms_task_question_id' => $question->id,
                    'option_text' => $optionText,
                    'is_correct' => $oi === $correct,
                    'sort_order' => $oi,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            LmsTaskOption::insert($rows);
        }

        return $task;
    }

    private function submit(LmsTask $task, Collection $questions, int $studentId, CarbonInterface $at, int $skill): void
    {
        $rows = [];
        $correct = 0;

        foreach ($questions as $question) {
            $option = SimulationData::pickOption($question->options, $skill);
            $isCorrect = (bool) ($option?->is_correct ?? false);
            $correct += $isCorrect ? 1 : 0;

            $rows[] = [
                'lms_task_question_id' => $question->id,
                'selected_option_id' => $option?->id,
                'is_correct' => $isCorrect,
                'created_at' => $at,
                'updated_at' => $at,
            ];
        }

        $total = $questions->count();

        $submission = SimulationData::stamp(new LmsTaskSubmission([
            'lms_task_id' => $task->id,
            'student_id' => $studentId,
            'submitted_at' => $at,
            'correct_count' => $correct,
            'total_questions' => $total,
            'score' => $total > 0 ? round($correct / $total * 100, 2) : 0,
        ]), $at);

        LmsTaskAnswer::insert(array_map(
            fn ($row) => $row + ['lms_task_submission_id' => $submission->id],
            $rows
        ));
    }

    private function draft(LmsTask $task, Collection $questions, int $studentId, string $version): void
    {
        $answers = [];
        foreach ($questions->take(2) as $question) {
            $answers[$question->id] = $question->options->values()->get(mt_rand(0, 3))->id;
        }

        LmsTaskDraft::updateOrCreate(
            ['lms_task_id' => $task->id, 'student_id' => $studentId],
            [
                'version' => $version,
                'answers' => $answers,
                'flags' => [$questions->get(2)?->id],
                'client_updated_at' => now()->subHours(2)->getTimestampMs(),
            ]
        );
    }

    private function notifyTask(LmsTask $task, TeachingAssignment $room, array $class, Collection $students, CarbonInterface $at, float $readRatio): void
    {
        SimulationData::notify(
            $students->pluck('user_id'),
            'tugas_baru',
            'Tugas baru: '.$task->title,
            $room->subject->name." ({$class['label']}). Tenggat ".$task->due_at->format('d M Y H:i').'.',
            'lms_task',
            $task->id,
            $at,
            $readRatio
        );
    }
}
