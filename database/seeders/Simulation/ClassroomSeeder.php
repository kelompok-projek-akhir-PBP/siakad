<?php

namespace Database\Seeders\Simulation;

use App\Models\AcademicYear;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use Database\Seeders\Concerns\SeedsWithRetry;
use Illuminate\Database\Seeder;

class ClassroomSeeder extends Seeder
{
    use SeedsWithRetry;

    public function run(): void
    {
        $this->step('Kelas tahun lalu '.SimulationData::PREVIOUS_YEAR.' (riwayat siswa kelas 11)', fn () => $this->previousClasses());
        $this->step('5 kelas aktif + wali kelas + penempatan siswa', fn () => $this->activeClasses());
    }

    private function activeClasses(): void
    {
        $year = SimulationData::activeYear();

        foreach (SimulationData::CLASSES as $class) {
            $classroom = $this->classroom($year, $class, SimulationData::teacher($class['homeroom'])->id);
            $this->enroll(SimulationData::studentsOf($class['code'])->pluck('id'), $classroom, $year);
        }
    }

    private function previousClasses(): void
    {
        $year = AcademicYear::where('name', SimulationData::PREVIOUS_YEAR)->firstOrFail();

        foreach (SimulationData::PREVIOUS_CLASSES as $class) {
            $classroom = $this->classroom($year, $class, SimulationData::teacher($class['homeroom'])->id);
            $this->enroll(SimulationData::studentsOf($class['students_of'])->pluck('id'), $classroom, $year);
        }
    }

    private function classroom(AcademicYear $year, array $class, int $homeroomTeacherId): Classroom
    {
        return Classroom::updateOrCreate(
            [
                'academic_year_id' => $year->id,
                'major_id' => SimulationData::major($class['major'])->id,
                'grade_level' => $class['grade'],
                'class_number' => $class['number'],
            ],
            ['teacher_id' => $homeroomTeacherId]
        );
    }

    private function enroll(iterable $studentIds, Classroom $classroom, AcademicYear $year): void
    {
        foreach ($studentIds as $studentId) {
            ClassEnrollment::updateOrCreate(
                ['student_id' => $studentId, 'academic_year_id' => $year->id],
                ['classroom_id' => $classroom->id]
            );
        }
    }
}
