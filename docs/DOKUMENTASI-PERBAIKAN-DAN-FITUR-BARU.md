# DOKUMENTASI LENGKAP PERBAIKAN, PENGUATAN KEAMANAN, DAN PENGEMBANGAN FITUR BARU
**Proyek:** Sistem Informasi SiPiket (`C:\xampp\htdocs\sipiket-app`)  
**Framework & Lingkungan:** Laravel 12, PHP 8.2+ (teruji pada PHP 8.5.7), MariaDB/MySQL (`db_sipiket`), Bootstrap 5.3  
**Tanggal Dokumentasi:** 18 Desember 2026  
**Status Pengujian Otomatis:** **37 / 37 Pengujian Lulus (100% — 191 Assertions)**

---

## 1. Ringkasan Eksekutif

Dokumen ini mencatat seluruh rangkaian pekerjaan rekayasa perangkat lunak yang telah dilakukan pada **Sistem Informasi SiPiket** setelah selesainya **Audit Teknis Menyeluruh (Tahap 1 — Read-Only)** yang tersimpan di folder `docs/audit/`.

Seluruh temuan pada kategori **Critical, High, Medium, dan Low**, seluruh perbaikan fungsionalitas & UI/UX, optimasi query database, penghapusan kode warisan, hingga penambahan **fitur baru Prioritas 5 & fitur pelengkap operasional sekolah** telah selesai diimplementasikan dan diverifikasi secara otomatis.

---

## 2. Keputusan Aturan Bisnis Resmi yang Diterapkan

Berdasarkan konfirmasi pemilik proyek terhadap 5 pertanyaan hasil audit, sistem menerapkan aturan bisnis berikut secara konsisten:

1. **Kelulusan Siswa Kelas XII (`Reset Tahun Ajaran`)**:
   - Siswa aktif tingkat `XII` tidak lagi di-set `class_id = null` (yang sebelumnya memicu crash SQL), melainkan ditandai sebagai **Alumni** (`students.is_alumni = true`) dengan tetap menyimpan `class_id` kelas terakhirnya.
   - Data alumni otomatis dikecualikan dari dropdown input harian dan hitungan siswa aktif, namun tetap dapat difilter di menu **Data Siswa** maupun **Arsip Laporan**.
2. **Sistem Poin Pelanggaran & Sakelar Tampilan (`show_violation_points`)**:
   - Secara bawaan, tampilan poin pelanggaran (`+0 Poin`) **disembunyikan** di antarmuka web dan dokumen PDF karena sekolah belum memberlakukan bobot poin resmi.
   - Disiapkan menu **Master Tata Tertib** (`violation_categories`) dan sakelar **`show_violation_points`** di `/settings` (bawaan: *Nonaktif*) lengkap dengan ambang otomatis **SP 1 / SP 2 / SP 3 / Panggilan Ortu & BK** sehingga sekolah dapat mengaktifkannya kapan saja tanpa perubahan kode.
3. **Hak Akses Guru terhadap Profil & Rapor PDF Siswa**:
   - Seluruh staf terautentikasi (`admin`, `piket`, `guru`) diizinkan membuka profil kedisiplinan siswa (`GET /students/{student}`) dan mencetak rapor PDF siswa (`GET /students/{id}/export-pdf`).
4. **Penghapusan Modul Eksperimen Portal Absensi PJJ**:
   - `PjjAttendanceController.php` dan folder `resources/views/pjj/` dihapus permanen, serta baris data `'Hadir'` yang sempat mengotori tabel ketidakhadiran `absences` telah dibersihkan.
5. **Aturan Penugasan Wali Kelas (1 Akun = Maksimal 1 Kelas)**:
   - Kolom `classes.user_id` dilindungi constraint `UNIQUE` di level database dan validasi `Rule::unique('classes', 'user_id')` di controller. Halaman `/laporan-kelasku` hanya menampilkan siswa aktif dari kelas yang diampu guru tersebut.

---

## 3. Rincian Perbaikan Keamanan (Security Hardening)

