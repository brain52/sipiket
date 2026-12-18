# 06 — HASIL AUDIT FUNGSIONALITAS & ALUR LOGIKA BISNIS
**Proyek:** Sistem Informasi SiPiket (`C:\xampp\htdocs\sipiket-app`)  
**Tanggal Audit:** 14 Desember 2026

---

## 1. Identifikasi Aktor & Matriks Hak Akses Aktual

Berdasarkan pemeriksaan gabungan pada `routes/web.php`, `RoleMiddleware.php`, pengecekan inline `abort_if(...)` di tiap Controller, serta kondisi kondisional `@if(...)` di Blade, sistem memiliki **4 peran fungsional** (yang direpresentasikan melalui 3 nilai kolom `users.role` + 1 relasi `classes.user_id`):

| Aktor / Peran | Representasi di Database | Hak Akses Aktual Berdasarkan Kode |
|---|---|---|
| **1. Administrator IT** | `users.role = 'admin'` | Akses penuh ke seluruh modul: Dashboard, CRUD Siswa + Import Excel, Manajemen Kelas & Wali Kelas, Reset Tahun Ajaran, CRUD User, Pengaturan GPS, Log Aktivitas, Backup DB, Rekap Absen Guru (semua guru), serta seluruh fitur Guru Piket. |
| **2. Guru Piket** | `users.role = 'piket'` | Dashboard (+ pengingat absen pribadi), Absen GPS pribadi, Lihat Daftar Siswa (*read-only*, tidak bisa tambah/edit/hapus siswa), Input & Hapus Absensi Siswa, Catat Keterlambatan + Cetak Dispensasi, Catat Pelanggaran, Buat & Cetak Surat Izin Keluar, Buku Tamu, Rekap Laporan (PDF/CSV), Broadcast WA. |
| **3. Guru Mata Pelajaran** | `users.role = 'guru'` (bukan Wali Kelas) | Dashboard (+ pengingat absen pribadi), Absen GPS pribadi & riwayat absen pribadi, Lihat & Input Absensi Siswa (semua kelas, tidak bisa hapus), Catat Pelanggaran Siswa, Lihat Profil & Cetak PDF Siswa (semua siswa), Ganti Password. |
| **4. Wali Kelas** | `users.role = 'guru'` **DAN** `users.id = classes.user_id` | Seluruh hak akses **Guru Mata Pelajaran** ditambah menu khusus **Laporan Kelasku** (`GET /laporan-kelasku`) yang merangkum kedisiplinan siswa di kelas binaannya. |

> **Temuan Sisa Role Usang (*Legacy Roles*)**:
> - `StudentController.php:22` masih memeriksa `if ($user->role == 'walikelas')` (yang tidak pernah terpenuhi karena di `UserController` role yang valid hanya `admin`, `piket`, `guru`, dan seorang guru biasa pun ditolak masuk ke `/students` oleh middleware `role:admin,piket`).
> - `AbsenceController.php:16, 30, 48` masih mencantumkan `'walikelas'` dan `'gurukelas'` di dalam `$allowedRoles`.

---

## 2. Pemetaan Alur Kerja Utama (Business Workflows)

```mermaid
flowchart LR
    subgraph Pagi["Operasional Pagi (06:30 - 07:30)"]
        G1["Guru / Piket Datang"] --> GPS["Clock-In GPS\n(>07:00 = Wajib Isi Alasan Telat)"]
        S1["Siswa Datang Terlambat"] --> Scan["Piket Scan QR NIS / Cari Siswa\n(/latenesses/create)"]
        Scan --> Disp["Cetak PDF Surat Dispensasi\nMasuk Kelas"]
    end

    subgraph KBM["Operasional Jam KBM (07:00 - 15:00)"]
        Abs["Guru/Piket Input Absen Kelas\n(Hadir / Sakit / Izin / Alpa)"] --> WA["Piket Generate & Kirim\nBroadcast WA per Kelas"]
        Pel["Guru/Piket Catat Pelanggaran\n(/violations/create)"]
        Izin["Piket Buat & Cetak Slip Izin\nKeluar / Pulang Cepat"]
        Tamu["Piket Catat Buku Tamu"]
    end

    subgraph Monitoring["Evaluasi & Akhir Tahun"]
        WK["Wali Kelas Pantau\nLaporan Kelasku & PDF Siswa"]
        Rek["Piket/Admin Ekspor PDF & CSV\nLaporan Bulanan"]
        Reset["Admin Klik Mulai Tahun Ajaran Baru\n(Arsip + Naik Kelas + Reset Wali)"]
    end

    Pagi --> KBM --> Monitoring
```

