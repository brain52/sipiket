# 02 — DOKUMENTASI ARSITEKTUR SISTEM
**Proyek:** Sistem Informasi SiPiket (`C:\xampp\htdocs\sipiket-app`)  
**Tanggal Audit:** 14 Desember 2026

---

## 1. Struktur Direktori Proyek & Fungsi Setiap Direktori

Berikut adalah struktur direktori aktual proyek `sipiket-app` beserta penjelasan fungsi dan temuan arsitektural pada masing-masing area:

```text
C:\xampp\htdocs\sipiket-app\
├── app/
│   ├── Http/
│   │   ├── Controllers/          # 17 Controller aplikasi + 9 Controller Auth (Breeze)
│   │   ├── Middleware/           # RoleMiddleware.php (RBAC kustom berbasis kolom users.role)
│   │   └── Requests/             # LoginRequest.php & ProfileUpdateRequest.php (yatim/tidak terpakai)
│   ├── Imports/                  # StudentsImport.php (Maatwebsite Excel ToModel)
│   ├── Models/                   # 11 Model Eloquent (User, Student, ClassRoom, Absence, dll.)
│   ├── Providers/                # AppServiceProvider.php (Bootstrap 5 Paginator & kustomisasi email reset)
│   └── View/Components/          # AppLayout.php & GuestLayout.php (sisa komponen Breeze)
├── bootstrap/
│   ├── app.php                   # Konfigurasi routing, alias middleware 'role', handler TokenMismatch (419)
│   ├── providers.php             # Registrasi AppServiceProvider
│   └── cache/                    # PERHATIAN: Berisi config.php & routes-v7.php (cache aktif!)
├── config/                       # 11 file konfigurasi Laravel 12 + config/permission.php (Spatie)
├── database/
│   ├── factories/                # UserFactory.php & StudentFactory.php
│   ├── migrations/               # 14 file migration (TIDAK SINKRON dengan skema DB aktual)
│   ├── seeders/                  # DatabaseSeeder.php (masih memakai Spatie Role, belum kolom role)
│   └── database.sqlite           # File SQLite kosong (DB aktual menggunakan MySQL db_sipiket)
├── public/
│   ├── build/                    # Bundle Vite hasil kompilasi Tailwind/Alpine untuk halaman Breeze
│   ├── icons/                    # Ikon PWA (192x192 & 512x512)
│   ├── .htaccess                 # Rewrite rule Apache ke Front Controller index.php
│   ├── index.php                 # Entry point HTTP aplikasi Laravel
│   ├── logo.png                  # Logo sekolah untuk kop surat PDF DomPDF
│   ├── manifest.json             # Web App Manifest PWA
│   └── sw.js                     # Service Worker PWA (strategi Network-First)
├── resources/
│   ├── css/ & js/                # Source Tailwind CSS & Alpine.js (hanya terpakai di view Breeze)
│   └── views/                    # 41 file Blade + 1 file sampah shortcut Windows (layouts/sipiket-app.lnk)
├── routes/
│   ├── web.php                   # Seluruh route HTTP aplikasi utama (3 grup hak akses)
│   ├── auth.php                  # Route autentikasi Laravel Breeze (termasuk /register yang terbuka)
│   └── console.php               # Command artisan bawaan ('inspire')
├── storage/
│   ├── app/public/selfies/       # Penyimpanan bukti foto selfie PJJ (terdapat 3 sampel PNG)
│   ├── framework/                # Compiled Blade views, cache, sessions lokal
│   └── logs/laravel.log          # Log runtime (~7.983 baris; menyimpan riwayat error & debug email)
├── tests/
│   ├── Feature/                  # 8 file test bawaan Laravel Breeze (0 test modul SiPiket)
│   └── Unit/                     # 1 file ExampleTest bawaan
├── sipiket-app.zip               # TEMUAN KRITIS: Arsip proyek 35,05 MB di root folder web
└── update-sipiket.zip            # TEMUAN KRITIS: Arsip proyek 37,37 MB di root folder web
```

---

## 2. Pola Arsitektur Aplikasi

Aplikasi SiPiket menerapkan pola **Monolithic Server-Side Rendered (SSR) MVC** standar Laravel tanpa pemisahan *Service Layer*, *Repository Pattern*, *Action Class*, maupun *Laravel Policy/Gate*:

