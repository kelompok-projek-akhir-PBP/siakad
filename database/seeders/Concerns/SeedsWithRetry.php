<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Setiap langkah seeding berjalan dalam satu transaksi.
 *
 * Kalau satu langkah gagal (koneksi DB putus, deadlock, dsb), HANYA langkah itu
 * yang diulang, maksimal 3 kali dengan jeda 1 detik lalu 2 detik. Langkah yang
 * sudah sukses tidak diulang, dan karena tiap langkah idempoten, menjalankan
 * ulang `php artisan db:seed` akan melanjutkan dari bagian yang belum selesai.
 */
trait SeedsWithRetry
{
    protected int $retryTimes = 3;

    protected function step(string $label, callable $callback): mixed
    {
        $startedAt = microtime(true);

        try {
            $result = retry(
                $this->retryTimes,
                function (int $attempt) use ($label, $callback) {
                    if ($attempt > 1) {
                        $this->command?->warn("    ↻ Mengulang ({$attempt}/{$this->retryTimes}): {$label}");
                    }

                    return DB::transaction(fn () => $callback());
                },
                fn (int $attempt) => 1000 * $attempt,
                function (Throwable $e) use ($label) {
                    $this->command?->error("    ✗ {$label}: ".Str::limit($e->getMessage(), 200));
                    $this->reconnectDatabase();

                    return true;
                }
            );
        } catch (Throwable $e) {
            $this->command?->error("    ✗ {$label} tetap gagal setelah {$this->retryTimes} percobaan.");
            $this->command?->error('      '.Str::limit($e->getMessage(), 400));
            $this->command?->line('      Perbaiki penyebabnya lalu jalankan ulang seeder. Langkah yang sudah sukses akan dilewati.');

            throw $e;
        }

        $ms = (int) round((microtime(true) - $startedAt) * 1000);
        $this->command?->line("    <fg=green>✓</> {$label} <fg=gray>{$ms} ms</>");

        return $result;
    }

    private function reconnectDatabase(): void
    {
        try {
            DB::reconnect();
        } catch (Throwable) {
            // biarkan percobaan berikutnya yang melaporkan error
        }
    }
}
