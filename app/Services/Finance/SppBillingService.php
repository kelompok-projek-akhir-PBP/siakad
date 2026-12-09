<?php

namespace App\Services\Finance;

use App\Models\AcademicYear;
use App\Models\ClassEnrollment;
use App\Models\FinanceAuditLog;
use App\Models\SppBill;
use App\Models\SppBillingBatch;
use App\Models\SppRate;
use App\Models\Student;
use App\Models\StudentSppRate;
use App\Support\ClassroomName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SppBillingService
{
    /** @param array<string, mixed> $filters */
    public function students(array $filters): Builder
    {
        return Student::query()->where('status', 'aktif')
            ->whereHas('class_enrollments', fn ($q) => $q->where('academic_year_id', $filters['academic_year_id'])
                ->when($filters['classroom_id'] ?? null, fn ($q, $id) => $q->where('classroom_id', $id)))
            ->when($filters['major_id'] ?? null, fn ($q, $id) => $q->where('major_id', $id))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('nis', 'like', '%'.$search.'%')));
    }

    public function rateFor(int $studentId, string $month): ?StudentSppRate
    {
        return StudentSppRate::where('student_id', $studentId)->whereDate('effective_month', '<=', $month)->orderByDesc('effective_month')->first();
    }

    /** @param array<string, mixed> $data */
    public function assign(array $data, int $userId): int
    {
        return DB::transaction(function () use ($data, $userId): int {
            $students = $this->selected($data)->orderBy('id')->get();
            $rate = ! empty($data['spp_rate_id']) ? SppRate::where('is_active', true)->findOrFail($data['spp_rate_id']) : null;
            foreach ($students as $student) {
                Student::whereKey($student->id)->lockForUpdate()->firstOrFail();
                $key = ['student_id' => $student->id, 'effective_month' => $data['period'].'-01'];
                $assignment = StudentSppRate::where('student_id', $student->id)->whereDate('effective_month', $data['period'].'-01')->first();
                $before = $assignment?->toArray();
                $assignment ??= new StudentSppRate($key);
                $assignment->fill(['spp_rate_id' => $rate?->id,
                    'rate_name' => $rate?->name ?? 'Tarif Khusus', 'amount' => $rate?->amount ?? $data['amount'], 'created_by' => $userId])->save();
                $this->audit($userId, 'rate.assigned', $assignment, $before, $data['reason'] ?? null);
            }

            return $students->count();
        });
    }

    /** @param array<string, mixed> $data */
    public function selected(array $data): Builder
    {
        $query = $this->students($data);
        if (($data['selection'] ?? 'selected') === 'selected') {
            $query->whereIn('id', $data['student_ids'] ?? []);
        }

        return $query;
    }

    /** @param array<string, mixed> $data
     * @return Collection<int, array{student: Student, rate: ?StudentSppRate, existing: ?SppBill}>
     */
    public function preview(array $data): Collection
    {
        return $this->selected($data)->orderBy('name')->get()->map(fn (Student $student): array => [
            'student' => $student, 'rate' => $this->rateFor($student->id, $data['period'].'-01'),
            'existing' => SppBill::where('student_id', $student->id)->whereDate('period', $data['period'].'-01')->first(),
        ]);
    }

    /** @param array<string, mixed> $data */
    public function draft(array $data, int $userId): SppBillingBatch
    {
        return DB::transaction(function () use ($data, $userId): SppBillingBatch {
            AcademicYear::whereKey($data['academic_year_id'])->lockForUpdate()->firstOrFail();
            if ($existing = SppBillingBatch::where('request_key', $data['request_key'])->first()) {
                return $existing;
            }
            $batch = SppBillingBatch::create(['request_key' => $data['request_key'], 'period' => $data['period'].'-01',
                'due_date' => $data['due_date'], 'academic_year_id' => $data['academic_year_id'], 'created_by' => $userId]);
            $skipped = 0;
            $skippedStudents = [];
            foreach ($this->selected($data)->orderBy('id')->get() as $student) {
                Student::whereKey($student->id)->lockForUpdate()->firstOrFail();
                $rate = $this->rateFor($student->id, $data['period'].'-01');
                $existing = SppBill::where('student_id', $student->id)->whereDate('period', $data['period'].'-01')->lockForUpdate()->first();
                if (! $rate || ($existing && $existing->status !== 'cancelled')) {
                    $skipped++;
                    $skippedStudents[] = ['name' => $student->name, 'nis' => $student->nis, 'reason' => ! $rate ? 'Tarif belum ditetapkan' : 'Tagihan periode ini sudah ada'];
                    $this->audit($userId, 'bill.skipped', $student, null, ! $rate ? 'Tarif belum ditetapkan.' : 'Tagihan periode ini sudah ada.');

                    continue;
                }
                $enrollment = ClassEnrollment::with('classroom.major')->where('student_id', $student->id)->where('academic_year_id', $data['academic_year_id'])
                    ->when($data['classroom_id'] ?? null, fn ($q, $id) => $q->where('classroom_id', $id))->firstOrFail();
                $attributes = ['spp_billing_batch_id' => $batch->id, 'student_id' => $student->id, 'classroom_id' => $enrollment->classroom_id,
                    'academic_year_id' => $data['academic_year_id'], 'period' => $data['period'].'-01', 'due_date' => $data['due_date'],
                    'rate_name' => $rate->rate_name, 'amount' => $rate->amount, 'status' => 'draft', 'issued_at' => null, 'cancellation_reason' => null,
                    'identity_snapshot' => ['name' => $student->name, 'nis' => $student->nis, 'classroom' => ClassroomName::of($enrollment->classroom)]];
                if ($existing) {
                    $before = $existing->toArray();
                    $attributes['revision'] = $existing->revision + 1;
                    $existing->update($attributes);
                    $this->audit($userId, 'bill.replaced', $existing, $before, 'Mengganti tagihan yang dibatalkan.');
                } else {
                    SppBill::create($attributes);
                }
            }
            $batch->update(['skipped_count' => $skipped, 'skipped_students' => $skippedStudents]);
            $this->audit($userId, 'batch.drafted', $batch);

            return $batch;
        });
    }

    public function publish(SppBillingBatch $batch): void
    {
        DB::transaction(function () use ($batch): void {
            $batch = SppBillingBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            if ($batch->status === 'published') {
                return;
            }
            $count = $batch->bills()->where('status', 'draft')->update(['status' => 'unpaid', 'issued_at' => now(), 'updated_at' => now()]);
            $batch->update(['status' => 'published', 'issued_count' => $count, 'published_at' => now()]);
            $this->audit($batch->created_by, 'batch.published', $batch);
        });
    }

    public function cancel(SppBill $bill, int $userId, string $reason): void
    {
        DB::transaction(function () use ($bill, $userId, $reason): void {
            $bill = SppBill::whereKey($bill->id)->lockForUpdate()->firstOrFail();
            if ($bill->status !== 'unpaid' || $bill->attempts()->whereNotIn('status', ['expired', 'failed'])->exists()) {
                throw ValidationException::withMessages(['bill' => 'Hanya tagihan belum lunas tanpa pembayaran aktif/perlu pemeriksaan yang dapat dibatalkan. Periksa status transaksi terlebih dahulu.']);
            }
            $before = $bill->toArray();
            $bill->update(['status' => 'cancelled', 'cancellation_reason' => $reason]);
            $this->audit($userId, 'bill.cancelled', $bill, $before, $reason);
        });
    }

    /** @param array<string, mixed>|null $before */
    public function audit(?int $userId, string $action, Model $subject, ?array $before = null, ?string $reason = null): void
    {
        FinanceAuditLog::create(['user_id' => $userId, 'action' => $action, 'subject_type' => $subject->getTable(), 'subject_id' => $subject->id,
            'reason' => $reason, 'before' => $before, 'after' => $subject->fresh()->toArray()]);
    }
}
