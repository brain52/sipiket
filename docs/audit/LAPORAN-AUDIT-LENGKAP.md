# LAPORAN AUDIT TEKNIS MENYELURUH — SISTEM INFORMASI SIPIKET
**Nama Proyek:** Sistem Informasi SiPiket (Sistem Informasi Kedisiplinan Siswa & Pencatatan Guru Piket)  
**Instansi pada Kode:** SMK Candra Naya, DKI Jakarta  
**Direktori Proyek:** `C:\xampp\htdocs\sipiket-app`  
**Tanggal Audit:** 14 Desember 2026  
**Sifat Pemeriksaan:** *100% Read-Only Static & Runtime Log Audit* (Tanpa Modifikasi Kode Sumber maupun Database)

> **Daftar Dokumen Pendamping (Rincian Mendalam per Domain):**
> 1. `01-ringkasan-proyek.md` — Profil proyek, stack teknologi, dan dependensi
> 2. `02-arsitektur-sistem.md` — Struktur direktori, pola MVC, routing, dan alur request
> 3. `03-inventarisasi-modul.md` — Evaluasi end-to-end 26 modul/fitur aplikasi
> 4. `04-audit-database.md` — Evaluasi skema, *schema drift*, ERD, index, dan integritas data
> 5. `05-audit-keamanan.md` — Analisis kerentanan keamanan berbasis OWASP & Laravel Best Practices
> 6. `06-audit-fungsionalitas.md` — Audit alur bisnis, matriks role, bug fungsional, & daftar pertanyaan bisnis
> 7. `07-audit-ui-ux.md` — Audit konsistensi antarmuka, responsivitas, navigasi, & umpan balik form
> 8. `08-audit-kualitas-kode.md` — Audit struktur kode, duplikasi, N+1 query, dan performa
> 9. `09-audit-testing.md` — Evaluasi automated testing, 16 endpoint HTTP 500, log runtime, & kompatibilitas PHP 8.5
> 10. `10-roadmap-pengembangan.md` — Rencana aksi berprioritas (Prioritas 1 s.d. Prioritas 5)

---

## A. RINGKASAN EKSEKUTIF

### 1. Gambaran Umum Proyek
**SiPiket** adalah sistem informasi berbasis web yang dibangun untuk mendukung operasional harian Guru Piket, Guru Mata Pelajaran, Wali Kelas, dan Administrator IT sekolah. Cakupan utamanya meliputi pencatatan ketidakhadiran siswa per kelas, pencatatan siswa terlambat (termasuk pemindai QR/Barcode kartu pelajar & cetak Surat Dispensasi PDF), pencatatan pelanggaran tata tertib, penerbitan Surat Izin Meninggalkan Sekolah, presensi kehadiran guru berbasis radius GPS, buku tamu, broadcast rekap absensi ke WhatsApp, rekapitulasi laporan PDF/CSV, hingga mekanisme pergantian tahun ajaran baru.

### 2. Teknologi yang Digunakan
- **Backend:** PHP `^8.2` (lingkungan XAMPP lokal menjalankan **PHP `8.5.7`**), **Laravel Framework `v12.62.0`**.
- **Database Aktif:** **MySQL** (`db_sipiket`, `127.0.0.1:3306`, collation `utf8mb4_unicode_ci`), dengan driver `SESSION_DRIVER=database` dan `CACHE_STORE=database`.
- **Pustaka PHP Pihak Ketiga:** `barryvdh/laravel-dompdf` (`v3.1.2`), `maatwebsite/excel` (`3.1.69`), `ifsnop/mysqldump-php` (`v2.12`), `spatie/laravel-permission` (`6.25.0` — tidak terpakai saat runtime), `laravel/breeze` (`^2.4` dev).
- **Frontend & UI:** Arsitektur hibrida — halaman utama aplikasi menggunakan **Bootstrap 5.3.0, Bootstrap Icons 1.11.1, jQuery 3.7.1, Select2, SweetAlert2, Chart.js, Leaflet.js, dan html5-qrcode via CDN**, sedangkan sisa halaman bawaan Breeze masih menggunakan **Tailwind CSS + Alpine.js via Vite**. Dilengkapi `manifest.json` dan `sw.js` untuk PWA.

### 3. Kondisi Proyek & Kualitas Implementasi Secara Umum
Proyek memiliki rancangan fitur operasional yang relevan dengan kebutuhan nyata sekolah dan antarmuka Bootstrap 5 yang cukup bersih di halaman-halaman utamanya. Namun secara teknis, proyek berada pada kondisi **prototipe fungsional yang belum stabil (*pre-beta*)**:
- Pengembangan dilakukan secara iteratif langsung pada database lokal tanpa disiplin sinkronisasi migration.
- Beberapa fitur kritis mengalami kerusakan total (*broken features*), sementara beberapa alur utama memiliki cacat logika yang dapat menghilangkan data absensi maupun data historis kedisiplinan siswa.
- Konfigurasi keamanan dan penempatan file di dalam `htdocs` menyimpan celah berisiko **Critical** dan **High**.
- Cakupan pengujian otomatis (*automated test*) untuk fitur SiPiket masih **0%**.

