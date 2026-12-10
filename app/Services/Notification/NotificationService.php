<?php

namespace App\Services\Notification;

use App\Models\AppNotification;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\LearningMaterial;
use App\Models\LmsTask;
use App\Models\ReportCard;
use App\Models\SppBill;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Support\ClassroomName;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class NotificationService
{
    public function materialPublished(LearningMaterial $material): int
    {
        return $this->safely(function () use ($material) {
            if ($this->alreadySent('materi_baru', 'learning_material', $material->id)) {
                return 0;
            }

            $room = $this->room($material->teaching_assignment()->first());

            return $this->notifyUsers(
                $this->studentUserIds($room),
                'materi_baru',
                'Materi baru: '.$material->title,
                'Materi baru di '.$room->subject->name.' ('.ClassroomName::of($room->classroom).').',
                'learning_material',
                $material->id,
            );
        });
    }

    public function taskPublished(LmsTask $task): int
    {
        return $this->safely(function () use ($task) {
            if ($this->alreadySent('tugas_baru', 'lms_task', $task->id)) {
                return 0;
            }

            $room = $this->room($task->teaching_assignment()->first());

            return $this->notifyUsers(
                $this->studentUserIds($room),
                'tugas_baru',
                'Tugas baru: '.$task->title,
                $room->subject->name.' ('.ClassroomName::of($room->classroom).'). Tenggat '.$task->due_at->locale('id')->isoFormat('D MMM YYYY, HH.mm').'.',
                'lms_task',
                $task->id,
            );
        });
    }

    public function examResultsAnnounced(Exam $exam): int
    {
        return $this->safely(function () use ($exam) {
            if ($this->alreadySent('hasil_ujian', 'exam', $exam->id)) {
                return 0;
            }

            $exam->loadMissing(['semester', 'subject']);
            $classroomIds = DB::table('exam_classes')->where('exam_id', $exam->id)->pluck('classroom_id');

            $userIds = Student::query()
                ->where('status', 'aktif')
                ->whereIn('id', ClassEnrollment::query()
                    ->whereIn('classroom_id', $classroomIds)
                    ->where('academic_year_id', $exam->semester->academic_year_id)
                    ->select('student_id'))
                ->pluck('user_id');

            return $this->notifyUsers(
                $userIds,
                'hasil_ujian',
                'Hasil ujian diumumkan: '.$exam->title,
                'Nilai '.$exam->subject->name.' ('.$exam->category.') sudah bisa kamu lihat.',
                'exam',
                $exam->id,
            );
        });
    }

    /** @param iterable<SppBill> $bills */
    public function sppBillsIssued(iterable $bills): int
    {
        return $this->safely(function () use ($bills): int {
            $sent = 0;
            foreach ($bills as $bill) {
                $bill->loadMissing('student');
                $period = $bill->period->locale('id')->translatedFormat('F Y');
                $title = 'Tagihan SPP '.$period;
                $message = 'Tagihan SPP '.$period.' sebesar Rp'.number_format($bill->amount, 0, ',', '.')
                    .' jatuh tempo '.$bill->due_date->locale('id')->translatedFormat('d F Y').'.';
                if ($this->alreadySentTo($bill->student->user_id, 'tagihan_spp', 'spp_bill', $bill->id, $message)) {
                    continue;
                }
                $sent += $this->notifyUsers([$bill->student->user_id], 'tagihan_spp', $title, $message, 'spp_bill', $bill->id);
            }

            return $sent;
        });
    }

    /** @param iterable<int> $studentIds */
    public function classroomAssigned(Classroom $classroom, iterable $studentIds): int
    {
        return $this->safely(function () use ($classroom, $studentIds): int {
            $classroom->loadMissing(['major', 'academic_year']);
            $students = Student::whereIn('id', collect($studentIds)->map(fn ($id) => (int) $id)->unique())->get(['id', 'user_id']);
            $sent = 0;
            foreach ($students as $student) {
                if ($this->alreadySentTo($student->user_id, 'kelas_baru', 'classroom', $classroom->id)) {
                    continue;
                }
                $sent += $this->notifyUsers(
                    [$student->user_id],
                    'kelas_baru',
                    'Penempatan kelas',
                    'Kamu ditempatkan di kelas '.ClassroomName::of($classroom).' tahun ajaran '.$classroom->academic_year->name.'.',
                    'classroom',
                    $classroom->id,
                );
            }

            return $sent;
        });
    }

    public function reportCardPublished(ReportCard $report): int
    {
        return $this->safely(function () use ($report): int {
            $report->loadMissing(['enrollment.student', 'enrollment.classroom.major', 'semester.academic_year']);
            $semester = ucfirst($report->semester->type);

            return $this->notifyUsers(
                [$report->enrollment->student->user_id],
                'rapor_terbit',
                'Rapor '.$semester.' diterbitkan',
                'Rapor '.$semester.' '.$report->semester->academic_year->name.' untuk kelas '
                    .ClassroomName::of($report->enrollment->classroom).' sudah final dan dapat dilihat.',
                'report_card',
                $report->id,
            );
        });
    }

    public function notifyUsers(iterable $userIds, string $type, string $title, string $message, string $refType, int $refId): int
    {
        $ids = collect($userIds)->map(fn ($id) => (int) $id)->unique()->values();
        if ($ids->isEmpty()) {
            return 0;
        }

        $now = now();
        $title = Str::limit($title, 150, '...');
        $message = Str::limit($message, 255, '...');

        $rows = $ids->map(fn ($userId) => [
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'ref_type' => $refType,
            'ref_id' => $refId,
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        foreach (array_chunk($rows, 200) as $chunk) {
            AppNotification::insert($chunk);
        }

        return count($rows);
    }

    private function alreadySent(string $type, string $refType, int $refId): bool
    {
        return AppNotification::where('type', $type)
            ->where('ref_type', $refType)
            ->where('ref_id', $refId)
            ->exists();
    }

    private function alreadySentTo(int $userId, string $type, string $refType, int $refId, ?string $message = null): bool
    {
        return AppNotification::where('user_id', $userId)
            ->where('type', $type)
            ->where('ref_type', $refType)
            ->where('ref_id', $refId)
            ->when($message !== null, fn ($query) => $query->where('message', Str::limit($message, 255, '...')))
            ->exists();
    }

    private function room(TeachingAssignment $room): TeachingAssignment
    {
        return $room->load(['subject', 'classroom.major', 'semester']);
    }

    private function studentUserIds(TeachingAssignment $room)
    {
        return Student::query()
            ->where('status', 'aktif')
            ->whereIn('id', ClassEnrollment::query()
                ->where('classroom_id', $room->classroom_id)
                ->where('academic_year_id', $room->semester->academic_year_id)
                ->select('student_id'))
            ->pluck('user_id');
    }

    private function safely(callable $callback): int
    {
        try {
            return (int) $callback();
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }
}
