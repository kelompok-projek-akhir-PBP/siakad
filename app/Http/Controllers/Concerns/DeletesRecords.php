<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Hapus data dengan aman.
 *
 * Database menolak penghapusan data yang masih dipakai tabel lain (RESTRICT).
 * Trait ini menangkap penolakan itu sehingga pengguna melihat pesan yang jelas, bukan error 500.
 */
trait DeletesRecords
{
    /**
     * Hapus data satu per satu. Data yang masih dipakai dilewati.
     *
     * @param  iterable  $models  daftar model yang akan dihapus
     * @param  callable|null  $delete  cara menghapus khusus, misalnya hapus siswa lalu akunnya
     * @return array{0: int, 1: int} [jumlah berhasil, jumlah ditolak]
     */
    protected function deleteEach(iterable $models, ?callable $delete = null): array
    {
        $deleted = 0;
        $blocked = 0;

        foreach ($models as $model) {
            try {
                DB::transaction(fn () => $delete ? $delete($model) : $model->delete());
                $deleted++;
            } catch (QueryException $e) {
                if (! $this->isStillUsed($e)) {
                    throw $e;
                }
                $blocked++;
            }
        }

        return [$deleted, $blocked];
    }

    /** Tampilkan hasil penghapusan sebagai notifikasi toast. */
    protected function flashDeleteResult(int $deleted, int $blocked, string $label, string $hint): void
    {
        if ($deleted > 0) {
            toastr()->success("Berhasil menghapus {$deleted} data {$label}.");
        }

        if ($blocked > 0) {
            toastr()->error("{$blocked} data {$label} tidak bisa dihapus karena masih dipakai. {$hint}");
        }

        if ($deleted === 0 && $blocked === 0) {
            toastr()->info('Tidak ada data yang dihapus.');
        }
    }

    /** 1451 = kode MySQL untuk "data masih dipakai tabel lain". */
    private function isStillUsed(QueryException $e): bool
    {
        return (int) ($e->errorInfo[1] ?? 0) === 1451
            || str_contains($e->getMessage(), 'FOREIGN KEY constraint failed');
    }
}
