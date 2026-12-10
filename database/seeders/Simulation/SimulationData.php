<?php

namespace Database\Seeders\Simulation;

use App\Models\AcademicYear;
use App\Models\AppNotification;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

/**
 * Sumber data tunggal untuk seluruh seeder simulasi.
 * Ubah angka/nama di sini kalau mau skenario lain.
 */
final class SimulationData
{
    public const PASSWORD = 'password';

    public const ACTIVE_YEAR = '2026/2027';
    public const PREVIOUS_YEAR = '2025/2026';
    public const ACTIVE_SEMESTER = 'ganjil';

    public const STUDENTS_PER_CLASS = 10;

    /** nama => [mulai, selesai, [tipe => [mulai, selesai]]] */
    public const YEARS = [
        '2025/2026' => ['2025-07-14', '2026-06-27', [
            'ganjil' => ['2025-07-14', '2025-12-20'],
            'genap' => ['2026-01-05', '2026-06-27'],
        ]],
        '2026/2027' => ['2026-07-13', '2027-06-26', [
            'ganjil' => ['2026-07-13', '2026-12-19'],
            'genap' => ['2027-01-04', '2027-06-26'],
        ]],
    ];

    /** key => [nilai, deskripsi] */
    public const SETTINGS = [
        'school_name' => ['SMK Negeri Simulasi', 'Identitas sekolah pada rapor'],
        'default_weight_activity' => ['20', 'Bobot default nilai keaktifan (%)'],
        'default_weight_lesson' => ['40', 'Bobot default nilai pelajaran (%)'],
        'default_weight_exam' => ['40', 'Bobot default nilai CBT (%)'],
        'cbt_warning_limit' => ['5', 'Kelipatan peringatan untuk mengeluarkan siswa dari sesi'],
        'cbt_long_exam_hours' => ['4', 'Batas jam yang memicu konfirmasi durasi panjang'],
    ];

    /** singkatan => [nama, aktif] */
    public const MAJORS = [
        'RPL' => ['Rekayasa Perangkat Lunak', true],
        'TKJ' => ['Teknik Komputer dan Jaringan', true],
        'AKL' => ['Akuntansi dan Keuangan Lembaga', true],   // aktif, belum punya kelas
        'MM' => ['Multimedia', false],                       // nonaktif, uji filter
    ];