---

## 3. Analisis Mendalam Bug Fungsionalitas & Cacat Logika Bisnis

### 3.1 [FUNC-01] Kehilangan Data Absensi Harian Akibat Form Selalu Reset ke `"Hadir"` (Kritis bagi Operasional)
- **Lokasi:** `app/Http/Controllers/AbsenceController.php:28-43, 60-79` & `resources/views/absences/create.blade.php:164`
- **Alur Aktual:**
  1. Tabel `absences` dirancang dengan konsep *exception-based recording*: hanya menyimpan siswa yang **tidak hadir** (`Sakit`, `Izin`, `Alpa`). Jika status dikirim `'hadir'`, sistem menjalankan `Absence::where('student_id', $studentId)->where('date', $date)->delete()` (`baris 63`).
  2. Namun pada `AbsenceController::create()`, controller hanya mengambil daftar `Student::where('class_id', $selectedClass)->get()` **tanpa mengambil data `Absence` yang sudah tersimpan pada tanggal tersebut**.
  3. Di `absences/create.blade.php:164`, radio button `H` (`value="hadir"`) diberi atribut statis `checked` untuk **semua siswa**.
- **Skenario Kegagalan Nyata:**
  Jam ke-1, Guru Piket membuka kelas `X RPL 1` dan mencatat siswa **Ahmad = Sakit (Demam)**. Jam ke-3, Guru Mata Pelajaran membuka kelas `X RPL 1` untuk mencatat siswa **Budi = Izin (Dispensasi Lomba)**. Karena form me-reset status Ahmad kembali ke `H` (`checked`), saat Guru Mata Pelajaran menekan **Simpan Data Absensi**, data **Ahmad = Sakit langsung terhapus dari database**!
- **Tambahan Bug Minor:** Setelah `store()`, redirect ke `route('absences.create', ['class_id' => $request->class_id])` (`baris 84`) membuang parameter `date`, sehingga jika guru menginput absensi tanggal kemarin, halaman kembali terbuka pada tanggal hari ini.

### 3.2 [FUNC-02] Fitur Import Excel Siswa Gagal 100% (`StudentsImport.php`)
- **Lokasi:** `app/Imports/StudentsImport.php:14-19` & `app/Http/Controllers/StudentController.php:170-183`
- **Penyebab:** `StudentsImport` mengembalikan `new Student(['nis' => $row['nis'], 'name' => $row['nama'], 'class_room_id' => $row['id_kelas'], 'gender' => $row['gender']])`. Kolom di tabel `students` bernama **`class_id`**, bukan `class_room_id`. Eksekusi `INSERT` gagal karena `Unknown column 'class_room_id'` (atau `class_id` kosong), lalu ditangkap oleh `catch (\Exception $e)` yang selalu menampilkan pesan generik *"Gagal mengimport data! Pastikan format file Excel sudah benar"*—membuat Admin mengira file Excel-nya yang salah!
- **Kelemahan Tambahan:** Pengguna diminta menebak angka `id_kelas` (primary key internal DB) di dalam file Excel tanpa ada daftar referensi ID Kelas maupun template unduhan contoh Excel di modal import (`students/index.blade.php:228`).

### 3.3 [FUNC-03] Fitur Backup Database Gagal 100% Saat Config Cache Aktif (`BackupController.php`)
- **Lokasi:** `app/Http/Controllers/BackupController.php:24-31` & `bootstrap/cache/config.php`
- **Penyebab:** Memanggil `env('DB_DATABASE')`, `env('DB_USERNAME')`, `env('DB_PASSWORD')`, `env('DB_HOST')` di dalam controller. Karena `bootstrap/cache/config.php` ada di proyek, Laravel menonaktifkan pembacaan `.env` via helper `env()` di luar folder `config/` dan mengembalikan `null`. Seharusnya menggunakan `config('database.connections.mysql.database')`, dst.