| Kode Audit | Kerentanan Awal | Tindakan Perbaikan yang Dilakukan | File Utama Terkait |
|---|---|---|---|
| **SEC-01** | Registrasi publik `/register` terbuka bebas & default `users.role` di DB bernilai `'admin'`. | Menonaktifkan rute `/register`, menghapus `RegisteredUserController.php` & `auth/register.blade.php`, serta mengubah default `users.role` menjadi `'guru'`. | `routes/auth.php`, Migrasi `2026_12_14_140000` |
| **SEC-02** | Potensi eksposur `.env`, `.git`, `.zip`, `.sql`, dan `laravel.log` di webroot Apache. | Menambahkan `.htaccess` proteksi berlapis di root proyek & `storage/`, serta memperbarui `.gitignore` (`*.zip`, `*.lnk`). | `.htaccess`, `storage/.htaccess`, `.gitignore` |
| **SEC-03** | Stored/Reflected XSS melalui `{!! session('error') !!}` & kebocoran pesan SQL mentah. | Mengganti output pesan flash menjadi `@json(session('error'))` & `@json(session('success'))`, serta mencatat exception teknis ke `Log::error()` tanpa membocorkan SQL ke layar. | `resources/views/layouts/app.blade.php`, `ClassRoomController.php`, `StudentController.php` |
| **SEC-04** | Salah grup middleware pada `POST /students/import` & potensi manipulasi absensi lintas kelas. | Memindahkan `students.import` & `students.template` ke grup `role:admin`, menambahkan `->whereNumber('student')`, serta memfilter ID siswa berdasarkan `class_id` terpilih di `AbsenceController@store`. | `routes/web.php`, `AbsenceController.php`, `StudentController.php` |
| **SEC-05** | `GET /backup-database` mengekspor sesi aktif & token reset password tanpa proteksi CSRF. | Mengubah rute backup menjadi `POST /backup-database`, mengganti `env()` menjadi `config()`, mengecualikan data `sessions` & `password_reset_tokens`, dan menghapus file sementara bila gagal. | `routes/web.php`, `BackupController.php`, `layouts/app.blade.php` |
| **SEC-06** | Potensi *Spreadsheet / CSV Formula Injection* (`=CMD|...`, `+SUM(...)`, `@...`) pada ekspor laporan. | Mengganti ekspor CSV menjadi `.xlsx` asli dengan `WithCustomValueBinder` yang mengikat seluruh nilai string secara eksplisit sebagai `DataType::TYPE_STRING`. | `app/Exports/DisciplineSummaryExport.php`, `DisciplineDetailExport.php`, `TeacherAttendanceExport.php` |
| **SEC-07** | `$guarded = []` membuka celah Mass Assignment & Service Worker PWA meng-cache halaman ber-CSRF. | Mendefinisikan `$fillable` eksplisit pada seluruh Model Eloquent dan memperbarui `public/sw.js` agar hanya meng-cache aset statis. | `app/Models/*.php`, `public/sw.js` |

---

## 4. Sinkronisasi Skema Database & Integritas Relasi

Empat migrasi baru telah dibuat dan dijalankan secara non-destruktif pada database `db_sipiket`:

1. **`2026_12_14_140000_synchronize_sipiket_schema_and_constraints.php`**:
   - Menyinkronkan seluruh kolom yang sebelumnya hilang dari file migrasi (`users.role`, `classes.user_id`, `is_archived` pada `absences`, `latenesses`, `violations`, `student_permits`, serta `students.is_alumni`).
   - Mengubah Foreign Key petugas (`absences.user_id`, `latenesses.handled_by`, `violations.handled_by`, `student_permits.handler_id`, `classes.user_id`) dari `ON DELETE CASCADE` menjadi **`NULLABLE` + `ON DELETE SET NULL`** sehingga penghapusan akun guru/staf **tidak pernah menghapus riwayat kedisiplinan siswa**.
   - Memperlebar `students.name` ke `VARCHAR(255)`, `violations.violation_type` ke `TEXT`, menjadikan `guest_books.institution` `NULLABLE`, serta memasang `UNIQUE` & composite index performa (`absences(student_id, date)`, `teacher_attendances(user_id, date)`, `classes(name)`, `classes(user_id)`).
