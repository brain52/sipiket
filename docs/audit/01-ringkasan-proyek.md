# 01 — RINGKASAN PROYEK & INVENTARISASI TEKNOLOGI
**Proyek:** Sistem Informasi SiPiket (Sistem Informasi Kedisiplinan Siswa & Pencatatan Guru Piket)  
**Instansi Target pada Kode:** SMK Candra Naya (`Jl. Jemb. Besi II No.26, Tambora, DKI Jakarta`)  
**Lokasi Proyek:** `C:\xampp\htdocs\sipiket-app`  
**Tanggal Audit:** 14 Desember 2026  
**Metode Audit:** *Static & Runtime Log Inspection* (100% *Read-Only*, tanpa modifikasi kode atau database)

---

## 1. Gambaran Umum Proyek

**SiPiket** adalah aplikasi web berbasis **Laravel 12** yang dirancang untuk mendigitalisasi operasional harian petugas Guru Piket, Guru Mata Pelajaran, Wali Kelas, dan Administrator IT di lingkungan Sekolah Menengah Kejuruan (SMK).

Berdasarkan implementasi aktual pada kode sumber, fungsi utama aplikasi mencakup:
1. **Pencatatan Kehadiran & Ketidakhadiran Harian Siswa** per kelas (`Sakit`, `Izin`, `Alpa`) oleh Guru maupun Guru Piket.
2. **Pencatatan Keterlambatan Siswa** dilengkapi pemindai QR/Barcode NIS (`html5-qrcode`) dan pencetakan **Surat Izin Masuk Kelas (Dispensasi)** berformat PDF.
3. **Pencatatan Pelanggaran Tata Tertib Siswa** dengan template pilihan cepat.
4. **Penerbitan & Pencetakan Surat Izin Meninggalkan Sekolah** (`Keluar Sebentar` / `Pulang Cepat`) untuk ditunjukkan kepada petugas satpam.
5. **Presensi Mandiri Guru (Clock-In & Clock-Out)** berbasis validasi radius koordinat GPS (*Haversine Formula*) dan pengingat otomatis di Dashboard.
6. **Generator Teks Broadcast WhatsApp** rekap ketidakhadiran harian seluruh kelas.
7. **Dashboard Monitoring & Laporan Rekapitulasi** bagi Guru Piket, Wali Kelas (*Laporan Kelasku*), dan Kesiswaan/Kepala Sekolah (ekspor PDF & CSV/Excel).
8. **Buku Tamu Sekolah**, **Manajemen Data Master (Siswa, Kelas/Wali Kelas, Pengguna)**, **Reset Tahun Ajaran Baru**, **Log Aktivitas (Audit Trail)**, serta **Backup Database SQL**.
9. **Eksperimen/Prototipe Portal Absensi PJJ (Pembelajaran Jarak Jauh)** berbasis PIN dan foto selfie kamera web (saat ini belum terhubung ke routing).

---

## 2. Identifikasi Lingkungan & Stack Teknologi

### 2.1 Backend & Runtime
| Komponen | Spesifikasi Berdasarkan Kode & Konfigurasi | Sumber Bukti |
|---|---|---|
| **Sistem Operasi Lokal** | Windows (XAMPP) | `C:\xampp\htdocs\sipiket-app` |
| **Versi PHP (Kebutuhan)** | `^8.2` | `composer.json:9` |
| **Versi PHP (Terpasang XAMPP)** | `PHP 8.5.7 (cli) ZTS Visual C++ 2022 x64` | Pemeriksaan binary `C:\xampp\php\php.exe` |
| **Framework Utama** | `laravel/framework` **`v12.62.0`** (`^12.0`) | `composer.json:12`, `composer.lock:1568` |
| **Zona Waktu & Bahasa** | `Asia/Jakarta`, Locale default `id` (fallback `en`) | `config/app.php:68, 81-83` |
| **Database Aktif** | **MySQL** (`127.0.0.1:3306`, DB: `db_sipiket`, Collation: `utf8mb4_unicode_ci`) | `storage/logs/laravel.log:17, 7204` |
| **Database Default Template** | SQLite (`.env.example:23`, `phpunit.xml:26-27`, `database/database.sqlite`) | `.env.example`, `phpunit.xml` |
| **Session & Cache Driver** | `database` (tabel `sessions` & `cache`) | `.env.example:30, 40`, `laravel.log:7204` |
| **Mail Driver** | `log` (email reset password ditulis ke `laravel.log`) | `.env.example:50`, `laravel.log:6404, 7840` |

