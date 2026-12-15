# SIAKAD SMK — Sistem Informasi Akademik Sekolah

Aplikasi web Sistem Informasi Akademik Sekolah Menengah Kejuruan (**SIAKAD SMK**) berbasis **Laravel 13** yang mengintegrasikan pengelolaan data akademik, Learning Management System (LMS), Computer Based Test (CBT), serta administrasi pembayaran SPP.

---

## Fitur - Fitur Utama

### 1. Autentikasi, Hak Akses, dan Dashboard
Mengatur siapa yang boleh masuk dan apa yang boleh dilakukan.
- **Login**: masuk dengan email dan password atau akun Google. dengan fitur ingat saya serta lupa dan reset password. Akun dibuat oleh Admin; tidak ada pendaftaran mandiri.
- **Role dan permission**: lima role (Superadmin, Admin, Staf, Guru, Siswa) dengan permission rinci per modul menggunakan Spatie Laravel Permission; role dan permission dapat diubah melalui halaman Role.
- **Dashboard per role**: dashboard terpisah untuk Superadmin, Admin, Guru, dan Siswa, berisi ringkasan data, jadwal, ujian, dan akses cepat.
- **Notifikasi, profil, dan kartu identitas**: ikon lonceng dengan penanda belum dibaca, halaman profil (ganti foto dan password), serta unduhan kartu identitas dalam PDF.

### 2. Master Data
Data dasar yang menjadi acuan seluruh modul.
- **Tahun ajaran dan semester**: hanya satu tahun ajaran dan satu semester aktif pada satu waktu.
- **Mata pelajaran, jurusan, dan jam pelajaran**: mata pelajaran dengan KKM dan bobot nilai, jurusan dengan singkatan untuk penamaan kelas, serta slot jam pelajaran termasuk istirahat.
- **Siswa dan guru**: pengelolaan biodata dengan foto profil, status, dan impor massal dari file menggunakan template.

### 3. Manajemen Akademik
Penataan kelas, pengajar, dan jadwal.
- **Kelas**: dengan format nama [Tingkat] [Singkatan Jurusan] [Nomor], wali kelas, dan penempatan siswa.
- **Penugasan mengajar**: menghubungkan kelas, mata pelajaran, guru pengampu, dan target JP per minggu.
- **Jadwal pelajaran**: penyusunan jadwal mingguan dengan seret-dan-lepas, validasi bentrok kelas dan guru, penanda slot istirahat, serta progres pemenuhan target JP.

### 4. Presensi
Pencatatan kehadiran siswa berdasarkan sesi pelajaran.
- **Sesi presensi**: guru membuka sesi dari jadwal dan mencatat status Hadir, Sakit, Izin, atau Alpa untuk tiap siswa.
- **Rekap**: rekap kehadiran menjadi dasar rekap ketidakhadiran pada rapor dan evaluasi kenaikan kelas.

### 5. Penilaian, Rapor, dan Kenaikan Kelas
Alur nilai dari guru hingga keputusan akhir tahun.
- **Penilaian**: komponen nilai berasal dari asesmen yang dapat diambil otomatis dari tugas LMS yang terbit dan ujian CBT UTS/UAS yang telah diumumkan. Guru mengatur kebijakan penilaian (KKM dan bobot keaktifan, pelajaran, ujian, serta bobot UTS dan UAS), dapat mengoreksi nilai atau membebaskan siswa dari suatu asesmen disertai alasan, lalu mengajukan nilai yang mengunci data.
- **Rapor digital**: Wali Kelas menyiapkan dan menerbitkan rapor setelah seluruh nilai mata pelajaran diajukan. Rapor menyimpan salinan identitas, nilai, KKM, rekap presensi, dan catatan wali. Rapor dapat dibuka kembali dengan alasan dan tercatat sebagai revisi.
- **Kenaikan kelas dan kelulusan**: sistem memberi rekomendasi berdasarkan jumlah mata pelajaran tidak tuntas dan persentase Alpa (batas dapat diatur), lalu keputusan final diterapkan pada semester genap dengan menempatkan siswa ke kelas tahun berikutnya atau mengubah status menjadi lulus.

### 6. Learning Management System (LMS)
Pembelajaran digital asinkron antara guru dan siswa.
- **Ruang pembelajaran**: terbentuk otomatis untuk setiap kombinasi kelas dan mata pelajaran dari data penugasan.
- **Materi**: berupa catatan teks, file lampiran, dan tautan; dapat disimpan sebagai draf atau langsung diterbitkan.
- **Tugas pilihan ganda**: dengan tenggat, pengacakan soal dan pilihan per siswa, penilaian otomatis, serta daftar pengumpulan untuk guru.

### 7. Computer Based Test (CBT)
Ujian online yang dikelola Admin.
- **Pengelolaan ujian**: pembuatan ujian, kategori (UTS, UAS, atau lainnya), bank soal pilihan ganda, kelas peserta, jadwal buka dan tutup, serta token ujian.
- **Sesi ujian siswa**: timer mengikuti waktu server, soal dan pilihan diacak per siswa, jawaban disimpan berkala dalam bentuk paket (batch), dan sesi dapat dilanjutkan setelah terputus.
- **Deteksi pelanggaran**: peringatan dicatat saat siswa keluar dari fullscreen atau berpindah halaman; pada kelipatan 5 peringatan siswa dikeluarkan dari sesi dan perlu memasukkan token untuk melanjutkan.
- **Penilaian dan pengumuman**: penilaian otomatis, pengumuman hasil oleh Admin, serta halaman hasil dan statistik.

### 8. Keuangan: SPP
Penagihan dan pembayaran SPP secara online.
- **Tarif dan tagihan**: Admin atau Staf menetapkan tarif SPP, menugaskannya ke siswa, lalu menerbitkan tagihan per periode secara massal; tagihan dapat dibatalkan dengan alasan.
- **Pembayaran**: siswa membayar tagihan melalui checkout Xendit; status pembayaran diperbarui lewat webhook dan dapat direkonsiliasi manual bila hasilnya belum pasti.
- **Laporan**: laporan tagihan dan transaksi SPP serta notifikasi tagihan baru kepada siswa.

### 9. Audit dan Integritas Data
Menjaga data tetap konsisten dan dapat ditelusuri.
- **Audit log**: perubahan penting pada nilai, rapor, kenaikan kelas, dan keuangan dicatat beserta pelaku, waktu, dan alasan.
- **Konsistensi**: proses kritis (pengajuan nilai, penerbitan rapor, pembayaran) berjalan dalam transaksi database dengan penguncian baris, dan relasi data memakai foreign key yang membatasi penghapusan.

---

## Cara menjalankan Website

1. **Clone repository dan masuk ke direktori project:**
   ```bash
   git clone https://github.com/kelompok-projek-akhir-PBP/siakad
   cd siakad
   ```
2. **Install dependencies:**
   ```bash
   composer install
   npm install
   ```
3. **Setup environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. **Siapkan database:**
   
   Opsi A (SQLite, bawaan): buat file database kosong.
   ```bash
   touch database/database.sqlite
   ```

   Opsi B (MySQL): buat database kosong, lalu ubah pengaturan berikut pada file .env.
   ```bash
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=nama_database
   DB_USERNAME=root
   DB_PASSWORD=
   ```
5. ** Migrasi database dan isi data simulasi (termasuk akun demo):**
   ```bash
   php artisan migrate --seed
   ```
6. **Jalankan aplikasi (server Laravel, Vite, dan proses pendukung berjalan bersamaan):**
   ```bash
   composer run dev
   ```

---

## Screenshot Tampilan Website
**Halaman Login**
