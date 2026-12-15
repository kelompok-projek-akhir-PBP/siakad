<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Database\Seeders\Concerns\SeedsWithRetry;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    use SeedsWithRetry;

    public function run(): void
    {
        $this->step('Pengaturan sistem', function () {
            $settings = [
                'school_name' => ['SMK Contoh', 'Identitas rapor'],
                'default_weight_activity' => ['20', 'Bobot default keaktifan (%)'],
                'default_weight_lesson' => ['40', 'Bobot default pelajaran (%)'],
                'default_weight_exam' => ['40', 'Bobot default CBT (%)'],
                'cbt_warning_limit' => ['5', 'Batas kelipatan peringatan CBT'],
                'cbt_long_exam_hours' => ['4', 'Batas durasi ujian panjang (jam)'],
                'promotion.max_failed' => ['3', 'Maksimal mapel-semester belum tuntas'],
                'promotion.max_alpa' => ['10', 'Maksimal alpa (%)'],
                'promotion.graduation_level' => ['12', 'Tingkat kelulusan'],
            ];

            foreach ($settings as $key => [$value, $description]) {
                SystemSetting::firstOrCreate(
                    ['setting_key' => $key],
                    ['setting_value' => $value, 'description' => $description]
                );
            }
        });
    }
}