    /** key => [nama, deskripsi, kkm, [keaktifan, pelajaran, ujian], aktif] */
    public const SUBJECTS = [
        'agama' => ['Pendidikan Agama dan Budi Pekerti', 'Pembentukan akhlak, ibadah, dan nilai keagamaan dalam kehidupan sehari-hari.', 75, [20, 40, 40], true],
        'pancasila' => ['Pendidikan Pancasila', 'Nilai Pancasila, UUD 1945, Bhinneka Tunggal Ika, dan NKRI.', 75, [20, 40, 40], true],
        'bindo' => ['Bahasa Indonesia', 'Keterampilan membaca, menulis, berbicara, dan menyimak berbagai teks.', 75, [20, 30, 50], true],
        'mtk' => ['Matematika', 'Aljabar, geometri, statistika, dan penalaran matematis.', 70, [20, 30, 50], true],
        'bing' => ['Bahasa Inggris', 'Komunikasi lisan dan tulis dalam bahasa Inggris untuk dunia kerja.', 75, [20, 30, 50], true],
        'pjok' => ['Pendidikan Jasmani, Olahraga, dan Kesehatan', 'Kebugaran jasmani, permainan olahraga, dan pola hidup sehat.', 75, [40, 40, 20], true],
        'info' => ['Informatika', 'Berpikir komputasional, algoritma, dan literasi digital.', 75, [20, 30, 50], true],
        'sejarah' => ['Sejarah', 'Sejarah Indonesia dari masa praaksara hingga kemerdekaan.', 75, [20, 40, 40], true],
        'dppl' => ['Dasar-dasar Pengembangan Perangkat Lunak', 'Logika pemrograman, algoritma dasar, dan siklus pengembangan perangkat lunak.', 78, [10, 40, 50], true],
        'basdat' => ['Basis Data', 'Perancangan tabel, relasi, dan query SQL dasar.', 78, [10, 40, 50], true],
        'pweb' => ['Pemrograman Web', 'HTML, CSS, JavaScript, dan dasar PHP untuk aplikasi web.', 78, [10, 40, 50], true],
        'pbo' => ['Pemrograman Berorientasi Objek', 'Kelas, objek, pewarisan, dan enkapsulasi.', 78, [10, 40, 50], true],
        'dtjk' => ['Dasar-dasar Teknik Jaringan Komputer', 'Perangkat jaringan, pengkabelan, dan konsep dasar komunikasi data.', 78, [10, 40, 50], true],
        'siskom' => ['Sistem Komputer', 'Arsitektur komputer, sistem bilangan, dan perakitan PC.', 78, [10, 40, 50], true],
        'asj' => ['Administrasi Sistem Jaringan', 'Instalasi dan konfigurasi layanan server jaringan.', 78, [10, 40, 50], true],
        'wan' => ['Teknologi Jaringan Berbasis Luas (WAN)', 'Routing, VLAN, dan koneksi antarjaringan.', 78, [10, 40, 50], true],
        'seni' => ['Seni Budaya', 'Apresiasi dan kreasi seni rupa, musik, tari, dan teater.', 75, [20, 40, 40], true],   // belum dipakai, uji hapus
        'prakarya' => ['Prakarya dan Kewirausahaan', 'Mapel nonaktif untuk uji filter dropdown.', 75, [20, 40, 40], false],
    ];

    /** Mapel umum semua kelas: key => JP per minggu */
    public const COMMON_CURRICULUM = [
        'agama' => 3, 'pancasila' => 2, 'bindo' => 3, 'mtk' => 4,
        'bing' => 3, 'pjok' => 2, 'info' => 2, 'sejarah' => 2,
    ];

    /** Mapel kejuruan per "tingkat-jurusan" */
    public const MAJOR_CURRICULUM = [
        '10-RPL' => ['dppl' => 6, 'basdat' => 4],
        '11-RPL' => ['pweb' => 6, 'pbo' => 4],
        '10-TKJ' => ['dtjk' => 6, 'siskom' => 4],
        '11-TKJ' => ['asj' => 6, 'wan' => 4],
    ];

    /** Mapel kejuruan utama: dapat materi & tugas draf di LMS */
    public const MAIN_PRODUCTIVE = ['dppl', 'pweb', 'dtjk', 'asj'];

    /** key guru => [nama, L/P, status]. Email: guru.{key}@gmail.com */
    public const TEACHERS = [
        'agama' => ['Ahmad Fauzi, S.Pd.I.', 'L', 'aktif'],
        'pancasila' => ['Dewi Lestari, S.Pd.', 'P', 'aktif'],
        'bindo' => ['Sri Wahyuni, S.Pd.', 'P', 'aktif'],
        'mtk10' => ['Budi Santoso, S.Pd.', 'L', 'aktif'],
        'mtk11' => ['Rina Marlina, S.Pd.', 'P', 'aktif'],
        'bing' => ['Maya Anggraini, S.Pd.', 'P', 'aktif'],
        'pjok' => ['Agus Setiawan, S.Pd.', 'L', 'aktif'],
        'info' => ['Hendra Gunawan, S.Kom.', 'L', 'aktif'],
        'sejarah' => ['Nur Aini, S.Pd.', 'P', 'aktif'],
        'dppl' => ['Eko Prasetyo, S.Kom.', 'L', 'aktif'],
        'basdat' => ['Fitri Handayani, S.Kom.', 'P', 'aktif'],
        'pweb' => ['Rizky Ramadhan, S.Kom.', 'L', 'aktif'],
        'pbo' => ['Lina Kartika, S.Kom.', 'P', 'aktif'],
        'dtjk' => ['Joko Susilo, S.T.', 'L', 'aktif'],
        'siskom' => ['Wulan Sari, S.T.', 'P', 'aktif'],
        'asj' => ['Dimas Saputra, S.Kom.', 'L', 'aktif'],
        'wan' => ['Yusuf Hidayat, S.T.', 'L', 'aktif'],
        'cadangan' => ['Indah Permatasari, S.Pd.', 'P', 'aktif'],      // tanpa penugasan
        'nonaktif' => ['Bambang Haryanto, S.Pd.', 'L', 'tidak_aktif'], // uji login nonaktif
    ];