2. **`2026_12_18_080000_drop_unused_spatie_permission_tables.php`**:
   - Menghapus 5 tabel kosong bawaan `spatie/laravel-permission` (`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`) yang tidak digunakan runtime sehingga struktur database dan backup SQL bersih.
3. **`2026_12_18_090000_add_option_c_features_schema.php`**:
   - Menambahkan `students.parent_phone`, `academic_year` terindeks pada 4 tabel transaksi kedisiplinan, tabel `violation_categories` (beserta 5 data awal tata tertib SMK), relasi `violations.violation_category_id` (`nullOnDelete()`), serta kolom `current_academic_year`, `show_violation_points`, `sp1_threshold`, `sp2_threshold`, `sp3_threshold`, `bk_threshold` pada `settings`.
4. **`2026_12_18_141000_add_dynamic_school_and_schedule_settings.php`**:
   - Menambahkan `school_address`, `school_city`, `principal_name`, `principal_nip`, dan `teacher_late_time` pada tabel `settings`.

### Diagram Relasi Database (ERD) Terkini

```mermaid
erDiagram
    USERS ||--o| CLASSES : "user_id (UNIQUE, SET NULL)"
    USERS ||--o{ TEACHER_ATTENDANCES : "user_id (CASCADE)"
    USERS ||--o{ ABSENCES : "user_id (SET NULL)"
    USERS ||--o{ LATENESSES : "handled_by (SET NULL)"
    USERS ||--o{ VIOLATIONS : "handled_by (SET NULL)"
    USERS ||--o{ STUDENT_PERMITS : "handler_id (SET NULL)"
    USERS ||--o{ ACTIVITY_LOGS : "user_id (SET NULL)"

    CLASSES ||--o{ STUDENTS : "class_id"
    VIOLATION_CATEGORIES ||--o{ VIOLATIONS : "violation_category_id (SET NULL)"

    STUDENTS ||--o{ ABSENCES : "student_id (UNIQUE per date)"
    STUDENTS ||--o{ LATENESSES : "student_id"
    STUDENTS ||--o{ VIOLATIONS : "student_id"
    STUDENTS ||--o{ STUDENT_PERMITS : "student_id"
```

---

## 5. Perbaikan Bug Fungsional, UI/UX, Performa & Perampingan Kode

- **Pre-load Status Absensi Harian (`AbsenceController@create` & `absences/create.blade.php`)**: Form input absensi kini memuat status `Sakit / Izin / Alpa` beserta keterangan yang sudah tersimpan pada kelas & tanggal terpilih sehingga input jam pelajaran berikutnya tidak mereset siswa sakit/izin menjadi `Hadir`.
- **Perbaikan Kenaikan Kelas (`ClassRoomController@resetTahunAjaran`)**: Validasi ketersediaan kelas tujuan sebelum transaksi dimulai, urutan promosi `XII -> Alumni`, lalu `XI -> XII`, baru `X -> XI` (mencegah siswa kelas X melompat langsung ke kelas XII), dibungkus transaksi database utuh.
- **Kelengkapan Siklus CRUD Operasional**:
  - Menambahkan halaman daftar riwayat & hapus salah input pada **Data Keterlambatan** (`latenesses/index.blade.php`) dan **Data Pelanggaran** (`violations/index.blade.php`).
  - Menambahkan tombol 1-klik **"Kembali"** untuk mencatat `return_time` siswa pada izin `keluar_sebentar` (`StudentPermitController@markReturned`).
  - Menambahkan fitur **Tambah & Hapus Kelas** (`ClassRoomController@store`, `destroy`).
  - Memperbaiki bug `institution` kosong & menambahkan kolom **Nomor HP + Pagination** pada **Buku Tamu** (`guest_books/index.blade.php`).
  - Memperbaiki kebocoran data absen susulan kemarin pada **Broadcast WA** (`BroadcastController.php`), memperbaiki pencegahan timpa `clock_in` pada **Absen GPS Guru**, dan memperbaiki kolom `$log->activity` pada **Log Aktivitas**.