### 4. Sepuluh Temuan Paling Penting (Top 10 Findings)
1. **[Critical — Keamanan]** Route registrasi publik (`GET/POST /register` di `routes/auth.php:15-18`) masih terbuka bebas tanpa login; siapa pun dapat mendaftar, otomatis login ke `/dashboard`, mengakses PDF siswa, menginput/menghapus absensi kelas, hingga memanggil endpoint import siswa.
2. **[Critical — Keamanan Deployment]** Dua file arsip proyek utuh (`sipiket-app.zip` 35 MB & `update-sipiket.zip` 37 MB), `.env`, dan `storage/logs/laravel.log` berada di dalam `C:\xampp\htdocs\sipiket-app` yang dapat diunduh publik jika `DocumentRoot` Apache XAMPP tidak dikunci ke `public/`.
3. **[Critical — Database]** *Schema Drift*: **5 kolom inti** (`users.role`, `classes.user_id`, `latenesses.is_archived`, `violations.is_archived`, `absences.is_archived`) tidak ada di file migration mana pun (`database/migrations/`). Instalasi baru dengan `php artisan migrate` dipastikan gagal/crash HTTP 500.
4. **[Critical — Kehilangan Data]** Empat tabel transaksi (`absences`, `latenesses`, `violations`, `student_permits`) memasang `onDelete('cascade')` pada foreign key petugas (`users.id`). Menghapus 1 akun Guru Piket yang mutasi/resign akan **menghapus permanen seluruh riwayat kedisiplinan siswa** yang pernah dicatatnya.
5. **[Critical — Fitur Rusak]** **Import Excel Siswa** gagal 100% karena `StudentsImport.php:17` menulis ke kolom `'class_room_id'` (seharusnya `'class_id'`), dan route `POST /students/import` (`routes/web.php:48`) salah ditempatkan di grup `auth` umum (bisa diakses role `guru`).
6. **[Critical — Fitur Rusak]** **Backup Database** gagal 100% karena `BackupController.php:24-27` memanggil `env('DB_DATABASE')` secara langsung saat `bootstrap/cache/config.php` aktif (sehingga `env()` mengembalikan `null`).
7. **[High — Keamanan XSS]** Layout utama `resources/views/layouts/app.blade.php:408` merender `text: "{!! session('error') !!}"` tanpa escaping di dalam JavaScript, sementara controller memasukkan `$e->getMessage()` mentah ke `session('error')`.
8. **[High — Kehilangan Data Operasional]** Form `absences/create` selalu me-reset radio seluruh siswa ke **Hadir (`checked`)** tanpa memuat data absensi yang sudah diinput hari itu; penyimpanan kedua di kelas yang sama akan **menghapus otomatis** catatan siswa `Sakit`/`Izin`/`Alpa` sebelumnya (`AbsenceController.php:61-63`).
9. **[High — Logika Tahun Ajaran]** `resetTahunAjaran()` (`ClassRoomController.php:91`) meng-set `class_id => null` untuk siswa kelas XII (crash jika `class_id` `NOT NULL`, atau mencampur alumni dengan siswa aktif), dan filter `is_archived = 0` tidak diterapkan di Profil Siswa, PDF Siswa, maupun Laporan Wali Kelas.
10. **[High — Operasional LAN]** Presensi GPS Guru (`teacher_attendances/create.blade.php:185`) memakai browser Geolocation API yang **diblokir otomatis pada koneksi HTTP non-localhost** (seperti akses Wi-Fi LAN `http://192.168.x.x` di XAMPP tanpa SSL), membuat tombol absen guru terkunci `disabled`.

---

## B. DOKUMENTASI ARSITEKTUR

### 1. Struktur Direktori & Pola Arsitektur
- **Pola:** Monolithic MVC berbasis Server-Side Rendering (Blade) pada Laravel 12 tanpa `routes/api.php`, tanpa Service Layer, tanpa FormRequest khusus domain, dan tanpa Laravel Policy.
- **Controller:** 17 Controller domain + 9 Controller Auth Breeze. Validasi, query Eloquent/DB, otorisasi `abort_if`, rumus Haversine, generator teks WA, streaming CSV, dan logging `ActivityLog::record()` berada langsung di dalam Controller.
- **Model:** 11 Model Eloquent (`User`, `ClassRoom`, `Student`, `Absence`, `Lateness`, `Violation`, `StudentPermit`, `TeacherAttendance`, `GuestBook`, `ActivityLog`, `Setting`).
- **Artefak Cache Aktif:** `bootstrap/cache/config.php` dan `bootstrap/cache/routes-v7.php` aktif di direktori proyek lokal.

### 2. Alur Request & Hubungan Frontend–Backend
1. Request masuk ke `public/index.php` → `bootstrap/app.php` (memuat route web & exception handler 419 CSRF redirect ke `/login`).
2. Melewati middleware `web` (sesi berbasis tabel `sessions` MySQL, verifikasi CSRF) → `auth` → `RoleMiddleware` (`role:admin,piket` atau `role:admin`) → Controller → Eloquent/DB → merender Blade (`layouts/app.blade.php` dengan CDN Bootstrap 5) atau stream file PDF/CSV/SQL.
3. Pelanggaran batas layer MVC ditemukan pada `layouts/app.blade.php:248` dan `dashboard.blade.php:78` yang mengeksekusi query database langsung dari View.