    public const CLASSES = [
        ['code' => '10rpl1', 'label' => '10 RPL 1', 'grade' => 10, 'major' => 'RPL', 'number' => 1, 'homeroom' => 'dppl'],
        ['code' => '10rpl2', 'label' => '10 RPL 2', 'grade' => 10, 'major' => 'RPL', 'number' => 2, 'homeroom' => 'basdat'],
        ['code' => '10tkj1', 'label' => '10 TKJ 1', 'grade' => 10, 'major' => 'TKJ', 'number' => 1, 'homeroom' => 'dtjk'],
        ['code' => '11rpl1', 'label' => '11 RPL 1', 'grade' => 11, 'major' => 'RPL', 'number' => 1, 'homeroom' => 'pweb'],
        ['code' => '11tkj1', 'label' => '11 TKJ 1', 'grade' => 11, 'major' => 'TKJ', 'number' => 1, 'homeroom' => 'asj'],
    ];

    /** Kelas tahun lalu (riwayat) untuk siswa kelas 11 sekarang */
    public const PREVIOUS_CLASSES = [
        ['label' => '10 RPL 1', 'grade' => 10, 'major' => 'RPL', 'number' => 1, 'homeroom' => 'pbo', 'students_of' => '11rpl1'],
        ['label' => '10 TKJ 1', 'grade' => 10, 'major' => 'TKJ', 'number' => 1, 'homeroom' => 'wan', 'students_of' => '11tkj1'],
    ];

    /** Sengaja tidak dijadwalkan, untuk uji indikator "JP kurang" */
    public const UNSCHEDULED = ['11tkj1' => 'sejarah'];

    /** slot_number => [mulai, selesai, istirahat, label] */
    public const PERIOD_SLOTS = [
        1 => ['07:00', '07:45', false, 'Jam ke-1'],
        2 => ['07:45', '08:30', false, 'Jam ke-2'],
        3 => ['08:30', '09:15', false, 'Jam ke-3'],
        4 => ['09:15', '10:00', false, 'Jam ke-4'],
        5 => ['10:00', '10:15', true, 'Istirahat 1'],
        6 => ['10:15', '11:00', false, 'Jam ke-5'],
        7 => ['11:00', '11:45', false, 'Jam ke-6'],
        8 => ['11:45', '12:30', false, 'Jam ke-7'],
        9 => ['12:30', '13:00', true, 'Istirahat 2'],
        10 => ['13:00', '13:45', false, 'Jam ke-8'],
        11 => ['13:45', '14:30', false, 'Jam ke-9'],
    ];

    /** Rangkaian slot pelajaran yang tidak terpotong istirahat */
    public const LESSON_SEGMENTS = [[1, 2, 3, 4], [6, 7, 8], [10, 11]];

    /** Senin sampai Jumat */
    public const SCHOOL_DAYS = [1, 2, 3, 4, 5];

    /** email => [nis, nama, L/P, jurusan, status] */
    public const EXTRA_STUDENTS = [
        'siswa.baru.01@gmail.com' => ['20269901', 'Raditya Pamungkas', 'L', 'RPL', 'aktif'],
        'siswa.baru.02@gmail.com' => ['20269902', 'Salsabila Putri', 'P', 'TKJ', 'aktif'],
        'siswa.nonaktif.01@gmail.com' => ['20259903', 'Gilang Mahendra', 'L', 'RPL', 'tidak_aktif'],
        'alumni.01@gmail.com' => ['20239904', 'Anisa Rahmawati', 'P', 'TKJ', 'lulus'],
    ];

