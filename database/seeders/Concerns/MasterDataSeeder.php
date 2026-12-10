<?php

namespace Database\Seeders\Simulation;

use App\Models\AcademicYear;
use App\Models\Major;
use App\Models\PeriodSlot;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\SystemSetting;
use Database\Seeders\Concerns\SeedsWithRetry;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    use SeedsWithRetry;

    public function run(): void
    {
        $this->step('Pengaturan sistem', fn () => $this->settings());
        $this->step('Tahun ajaran & semester (aktif: '.SimulationData::ACTIVE_YEAR.' ganjil)', fn () => $this->years());
        $this->step('Jurusan', fn () => $this->majors());
        $this->step('Mata pelajaran + KKM + bobot', fn () => $this->subjects());
        $this->step('Slot jam pelajaran (9 JP + 2 istirahat)', fn () => $this->periodSlots());
    }

    private function settings(): void
    {
        foreach (SimulationData::SETTINGS as $key => [$value, $description]) {
            SystemSetting::updateOrCreate(
                ['setting_key' => $key],
                ['setting_value' => $value, 'description' => $description]
            );
        }
    }

    private function years(): void
    {
        AcademicYear::query()->update(['is_active' => false]);
        Semester::query()->update(['is_active' => false]);

        foreach (SimulationData::YEARS as $name => [$start, $end, $semesters]) {
            $active = $name === SimulationData::ACTIVE_YEAR;

            $year = AcademicYear::updateOrCreate(
                ['name' => $name],
                ['start_date' => $start, 'end_date' => $end, 'is_active' => $active]
            );

            foreach ($semesters as $type => [$semStart, $semEnd]) {
                Semester::updateOrCreate(
                    ['academic_year_id' => $year->id, 'type' => $type],
                    [
                        'start_date' => $semStart,
                        'end_date' => $semEnd,
                        'is_active' => $active && $type === SimulationData::ACTIVE_SEMESTER,
                    ]
                );
            }
        }
    }

    private function majors(): void
    {
        foreach (SimulationData::MAJORS as $abbr => [$name, $active]) {
            Major::updateOrCreate(
                ['abbrevation' => $abbr],
                ['name' => $name, 'is_active' => $active]
            );
        }
    }

    private function subjects(): void
    {
        foreach (SimulationData::SUBJECTS as [$name, $description, $kkm, [$activity, $lesson, $exam], $active]) {
            Subject::updateOrCreate(
                ['name' => $name],
                [
                    'description' => $description,
                    'kkm' => $kkm,
                    'weight_activity' => $activity,
                    'weight_lesson' => $lesson,
                    'weight_exam' => $exam,
                    'is_active' => $active,
                ]
            );
        }
    }

    private function periodSlots(): void
    {
        foreach (SimulationData::PERIOD_SLOTS as $number => [$start, $end, $isBreak, $label]) {
            PeriodSlot::updateOrCreate(
                ['slot_number' => $number],
                ['start_time' => $start, 'end_time' => $end, 'is_break' => $isBreak, 'label' => $label]
            );
        }
    }
}
