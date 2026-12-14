<?php

namespace App\Services\Dashboard;

use App\Models\AcademicAuditLog;
use App\Models\FinanceAuditLog;
use App\Models\SppPaymentAttempt;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SuperadminDashboard
{
    private const ACTION_LABELS = [
        'report.published' => 'Rapor diterbitkan',
        'report.reopened' => 'Rapor dibuka kembali',
        'grades.submitted' => 'Nilai diajukan',
        'grades.reopened' => 'Nilai dibuka kembali',
        'score.updated' => 'Nilai diubah',
        'promotion.decided' => 'Keputusan kenaikan ditetapkan',
        'promotion.applied' => 'Keputusan kenaikan diterapkan',
        'promotion.retracted' => 'Keputusan kenaikan dibuka kembali',
        'rate.saved' => 'Tarif SPP disimpan',
        'rate.deleted' => 'Tarif SPP dihapus',
        'rate.assigned' => 'Tarif ditetapkan ke siswa',
        'bill.skipped' => 'Siswa dilewati saat penerbitan tagihan',
        'bill.replaced' => 'Tagihan dibatalkan diganti',
        'bill.cancelled' => 'Tagihan dibatalkan',
        'batch.published' => 'Tagihan diterbitkan',
        'payment.creation_failed' => 'Pembuatan pembayaran gagal',
        'payment.mismatch' => 'Pembayaran tidak cocok dengan tagihan',
        'payment.updated' => 'Status pembayaran diperbarui',
    ];

    public function __construct(private AdminDashboard $admin) {}

    public function build(): array
    {
        $system = $this->admin->system();
        $failedJobs = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;

        return [
            'system' => $system,
            'health' => $this->health($system, $failedJobs),
            'warnings' => $this->warnings($failedJobs),
            'runtime' => $this->runtime(),
            'activity' => $this->activity(),
            'operational' => $this->admin->build(),
        ];
    }

    /** Daftar hal yang perlu dibereskan. count = 0 berarti aman. */
    private function health(array $system, int $failedJobs): array
    {
        return [
            ['label' => 'Pengguna tanpa role', 'hint' => 'Beri role lewat menu Pengguna', 'count' => $system['noRole'], 'href' => route('users.index')],
            ['label' => 'Akun guru tanpa data guru', 'hint' => 'Lengkapi data di menu Guru', 'count' => $system['teacherNoProfile'], 'href' => route('users.index')],
            ['label' => 'Akun siswa tanpa data siswa', 'hint' => 'Lengkapi data di menu Siswa', 'count' => $system['studentNoProfile'], 'href' => route('users.index')],
            ['label' => 'Transaksi SPP perlu pemeriksaan', 'hint' => 'Periksa status di laporan SPP', 'count' => SppPaymentAttempt::where('status', 'review')->count(), 'href' => route('spp.report', ['tab' => 'transactions', 'status' => 'review'])],
            ['label' => 'Pekerjaan latar belakang gagal', 'hint' => 'Lihat tabel failed_jobs', 'count' => $failedJobs, 'href' => null],
        ];
    }

    private function warnings(int $failedJobs): array
    {
        $warnings = [];

        if (config('app.debug') && app()->environment('production')) {
            $warnings[] = 'Mode debug masih aktif di production. Matikan APP_DEBUG sebelum dipakai pengguna.';
        }

        if (app()->environment('production') && str_contains((string) config('app.url'), 'localhost')) {
            $warnings[] = 'APP_URL masih localhost. Tautan di email dan pembayaran akan salah.';
        }

        if ($failedJobs > 0) {
            $warnings[] = $failedJobs.' pekerjaan latar belakang gagal dan belum ditangani.';
        }

        return $warnings;
    }

    /** ok: true = baik, false = perlu dicek, null = hanya informasi. */
    private function runtime(): array
    {
        $production = app()->environment('production');

        return [
            ['label' => 'Lingkungan', 'value' => app()->environment(), 'ok' => null],
            ['label' => 'Mode debug', 'value' => config('app.debug') ? 'Aktif' : 'Nonaktif', 'ok' => ! (config('app.debug') && $production)],
            ['label' => 'Laravel / PHP', 'value' => app()->version().' / '.PHP_VERSION, 'ok' => null],
            ['label' => 'Zona waktu', 'value' => config('app.timezone'), 'ok' => null],
            ['label' => 'Database', 'value' => config('database.default'), 'ok' => null],
            ['label' => 'Session', 'value' => config('session.driver'), 'ok' => null],
            ['label' => 'Cache', 'value' => config('cache.default'), 'ok' => null],
            ['label' => 'Antrean', 'value' => config('queue.default'), 'ok' => null],
            ['label' => 'Email', 'value' => config('mail.default'), 'ok' => $production ? ! in_array(config('mail.default'), ['log', 'array'], true) : null],
            ['label' => 'Pembayaran Xendit', 'value' => config('services.xendit.secret_key') ? 'Terkonfigurasi' : 'Belum diatur', 'ok' => config('services.xendit.secret_key') ? true : null],
        ];
    }

    /** Jejak perubahan akademik dan keuangan terbaru, digabung. */
    private function activity(): Collection
    {
        $rows = AcademicAuditLog::latest('id')->limit(8)->get()
            ->map(fn ($log) => ['area' => 'Akademik', 'log' => $log])
            ->concat(FinanceAuditLog::latest('id')->limit(8)->get()
                ->map(fn ($log) => ['area' => 'Keuangan', 'log' => $log]))
            ->sortByDesc(fn ($row) => $row['log']->created_at)
            ->take(8)
            ->values();

        $actors = User::with(['student:id,user_id,name', 'teacher:id,user_id,name'])
            ->whereIn('id', $rows->pluck('log.user_id')->filter()->unique())
            ->get()->keyBy('id');

        return $rows->map(fn ($row) => [
            'area' => $row['area'],
            'label' => self::ACTION_LABELS[$row['log']->action] ?? $row['log']->action,
            'actor' => $actors->get($row['log']->user_id)?->display_name ?? 'Sistem',
            'reason' => $row['log']->reason,
            'at' => $row['log']->created_at,
        ]);
    }
}
