<?php

namespace Database\Seeders;

use Database\Seeders\Simulation\CbtSeeder;
use Database\Seeders\Simulation\ClassroomSeeder;
use Database\Seeders\Simulation\LmsSeeder;
use Database\Seeders\Simulation\MasterDataSeeder;
use Database\Seeders\Simulation\PeopleSeeder;
use Database\Seeders\Simulation\TeachingScheduleSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->command?->info('Menyiapkan data simulasi SIAKAD (tiap langkah dicoba ulang maks 3x bila gagal)...');

        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            UserSeeder::class,
            MasterDataSeeder::class,
            PeopleSeeder::class,
            ClassroomSeeder::class,
            TeachingScheduleSeeder::class,
            LmsSeeder::class,
            CbtSeeder::class,
        ]);

        $this->summary();
    }

    private function summary(): void
    {
        $this->command?->newLine();
        $this->command?->info('Selesai. Semua akun memakai password: password');
        $this->command?->table(['Peran', 'Email', 'Catatan'], [
            ['superadmin', 'superadmin@gmail.com', 'Akses penuh + panel sistem'],
            ['admin', 'admin@gmail.com', 'Kelola data, jadwal, CBT'],
            ['staff', 'staff@gmail.com', 'Hanya lihat data'],
            ['guru', 'guru.mtk10@gmail.com', 'Matematika 10 RPL 1, 10 RPL 2, 10 TKJ 1'],
            ['guru + wali', 'guru.dppl@gmail.com', 'Wali kelas 10 RPL 1'],
            ['guru', 'guru.cadangan@gmail.com', 'Belum punya penugasan'],
            ['guru nonaktif', 'guru.nonaktif@gmail.com', 'Seharusnya tidak bisa login'],
            ['siswa', 'siswa.10rpl1.01@gmail.com', 'Bebas: belum mulai ujian/tugas aktif'],
            ['siswa', 'siswa.10rpl1.02@gmail.com', 'Sedang mengerjakan UAS Matematika'],
            ['siswa', 'siswa.10rpl1.03@gmail.com', 'Dikeluarkan dari sesi UAS (5 peringatan)'],
            ['siswa', 'siswa.11rpl1.01@gmail.com', 'Kelas 11, nilai UTS+UAS MTK lengkap'],
            ['siswa', 'siswa.baru.01@gmail.com', 'Belum ditempatkan di kelas'],
        ]);
    }
}