### 3.4 [FUNC-04] Cacat Logika Kenaikan Kelas & Pengarsipan pada "Reset Tahun Ajaran Baru"
- **Lokasi:** `app/Http/Controllers/ClassRoomController.php:62-119` & `resources/views/class_rooms/index.blade.php:110-132`
- **Temuan Masalah Beruntun:**
  1. **Penanganan Siswa Lulus (Kelas XII)**: Baris 91 meng-update `class_id => null`. Selain melanggar constraint `NOT NULL` pada migration `students`, jika kolom dipaksa `NULL` di DB maka siswa alumni **tetap berstatus siswa aktif**: tetap dihitung dalam kartu **Total Siswa** di Dashboard, tetap muncul di dropdown input Keterlambatan/Pelanggaran/Surat Izin dengan keterangan `(-)` / `(Tanpa Kelas)`, dan tetap muncul di pencarian Data Siswa!
  2. **Pencocokan Nama Kelas berbasis `substr()` yang Rapuh**: Baris 85-88 mengubah `X...` menjadi `'XI' . substr($name, 1)` dan `XI...` menjadi `'XII' . substr($name, 2)`. Jika sekolah memiliki kelas `X RPL 3` tetapi belum membuat kelas `XI RPL 3` (terlebih **aplikasi tidak punya fitur Tambah Kelas!**), maka `$nextClass` bernilai `null` dan siswa `X RPL 3` **tidak naik kelas sama sekali tanpa pesan peringatan**—bercampur dengan siswa baru kelas X!
  3. **Pengarsipan (`is_archived`) Setengah Matang**: `resetTahunAjaran` meng-set `is_archived = 1` pada `absences`, `latenesses`, dan `violations` (tidak termasuk `student_permits` dan `teacher_attendances`), tetapi **hanya `DashboardController` yang memfilter `where('is_archived', 0)`**! Halaman **Profil Siswa** (`StudentController@show`), **PDF Siswa** (`StudentController@exportPdf`), **Laporan Kelasku** (`WaliKelasController@index`), dan **Riwayat Absensi** (`AbsenceController@index`) tetap menampilkan dan menjumlahkan data tahun-tahun sebelumnya. Ini bertentangan langsung dengan teks peringatan modal di `class_rooms/index.blade.php:116` (*"2. Mereset poin siswa menjadi 0"*).

### 3.5 [FUNC-05] Modul PJJ (`PjjAttendanceController`) Bertabrakan dengan Semantik Tabel `absences`
- **Lokasi:** `app/Http/Controllers/PjjAttendanceController.php:54-61`
- **Masalah:** Menyimpan siswa yang hadir Zoom ke tabel `absences` dengan `'status' => 'Hadir'`. Padahal di seluruh modul lain, **setiap baris di tabel `absences` dihitung sebagai ketidakhadiran** (`Total Tidak Hadir`), bahkan di `absences/index.blade.php:99-105` dan `reports/index.blade.php:222-228` blok `@else` melabeli setiap status selain `'Sakit'` dan `'Izin'` sebagai badge merah **`Alpa`**!