### 3. Arsitektur Database
Menggunakan MySQL (`db_sipiket`) terdiri atas **11 tabel domain aplikasi**, **5 tabel infrastruktur Laravel**, dan **5 tabel `spatie/laravel-permission`** (tidak terpakai runtime). Detail struktur dan ERD lengkap terdokumentasi pada `04-audit-database.md`.

---

## C. INVENTARISASI MODUL

Ringkasan status 26 modul/fitur berdasarkan penelusuran kode aktual (detail lengkap pada `03-inventarisasi-modul.md`):

| No | Modul / Fitur | Status | Ringkasan Kondisi Aktual |
|---|---|---|---|
| 1 | Login & Logout | **Selesai** | Berjalan baik dengan throttling `LoginRequest` & UI Bootstrap 5. |
| 2 | Registrasi Publik (`/register`) | **Bermasalah** | Terbuka untuk publik tanpa otorisasi Admin (**Critical Security Risk**). |
| 3 | Lupa & Reset Password | **Parsial** | UI selesai, namun `MAIL_MAILER=log` (email tidak terkirim, token bocor di log). |
| 4 | Verifikasi Email & Konfirmasi Sandi | **Tidak Digunakan** | `User` tidak mengimplementasikan `MustVerifyEmail`. |
| 5 | Profil & Ubah Password | **Parsial** | Ubah password jalan, tapi ada duplikasi route `/profile` & 2 route `PATCH/DELETE` error 500. |
| 6 | Dashboard Analitik | **Parsial** | Butuh kolom manual `is_archived`; ~50 query/load (N+1); label tabel *"Hari Ini"* keliru. |
| 7 | CRUD Data Siswa | **Selesai*** | Jalan untuk Admin; sisa cek role usang `'walikelas'`; `name` DB `varchar(100)` vs validasi `255`. |
| 8 | Profil Detail & PDF Siswa | **Parsial** | Terbuka lintas kelas (IDOR); `late_minutes` kosong; poin `+0`; tidak filter `is_archived`. |
| 9 | Import Excel Siswa | **Rusak** | Bug kolom `class_room_id` di `StudentsImport.php:17` + salah grup middleware route. |
| 10 | Manajemen Kelas & Wali Kelas | **Parsial** | Tidak bisa tambah/hapus kelas; input `level` rawan gagal enum; 1 guru bisa ganda kelas. |
| 11 | Reset Tahun Ajaran Baru | **Rusak/Berisiko** | `class_id => null` untuk kelas XII rawan crash SQL / mencampur alumni; arsip tidak konsisten. |
| 12 | Absensi Harian Siswa | **Parsial** | Form selalu reset ke `Hadir` (menghapus absen sebelumnya); tombol Hapus muncul di `guru` (403). |
| 13 | Keterlambatan & Scan QR | **Parsial** | N+1 query (500+ query); tombol *"Simpan & Cetak"* tidak mencetak; tidak bisa hapus/koreksi. |
| 14 | Pelanggaran Tata Tertib | **Parsial** | Poin selalu `0`; tidak ada tabel daftar/edit/hapus; validasi `max:1000` vs DB `varchar(255)`. |
| 15 | Surat Izin Keluar/Pulang | **Parsial** | Tidak ada pencatatan jam kembali aktual; tanpa Select2; 4 route resource error 500. |
| 16 | Presensi GPS Guru | **Parsial** | Gagal di LAN HTTP non-localhost; GPS mudah di-spoof; `updateOrCreate` bisa menimpa jam masuk. |
| 17 | Laporan Kelasku (Wali Kelas) | **Parsial** | Jalan untuk Wali Kelas, namun tetap menghitung data tahun lalu (`is_archived = 1`). |
| 18 | Rekap Laporan & Ekspor PDF/CSV | **Parsial** | Tanpa pagination web; N+1 query di PDF/CSV; rawan CSV Injection; 2 route ekspor absen yatim. |
| 19 | Broadcast WhatsApp | **Parsial** | Bug `orWhereDate('created_at', $today)` menarik absensi tanggal kemarin ke teks hari ini. |
| 20 | Buku Tamu | **Parsial** | Kosongkan Instansi = crash SQL 500; input HP & pagination tidak tampil; 5 route error 500. |
| 21 | Manajemen Pengguna | **Parsial** | Hapus user memicu `ON DELETE CASCADE` yang memusnahkan data historis siswa. |
| 22 | Pengaturan Sistem & GPS | **Parsial** | Peta Leaflet & radius berfungsi, tetapi `app_name` tidak pernah dipakai di UI/PDF mana pun. |
| 23 | Log Aktivitas | **Parsial** | View memanggil `$log->action` (seharusnya `$log->activity`), sehingga selalu tampil `"Aktivitas"`. |
| 24 | Backup Database | **Rusak** | Memanggil `env()` saat config ter-cache → gagal koneksi DB. |
| 25 | Portal Absensi PJJ (Selfie) | **Belum Terhubung** | Tanpa route; PIN hardcoded `123456`; menyimpan `'Hadir'` ke tabel ketidakhadiran `absences`. |
| 26 | PWA (`manifest.json` & `sw.js`) | **Parsial** | `sw.js` tidak pernah diregistrasi di HTML dan memiliki bug caching token CSRF `/login`. |

---

## D. HASIL AUDIT DATABASE