1. **Presentation Layer (Blade + CDN JS/CSS)**:
   - Seluruh halaman operasional merender HTML di server melalui `@extends('layouts.app')` (Bootstrap 5.3 via CDN).
   - Dokumen cetak memiliki dua mekanisme berbeda:
     - **Server-side PDF Rendering** via `barryvdh/laravel-dompdf` (`latenesses/pdf.blade.php`, `students/pdf.blade.php`, `reports/pdf.blade.php`, `reports/absence_pdf.blade.php`).
     - **Browser Print Dialog (`window.print()`)** via HTML murni (`student_permits/print.blade.php`).
2. **Routing & Middleware Layer**:
   - Tidak terdapat `routes/api.php` (murni aplikasi web berbasis sesi `web` middleware group).
   - Autentikasi menggunakan session guard `web` (penyimpanan sesi di tabel `sessions` database MySQL).
   - Otorisasi menggunakan middleware kustom `App\Http\Middleware\RoleMiddleware` (alias `role` di `bootstrap/app.php:17-19`) yang dikombinasikan dengan pengecekan manual `abort_if(auth()->user()->role != ..., 403)` di dalam method controller.
3. **Controller Layer (Fat Controllers)**:
   - Validasi input (`$request->validate()`), otorisasi tambahan (`abort_if`), query agregasi, perhitungan rumus jarak GPS Haversine, perangkaian teks WhatsApp, pembuatan stream CSV, pencatatan `ActivityLog::record()`, hingga transaksi kenaikan kelas seluruhnya ditulis langsung di dalam Controller.
   - Hanya `LoginRequest` yang memakai `FormRequest` aktif (`ProfileUpdateRequest` sudah tidak terhubung ke `ProfileController`).
4. **Data Access Layer (Eloquent ORM & Query Builder)**:
   - Mayoritas operasi memakai Eloquent Model (`App\Models\*`), namun beberapa bagian memanggil `DB::table('classes')` secara langsung—termasuk di dalam view `resources/views/layouts/app.blade.php:248` dan `WaliKelasController.php:14`.

---

## 3. Diagram Arsitektur & Alur Request

```mermaid
flowchart TD
    Client["Browser Desktop / Smartphone (PWA)"]
    Apache["Apache XAMPP (public/index.php)"]
    Boot["bootstrap/app.php\n(Cached Config & Routes)"]
    WebMW["Middleware Group 'web'\n(Session DB, CSRF, ShareErrors)"]
    AuthMW["Middleware 'auth'\n(Session Guard)"]
    RoleMW["RoleMiddleware ('role:admin,piket' / 'role:admin')"]
    Ctrl["Controllers (17 Modul)\nValidasi + Logika Bisnis + Otorisasi Inline"]
    Models["Eloquent Models / DB Facade"]
    MySQL[("MySQL: db_sipiket")]
    DomPDF["DomPDF / CSV Stream / Mysqldump"]
    Blade["Blade Views\n(Bootstrap 5 CDN / Tailwind Vite)"]

    Client -->|HTTP Request| Apache --> Boot --> WebMW
    WebMW -->|Guest Routes: /login, /register, /forgot-password| AuthCtrl["Auth Controllers"]
    WebMW -->|Protected Routes| AuthMW --> RoleMW --> Ctrl
    Ctrl --> Models --> MySQL
    Ctrl -->|HTML Response| Blade --> Client
    Ctrl -->|File Stream / Download| DomPDF --> Client
```

### Penanganan Eksepsi Khusus (`bootstrap/app.php:21-24`)
Aplikasi memiliki kustomisasi pada `TokenMismatchException` (HTTP 419 CSRF Expired) yang otomatis me-redirect pengguna kembali ke `route('login')` alih-alih menampilkan halaman error 419 bawaan Laravel.

---

## 4. Pemetaan Struktur Routing & Hierarki Otorisasi

Berdasarkan `routes/web.php` dan `routes/auth.php`, terdapat **4 lapisan akses**:

### Lapisan 0 — Publik / Guest (`middleware('guest')` + Redirect Root)
- `GET /` → Redirect ke `/login` (`routes/web.php:18`).
- `GET|POST /login`, `GET|POST /forgot-password`, `GET /reset-password/{token}`, `POST /reset-password`.
- **TEMUAN KEAMANAN**: `GET|POST /register` (`routes/auth.php:15-18`) masih aktif untuk publik.

