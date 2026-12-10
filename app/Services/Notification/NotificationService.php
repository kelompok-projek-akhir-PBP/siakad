<?php

namespace App\Services\Notification;

use App\Models\AppNotification;
use App\Models\ClassEnrollment;
use App\Models\Exam;
use App\Models\LearningMaterial;
use App\Models\LmsTask;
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