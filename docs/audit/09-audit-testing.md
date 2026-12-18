# 09 — HASIL AUDIT TESTING, LOG RUNTIME, & KOMPATIBILITAS
**Proyek:** Sistem Informasi SiPiket (`C:\xampp\htdocs\sipiket-app`)  
**Framework Testing:** PHPUnit `^11.5.50` (`phpunit.xml`)  
**Tanggal Audit:** 14 Desember 2026

---

## 1. Inventarisasi & Cakupan Automated Testing Saat Ini

Berdasarkan pemeriksaan seluruh direktori `tests/` dan konfigurasi `phpunit.xml` (yang menggunakan SQLite in-memory `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`):

### 1.1 Daftar File Test yang Tersedia
| File Test | Jenis | Asal Kode | Status Prediksi Eksekusi Aktual |
|---|---|---|---|
| `tests/Unit/ExampleTest.php` | Unit | Boilerplate Laravel | Lulus (`assertTrue(true)`), tidak menguji kode aplikasi. |
| `tests/Feature/ExampleTest.php` | Feature | Boilerplate Laravel | **GAGAL**: Menguji `GET /` harus HTTP `200`, padahal `routes/web.php:18` me-redirect `/` ke `/login` (HTTP **`302`**). |
| `tests/Feature/ProfileTest.php` (5 test) | Feature | Boilerplate Breeze | **GAGAL TOTAL (5/5 Error 500)**: 1) `RefreshDatabase` menjalankan migration tanpa kolom `classes.user_id` sehingga render `layouts/app.blade.php:249` crash SQLite `no such column: user_id`. 2) `PATCH /profile` dan `DELETE /profile` memanggil method `ProfileController@update` dan `destroy` yang sudah dihapus! |
| `tests/Feature/Auth/AuthenticationTest.php` | Feature | Boilerplate Breeze | **GAGAL pada Redirect/Follow**: Login berhasil redirect ke `/dashboard`, namun jika diikuti atau saat `RefreshDatabase` berjalan bersama view utama akan terbentur ketiadaan kolom `users.role`, `classes.user_id`, dan `*.is_archived` di migration. |
| `tests/Feature/Auth/RegistrationTest.php` | Feature | Boilerplate Breeze | Menguji `/register` yang justru secara bisnis **seharusnya dinonaktifkan**. |
| `tests/Feature/Auth/PasswordResetTest.php` | Feature | Boilerplate Breeze | Boilerplate standar Breeze. |
| `tests/Feature/Auth/PasswordUpdateTest.php` | Feature | Boilerplate Breeze | Menguji `PUT /password` (route Breeze lama), **bukan** `PUT /profile/password` (`ProfileController@updatePassword`) yang dipakai UI SiPiket! |
| `tests/Feature/Auth/PasswordConfirmationTest.php` | Feature | Boilerplate Breeze | Boilerplate standar Breeze. |
| `tests/Feature/Auth/EmailVerificationTest.php` | Feature | Boilerplate Breeze | Menguji verifikasi email, padahal `User` model tidak mengimplementasikan `MustVerifyEmail`. |

### 1.2 Matriks Cakupan Pengujian Modul SiPiket
| Area Pengujian | Jumlah Test Saat Ini | Cakupan | Catatan |
|---|---|---|---|
| **Role-Based Access Control (`RoleMiddleware`)** | 0 | **0%** | Tidak ada test yang memverifikasi batas akses `admin` vs `piket` vs `guru`. |
| **CRUD Data Master (Siswa, Kelas, User)** | 0 | **0%** | Bug `StudentsImport` (`class_room_id`) tidak terdeteksi karena ketiadaan test. |
| **Transaksi Harian (Absensi, Terlambat, Pelanggaran, Izin)** | 0 | **0%** | Bug penghapusan absensi saat simpan kedua tidak terdeteksi karena ketiadaan test. |
| **Presensi GPS Guru (Rumus Haversine & Jam Telat)** | 0 | **0%** | Belum ada unit test untuk `calculateDistance()` maupun batas pukul 07:00. |
| **Laporan, PDF, CSV, Broadcast WA, Reset Tahun Ajaran** | 0 | **0%** | Belum ada feature test maupun database transaction test. |