- **Optimasi Performa & Pembersihan 25 File Warisan**:
  - Mengganti 21 query loop grafik 7 hari di `DashboardController` menjadi 3 query agregasi `GROUP BY`, menghilangkan N+1 query di seluruh modul laporan/form, serta memindahkan query layout ke `View::composer` per-request di `AppServiceProvider`.
  - Menghapus 25 file komponen Tailwind Breeze yatim, menyeragamkan `confirm-password` & `verify-email` ke Bootstrap 5 Bahasa Indonesia, dan menonaktifkan auto-discovery `spatie/laravel-permission` di `composer.json`.

---

## 6. Daftar Fitur Baru yang Telah Ditambahkan

### 6.1 Template Excel Siswa Multi-Sheet & Ekspor Laporan `.xlsx` Asli
- **Template Import Siswa (`GET /students/template`)**: Menghasilkan file `.xlsx` 2 sheet (*Data Siswa* berformat Text `@` agar angka `0` di depan NIS/No. WA aman + *Panduan & Daftar Kelas* otomatis dari database).
- **Importer Pintar (`StudentsImport` & `StudentsSheetImport`)**: Hanya membaca sheet pertama, otomatis melewati baris contoh `CONTOH001`, mencocokkan Nama Kelas secara *case-insensitive*, menolak NIS ganda di dalam file yang sama, dan memakai *batch insert*.
- **Ekspor `.xlsx` Rekap & Rincian (`DisciplineSummaryExport` & `DisciplineDetailExport`)**: Tersedia di `/reports` untuk mengekspor tabel rekap per siswa maupun rincian baris sesuai tab aktif.

### 6.2 Integrasi Nomor WA Orang Tua (`parent_phone`) & Kirim Cepat WA 1-Klik
- Input & penyimpanan `parent_phone` pada form Tambah/Edit Siswa serta kolom opsional `no_hp_ortu` pada Template Excel.
- Normalisasi nomor telepon otomatis (`0812...` -> `62812...`) di `Student::normalizedParentPhone()` dan tombol **WA Ortu 1-Klik** dengan draf pesan resmi sekolah pada modul Data Siswa, Keterlambatan, Ketidakhadiran, Surat Izin Keluar/Pulang, Pelanggaran, Profil Siswa, dan Laporan Wali Kelas.

### 6.3 Manajemen & Filter Arsip Multi-Tahun Ajaran (`academic_year`)
- Setiap transaksi otomatis ditandai dengan periode tahun ajaran aktif melalui trait `HasAcademicYear`.
- Saat *Mulai Tahun Ajaran Baru* dijalankan, data lama diarsipkan atas label tahun ajarannya dan tahun ajaran aktif otomatis maju (mis. `2026/2027` -> `2027/2028`).
- Filter **Periode Tahun Ajaran** tersedia di `/reports` (Web, PDF, dan `.xlsx`) serta tombol alih **Tahun Berjalan vs Semua Riwayat (Arsip)** di Profil & PDF Siswa.

### 6.4 Master Jenis Tata Tertib & Sakelar Ambang Sanksi (`SP1 / SP2 / SP3 / BK`)
- Menu baru **Data Master -> Master Tata Tertib** (`/violation-categories`) bagi Admin untuk mengelola kategori pelanggaran (*Ringan, Sedang, Berat*), bobot poin, dan tindakan pembinaan standar.
- Terhubung ke dropdown pengisian cepat di form **Catat Pelanggaran** (`/violations/create`).
- Sakelar **Tampilkan Poin & Status Sanksi** beserta batas poin **SP 1, SP 2, SP 3, dan Panggilan Ortu/BK** tersedia di `/settings`.

