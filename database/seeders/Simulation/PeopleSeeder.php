<?php

namespace Database\Seeders\Simulation;

use App\Models\Student;
use App\Models\Teacher;
use Database\Seeders\Concerns\SeedsWithRetry;
use Illuminate\Database\Seeder;

class PeopleSeeder extends Seeder
{
    use SeedsWithRetry;

    public function run(): void
    {
        $this->step('Guru ('.count(SimulationData::TEACHERS).' orang, termasuk 1 cadangan & 1 nonaktif)', fn () => $this->teachers());

        foreach (SimulationData::CLASSES as $i => $class) {
            $this->step("Siswa {$class['label']} (".SimulationData::STUDENTS_PER_CLASS.' anak)', fn () => $this->studentsOf($class, $i + 1));
        }

        $this->step('Siswa tambahan (belum berkelas, nonaktif, lulus)', fn () => $this->extraStudents());
    }

    private function teachers(): void
    {
        $i = 0;

        foreach (SimulationData::TEACHERS as $key => [$name, $gender, $status]) {
            $i++;
            $year = 1980 + ($i % 10);
            $month = ($i % 12) + 1;
            $day = ($i % 28) + 1;
            // 18 digit: tgl lahir (8) + TMT (6) + kode (1) + urut (3)
            $nip = sprintf('%04d%02d%02d2010%02d1%03d', $year, $month, $day, ($i % 12) + 1, $i);

            $user = SimulationData::account(SimulationData::teacherEmail($key), $nip, 'teacher');

            Teacher::updateOrCreate(['user_id' => $user->id], [
                'nip' => $nip,
                'name' => $name,
                'gender' => $gender,
                'birth_place' => SimulationData::BIRTH_PLACES[$i % count(SimulationData::BIRTH_PLACES)],
                'birth_date' => sprintf('%04d-%02d-%02d', $year, $month, $day),
                'phone' => sprintf('08110000%04d', $i),
                'status' => $status,
            ]);
        }
    }

    private function studentsOf(array $class, int $order): void
    {
        $major = SimulationData::major($class['major']);
        $entryYear = $class['grade'] === 10 ? 2026 : 2025;

        for ($n = 1; $n <= SimulationData::STUDENTS_PER_CLASS; $n++) {
            $nis = sprintf('%d%02d%02d', $entryYear, $order, $n);   // contoh 20260101
            $gender = $n % 2 === 1 ? 'L' : 'P';

            $user = SimulationData::account(SimulationData::studentEmail($class['code'], $n), $nis, 'student');

            Student::updateOrCreate(['user_id' => $user->id], [
                'nis' => $nis,
                'name' => SimulationData::studentName($order * 10 + $n, $gender),
                'gender' => $gender,
                'birth_place' => SimulationData::BIRTH_PLACES[$n % count(SimulationData::BIRTH_PLACES)],
                'birth_date' => sprintf('%d-%02d-%02d', $entryYear - 16, ($n % 12) + 1, (($n * 3) % 28) + 1),
                'phone' => '0812'.$nis,
                'major_id' => $major->id,
                'status' => 'aktif',
            ]);
        }
    }

    private function extraStudents(): void
    {
        foreach (SimulationData::EXTRA_STUDENTS as $email => [$nis, $name, $gender, $majorAbbr, $status]) {
            $user = SimulationData::account($email, $nis, 'student');

            Student::updateOrCreate(['user_id' => $user->id], [
                'nis' => $nis,
                'name' => $name,
                'gender' => $gender,
                'birth_place' => 'Surabaya',
                'birth_date' => '2010-03-15',
                'phone' => '0812'.$nis,
                'major_id' => SimulationData::major($majorAbbr)->id,
                'status' => $status,
            ]);
        }
    }
}