### Lapisan 1 — Akses Umum Terautentikasi (`middleware('auth')` — Role: `admin`, `piket`, `guru`)
- `GET /dashboard` (`DashboardController@index`) — memakai `['auth', 'verified']`, namun `User` tidak mengimplementasikan `MustVerifyEmail` sehingga sama dengan `auth`.
- `GET /profile` (`ProfileController@index`) & `PUT /profile/password` (`ProfileController@updatePassword`). *(Catatan: Terdapat duplikasi `GET /profile` dan route rusak `PATCH/DELETE /profile` di baris 32-34)*.
- `Route::resource('teacher_attendances', ...)` — Presensi GPS guru (`index`, `create`, `store`; 4 route sisanya tidak punya method).
- `GET /laporan-kelasku` (`WaliKelasController@index`) — Dibatasi di dalam controller hanya bagi user yang tercatat di `classes.user_id`.
- `GET /violations/create` & `POST /violations` — Semua guru bisa mencatat pelanggaran siswa.
- `Route::resource('absences', ...)->except(['show','edit','update'])` — Semua guru bisa melihat & menginput absensi; method `destroy` dibatasi `admin,piket` di level controller.
- `GET /students/{student}` & `GET /students/{id}/export-pdf` — Semua user login bisa melihat detail & mencetak PDF siswa mana pun.
- **TEMUAN SALAH PENEMPATAN ROUTE**: `POST /students/import` (`routes/web.php:48`) berada di lapisan umum ini tanpa proteksi role!

### Lapisan 2 — Akses Menengah (`middleware(['auth', 'role:admin,piket'])`)
- `Route::resource('students', ...)->except(['show'])` — Di dalam controller, `create`, `store`, `edit`, `update`, `destroy` dibatasi lagi hanya untuk `admin` via `abort_if`, sehingga `piket` hanya bisa mengakses `index`.
- `GET /latenesses/create`, `POST /latenesses`, `GET /latenesses/{id}/print`.
- `GET /reports`, `GET /reports/print`, `GET /reports/excel`, `GET /reports/absences/pdf`, `GET /reports/absences/excel`.
- `GET /broadcast` (`BroadcastController@index`).
- `Route::resource('student_permits', ...)` + `GET /student_permits/{id}/print`.
- `Route::resource('guest_books', ...)`.

### Lapisan 3 — Akses Tingkat Tinggi (`middleware(['auth', 'role:admin'])`)
- `Route::resource('users', ...)->except(['show'])`.
- `Route::resource('class-rooms', ...)->except(['show', 'create', 'store', 'destroy'])`.
- `POST /reset-tahun-ajaran` (`ClassRoomController@resetTahunAjaran`).
- `GET /activity-logs` (`ActivityLogController@index`).
- `GET /backup-database` (`BackupController@download`).
- `GET /settings` & `POST /settings` (`SettingController@index, update`).

---

## 5. Hubungan Frontend dan Backend & Inkonsistensi Arsitektur

1. **Dualisme Aset Frontend (CDN vs Vite)**:
   - Halaman utama tidak memanggil `@vite(...)` sama sekali di `layouts/app.blade.php`, sehingga perubahan pada `resources/css/app.css` atau `resources/js/app.js` tidak berdampak pada dashboard maupun modul utama.
   - Sebaliknya, seluruh library UI utama dimuat dari CDN (`jsdelivr`, `jquery.com`, `unpkg.com`). Jika jaringan sekolah kehilangan koneksi internet eksternal (hanya berjalan di intranet/LAN lokal), tampilan Bootstrap, ikon, Select2, SweetAlert2, Chart.js, pemindai QR, dan peta Leaflet akan gagal dimuat.
2. **Query Database di Dalam Layer View (Pelanggaran MVC)**:
   - `resources/views/layouts/app.blade.php:248-250` menjalankan query `DB::table('classes')->where('user_id', auth()->id())->first()` pada **setiap kali halaman dirender** untuk menentukan menu *Laporan Kelasku*.
   - `resources/views/dashboard.blade.php:78-80` menjalankan query `TeacherAttendance::where('user_id', auth()->id())->whereDate('date', $today)->first()` langsung di dalam file Blade.
3. **Cache Konfigurasi & Route Aktif di Direktori Pengembangan**:
   - Keberadaan `bootstrap/cache/config.php` dan `bootstrap/cache/routes-v7.php` membuat aplikasi mengabaikan pembacaan langsung `.env` via `env()` di luar `config/` (yang merusak `BackupController`) dan berisiko membuat pengembang kebingungan saat perubahan `routes/web.php` tidak langsung aktif sebelum menjalankan `php artisan optimize:clear`.