### 6.5 Kelengkapan Modul Presensi Guru, Kop Surat PDF Dinamis, & Kartu QR Code Siswa
- **Presensi Guru Lengkap (`/teacher_attendances`)**: Batas jam masuk dinamis dari `/settings`, kartu statistik ringkasan, filter rentang tanggal/guru/status, modal **Catat Izin / Sakit Guru** oleh Admin, serta tombol **Export (`.xlsx`)** dan **Cetak PDF**.
- **Kop Surat & Pejabat Penandatangan PDF Dinamis**: Seluruh cetakan PDF/slip surat otomatis mengikuti Nama Sekolah, Alamat, Kota, dan Nama/NIP Kepala Sekolah di `/settings`.
- **Cetak Kartu / Stiker QR Code NIS Siswa (`GET /students/cards`)**: Generator QR Code standar ISO/IEC 18004 murni PHP (`App\Support\QrCodeSvg`) tanpa library eksternal, siap dicetak di kertas A4 per kelas maupun per individu dan langsung terbaca pemindai kamera di menu Keterlambatan.

---

## 7. Ringkasan Cakupan Automated Testing (PHPUnit)

Seluruh fitur inti dilindungi oleh **37 Feature & Unit Tests (191 Assertions)** yang dapat dijalankan kapan saja dengan perintah:

```powershell
C:\xampp\php\php.exe vendor\phpunit\phpunit\phpunit
```

Area yang diuji meliputi:
- Autentikasi Login, Logout, Reset Password, Konfirmasi Password, Verifikasi Email, & penolakan `/register` (`404`).
- Kontrol akses berbasis peran (RBAC) untuk `admin`, `piket`, `guru`, dan isolasi `Wali Kelas` (1 guru maksimal 1 kelas).
- Keutuhan data historis siswa ketika akun staf/petugas dihapus (`ON DELETE SET NULL`).
- Pre-load form absensi harian & pemblokiran manipulasi absensi lintas kelas.
- Transaksi *Reset Tahun Ajaran*: kelulusan Kelas XII menjadi Alumni, promosi berurutan `XI -> XII` & `X -> XI`, pengarsipan multi-tahun ajaran, dan filter laporan arsip historis.
- Unduh Template Excel `.xlsx` 2-sheet, impor siswa ber-NIS awalan `00`, pengabaian baris contoh `CONTOH001`, serta ekspor `.xlsx` dengan proteksi *Formula Injection*.
- Normalisasi nomor WhatsApp orang tua & render tautan notifikasi `wa.me` 1-klik.
- CRUD Master Tata Tertib, perhitungan poin otomatis, penyembunyian poin saat sakelar nonaktif, dan lencana `SP 1 / SP 2 / SP 3 / BK` saat sakelar diaktifkan.
- Geofencing Haversine GPS Guru, batas jam masuk guru dinamis, pencatatan Izin/Sakit guru oleh Admin, serta ekspor `.xlsx` & PDF presensi guru.
- Validasi matriks ISO/IEC 18004 QR Code Version 2-L (`25x25`) dan halaman cetak Kartu QR Siswa.

---

## 8. Panduan Sinkronisasi Pembaruan ke Hosting cPanel

1. **Backup Database Produksi** terlebih dahulu melalui phpMyAdmin cPanel atau tombol *Backup DB* di aplikasi.
2. **Unggah File Pembaruan** ke folder aplikasi di cPanel:
   - `app/` (termasuk folder baru `app/Exports/`, `app/Models/Concerns/`, `app/Support/`)
   - `bootstrap/cache/packages.php`
   - `composer.json`
   - `database/migrations/`, `database/factories/`, `database/seeders/`
   - `public/manifest.json`, `public/sw.js`
   - `resources/views/`
   - `routes/web.php`, `routes/auth.php`
   - `.htaccess` dan `storage/.htaccess`
   - *(Opsional)* Hapus file lama yang sudah tidak dipakai di cPanel: `config/permission.php`, `app/Http/Controllers/PjjAttendanceController.php`, dan folder `resources/views/pjj/`.
3. **Jalankan Migrasi & Bersihkan Cache** di Terminal cPanel / SSH:
   ```bash
   php artisan migrate --force
   php artisan optimize:clear
   ```
4. **Periksa `.env` Produksi di cPanel**:
   - Pastikan `APP_ENV=production` dan `APP_DEBUG=false`.
   - Pastikan `APP_URL=https://domain-sekolah-anda.sch.id` menggunakan `https://`.