> **Kendala Eksekusi Langsung pada Lingkungan Audit**:  
> Proyek berada di luar workspace aktif editor (`C:\xampp\htdocs\sipiket-app`), sehingga sandbox terminal membatasi eksekusi proses binary CLI (`php.exe artisan test`) terhadap `vendor/autoload.php`. Sesuai aturan kerja audit (*"Jika pengujian membutuhkan database yang belum tersedia, jangan memaksakan eksekusi. Catat kendalanya"*), tidak dilakukan pemaksaan eksekusi maupun perubahan database. Namun analisis deterministik terhadap `phpunit.xml` (`:memory:` SQLite) dan file migration membuktikan secara pasti bahwa `php artisan test` **pasti gagal** sebelum *schema drift* pada migration diperbaiki.

---

## 2. Audit Route Bermasalah & Halaman Berpotensi Runtime Error (HTTP 500)

Penelusuran silang antara `routes/web.php` (serta `bootstrap/cache/routes-v7.php`) dengan seluruh method Controller menemukan **16 endpoint terdaftar yang akan menghasilkan HTTP 500 Error** apabila diakses:

| Endpoint Terdaftar | Nama Route | Penyebab Runtime Error (HTTP 500) |
|---|---|---|
| `PATCH /profile` | `profile.update` | `BadMethodCallException`: `ProfileController::update()` tidak ada. |
| `DELETE /profile` | `profile.destroy` | `BadMethodCallException`: `ProfileController::destroy()` tidak ada. |
| `GET /teacher_attendances/{id}` | `teacher_attendances.show` | `BadMethodCallException`: Method `show()` tidak ada di `TeacherAttendanceController`. |
| `GET /teacher_attendances/{id}/edit` | `teacher_attendances.edit` | `BadMethodCallException`: Method `edit()` tidak ada di `TeacherAttendanceController`. |
| `PUT/PATCH /teacher_attendances/{id}` | `teacher_attendances.update` | `BadMethodCallException`: Method `update()` tidak ada di `TeacherAttendanceController`. |
| `DELETE /teacher_attendances/{id}` | `teacher_attendances.destroy` | `BadMethodCallException`: Method `destroy()` tidak ada di `TeacherAttendanceController`. |
| `GET /student_permits/{id}` | `student_permits.show` | `BadMethodCallException`: Method `show()` tidak ada di `StudentPermitController`. |
| `GET /student_permits/{id}/edit` | `student_permits.edit` | `BadMethodCallException`: Method `edit()` tidak ada di `StudentPermitController`. |
| `PUT/PATCH /student_permits/{id}` | `student_permits.update` | `BadMethodCallException`: Method `update()` tidak ada di `StudentPermitController`. |
| `DELETE /student_permits/{id}` | `student_permits.destroy` | `BadMethodCallException`: Method `destroy()` tidak ada di `StudentPermitController`. |
| `GET /guest_books/create` | `guest_books.create` | `BadMethodCallException`: Method `create()` tidak ada di `GuestBookController`. |
| `GET /guest_books/{id}` | `guest_books.show` | `BadMethodCallException`: Method `show()` tidak ada di `GuestBookController`. |
| `GET /guest_books/{id}/edit` | `guest_books.edit` | `BadMethodCallException`: Method `edit()` tidak ada di `GuestBookController`. |
| `PUT/PATCH /guest_books/{id}` | `guest_books.update` | `BadMethodCallException`: Method `update()` tidak ada di `GuestBookController`. |
| `DELETE /guest_books/{id}` | `guest_books.destroy` | `BadMethodCallException`: Method `destroy()` tidak ada di `GuestBookController`. |
| `POST /guest_books` *(tanpa isi Instansi)* | `guest_books.store` | `QueryException (1048)`: `Column 'institution' cannot be null`. |

Selain itu terdapat 2 fitur yang gagal fungsional saat dieksekusi:
- `GET /backup-database` (`backup.database`): Gagal koneksi PDO di `Mysqldump` karena `env()` bernilai `null` saat `bootstrap/cache/config.php` aktif.
- `POST /students/import` (`students.import`): Gagal SQL di `StudentsImport` karena salah nama kolom `class_room_id`.

---

## 3. Pemeriksaan Log Runtime (`storage/logs/laravel.log`)

File `storage/logs/laravel.log` berukuran ~7.983 baris (periode Juni 2026 – Agustus/September 2026). Temuan penting dari jejak log aktual:

1. **Kegagalan Koneksi MySQL Berulang (`SQLSTATE[HY000] [2002]`)** (`baris 7204, 7332`):
   Terjadi ketika service MySQL pada XAMPP belum dinyalakan saat aplikasi diakses. Karena `SESSION_DRIVER=database`, setiap request langsung melempar exception `QueryException` sebelum mencapai halaman login dan menuliskan ID sesi pengguna ke dalam file log.
