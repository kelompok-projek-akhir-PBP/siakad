<?php

namespace Database\Seeders;

use Database\Seeders\Simulation\AcademicFillSeeder;
use Database\Seeders\Simulation\CbtFillSeeder;
use Database\Seeders\Simulation\CbtSeeder;
use Database\Seeders\Simulation\ClassroomSeeder;
use Database\Seeders\Simulation\FinanceSeeder;
use Database\Seeders\Simulation\LmsSeeder;
use Database\Seeders\Simulation\MasterDataSeeder;
use Database\Seeders\Simulation\PeopleSeeder;
use Database\Seeders\Simulation\TeachingScheduleSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('Menyiapkan data simulasi SIAKAD...');

        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            FinancePermissionSeeder::class,
            SystemSettingSeeder::class,
            UserSeeder::class,
            MasterDataSeeder::class,
            PeopleSeeder::class,
            ClassroomSeeder::class,
            UnesaStudentSeeder::class,
            TeachingScheduleSeeder::class,
            LmsSeeder::class,
            CbtSeeder::class,
            // Rapor dan kenaikan kelas (kelas demo AKD).
            AcademicDemoSeeder::class,
            // Mengisi yang masih kosong. Harus setelah seeder di atas.
            AcademicFillSeeder::class,
            CbtFillSeeder::class,
            FinanceSeeder::class,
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
            ['staf keuangan', 'keuangan@gmail.com', 'Tarif, tagihan, laporan SPP'],
            ['guru', 'guru.mtk10@gmail.com', 'Matematika 10 RPL 1, 10 RPL 2, 10 TKJ 1'],
            ['guru + wali', 'guru.dppl@gmail.com', 'Wali kelas 10 RPL 1'],
            ['guru + wali', 'guru.unesa1@gmail.com', 'Wali kelas 10 RPL 3 (UNESA)'],
            ['guru', 'guru.cadangan@gmail.com', 'Belum punya penugasan'],
            ['guru nonaktif', 'guru.nonaktif@gmail.com', 'Seharusnya tidak bisa login'],
            ['siswa', 'siswa.10rpl1.01@gmail.com', 'Bebas: belum mulai ujian/tugas aktif'],
            ['siswa', 'siswa.10rpl1.02@gmail.com', 'Sedang mengerjakan UAS Matematika'],
            ['siswa', 'siswa.10rpl1.03@gmail.com', 'Dikeluarkan dari sesi UAS (5 peringatan)'],
            ['siswa', 'siswa.11rpl1.01@gmail.com', 'Kelas 11, nilai UTS+UAS MTK lengkap'],
            ['siswa', 'siswa.baru.01@gmail.com', 'Belum ditempatkan di kelas'],
            ['siswa UNESA', '25051204001@mhs.unesa.ac.id', 'Token UAS: UJIAN1'],
            ['demo rapor', 'admin.akademik@example.com', 'Rapor dan kenaikan kelas (AKD)'],
        ]);
    }
}
