<?php

namespace App\Services\Academic;

use App\Models\AcademicAuditLog;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\PromotionDecision;
use App\Models\ReportCard;
use App\Models\Semester;
use App\Models\Student;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Notification\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PromotionService
{
    public function __construct(private NotificationService $notifications) {}

    /** @return array<string, mixed> */
    public function evaluate(ClassEnrollment $enrollment, Semester $semester): array
    {
        $semesters = Semester::where('academic_year_id', $semester->academic_year_id)->get();
        $reports = ReportCard::with('items')->where('class_enrollment_id', $enrollment->id)->whereIn('semester_id', $semesters->pluck('id'))->where('status', 'published')->get();
        $complete = $semesters->pluck('type')->unique()->count() === 2 && $reports->count() === 2;
        $failed = $reports->flatMap->items->filter(fn ($item) => $item->final_score < $item->kkm)->pluck('teaching_assignment_id')->count();
        $total = $reports->sum(fn ($r) => $r->attendance_snapshot['total'] ?? 0);
        $alpa = $reports->sum(fn ($r) => $r->attendance_snapshot['alpa'] ?? 0);
        $missing = $reports->sum(fn ($r) => $r->attendance_snapshot['missing'] ?? 0);
        $percentage = $total > 0 ? round($alpa / $total * 100, 2) : 0;
        $maxFailed = (int) (SystemSetting::where('setting_key', 'promotion.max_failed')->value('setting_value') ?? 3);
        $maxAlpa = (float) (SystemSetting::where('setting_key', 'promotion.max_alpa')->value('setting_value') ?? 10);
        $recommendation = ! $complete || $total === 0 || $missing > 0 ? 'perlu_evaluasi'
            : ($failed > $maxFailed || $percentage > $maxAlpa ? 'tidak_direkomendasikan' : 'direkomendasikan');

        return ['complete' => $complete, 'failed_subject_semesters' => $failed, 'attendance_total' => $total, 'attendance_missing' => $missing,
            'alpa_percentage' => $percentage, 'max_failed' => $maxFailed, 'max_alpa' => $maxAlpa, 'recommendation' => $recommendation];
    }

    public function decide(ClassEnrollment $enrollment, Semester $semester, User $user, string $decision, string $reason, ?Classroom $target): PromotionDecision
    {
        return DB::transaction(function () use ($enrollment, $semester, $user, $decision, $reason, $target): PromotionDecision {
            ClassEnrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            if ($semester->type !== 'genap' || $semester->academic_year_id !== $enrollment->academic_year_id) {
                throw ValidationException::withMessages(['decision' => 'Kenaikan hanya diproses pada semester genap tahun ajaran kelas.']);
            }
            $existing = PromotionDecision::where('class_enrollment_id', $enrollment->id)->where('semester_id', $semester->id)->first();
            if ($existing?->status === 'applied') {
                throw ValidationException::withMessages(['decision' => 'Keputusan sudah diterapkan dan tidak dapat ditimpa.']);
            }
            $evaluation = $this->evaluate($enrollment, $semester);
            if (! $evaluation['complete']) {
                throw ValidationException::withMessages(['decision' => 'Rapor ganjil dan genap harus sudah diterbitkan.']);
            }
            $graduationLevel = (int) (SystemSetting::where('setting_key', 'promotion.graduation_level')->value('setting_value') ?? 12);
            $level = $enrollment->classroom->grade_level;
            if (($decision === 'lulus' && $level != $graduationLevel) || ($decision === 'naik_kelas' && $level >= $graduationLevel)) {
                throw ValidationException::withMessages(['decision' => 'Keputusan tidak sesuai tingkat akhir pendidikan.']);
            }
            if ($decision !== 'lulus') {
                $expected = $decision === 'naik_kelas' ? $level + 1 : $level;
                if (! $target || $target->grade_level != $expected || $target->major_id !== $enrollment->classroom->major_id
                    || $target->academic_year->start_date <= $semester->academic_year->end_date) {
                    throw ValidationException::withMessages(['target_classroom_id' => 'Pilih kelas tujuan pada tahun berikutnya, jurusan sama, dan tingkat sesuai keputusan.']);
                }
            }
            $before = $existing?->toArray();
            $record = PromotionDecision::updateOrCreate(['class_enrollment_id' => $enrollment->id, 'semester_id' => $semester->id], [
                'status' => 'final', 'system_recommendation' => $evaluation['recommendation'], 'alpa_percentage' => $evaluation['alpa_percentage'],
                'evaluation' => $evaluation, 'final_decision' => $decision, 'reason' => $reason, 'decided_by_user_id' => $user->id,
                'decided_by_teacher_id' => $user->teacher?->id, 'decided_at' => now(), 'target_classroom_id' => $decision === 'lulus' ? null : $target->id,
                'corrected_by_user_id' => $existing ? $user->id : null, 'corrected_at' => $existing ? now() : null,
            ]);
            AcademicAuditLog::create(['user_id' => $user->id, 'action' => 'promotion.decided', 'subject_type' => 'promotion_decision',
                'subject_id' => $record->id, 'reason' => $reason, 'before' => $before, 'after' => $record->toArray()]);

            return $record;
        });
    }

    public function apply(PromotionDecision $decision, int $userId): void
    {
        $newEnrollment = DB::transaction(function () use ($decision, $userId): ?ClassEnrollment {
            $decision = PromotionDecision::whereKey($decision->id)->lockForUpdate()->firstOrFail();
            if ($decision->status === 'applied') {
                return null;
            }
            if ($decision->status !== 'final') {
                throw ValidationException::withMessages(['decision' => 'Keputusan harus final.']);
            }
            $enrollment = ClassEnrollment::findOrFail($decision->class_enrollment_id);
            $student = Student::whereKey($enrollment->student_id)->lockForUpdate()->firstOrFail();
            $createdEnrollment = null;
            if ($decision->final_decision === 'lulus') {
                $student->update(['status' => 'lulus']);
            } else {
                $target = Classroom::findOrFail($decision->target_classroom_id);
                $semester = Semester::findOrFail($decision->semester_id);
                $expected = $decision->final_decision === 'naik_kelas' ? $enrollment->classroom->grade_level + 1 : $enrollment->classroom->grade_level;
                if ($target->grade_level != $expected || $target->major_id !== $enrollment->classroom->major_id
                    || $target->academic_year->start_date <= $semester->academic_year->end_date) {
                    throw ValidationException::withMessages(['decision' => 'Kelas tujuan sudah berubah dan tidak sesuai keputusan. Koreksi keputusan sebelum diterapkan.']);
                }
                $existing = ClassEnrollment::where('student_id', $student->id)->where('academic_year_id', $target->academic_year_id)->first();
                if ($existing && $existing->classroom_id !== $target->id) {
                    throw ValidationException::withMessages(['decision' => 'Siswa sudah berada pada kelas lain di tahun tujuan.']);
                }
                $next = $existing ?? ClassEnrollment::create(['student_id' => $student->id, 'classroom_id' => $target->id, 'academic_year_id' => $target->academic_year_id]);
                $createdEnrollment = $existing ? null : $next;
                $decision->target_enrollment_id = $next->id;
            }
            $decision->status = 'applied';
            $decision->applied_at = now();
            $decision->save();
            AcademicAuditLog::create(['user_id' => $userId, 'action' => 'promotion.applied', 'subject_type' => 'promotion_decision', 'subject_id' => $decision->id, 'after' => $decision->toArray()]);

            return $createdEnrollment;
        });

        if ($newEnrollment) {
            $this->notifications->classroomAssigned($newEnrollment->classroom, [$newEnrollment->student_id]);
        }
    }

    public function retract(PromotionDecision $decision, int $userId, string $reason): void
    {
        DB::transaction(function () use ($decision, $userId, $reason): void {
            $decision = PromotionDecision::whereKey($decision->id)->lockForUpdate()->firstOrFail();
            if ($decision->status !== 'final') {
                throw ValidationException::withMessages(['decision' => 'Hanya keputusan final yang belum diterapkan dapat dibuka kembali.']);
            }
            AcademicAuditLog::create(['user_id' => $userId, 'action' => 'promotion.retracted', 'subject_type' => 'promotion_decision',
                'subject_id' => $decision->id, 'reason' => $reason, 'before' => $decision->toArray()]);
            $decision->update(['status' => 'draft', 'final_decision' => null, 'decided_at' => null,
                'corrected_by_user_id' => $userId, 'corrected_at' => now()]);
        });
    }
}
