<?php

namespace Database\Seeders\Simulation;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Semester;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Bantuan bersama untuk seeder pengisi data kosong. */
class FillData
{
    public static function year(): ?AcademicYear
    {
        return AcademicYear::where('is_active', true)->first();
    }

    public static function semester(): ?Semester
    {
        return Semester::with('academic_year')->where('is_active', true)->first();
    }

    /** Kelas tahun aktif. Kelas AKD dilewati agar skenario AcademicDemoSeeder tidak berubah. */
    public static function classrooms(AcademicYear $year): Collection
    {
        return Classroom::with('major')
            ->where('academic_year_id', $year->id)
            ->whereHas('major', fn ($q) => $q->where('abbrevation', '!=', 'AKD'))
            ->orderBy('grade_level')->orderBy('major_id')->orderBy('class_number')
            ->get();
    }

    /** Angka 0-99 yang selalu sama untuk kunci yang sama. */
    public static function pick(string $key): int
    {
        return crc32($key) % 100;
    }

    /** @return array<int, array{0: string, 1: array<int, string>}> pilihan pertama selalu benar */
    public static function questions(string $subject): array
    {
        $name = Str::lower($subject);

        if (str_contains($name, 'matematika')) {
            return [
                ['Hasil dari 12 x 8 adalah ...', ['96', '86', '108', '92']],
                ['Nilai x pada 2x + 6 = 20 adalah ...', ['7', '13', '8', '6']],
                ['Luas persegi dengan sisi 9 cm adalah ...', ['81 cm²', '36 cm²', '18 cm²', '72 cm²']],
                ['Hasil dari 3 pangkat 4 adalah ...', ['81', '12', '64', '27']],
                ['Median dari 3, 5, 7, 9, 11 adalah ...', ['7', '5', '9', '35']],
            ];
        }

        if (str_contains($name, 'indonesia')) {
            return [
                ['Gagasan utama suatu paragraf disebut ...', ['ide pokok', 'kalimat penjelas', 'amanat', 'latar']],
                ['Teks yang berisi langkah-langkah disebut teks ...', ['prosedur', 'narasi', 'eksposisi', 'anekdot']],
                ['Sinonim kata "cermat" adalah ...', ['teliti', 'ceroboh', 'lambat', 'ragu']],
                ['Penulisan kata baku yang benar adalah ...', ['apotek', 'apotik', 'apothek', 'apotiek']],
                ['Kalimat yang berisi ajakan disebut kalimat ...', ['persuasif', 'deklaratif', 'interogatif', 'naratif']],
            ];
        }

        if (str_contains($name, 'inggris')) {
            return [
                ['She ... to school every day.', ['goes', 'go', 'going', 'gone']],
                ['The past form of "buy" is ...', ['bought', 'buyed', 'brought', 'buys']],
                ['The opposite of "difficult" is ...', ['easy', 'hard', 'heavy', 'slow']],
                ['I have lived here ... 2020.', ['since', 'for', 'at', 'on']],
                ['They ... watching a movie now.', ['are', 'is', 'am', 'be']],
            ];
        }

        return [
            ['Perangkat yang menjalankan instruksi program adalah ...', ['CPU', 'Monitor', 'Keyboard', 'Printer']],
            ['Kepanjangan dari RAM adalah ...', ['Random Access Memory', 'Read Access Memory', 'Run Active Memory', 'Rapid Application Mode']],
            ['Bahasa markup untuk struktur halaman web adalah ...', ['HTML', 'CSS', 'SQL', 'PHP']],
            ['Perintah SQL untuk mengambil data adalah ...', ['SELECT', 'INSERT', 'DELETE', 'DROP']],
            ['Alamat unik perangkat pada jaringan disebut ...', ['alamat IP', 'URL', 'port USB', 'nama berkas']],
        ];
    }
}
