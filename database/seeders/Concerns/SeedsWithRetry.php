<?php

namespace Database\Seeders\Concerns;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDOException;
use Throwable;

trait SeedsWithRetry
{
    protected int $retryTimes = 3;

    protected function step(string $label, callable $callback): mixed
    {
        $startedAt = microtime(true);
        $attempts = 0;

        try {
            $result = retry(
                $this->retryTimes,
                function (int $attempt) use ($label, $callback, &$attempts) {
                    $attempts = $attempt;

                    if ($attempt > 1) {
                        $this->command?->warn("    ↻ Mengulang ({$attempt}/{$this->retryTimes}): {$label}");
                    }

                    return DB::transaction(fn () => $callback());
                },
                fn (int $attempt) => 1000 * $attempt,
                function (Throwable $e) use ($label) {
                    if (! $this->isRetryable($e)) {
                        return false;
                    }

                    $this->command?->error("    ✗ {$label}: ".Str::limit($e->getMessage(), 200));
                    $this->reconnectDatabase();

                    return true;
                }
            );
        } catch (Throwable $e) {
            $reason = $this->isRetryable($e)
                ? "tetap gagal setelah {$attempts} percobaan (masalah database/koneksi)."
                : 'gagal karena kesalahan data/kode, tidak diulang.';

            $this->command?->error("    ✗ {$label} {$reason}");
            $this->command?->error('      '.get_class($e).': '.Str::limit($e->getMessage(), 400));
            $this->command?->line('      Perbaiki penyebabnya lalu jalankan ulang seeder. Langkah yang sudah sukses akan dilewati.');

            throw $e;
        }

        $ms = (int) round((microtime(true) - $startedAt) * 1000);
        $this->command?->line("    <fg=green>✓</> {$label} <fg=gray>{$ms} ms</>");

        return $result;
    }

    private function isRetryable(Throwable $e): bool
    {
        return $e instanceof QueryException || $e instanceof PDOException;
    }

    private function reconnectDatabase(): void
    {
        try {
            DB::reconnect();
        } catch (Throwable) {
            // 
        }
    }
}