1. **Lima Kolom Tanpa Migration (*Schema Drift*)**: `users.role`, `classes.user_id`, `latenesses.is_archived`, `violations.is_archived`, dan `absences.is_archived`.
2. **Bahaya `onDelete('cascade')` pada Petugas**: `absences.user_id`, `latenesses.handled_by`, `violations.handled_by`, dan `student_permits.handler_id` semuanya memakai `CASCADE` ke `users.id` (seharusnya `nullable` + `SET NULL` seperti `activity_logs.user_id`).
3. **Ketiadaan Unique Constraint Penting**: `absences` belum memiliki `UNIQUE(student_id, date)`, `teacher_attendances` belum memiliki `UNIQUE(user_id, date)`, dan `classes` belum memiliki `UNIQUE(name)`.
4. **Ketidakcocokan Panjang/Nullability Kolom vs Validasi**:
   - `students.name`: `VARCHAR(100)` di migration vs `max:255` di `StudentController`.
   - `violations.violation_type`: `VARCHAR(255)` di migration vs `max:1000` di `ViolationController`.
   - `guest_books.institution`: `NOT NULL` di migration vs `nullable` di `GuestBookController`.
   - `students.class_id`: `NOT NULL` di migration vs `update(['class_id' => null])` di `ClassRoomController@resetTahunAjaran`.
5. **Ketiadaan Index Pencarian & Filter Tanggal**: Belum ada index pada kolom `date` dan `is_archived` di seluruh tabel transaksional, serta belum menerapkan `SoftDeletes`.
6. **Tabel Redundan**: 5 tabel `spatie/laravel-permission` tidak digunakan sama sekali oleh sistem otorisasi aktif.

---

## E. HASIL AUDIT KEAMANAN

Ringkasan kerentanan berdasarkan tingkat risiko (detail lengkap pada `05-audit-keamanan.md`):
- **Critical (2):**
  1. Registrasi publik `/register` aktif & langsung auto-login (`routes/auth.php:15-18`).
  2. Arsip penuh proyek (`sipiket-app.zip`, `update-sipiket.zip`), `.env`, dan `laravel.log` berada di dalam pohon `htdocs/sipiket-app`.
- **High (4):**
  1. XSS & kebocoran pesan SQL melalui `{!! session('error') !!}` di `layouts/app.blade.php:408`.
  2. Endpoint `POST /students/import` terbuka bagi role non-admin (`routes/web.php:48`), IDOR pada profil/PDF siswa lintas kelas (`StudentController@show, exportPdf`), serta ketiadaan validasi anggota kelas pada `AbsenceController@store`.
  3. Kebocoran token reset password aktif & ID sesi di `storage/logs/laravel.log` akibat `MAIL_MAILER=log`, `LOG_LEVEL=debug`, dan `APP_DEBUG=true`.
  4. Hardcoded PIN `123456` dan upload Base64 tanpa validasi ukuran/MIME di `PjjAttendanceController`.
- **Medium (5):** Spoofing koordinat hidden input GPS absensi guru; potensi CSV Formula Injection & raw header pada ekspor laporan; `$guarded = []` pada 7 model; `GET /backup-database` via HTTP GET menyertakan tabel `sessions`/`password_reset_tokens`; `SESSION_ENCRYPT=false`.
- **Low & Informational (4):** Caching halaman ber-CSRF `/login` di `sw.js`; cakupan `ActivityLog` belum menyeluruh & tanpa IP address; kebijakan password belum seragam; dualisme paket Spatie Permission.

---

## F. HASIL AUDIT FUNGSIONALITAS

- **Berfungsi penuh tanpa cacat mayor:** Autentikasi Login & Logout.
- **Rusak total / gagal jalan saat ini:** Import Excel Siswa (`StudentsImport`), Backup Database (`BackupController` saat config cached), Portal Absensi PJJ (tanpa route & kontradiksi status `'Hadir'` di tabel `absences`), serta 16 route pecahan `Route::resource` / `/profile` lama yang melempar HTTP 500 `BadMethodCallException`.
- **Berfungsi namun menyimpan bug proses bisnis serius:**
  - Simpan ulang absensi kelas pada hari yang sama menghapus catatan siswa `Sakit/Izin/Alpa` yang diinput sebelumnya.
  - Reset Tahun Ajaran bermasalah pada kelulusan kelas XII dan tidak konsisten menyaring `is_archived = 0` di luar Dashboard.
  - Presensi GPS Guru terkunci di jaringan HTTP LAN non-localhost dan jam masuk pagi dapat tertimpa `updateOrCreate`.
  - Broadcast WA menarik absensi tanggal lain yang baru diinput hari ini (`orWhereDate('created_at', $today)`).
  - Tidak tersedia fitur koreksi/hapus untuk Keterlambatan dan Pelanggaran, tidak tersedia Tambah/Hapus Kelas, serta Buku Tamu crash jika Instansi dikosongkan.

---

## G. HASIL AUDIT UI/UX

