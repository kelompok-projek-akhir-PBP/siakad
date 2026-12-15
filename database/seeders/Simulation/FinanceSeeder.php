<?php

namespace Database\Seeders\Simulation;

use App\Models\ClassEnrollment;
use App\Models\PaymentWebhookEvent;
use App\Models\SppBill;
use App\Models\SppPaymentAttempt;
use App\Models\SppRate;
use App\Models\Student;
use App\Models\StudentSppRate;
use App\Models\User;
use App\Services\Finance\SppBillingService;
use Database\Seeders\Concerns\SeedsWithRetry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;
use Spatie\Permission\Models\Role;

/** Tarif SPP, penetapan tarif, tagihan 6 bulan, pembayaran, dan akun staf keuangan. */
class FinanceSeeder extends Seeder
{
    use SeedsWithRetry;

    public function run(): void
    {
        $year = FillData::year();
        $admin = User::where('email', 'admin@gmail.com')->first();

        if (! $year || ! $admin) {
            $this->command?->warn('Tahun ajaran aktif atau admin belum ada, FinanceSeeder dilewati.');

            return;
        }

        $this->step('Akun staf keuangan', function () {
            // Role ini juga butuh izin dashboard dan profil, kalau tidak login-nya 403.
            Role::findByName('staff-keuangan', 'web')
                ->givePermissionTo(['dashboard.view', 'notifications.view', 'profile.view', 'profile.edit']);
            SimulationData::account('keuangan@gmail.com', 'Staf Keuangan', 'staff-keuangan');
        });

        $billing = app(SppBillingService::class);

        // Periode: maksimal 6 bulan terakhir, tidak sebelum tahun ajaran dimulai.
        $first = now()->startOfMonth()->subMonths(5)->max(Carbon::parse($year->start_date)->startOfMonth());
        $periods = [];
        for ($month = $first->copy(); $month->lte(now()); $month->addMonth()) {
            $periods[] = $month->format('Y-m');
        }

        if ($periods === []) {
            return;
        }

        $this->step('Tarif SPP dan penetapan ke siswa', function () use ($billing, $admin, $year, $periods) {
            $rates = [];
            foreach (['SPP Reguler' => 250000, 'SPP Beasiswa' => 150000, 'SPP Industri' => 300000] as $name => $amount) {
                $rate = SppRate::firstOrCreate(['name' => $name], ['amount' => $amount, 'is_active' => true]);
                if ($rate->wasRecentlyCreated) {
                    $billing->audit($admin->id, 'rate.saved', $rate);
                }
                $rates[] = $rate;
            }

            $studentIds = Student::where('status', 'aktif')
                ->whereIn('id', ClassEnrollment::where('academic_year_id', $year->id)->select('student_id'))
                ->whereNotIn('id', StudentSppRate::select('student_id'))
                ->pluck('id');

            $groups = $studentIds->groupBy(function ($id) {
                $roll = FillData::pick("tarif-{$id}");

                return $roll < 80 ? 0 : ($roll < 90 ? 1 : 2);
            });

            foreach ($groups as $rateIndex => $ids) {
                $billing->assign([
                    'academic_year_id' => $year->id,
                    'selection' => 'selected',
                    'student_ids' => $ids->all(),
                    'spp_rate_id' => $rates[$rateIndex]->id,
                    'period' => $periods[0],
                    'reason' => 'Data simulasi',
                ], $admin->id);
            }
        });

        $this->step('Tagihan SPP bulanan', function () use ($billing, $admin, $year, $periods) {
            foreach ($periods as $period) {
                $billing->issue([
                    'academic_year_id' => $year->id,
                    'selection' => 'all',
                    'period' => $period,
                    'due_date' => $period.'-10',
                    'request_key' => Uuid::uuid5(Uuid::NAMESPACE_URL, "siakad-spp-{$year->id}-{$period}")->toString(),
                ], $admin->id);
            }
        });

        $this->step('Pembayaran SPP', fn () => $this->payments($year->id));
        $this->step('Contoh transaksi bermasalah dan pembatalan', fn () => $this->edgeCases($billing, $admin, $year->id));
    }

    private function payments(int $yearId): void
    {
        $billing = app(SppBillingService::class);
        $bills = SppBill::where('academic_year_id', $yearId)->where('status', 'unpaid')
            ->whereDoesntHave('attempts')->get();

        foreach ($bills as $bill) {
            $age = (int) abs($bill->period->copy()->startOfMonth()->diffInMonths(now()->startOfMonth()));
            $chance = $age >= 2 ? 92 : ($age === 1 ? 75 : 35);

            if (FillData::pick("bayar-{$bill->student_id}-{$bill->period->format('Ym')}") >= $chance) {
                continue;
            }

            $paidAt = $bill->period->copy()->addDays($bill->student_id % 9)->setTime(9, 30)->min(now());
            $attempt = $this->attempt($bill, 'succeeded', [
                'gateway_session_id' => "ps-demo-{$bill->id}",
                'gateway_payment_id' => "py-demo-{$bill->id}",
                'gateway_fee' => 4000,
                'paid_at' => $paidAt,
            ]);
            $bill->update(['status' => 'paid', 'paid_at' => $paidAt]);
            $billing->audit(null, 'payment.updated', $attempt);

            if ($bill->id % 20 === 0) {
                PaymentWebhookEvent::firstOrCreate(['event_key' => hash('sha256', "demo-{$attempt->reference_id}")], [
                    'event_name' => 'payment_session.completed',
                    'reference_id' => $attempt->reference_id,
                    'gateway_session_id' => $attempt->gateway_session_id,
                    'status' => 'processed',
                    'payload' => ['reference_id' => $attempt->reference_id],
                    'processed_at' => $paidAt,
                ]);
            }
        }
    }

    private function edgeCases(SppBillingService $billing, User $admin, int $yearId): void
    {
        if (SppPaymentAttempt::where('status', 'review')->exists()) {
            return;
        }

        $bills = SppBill::where('academic_year_id', $yearId)->where('status', 'unpaid')
            ->whereDoesntHave('attempts')->orderByDesc('period')->orderBy('id')->limit(4)->get();

        foreach (['review', 'expired', 'failed'] as $i => $status) {
            if ($bill = $bills->get($i)) {
                $this->attempt($bill, $status, [
                    'review_reason' => $status === 'review' ? 'Contoh: respons gateway belum pasti.' : null,
                ]);
            }
        }

        if ($bill = $bills->get(3)) {
            $billing->cancel($bill, $admin->id, 'Contoh pembatalan: salah penetapan tagihan.');
        }
    }

    private function attempt(SppBill $bill, string $status, array $extra = []): SppPaymentAttempt
    {
        return SppPaymentAttempt::create($extra + [
            'spp_bill_id' => $bill->id,
            'bill_revision' => $bill->revision ?? 1,
            'reference_id' => (string) Str::uuid(),
            'amount' => $bill->amount,
            'currency' => 'IDR',
            'status' => $status,
        ]);
    }
}