### 3.6 [FUNC-06] Ketidaklengkapan Siklus CRUD & Koreksi Kesalahan Input Petugas
Dalam operasional nyata di meja piket, kesalahan klik siswa sangat sering terjadi. Namun pada implementasi saat ini:
- **Keterlambatan (`Lateness`)**: Hanya ada `create`, `store`, `print`. **Tidak ada fitur hapus atau edit** jika petugas salah memilih nama siswa saat terburu-buru di gerbang pagi!
- **Pelanggaran (`Violation`)**: Hanya ada `create`, `store`. **Tidak ada halaman daftar pelanggaran tersendiri, tidak ada input poin (`points` selalu 0), dan tidak ada fitur edit maupun hapus**!
- **Surat Izin Keluar (`StudentPermit`)**: Hanya ada `index`, `create`, `store`, `print`. **Tidak ada tombol konfirmasi siswa sudah kembali** (untuk mengisi/memperbarui `return_time` aktual pada izin `keluar_sebentar`) dan tidak ada fitur hapus/batal surat izin.
- **Buku Tamu (`GuestBook`)**: Hanya ada `index` dan `store`. Mengosongkan kolom *Instansi* menyebabkan **error SQL 500** (`Column 'institution' cannot be null`), nomor HP tamu tidak ada di form input, dan daftar tamu halaman ke-2 dst. tidak bisa diakses karena link pagination tidak ditampilkan.
- **Manajemen Kelas (`ClassRoom`)**: Hanya ada `index`, `edit`, `update`. **Admin tidak bisa menambah kelas baru atau menghapus kelas** dari antarmuka web.

### 3.7 [FUNC-07] Bug Filter Query pada Broadcast WhatsApp & Laporan
1. **Broadcast WhatsApp (`BroadcastController.php:25-28`)**:
   ```php
   $absencesToday = Absence::with('student')
       ->whereDate('date', $today)
       ->orWhereDate('created_at', $today)
       ->get();
   ```
   Penggunaan `orWhereDate('created_at', $today)` menyebabkan absensi susulan untuk tanggal kemarin yang baru diinput pagi ini ikut diumumkan sebagai siswa tidak hadir hari ini.
2. **Jam Kedatangan di Tabel Laporan (`reports/index.blade.php:172`)**:
   Menampilkan `\Carbon\Carbon::parse($l->created_at)->format('H:i:s')` alih-alih kolom `$l->time_in`.
3. **Panjang Karakter Pelanggaran (`ViolationController.php:27` vs Migration)**:
   Validasi mengizinkan `max:1000` karakter, tetapi kolom `violations.violation_type` di migration bertipe `VARCHAR(255)`. Deskripsi panjang (>255 karakter) akan gagal disimpan dengan SQL error `1406 Data too long`.
4. **Panjang Karakter Nama Siswa (`StudentController.php:79, 136` vs Migration)**:
   Validasi mengizinkan `max:255`, tetapi kolom `students.name` bertipe `VARCHAR(100)`.

---

## 4. Daftar Pertanyaan Konfirmasi Aturan Bisnis untuk Pemilik Proyek

Sesuai pedoman audit, hal-hal berikut tidak diasumsikan sendiri dan perlu dikonfirmasi kepada pemilik proyek sebelum tahap perbaikan:
1. **Aturan Kelulusan & Alumni**: Saat *Reset Tahun Ajaran Baru*, apakah siswa kelas XII seharusnya dipindahkan ke status `is_alumni = 1` / `status = 'lulus'` (sehingga tidak lagi dihitung sebagai siswa aktif namun riwayatnya tetap tersimpan), atau dihapus/dipindahkan ke tabel alumni?
2. **Aturan Bobot Poin Pelanggaran**: Apakah sistem poin (`violations.points`) memang ingin diaktifkan (mis. melalui master jenis pelanggaran beserta bobot poin otomatis, atau input angka poin manual oleh petugas), atau cukup berupa pencatatan frekuensi pelanggaran?
3. **Hak Akses Guru Mata Pelajaran terhadap Profil Siswa**: Apakah Guru biasa (non-Wali Kelas) memang diizinkan melihat dan mencetak PDF profil kedisiplinan seluruh siswa di semua kelas, atau seharusnya dibatasi hanya untuk Wali Kelas kelas bersangkutan + Guru Piket/BK + Admin?
4. **Kelanjutan Modul PJJ (`PjjAttendanceController`)**: Apakah fitur Portal Absensi PJJ dengan foto selfie masih dibutuhkan untuk dikembangkan lebih lanjut (pada tabel terpisah agar tidak merusak tabel ketidakhadiran `absences`), atau merupakan fitur eksperimen yang sebaiknya dihapus?
5. **Penugasan Wali Kelas**: Apakah 1 orang Guru secara aturan sekolah hanya boleh menjadi Wali Kelas untuk maksimal 1 kelas pada satu tahun ajaran?