1. **Inkonsistensi Desain Sistem:** Halaman operasional memakai Bootstrap 5 CDN, sementara `register`, `confirm-password`, `verify-email`, `profile/edit`, dan `welcome` masih bertampilan Tailwind Laravel Breeze berbahasa Inggris.
2. **Celah Navigasi Sidebar & Layar Tablet (`768px–991px`):** Tombol Aksi Cepat hilang pada ukuran layar tablet (`d-md-none` di sidebar vs `d-none d-lg-inline-block` di navbar), sehingga form *Catat Terlambat* dan *Catat Pelanggaran* tidak memiliki akses menu di tablet. Submenu sidebar juga tidak menyimpan status `.active` / terbuka (`show`).
3. **Elemen UI Menyesatkan:** Tombol Hapus Absensi tampil bagi `guru` (berujung 403); tombol *"Simpan & Cetak Surat"* tidak mencetak; tabel *"Riwayat Pelanggaran Terbaru (Hari Ini)"* memuat data lintas hari; badge **`" Menit"`** kosong dan poin **`+0`** di Profil/PDF Siswa; izin `pulang_cepat` dilabeli **`Belum Kembali`**; badge modul di Log Aktivitas selalu tertulis **`Aktivitas`**; field `app_name` di Pengaturan tidak berdampak ke UI.
4. **Umpan Balik Form & Ketergantungan CDN:** Delapan form tidak menampilkan pesan error validasi `$errors->any()`, beberapa form belum memiliki proteksi double-submit, notifikasi sukses tampil ganda (SweetAlert2 + Bootstrap alert), dan ketergantungan 100% pada CDN membuat UI lumpuh jika internet sekolah putus.

---

## H. HASIL AUDIT KUALITAS KODE DAN PERFORMA

1. **Masalah N+1 Query Terkonfirmasi:**
   - `LatenessController@create` (`Student::all()` tanpa `with('classRoom')` → 500+ query).
   - `DashboardController@index` (21 query loop grafik 7 hari + 3 query Top 5 tanpa `with('classRoom')` + 2 query langsung di Blade → ~50 query per halaman).
   - `ReportController@print` & `excel` (`Student::withCount` tanpa `with('classRoom')` → 500+ query).
   - `ClassRoomController@resetTahunAjaran` (`3 × N` query di dalam loop `foreach ($students)` → ~1.500 query untuk 500 siswa).
   - `StudentController@show` & `exportPdf` (eager loading `.handler` dan `studentPermits` tidak lengkap).
2. **Ketiadaan Pagination pada Laporan:** `ReportController@index` memanggil `->get()` tanpa batas baris.
3. **Duplikasi Kode & Pelanggaran Layer:** Duplikasi query 35 baris di `ReportController`, duplikasi CSS inline di >10 file Blade, query `DB::table` di `layouts/app.blade.php`, tidak adanya `FormRequest` dan `Policy`, serta transaksi DB (`DB::transaction`) belum dipasang pada `AbsenceController@store` dan `StudentController@import`.

---

## I. HASIL AUDIT TESTING

- **Cakupan Testing Fitur SiPiket:** **0%** (0 Unit Test, 0 Feature Test untuk seluruh 17 controller SiPiket).
- **Kondisi Test Bawaan (`tests/`):** Seluruh test bawaan Laravel/Breeze gagal atau tidak relevan (`ExampleTest` gagal karena `/` redirect 302 ke `/login`; `ProfileTest` 5/5 gagal HTTP 500 karena method `update`/`destroy` dihapus dan migration kehilangan 5 kolom; perbedaan *case-sensitivity* `'Sakit'` vs `'sakit'` antara MySQL dan SQLite `:memory:`).
- **Risiko Runtime PHP 8.5.7:** XAMPP menjalankan PHP 8.5.7 sementara pustaka `ifsnop/mysqldump-php v2.12` (2023) dan `phpoffice/phpspreadsheet 1.30.x` berasal dari generasi PHP lebih lama.

---

## J. DAFTAR TEMUAN LENGKAP DAN PRIORITAS

