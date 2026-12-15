<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\Concerns\SeedsWithRetry;
use Database\Seeders\Simulation\SimulationData;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class UnesaStudentSeeder extends Seeder
{
    use SeedsWithRetry;

    private const STUDENTS = [
        ['25051204001', 'Nayaka Raya Archie Setianto', 'L'],
        ['25051204002', 'Nur Javier Prasetyo', 'L'],
        ['25051204003', 'Fauzan Adhim Muntazhar', 'L'],
        ['25051204004', 'Shaista \'Alma Nafisa', 'P'],
        ['25051204005', 'Citra Ayuning Ratri', 'P'],
        ['25051204006', 'Faiz Ahmad Arrafi', 'L'],
        ['25051204007', 'Syifa\'ul Iqbal Saputra', 'L'],
        ['25051204053', 'Johana Putri Adelia', 'P'],
        ['25051204066', 'Adiyandra Vlatienska Pungkaswani', 'L'],
        ['25051204067', 'Kahfi Maylandri', 'L'],
        ['25051204068', 'Muhammad Hilmiy Zahy', 'L'],
        ['25051204069', 'Juan Raymond Binsar Taruna Silaen', 'L'],
        ['25051204070', 'Rahmat Hidayat', 'L'],
        ['25051204071', 'Firly Radiansyah', 'L'],
        ['25051204072', 'Ardiansyah Dhevashidqi Madany', 'L'],
        ['25051204073', 'Muhammad Rafif Raihan Afzaal', 'L'],
        ['25051204074', 'Pobi Putra Anugrah', 'L'],
        ['25051204075', 'Nailah Salsabila Ramadhani Kusnadi', 'P'],
        ['25051204089', 'Muhammad Vicky Firnansyah', 'L'],
        ['25051204095', 'M Wahyu Setya Agung', 'L'],
        ['25051204097', 'Muhammad Ghazwan Caesaryan', 'L'],
        ['25051204119', 'Elvirda Adristi Putri Winandy', 'P'],
        ['25051204147', 'Izad Emil Laahut', 'L'],
        ['25051204152', 'Faid Haidar', 'L'],
        ['25051204158', 'Ernesta Wardanto', 'L'],
        ['25051204172', 'Aisyah Miyuki Anastasya Syafila', 'P'],
        ['25051204192', 'Dhany Erlangga', 'L'],
        ['25051204193', 'Nadia Hamidah Auliyah', 'P'],
        ['25051204194', 'Zhafarina Amalia Nur Syandana', 'P'],
        ['25051204209', 'Rifqi Ilham Rizqullah', 'L'],
        ['25051204210', 'M. Ersandi Pandya Manggala', 'L'],
        ['25051204223', 'Maylinda Ajeng Pangesti', 'P'],
        ['25051204224', 'Muhammad Akmal Nabil', 'L'],
        ['25051204237', 'Ahmad Zhaura Akbar Geyska', 'L'],
        ['25051204238', 'Aldio Khasy Shiham', 'L'],
        ['25051204240', 'Muhamad Ilham Erlangga', 'L'],
        ['25051204253', 'Moaadh Ghamdan Ali Abdulqader', 'L'],
        ['25051204385', 'Ahmad Syaifulloh', 'L'],
    ];

    public function run(): void
    {
        $this->step('30 akun mahasiswa UNESA + kelas 10 RPL 3', function () {
            Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);

            $year = AcademicYear::where('is_active', true)->first()
                ?? AcademicYear::firstOrCreate(
                    ['name' => SimulationData::ACTIVE_YEAR],
                    ['start_date' => '2026-07-13', 'end_date' => '2027-06-26', 'is_active' => true]
                );

            $major = Major::where('abbrevation', 'RPL')->first()
                ?? Major::where('is_active', true)->first()
                ?? Major::firstOrCreate(
                    ['abbrevation' => 'RPL'],
                    ['name' => 'Rekayasa Perangkat Lunak', 'is_active' => true]
                );

            $homeroomTeacherId = Teacher::where('status', 'aktif')->value('id');

            $classroom = Classroom::updateOrCreate(
                [
                    'academic_year_id' => $year->id,
                    'major_id' => $major->id,
                    'grade_level' => 10,
                    'class_number' => 3,
                ],
                [
                    'teacher_id' => $homeroomTeacherId,
                ]
            );

            $birthPlaces = SimulationData::BIRTH_PLACES;

            foreach (self::STUDENTS as $index => [$nim, $name, $gender]) {
                $email = "{$nim}@mhs.unesa.ac.id";

                $user = User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => $name,
                        'password' => SimulationData::passwordHash(),
                    ]
                );
                $user->syncRoles(['student']);

                $student = Student::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'nis' => $nim,
                        'name' => $name,
                        'gender' => $gender,
                        'birth_place' => $birthPlaces[$index % count($birthPlaces)],
                        'birth_date' => sprintf('2007-%02d-%02d', ($index % 12) + 1, ($index % 28) + 1),
                        'phone' => '0812'.substr($nim, -8),
                        'major_id' => $major->id,
                        'status' => 'aktif',
                    ]
                );

                ClassEnrollment::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'academic_year_id' => $year->id,
                    ],
                    [
                        'classroom_id' => $classroom->id,
                    ]
                );
            }
        });

        $this->command?->info('Akun mahasiswa UNESA (@mhs.unesa.ac.id) siap dipakai di kelas 10 RPL 3 (password: password).');
    }
}