    public const MALE_NAMES = ['Andi', 'Bagus', 'Dimas', 'Fajar', 'Galih', 'Hafiz', 'Ilham', 'Kevin', 'Naufal', 'Rafi', 'Raka', 'Yoga', 'Arya', 'Bayu', 'Farhan'];
    public const FEMALE_NAMES = ['Aulia', 'Bunga', 'Citra', 'Dinda', 'Elsa', 'Fitria', 'Intan', 'Kirana', 'Nadia', 'Putri', 'Salsa', 'Tiara', 'Zahra', 'Alya', 'Nabila'];
    public const LAST_NAMES = ['Pratama', 'Saputra', 'Wijaya', 'Ramadhani', 'Kusuma', 'Hidayat', 'Nugroho', 'Permana', 'Lestari', 'Maharani', 'Setiawan', 'Utami', 'Firmansyah', 'Anggraini', 'Purnamasari'];
    public const BIRTH_PLACES = ['Surabaya', 'Sidoarjo', 'Gresik', 'Malang', 'Mojokerto', 'Pasuruan'];

    /** [teks, [A, B, C, D], index kunci] */
    public const QUESTION_BANKS = [
        'mtk' => [
            ['Hasil dari 12 x 8 adalah ...', ['86', '96', '104', '108'], 1],
            ['Akar kuadrat dari 144 adalah ...', ['10', '11', '12', '14'], 2],
            ['Jika 3x + 5 = 20, maka nilai x adalah ...', ['3', '4', '5', '6'], 2],
            ['Keliling persegi dengan sisi 9 cm adalah ...', ['18 cm', '27 cm', '36 cm', '81 cm'], 2],
            ['Nilai dari 2 pangkat 5 adalah ...', ['10', '16', '25', '32'], 3],
            ['Hasil dari 3/4 + 1/4 adalah ...', ['1/2', '1', '4/8', '3/8'], 1],
            ['Luas segitiga dengan alas 10 cm dan tinggi 6 cm adalah ...', ['16 cm2', '30 cm2', '60 cm2', '120 cm2'], 1],
            ['Median dari data 2, 4, 6, 8, 10 adalah ...', ['4', '5', '6', '8'], 2],
            ['25% dari 200 adalah ...', ['25', '40', '50', '75'], 2],
            ['Hasil dari -7 + 12 adalah ...', ['-19', '-5', '5', '19'], 2],
        ],
        'info' => [
            ['Kepanjangan dari CPU adalah ...', ['Central Processing Unit', 'Computer Personal Unit', 'Central Program Utility', 'Control Processing Unit'], 0],
            ['Bilangan biner 1010 sama dengan desimal ...', ['8', '9', '10', '12'], 2],
            ['Perangkat yang berfungsi sebagai alat input adalah ...', ['Monitor', 'Printer', 'Keyboard', 'Speaker'], 2],
            ['Bahasa untuk menyusun struktur halaman web adalah ...', ['CSS', 'HTML', 'SQL', 'PHP'], 1],
            ['Protokol untuk mengakses web secara aman adalah ...', ['HTTP', 'FTP', 'HTTPS', 'SMTP'], 2],
            ['Perintah SQL untuk mengambil data dari tabel adalah ...', ['INSERT', 'SELECT', 'UPDATE', 'DELETE'], 1],
            ['Urutan langkah penyelesaian masalah secara logis disebut ...', ['Algoritma', 'Database', 'Jaringan', 'Kompilasi'], 0],
            ['Memori yang isinya hilang saat komputer dimatikan adalah ...', ['ROM', 'Hard disk', 'RAM', 'SSD'], 2],
            ['Alamat unik perangkat dalam jaringan disebut ...', ['MAC', 'IP Address', 'URL', 'Domain'], 1],
            ['Ekstensi file untuk dokumen PDF adalah ...', ['.doc', '.pdf', '.txt', '.xls'], 1],
        ],
        'bing' => [
            ['She ___ to school every day.', ['go', 'goes', 'going', 'gone'], 1],
            ['The antonym of "expensive" is ...', ['cheap', 'costly', 'rich', 'big'], 0],
            ['I have lived here ___ 2020.', ['for', 'since', 'at', 'on'], 1],
            ['The past tense of "buy" is ...', ['buyed', 'bought', 'brought', 'buys'], 1],
            ['They ___ playing football now.', ['is', 'am', 'are', 'be'], 2],
            ['The synonym of "begin" is ...', ['end', 'start', 'stop', 'finish'], 1],
            ['If it rains, we ___ at home.', ['stay', 'will stay', 'stayed', 'staying'], 1],
            ['The book is ___ the table.', ['in', 'on', 'at', 'to'], 1],
            ['The plural form of "child" is ...', ['childs', 'childes', 'children', 'childrens'], 2],
            ['What time ___ it?', ['are', 'is', 'do', 'does'], 1],
        ],
        'rpl' => [
            ['Tipe data untuk bilangan desimal adalah ...', ['int', 'float', 'char', 'boolean'], 1],
            ['Struktur berikut yang termasuk perulangan adalah ...', ['if', 'for', 'switch', 'else'], 1],
            ['Perintah SQL untuk membuat tabel adalah ...', ['CREATE TABLE', 'MAKE TABLE', 'NEW TABLE', 'ADD TABLE'], 0],
            ['Simbol komentar satu baris pada JavaScript adalah ...', ['//', '<!--', '**', '%%'], 0],
            ['Kolom yang mengidentifikasi setiap baris secara unik disebut ...', ['Foreign key', 'Primary key', 'Index', 'View'], 1],
        ],
        'tkj' => [
            ['Kabel straight digunakan untuk menghubungkan ...', ['PC ke switch', 'PC ke PC', 'Switch ke switch', 'Router ke router'], 0],
            ['Perangkat yang menghubungkan jaringan berbeda adalah ...', ['Hub', 'Switch', 'Router', 'Repeater'], 2],
            ['Subnet mask default kelas C adalah ...', ['255.0.0.0', '255.255.0.0', '255.255.255.0', '255.255.255.255'], 2],
            ['Perintah untuk mengecek koneksi ke host lain adalah ...', ['ping', 'ipconfig', 'tracert', 'netstat'], 0],
            ['Topologi yang semua perangkatnya terhubung ke satu pusat adalah ...', ['Bus', 'Ring', 'Star', 'Mesh'], 2],
        ],
    ];