| ID | Temuan | Kategori | Prioritas | Dampak | Rekomendasi |
|---|---|---|---|---|---|
| **F-01** | Route registrasi publik `GET/POST /register` aktif & langsung auto-login (`routes/auth.php:15-18`) | Keamanan | **P1 (Critical)** | Pihak luar/siswa dapat membuat akun & memanipulasi absensi/pelanggaran/data siswa | Nonaktifkan route `register` di `routes/auth.php` |
| **F-02** | File `sipiket-app.zip`, `update-sipiket.zip`, `.env`, & `laravel.log` berada di `htdocs/sipiket-app` | Keamanan / Infra | **P1 (Critical)** | Seluruh source code, kredensial DB, & token reset dapat terunduh jika DocumentRoot salah | Arahkan `DocumentRoot` ke `public/`, pindahkan `.zip` keluar webroot, update `.gitignore` |
| **F-03** | *Schema Drift*: 5 kolom (`users.role`, `classes.user_id`, `3× is_archived`) tidak ada di migration | Database | **P1 (Critical)** | Instalasi baru & automated test pasti crash `Unknown column` | Buat migration korektif idempoten (`Schema::hasColumn`) & perbarui `DatabaseSeeder` |
| **F-04** | Foreign key petugas di `absences`, `latenesses`, `violations`, `student_permits` memakai `ON DELETE CASCADE` | Database | **P1 (Critical)** | Menghapus 1 akun guru menghapus permanen seluruh riwayat kedisiplinan siswa terkait | Ubah FK petugas menjadi `nullable` + `nullOnDelete()` atau gunakan `SoftDeletes` pada `User` |
| **F-05** | `BackupController.php:24-27` memakai `env()` saat `bootstrap/cache/config.php` aktif + via HTTP `GET` | Fungsionalitas / Keamanan | **P1 (Critical)** | Fitur Backup Database selalu gagal koneksi MySQL & berisiko mengekspor tabel `sessions` | Ganti `env()` ke `config('database.connections.mysql.*')`, ubah ke `POST`, kecualikan tabel sesi |
| **F-06** | `StudentsImport.php:17` salah nama kolom `class_room_id` (seharusnya `class_id`) & route `students.import` terbuka bagi `guru` | Fungsionalitas / Keamanan | **P1 (Critical)** | Import Excel selalu gagal 100% & endpoint terbuka bagi non-admin | Ubah ke `'class_id'`, tambah `WithValidation`, pindahkan route ke grup `role:admin` |
| **F-07** | Unescaped `{!! session('error') !!}` di `layouts/app.blade.php:408` + eksposur `$e->getMessage()` | Keamanan | **P1 (High)** | Kerentanan XSS & kebocoran struktur query SQL di browser | Gunakan `@json(session('error'))` dan simpan detail exception ke `Log::error()` |
| **F-08** | IDOR pada `students.show` / `export_pdf` lintas kelas & `AbsenceController@store` tidak memvalidasi anggota kelas/status | Keamanan | **P1 (High)** | Guru biasa bisa mengunduh PDF semua siswa & memanipulasi absensi kelas lain | Buat `StudentPolicy` & validasi `attendance.*` terhadap siswa di `class_id` terpilih |
| **F-09** | `APP_DEBUG=true`, `LOG_LEVEL=debug`, `MAIL_MAILER=log` membocorkan token reset password & session ID di `laravel.log` | Keamanan | **P1 (High)** | Pengambilalihan akun jika file log terbaca | Set `APP_DEBUG=false`, `LOG_LEVEL=error`, SMTP nyata di produksi, & rotasi log |
| **F-10** | Form `absences/create` selalu default semua siswa `Hadir` tanpa memuat absensi tersimpan di tanggal tsb | Fungsionalitas | **P2 (High)** | Input kedua di kelas & hari yang sama menghapus siswa `Sakit/Izin/Alpa` sebelumnya | Muat `Absence` eksisting per `(class_id, date)` di `create()` & tambah `UNIQUE(student_id, date)` |
| **F-11** | `resetTahunAjaran()` meng-set `class_id => null` pada kelas XII & tidak memperingatkan jika kelas tujuan tidak ada | Fungsionalitas / DB | **P2 (High)** | Crash SQL `class_id cannot be null` atau alumni bercampur di daftar siswa aktif | Tambah kolom `status` (`aktif`/`lulus`), validasi pemetaan kelas sebelum transaksi |
| **F-12** | Modul PJJ (`PjjAttendanceController`) yatim tanpa route, PIN hardcoded `123456`, & menyimpan `'Hadir'` ke `absences` | Fungsionalitas / Keamanan | **P2 (High)** | View PJJ crash; siswa hadir PJJ justru terhitung tidak hadir/Alpa | Nonaktifkan/hapus artefak PJJ atau pisahkan ke tabel `pjj_attendances` tersendiri |
| **F-13** | Absensi GPS Guru gagal di HTTP LAN non-localhost, mudah di-spoof, & `updateOrCreate` dapat menimpa `clock_in` pagi | Fungsionalitas / Deployment | **P2 (High)** | Guru gagal absen via Wi-Fi LAN HTTP; jam masuk tepat waktu bisa tertimpa jadi terlambat | Aktifkan HTTPS lokal/fallback Wi-Fi sekolah, validasi numerik GPS, cegah overwrite `clock_in` |
| **F-14** | Filter `where('is_archived', 0)` tidak dipasang di Profil Siswa, PDF Siswa, Laporan Wali Kelas, & Index Absensi | Logika Bisnis | **P2 (Medium)** | Setelah Reset Tahun Ajaran, catatan tahun lama tetap dihitung di profil & rapor wali kelas | Terapkan scope `activeYear()` (`is_archived = 0`) secara konsisten |
| **F-15** | `activity_logs/index.blade.php:67` memanggil `$log->action` (padahal kolomnya `activity`) | Bug View | **P2 (Medium)** | Seluruh baris Log Aktivitas selalu menampilkan badge `"Aktivitas"` | Ubah menjadi `{{ $log->activity }}` |
| **F-16** | `students/show` & `students/pdf` memanggil `$l->late_minutes` (tidak ada di DB) & poin pelanggaran selalu `+0` | Bug View / Bisnis | **P2 (Medium)** | Tampilan `" Menit"` kosong & `+0` poin pada dokumen resmi PDF siswa | Tampilkan `$l->time_in` (atau hitung menit dari 07:00) & tambahkan input/aturan `points` |
| **F-17** | Duplikasi `GET /profile` & 15 route sisa `Route::resource` tanpa method controller | Routing | **P2 (Medium)** | 16 endpoint menghasilkan HTTP 500 `BadMethodCallException` | Hapus route `/profile` Breeze lama & batasi `Route::resource` dengan `->only([...])` |
| **F-18** | `GuestBookController@store` mengizinkan `institution` kosong padahal DB `NOT NULL`; input HP & pagination absen di UI | Fungsionalitas / UI | **P2 (Medium)** | Crash SQL 500 saat instansi dikosongkan; data tamu halaman >1 tidak dapat diakses | Beri default `'-'` atau `nullable()` di DB, tambah input `phone` & `{{ $guests->links() }}` |
| **F-19** | `ClassRoom` tidak punya fitur Tambah/Hapus Kelas, input `level` teks bebas untuk kolom `ENUM`, & wali kelas bisa ganda | Fungsionalitas | **P2 (Medium)** | Admin tidak bisa menambah kelas baru dari web; salah ketik `level` memicu SQL error 500 | Lengkapi CRUD kelas, gunakan `<select>` + validasi `in:X,XI,XII`, & `unique:classes,user_id` |
| **F-20** | `BroadcastController.php:27` memakai `orWhereDate('created_at', $today)` | Logika Bisnis | **P2 (Medium)** | Input absensi susulan hari kemarin ikut diumumkan di pesan WA hari ini | Hapus `orWhereDate('created_at', $today)` dan tambahkan `where('is_archived', 0)` |
| **F-21** | Ketidakcocokan panjang kolom `students.name` (`100` vs `255`) & `violations.violation_type` (`255` vs `1000`) | Database / Validasi | **P2 (Medium)** | Input panjang lolos validasi Laravel namun crash SQL `1406 Data too long` | Ubah `students.name` ke `VARCHAR(255)` dan `violations.violation_type` ke `TEXT` via migration |
| **F-22** | Tidak ada fitur koreksi/hapus pada Keterlambatan & Pelanggaran, serta belum ada pencatatan jam kembali aktual Izin Keluar | Fungsionalitas | **P2 (Medium)** | Salah input oleh petugas piket tidak dapat diperbaiki tanpa akses langsung ke phpMyAdmin | Tambahkan halaman daftar & aksi hapus/koreksi ber-log audit untuk Admin/Piket |
| **F-23** | Potensi CSV Formula Injection di `ReportController@excel` & raw `header()` di `exportAbsenceExcel` | Keamanan | **P2 (Medium)** | Eksekusi formula berbahaya saat CSV dibuka di Excel & peringatan file korup `.xls` | Sanitasi prefix `=+-@`, validasi tanggal, & gunakan `Maatwebsite\Excel` |
| **F-24** | `$guarded = []` / `['id']` pada 7 Model & dualisme `spatie/laravel-permission` + sisa role `'walikelas'` | Kualitas Kode / Keamanan | **P3 (Medium)** | Risiko mass assignment & kebingungan pemeliharaan sistem RBAC | Tetapkan `$fillable` eksplisit di semua model & bersihkan Spatie/role usang |
| **F-25** | Celah navigasi tablet (`768–991px` kehilangan tombol Aksi Cepat) & sidebar tidak memiliki state `.active` / auto-expand | UI/UX | **P3 (Medium)** | Pengguna tablet tidak bisa membuka form Terlambat/Pelanggaran; orientasi menu hilang | Tambahkan link input di sidebar utama & aktifkan `request()->routeIs(...)` |
| **F-26** | Tombol Hapus Absensi tampil di `guru` (403), tombol *"Simpan & Cetak"* tidak mencetak, label *"Hari Ini"* keliru, `app_name` diabaikan | UI/UX | **P3 (Medium)** | Kebingungan alur kerja pengguna harian | Sesuaikan visibilitas tombol per role, buka halaman cetak setelah simpan, & hubungkan `app_name` |
| **F-27** | Delapan form tidak menampilkan `$errors->any()`, Select2 absen di Surat Izin, alert sukses ganda, & 100% bergantung CDN | UI/UX | **P3 (Medium)** | Pengguna tidak tahu alasan gagal simpan; UI rusak total saat internet sekolah putus | Buat partial alert validasi seragam, tambah `.pencarian-siswa`, & bundle aset CSS/JS secara lokal |
| **F-28** | N+1 query parah di `LatenessController@create`, `DashboardController`, `ReportController`, `ClassRoomController`, & laporan tanpa pagination | Performa | **P4 (Medium)** | Ratusan hingga ribuan query SQL per halaman saat data siswa tumbuh | Terapkan eager loading `with('classRoom')`, query `GROUP BY`, pagination, & index DB |
| **F-29** | Cache `bootstrap/cache/config.php` & `routes-v7.php` aktif di dev, konflik Tailwind v3/v4, & file sampah `sipiket-app.lnk` | Kualitas Kode / DevOps | **P4 (Low)** | Perubahan route/`.env` tidak terbaca otomatis & repositori kotor | Jalankan `php artisan optimize:clear`, bersihkan file `.lnk` & sisa view Breeze Tailwind |
| **F-30** | Cakupan automated test SiPiket 0%, seluruh test Breeze bawaan gagal, & risiko kompatibilitas pustaka lawas di PHP 8.5.7 | Testing & QA | **P4 (High)** | Regresi bug tidak terdeteksi sebelum rilis & potensi deprecation runtime | Bangun Feature/Unit test inti SiPiket & uji regresi di PHP target produksi |