### 2.2 Dependensi Composer (`composer.json` & `composer.lock`)
| Paket | Versi Terkunci | Fungsi di Proyek | Status Penggunaan Aktual |
|---|---|---|---|
| `laravel/framework` | `v12.62.0` | Core framework MVC, ORM, Auth, Routing | Aktif digunakan |
| `barryvdh/laravel-dompdf` | `v3.1.2` | Generator PDF (Surat Dispensasi, Profil Siswa, Rekap) | Aktif (`StudentController`, `LatenessController`, `ReportController`) |
| `maatwebsite/excel` | `3.1.69` | Import Excel data siswa (export CSV memakai `fputcsv` manual) | Terpasang, tetapi implementasi `StudentsImport` **rusak/error** |
| `ifsnop/mysqldump-php` | `v2.12` | Dump database MySQL ke `.sql` tanpa binary CLI | Terpasang, tetapi `BackupController` **rusak saat config ter-cache** |
| `spatie/laravel-permission` | `6.25.0` | Manajemen Role & Permission berbasis tabel relasional | **Redundan / Tidak dipakai runtime** (digantikan kolom `users.role` & `RoleMiddleware` kustom) |
| `laravel/tinker` | `v2.11.1` | REPL konsol interaktif Laravel | Standar development |
| `laravel/breeze` (dev) | `^2.4` | Scaffolding autentikasi awal & profil | Sebagian dirombak ke Bootstrap 5, sisanya terbengkalai |
| `phpunit/phpunit` (dev) | `^11.5.50` | Framework automated testing | Hanya berisi test bawaan Breeze (belum ada test fitur SiPiket) |
| `laravel/pint`, `pail`, `sail` (dev) | `^1.24` / `^1.2.2` / `^1.41` | Code style fixer, log tailing, Docker dev | Standar bawaan Laravel 12 |

### 2.3 Dependensi Frontend, Template UI, & Library Eksternal
Proyek ini memiliki **arsitektur frontend hibrida (terbelah dua)**:
1. **Aplikasi Utama (Layout Dashboard & Form Operasional — `resources/views/layouts/app.blade.php`)** menggunakan **CDN eksternal sepenuhnya** tanpa bundler Vite:
   - **Bootstrap 5.3.0** (`cdn.jsdelivr.net`) — Grid, komponen UI, modal, tabel, badge.
   - **Bootstrap Icons 1.11.1** (`cdn.jsdelivr.net`) — Ikonografi utama sidebar dan kartu.
   - **jQuery 3.7.1** (`code.jquery.com`) — Dependensi Select2.
   - **Select2 4.1.0-rc.0** (`cdn.jsdelivr.net`) — Dropdown pencarian siswa (`.pencarian-siswa`).
   - **SweetAlert2 v11** (`cdn.jsdelivr.net`) — Popup notifikasi flash session & dialog konfirmasi hapus/reset.
   - **Chart.js** (`cdn.jsdelivr.net`, di `dashboard.blade.php:352`) — Grafik batang statistik kedisiplinan 7 hari terakhir.
   - **html5-qrcode** (`unpkg.com`, di `latenesses/create.blade.php:57`) — Pemindai kamera QR/Barcode kartu pelajar.
   - **Leaflet.js 1.9.4 + OpenStreetMap** (`unpkg.com`, di `settings/index.blade.php:5, 128`) — Peta interaktif preview titik GPS dan radius sekolah.
   - **Google Fonts (`Poppins`)** (di `auth/login.blade.php`, `forgot-password.blade.php`, `reset-password.blade.php`).
   - **PWA (Progressive Web App)**: `public/manifest.json` dan Service Worker kustom `public/sw.js`.
2. **Sisa Scaffolding Laravel Breeze (`package.json` & Vite)** yang masih dipakai di `auth/register.blade.php`, `auth/confirm-password.blade.php`, `auth/verify-email.blade.php`, `profile/edit.blade.php`, dan `welcome.blade.php`:
   - `vite: ^7.0.7`, `laravel-vite-plugin: ^2.0.0`
   - `tailwindcss: ^3.1.0` **sekaligus** `@tailwindcss/vite: ^4.0.0` (konflik generasi versi di `package.json:11, 18`), `@tailwindcss/forms: ^0.5.2`, `postcss: ^8.4.31`, `autoprefixer: ^10.4.2`
   - `alpinejs: ^3.4.2`, `axios: ^1.11.0`

