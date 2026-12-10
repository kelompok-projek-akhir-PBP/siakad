<?php

namespace App\Services\Academic;

use App\Models\AcademicAuditLog;
use App\Models\ClassEnrollment;
use App\Models\PromotionDecision;
use App\Models\ReportCard;
use App\Models\Semester;
use App\Models\StudentGrade;
use App\Models\TeachingAssignment;
use App\Services\Notification\NotificationService;
use App\Support\ClassroomName;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportCardService
{
    public function __construct(private NotificationService $notifications) {}

    /** @return array<string, int|float|string> */
    public function attendance(ClassEnrollment $enrollment, Semester $semester): array
    {
        $counts = DB::table('attendance_records as r')->join('attendance_sessions as s', 's.id', '=', 'r.attendance_session_id')
            ->join('schedules as sc', 'sc.id', '=', 's.schedule_id')->join('teaching_assignments as t', 't.id', '=', 'sc.teaching_assignment_id')
            ->where('r.student_id', $enrollment->student_id)->where('t.classroom_id', $enrollment->classroom_id)->where('t.semester_id', $semester->id)
            ->selectRaw('r.status, count(*) as total')->groupBy('r.status')->pluck('total', 'status')->all();
        $total = array_sum($counts);
        $expected = DB::table('attendance_sessions as s')->join('schedules as sc', 'sc.id', '=', 's.schedule_id')
            ->join('teaching_assignments as t', 't.id', '=', 'sc.teaching_assignment_id')
            ->where('t.classroom_id', $enrollment->classroom_id)->where('t.semester_id', $semester->id)->count();

        return array_merge(['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0], $counts, [
            'total' => $total, 'expected' => $expected, 'missing' => max(0, $expected - $total),
            'unit' => 'pertemuan', 'alpa_percentage' => $total > 0 ? round(($counts['alpa'] ?? 0) / $total * 100, 2) : 0,
        ]);
    }

    public function publish(ClassEnrollment $enrollment, Semester $semester, int $userId, ?string $note): ReportCard
    {
        $report = DB::transaction(function () use ($enrollment, $semester, $userId, $note): ReportCard {
            ClassEnrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            if ($enrollment->academic_year_id !== $semester->academic_year_id) {
                throw ValidationException::withMessages(['report' => 'Semester tidak sesuai tahun ajaran kelas.']);
            }
            $report = ReportCard::firstOrCreate(['class_enrollment_id' => $enrollment->id, 'semester_id' => $semester->id]);
            if ($report->status === 'published') {
                throw ValidationException::withMessages(['report' => 'Rapor sudah diterbitkan.']);
            }
            $assignments = TeachingAssignment::where('classroom_id', $enrollment->classroom_id)->where('semester_id', $semester->id)->orderBy('id')->lockForUpdate()->get();
            if ($assignments->isEmpty()) {
                throw ValidationException::withMessages(['report' => 'Penugasan mengajar belum tersedia.']);
            }
            foreach ($assignments as $assignment) {
                $grade = StudentGrade::where('teaching_assignment_id', $assignment->id)->where('student_id', $enrollment->student_id)->first();
                if (! $grade || $grade->status !== 'submitted' || $grade->final_score === null) {
                    throw ValidationException::withMessages(['report' => 'Semua nilai mata pelajaran harus diajukan guru sebelum rapor terbit.']);
                }
                $report->items()->updateOrCreate(['teaching_assignment_id' => $assignment->id], [
                    'subject_name' => $assignment->subject->name, 'final_score' => $grade->final_score,
                    'kkm' => $grade->calculation['kkm'], 'calculation' => $grade->calculation, 'description' => $grade->description,
                ]);
            }
            $report->update(['status' => 'published', 'homeroom_note' => $note, 'published_by_user_id' => $userId, 'published_at' => now(),
                'identity_snapshot' => ['name' => $enrollment->student->name, 'nis' => $enrollment->student->nis,
                    'classroom' => ClassroomName::of($enrollment->classroom),
                    'academic_year' => $semester->academic_year->name, 'semester' => $semester->type,
                    'homeroom_teacher' => $enrollment->classroom->teacher?->name],
                'attendance_snapshot' => $this->attendance($enrollment, $semester)]);
            AcademicAuditLog::create(['user_id' => $userId, 'action' => 'report.published', 'subject_type' => 'report_card', 'subject_id' => $report->id,
                'after' => $report->load('items')->toArray()]);

            return $report;
        });

        $this->notifications->reportCardPublished($report);

        return $report;
    }

    public function reopen(ReportCard $report, int $userId, string $reason): void
    {
        DB::transaction(function () use ($report, $userId, $reason): void {
            $report = ReportCard::whereKey($report->id)->lockForUpdate()->firstOrFail();
            $applied = PromotionDecision::where('class_enrollment_id', $report->class_enrollment_id)->whereIn('status', ['final', 'applied'])->exists();
            if ($applied) {
                throw ValidationException::withMessages(['report' => 'Keputusan kenaikan sudah final. Koreksi keputusan terlebih dahulu.']);
            }
            if ($report->status !== 'published') {
                throw ValidationException::withMessages(['report' => 'Rapor belum diterbitkan.']);
            }
            AcademicAuditLog::create(['user_id' => $userId, 'action' => 'report.reopened', 'subject_type' => 'report_card', 'subject_id' => $report->id,
                'reason' => $reason, 'before' => $report->load('items')->toArray()]);
            $report->update(['status' => 'draft', 'revision' => $report->revision + 1]);
        });
    }
}