    // ---------------------------------------------------------------------
    // Helper
    // ---------------------------------------------------------------------

    public static function curriculumFor(array $class): array
    {
        return self::COMMON_CURRICULUM + self::MAJOR_CURRICULUM[$class['grade'].'-'.$class['major']];
    }

    public static function teacherKeyFor(string $subjectKey, int $grade): string
    {
        return $subjectKey === 'mtk' ? 'mtk'.$grade : $subjectKey;
    }

    public static function subjectKeyByName(string $name): ?string
    {
        foreach (self::SUBJECTS as $key => $subject) {
            if ($subject[0] === $name) {
                return $key;
            }
        }

        return null;
    }

    /** Pecah JP mingguan menjadi blok, misal 6 => [2,2,2], 3 => [2,1] */
    public static function blocksFor(int $jp): array
    {
        $blocks = array_fill(0, intdiv($jp, 2), 2);
        if ($jp % 2 === 1) {
            $blocks[] = 1;
        }

        return $blocks;
    }

    public static function teacherEmail(string $key): string
    {
        return "guru.{$key}@gmail.com";
    }

    public static function studentEmail(string $classCode, int $n): string
    {
        return sprintf('siswa.%s.%02d@gmail.com', $classCode, $n);
    }

    public static function studentName(int $seq, string $gender): string
    {
        $first = $gender === 'L' ? self::MALE_NAMES : self::FEMALE_NAMES;

        return $first[$seq % count($first)].' '.self::LAST_NAMES[($seq * 7) % count(self::LAST_NAMES)];
    }