---

## K. RINGKASAN ROADMAP PENGEMBANGAN

Rincian teknis lengkap (tujuan, alasan, file terdampak, tingkat kesulitan, risiko, dan urutan pengerjaan langkah #1 s.d. #11) terdapat pada `10-roadmap-pengembangan.md`:

1. **Prioritas 1 — Keamanan Darurat & Stabilitas Skema DB (Estimasi 1–2 Hari Kerja):**
   - Langkah #1: Nonaktifkan `/register` & amankan konfigurasi `DocumentRoot` + pindahkan file `.zip` dari `htdocs`.
   - Langkah #2: Buat migration sinkronisasi 5 kolom hilang (`role`, `user_id`, `is_archived`) & perbaiki panjang kolom `name`/`violation_type`.
   - Langkah #3: Ubah FK petugas dari `ON DELETE CASCADE` menjadi `SET NULL` + `nullable`.
   - Langkah #4: Perbaiki XSS `{!! session('error') !!}`, pindahkan route `students.import` ke `role:admin`, & pasang `StudentPolicy` + validasi kelas absensi.
   - Langkah #5: Perbaiki bug `StudentsImport` (`class_id`) & `BackupController` (`config()` + `POST`) serta jalankan `optimize:clear`.
2. **Prioritas 2 — Perbaikan Fungsionalitas & Alur Bisnis (Estimasi 2–3 Hari Kerja):**
   - Langkah #6: Pre-load absensi tersimpan pada `absences/create` + `UNIQUE(student_id, date)`.
   - Langkah #7: Perbaiki logika kelulusan kelas XII pada `resetTahunAjaran` & seragamkan filter `is_archived = 0`.
   - Langkah #8: Bersihkan 16 route HTTP 500, lengkapi CRUD Kelas, perbaiki Buku Tamu (`institution`), Log Aktivitas (`$log->activity`), Broadcast WA, & fitur koreksi/hapus transaksi.
   - Langkah #9: Selesaikan kendala HTTPS/LAN pada Presensi GPS Guru & putuskan nasib modul PJJ.
3. **Prioritas 3 — Penyempurnaan UI/UX (Estimasi 1–2 Hari Kerja):**
   - Langkah #10: Perbaiki navigasi tablet & state aktif sidebar, pasang komponen error validasi di semua form, aktifkan Select2 di Surat Izin, perbaiki tampilan menit telat/poin/status kembali, dan lokalkan aset CDN untuk keandalan intranet offline.
4. **Prioritas 4 — Optimasi Performa, Refactoring, & Testing (Estimasi 2–3 Hari Kerja):**
   - Langkah #11: Eliminasi seluruh N+1 query, pasang index DB, rapikan `$fillable` & hapus paket/view usang, serta bangun automated test suite PHPUnit untuk seluruh alur kritis.
5. **Prioritas 5 — Pengembangan Fitur Baru Lanjutan:**
   - Master bobot poin pelanggaran & ambang sanksi BK, integrasi notifikasi WA ke orang tua siswa, check-in jam kembali aktual izin keluar, manajemen multi-tahun ajaran (`academic_years`), dan template/ekspor `.xlsx` penuh.

---

## L. KESIMPULAN & PENILAIAN KELAYAKAN

Berdasarkan bukti objektif dari kode sumber dan log runtime yang diaudit, berikut adalah penilaian kelayakan aplikasi **Sistem Informasi SiPiket** saat ini:

| Tahap Penggunaan | Status Kelayakan Saat Ini | Alasan Teknis Berdasarkan Hasil Audit |
|---|---|---|
| **1. Pengembangan Lanjutan** | **LAYAK** | Struktur MVC Laravel 12 cukup modular, ukuran codebase masih ramping (17 controller, 11 model), dan alur bisnis dasar sudah terbentuk jelas sehingga sangat layak dilanjutkan di atas kode yang ada tanpa perlu menulis ulang dari nol. |
| **2. Uji Coba Internal (Tim Developer / QA)** | **LAYAK BERSYARAT** *(Setelah P1 Langkah #2 & #5)* | Saat ini instalasi di mesin developer kedua atau eksekusi PHPUnit masih gagal akibat *schema drift* (5 kolom tidak ada di migration) serta fitur Import Excel & Backup DB rusak. Begitu migration disinkronkan dan cache dibersihkan, aplikasi siap diuji internal secara menyeluruh. |
| **3. Uji Coba Pengguna (Staf Piket & Guru Terbatas)** | **BELUM LAYAK** *(Wajib Selesai Prioritas 1 & Prioritas 2)* | Jika diujicobakan ke guru sekarang: 1) input absensi kedua di kelas yang sama akan menghapus data siswa sakit/izin sebelumnya, 2) absensi GPS dari HP guru via Wi-Fi LAN HTTP akan gagal terkunci, 3) salah input keterlambatan/pelanggaran tidak bisa dihapus, dan 4) hapus akun uji coba guru akan memicu `CASCADE DELETE` pada data siswa. |
| **4. Deployment Produksi Sekolah** | **TIDAK LAYAK SAAT INI** | Terdapat kerentanan **Critical** dan **High** yang aktif: registrasi publik `/register` terbuka tanpa otorisasi, arsip `.zip` source code & `.env` berada di folder `htdocs`, celah XSS `{!! session('error') !!}`, `APP_DEBUG=true` + kebocoran token reset di `laravel.log`, serta ketiadaan automated testing. Aplikasi baru layak naik ke produksi setelah seluruh **Prioritas 1, 2, dan minimal poin utama Prioritas 3–4** dituntaskan dan diverifikasi. |