---

## 3. Kondisi Proyek Saat Ini & Penilaian Umum

Secara fungsional, pengembang telah berhasil membangun alur operasional inti aplikasi piket sekolah yang cukup lengkap dengan antarmuka dashboard Bootstrap 5 bergaya modern. Namun, dari sudut pandang **rekayasa perangkat lunak, integritas database, dan keamanan aplikasi**, proyek ini menunjukkan ciri khas pengembangan iteratif cepat (*rapid prototyping*) yang **belum distabilkan untuk lingkungan produksi**.

### Ringkasan Kondisi Kritis yang Ditemukan:
1. **Ketidaksinkronan Skema Database (*Schema Drift*)**: Sedikitnya **5 kolom database krusial** (`users.role`, `classes.user_id`, `latenesses.is_archived`, `violations.is_archived`, `absences.is_archived`) digunakan secara aktif di kode PHP namun **tidak pernah ditulis ke dalam file migration** (`database/migrations/`). Proyek tidak dapat di-deploy ulang dari kode sumber menggunakan `php artisan migrate` tanpa error SQL.
2. **Celah Keamanan Kritis**:
   - Endpoint registrasi publik (`GET/POST /register`) masih terbuka bebas tanpa otorisasi Admin.
   - Terdapat dua file arsip penuh proyek (`sipiket-app.zip` 35 MB & `update-sipiket.zip` 37 MB) serta `.env` dan `laravel.log` (berisi token reset password & session ID) di dalam folder `htdocs/sipiket-app` yang berisiko terunduh publik apabila `DocumentRoot` Apache XAMPP tidak diarahkan secara ketat ke `public/`.
   - Kerentanan XSS melalui `{!! session('error') !!}` di `layouts/app.blade.php:408`.
   - Celah kontrol akses pada endpoint `POST /students/import` (terbuka bagi role `guru`) serta potensi IDOR pada profil/PDF siswa dan manipulasi absensi lintas kelas.
3. **Risiko Kehilangan Data Historis**:
   - Relasi `handled_by` / `handler_id` / `user_id` pada tabel `latenesses`, `violations`, `absences`, dan `student_permits` menggunakan `onDelete('cascade')` ke tabel `users`. Menghapus satu akun Guru Piket akan menghapus seluruh riwayat kedisiplinan siswa yang pernah dicatatnya.
   - Form `absences/create` selalu me-reset pilihan kehadiran seluruh siswa ke **"Hadir"**, sehingga penyimpanan kedua pada kelas & hari yang sama akan menghapus data siswa `Sakit`/`Izin`/`Alpa` yang dicatat sebelumnya.
4. **Fitur Rusak / Belum Selesai**:
   - **Import Excel Siswa** gagal total karena kesalahan nama kolom `class_room_id` vs `class_id` di `StudentsImport.php:17`.
   - **Backup Database** gagal karena memanggil `env()` secara langsung saat `bootstrap/cache/config.php` aktif.
   - **Reset Tahun Ajaran** berisiko crash pada siswa kelas XII (`class_id => null` pada kolom `NOT NULL`) dan tidak menyaring data arsip (`is_archived`) secara konsisten di halaman Profil Siswa, Wali Kelas, dan Laporan.
   - **Log Aktivitas** selalu menampilkan label `"Aktivitas"` karena salah memanggil properti `$log->action` (seharusnya `$log->activity`).
   - **Profil Siswa & PDF** menampilkan `" Menit"` kosong (`$l->late_minutes` tidak ada di DB) dan poin pelanggaran selalu `+0`.
   - **Portal PJJ** (`PjjAttendanceController`) belum memiliki route, menggunakan PIN hardcoded `123456`, dan salah menyimpan status `'Hadir'` ke tabel ketidakhadiran (`absences`).

> Detail teknis lengkap beserta lokasi file, nomor baris, ERD, analisis risiko, dan roadmap perbaikan disajikan secara terstruktur dalam dokumen `02` hingga `10` serta dirangkum utuh pada `LAPORAN-AUDIT-LENGKAP.md`.