    public static function passwordHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make(self::PASSWORD);
    }

    /** Buat/perbarui akun dengan password "password" dan satu role */
    public static function account(string $email, string $name, string $role): User
    {
        $user = User::updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => self::passwordHash()]
        );
        $user->syncRoles([$role]);

        return $user;
    }

    public static function activeYear(): AcademicYear
    {
        return AcademicYear::where('name', self::ACTIVE_YEAR)->firstOrFail();
    }

    public static function activeSemester(): Semester
    {
        return Semester::where('academic_year_id', self::activeYear()->id)
            ->where('type', self::ACTIVE_SEMESTER)
            ->firstOrFail();
    }

    public static function major(string $abbr): Major
    {
        return Major::where('abbrevation', $abbr)->firstOrFail();
    }

    public static function subject(string $key): Subject
    {
        return Subject::where('name', self::SUBJECTS[$key][0])->firstOrFail();
    }

    public static function teacher(string $key): Teacher
    {
        return Teacher::whereHas('user', fn ($q) => $q->where('email', self::teacherEmail($key)))->firstOrFail();
    }

    public static function classByCode(string $code): array
    {
        return collect(self::CLASSES)->firstWhere('code', $code);
    }

    public static function classroom(array $class, string $yearName = self::ACTIVE_YEAR): Classroom
    {
        return Classroom::query()
            ->whereHas('academic_year', fn ($q) => $q->where('name', $yearName))
            ->where('major_id', self::major($class['major'])->id)
            ->where('grade_level', $class['grade'])
            ->where('class_number', $class['number'])
            ->firstOrFail();
    }

    /** Siswa sebuah kelas aktif, urut NIS (index 0 = siswa .01) */
    public static function studentsOf(string $code): Collection
    {
        return Student::query()
            ->whereIn('user_id', User::where('email', 'like', "siswa.{$code}.%")->select('id'))
            ->orderBy('nis')
            ->get(['id', 'user_id', 'nis', 'name', 'status'])
            ->values();
    }

    /** Simpan model dengan created_at/updated_at tertentu */
    public static function stamp(Model $model, CarbonInterface $at): Model
    {
        $model->created_at = $at;
        $model->updated_at = $at;
        $model->save();

        return $model;
    }

    /** Pilih jawaban: benar sesuai peluang $skill (%), 5% dikosongkan */
    public static function pickOption(Collection $options, int $skill): ?Model
    {
        $roll = mt_rand(1, 100);

        if ($roll > 95) {
            return null;
        }

        if ($roll <= $skill) {
            return $options->firstWhere('is_correct', true);
        }

        $wrong = $options->where('is_correct', false)->values();

        return $wrong->get(mt_rand(0, $wrong->count() - 1));
    }

    /** Insert notifikasi massal. $readRatio = porsi yang sudah dibaca (0..1) */
    public static function notify(iterable $userIds, string $type, string $title, string $message, string $refType, int $refId, CarbonInterface $at, float $readRatio = 0.0): void
    {
        $rows = [];

        foreach (collect($userIds)->values() as $i => $userId) {
            $read = $readRatio > 0 && (($i * 37) % 100) < $readRatio * 100;
            $readAt = $at->copy()->addHours(2);

            $rows[] = [
                'user_id' => (int) $userId,
                'type' => $type,
                'title' => mb_strimwidth($title, 0, 150, '...'),
                'message' => mb_strimwidth($message, 0, 255, '...'),
                'ref_type' => $refType,
                'ref_id' => $refId,
                'read_at' => ($read && $readAt->lessThan(now())) ? $readAt : null,
                'created_at' => $at,
                'updated_at' => $at,
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            AppNotification::insert($chunk);
        }
    }
}