2. **Riwayat Error Variabel & Kolom Selama Pengembangan**:
   - `Column not found: 1054 Unknown column 'class_room_id' in 'where clause'` pada `ReportController.php:51` (`baris 5604`) — sudah diperbaiki di `ReportController`, tetapi bug identik **masih tertinggal di `app/Imports/StudentsImport.php:17`**.
   - `Call to undefined method SettingController::middleware()` (`baris 5670`) — akibat perubahan arsitektur Controller di Laravel 11/12; sudah diperbaiki dengan `abort_if`.
   - `MassAssignmentException: Add [_token] to fillable property on [App\Models\Setting]` (`baris 5790`) — sudah diperbaiki di `SettingController`, namun memicu developer membuka `$guarded = []` di model-model lain.
   - `Undefined variable $item` di `reports/index.blade.php` (`baris 6696`) dan `Undefined variable $request` di `auth/forgot-password.blade.php` (`baris 7714`).
3. **Log Email Reset Password Plaintext (`local.DEBUG`)** (`baris 6404, 6550, 7840`):
   Merekam penuh isi HTML/teks email beserta tautan token reset password aktif ke dalam file log tanpa rotasi (`LOG_STACK=single`).

---

## 4. Evaluasi Potensi Konflik Dependensi & Lingkungan PHP 8.5

1. **Kompatibilitas PHP 8.5.7 pada XAMPP**:
   XAMPP lokal menjalankan **PHP `8.5.7`**. Sementara `laravel/framework v12.62.0` dan komponen Symfony `v7.4.x` mendukung PHP 8.2–8.5, dua paket pihak ketiga memiliki risiko kompatibilitas pada PHP 8.5:
   - `ifsnop/mysqldump-php` (`v2.12`, rilis terakhir April 2023): Pustaka lawas yang tidak lagi aktif dipelihara untuk PHP 8.4/8.5.
   - `maatwebsite/excel` (`3.1.69`) mengunci `phpoffice/phpspreadsheet: ^1.30.4` (cabang 1.x lawas) yang pada PHP 8.5 berpotensi memunculkan *deprecation notices* apabila error reporting ketat diaktifkan.
2. **Konflik Versi Tailwind CSS di `package.json`**:
   `package.json` memuat `tailwindcss: ^3.1.0` (v3) sekaligus `@tailwindcss/vite: ^4.0.0` (v4). Apabila `npm update` atau perubahan `vite.config.js` dilakukan tanpa merapikan salah satu versi, proses `npm run build` berisiko gagal kompilasi CSS.
3. **Inkompatibilitas SQLite Testing vs MySQL Produksi**:
   `phpunit.xml` memakai SQLite `:memory:`, sementara `ReportController.php:88-95` menggunakan `->where('status', 'sakit')` (huruf kecil) sedangkan `absences/create.blade.php:168` menyimpan `'Sakit'` (huruf kapital awal). Di MySQL (`utf8mb4_unicode_ci`) perbandingan bersifat *case-insensitive* sehingga terhitung, tetapi di **SQLite bersifat *case-sensitive*** sehingga `sakit_count`, `izin_count`, dan `alpa_count` akan selalu menghasilkan **`0`** saat diuji dengan PHPUnit!

---

## 5. Rekomendasi Strategi Pengujian

1. **Sinkronkan Migration Terlebih Dahulu**: Pastikan `php artisan migrate:fresh` pada database **testing terpisah** (`:memory:` atau `db_sipiket_test`) berhasil 100% tanpa error kolom hilang.
2. **Hapus/Sesuaikan Test Breeze Usang**: Sesuaikan `ExampleTest` (`assertRedirect('/login')`), ganti `ProfileTest` agar menguji `GET /profile` dan `PUT /profile/password`, serta ubah `RegistrationTest` untuk memastikan `/register` tertutup (404).
3. **Bangun Suite Feature Test Prioritas untuk SiPiket**:
   - `AuthorizationMatrixTest`: Memastikan `guru`, `piket`, dan `admin` hanya bisa mengakses endpoint sesuai matriks hak akses.
   - `AbsenceWorkflowTest`: Memastikan input absensi kedua pada kelas & hari yang sama tidak menghapus siswa `Sakit/Izin/Alpa` sebelumnya.
   - `AcademicYearResetTest`: Memastikan kenaikan kelas `X→XI→XII→Alumni` dan pengarsipan `is_archived` bekerja akurat.
   - `TeacherGeofenceTest` (Unit Test): Menguji akurasi rumus Haversine di dalam/luar batas radius meter dan batas pukul `07:00`.
   - `StudentImportTest`: Menguji import Excel valid dan penolakan format tidak valid.
