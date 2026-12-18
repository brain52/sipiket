# 05 — HASIL AUDIT KEAMANAN APLIKASI
**Proyek:** Sistem Informasi SiPiket (`C:\xampp\htdocs\sipiket-app`)  
**Standar Evaluasi:** OWASP Top 10 & Laravel 12 Security Best Practices  
**Tanggal Audit:** 14 Desember 2026

---

## 1. Ringkasan Eksekutif Postur Keamanan

Secara bawaan, Laravel 12 telah memberikan perlindungan dasar yang baik terhadap SQL Injection (melalui PDO prepared statements pada Eloquent/Query Builder), password hashing (`bcrypt` 12 rounds via `Hash::make()` & cast `'hashed'`), serta CSRF token (`@csrf` ditemukan pada seluruh form `POST/PUT/PATCH/DELETE`).

Namun, audit menemukan **beberapa kerentanan kritis dan berisiko tinggi pada konfigurasi autentikasi, kontrol akses berbasis peran (RBAC/IDOR), escaping output JavaScript (XSS), serta penempatan file proyek di dalam XAMPP `htdocs`** yang membuat aplikasi **belum aman untuk diekspos ke jaringan lokal terbuka (Wi-Fi siswa) maupun internet publik**.

| Tingkat Risiko | Jumlah Temuan | Ringkasan Area |
|---|---|---|
| **Critical** | **2** | Registrasi publik `/register` terbuka bebas; eksposur `.env`, `.zip` kode sumber, & `laravel.log` di folder `htdocs`. |
| **High** | **4** | Stored/Reflected XSS via `{!! session('error') !!}`; salah penempatan route `students.import` & IDOR data siswa/absensi; kebocoran token reset password & session ID di `laravel.log`; PIN PJJ hardcoded `123456` + upload Base64 tanpa validasi. |
| **Medium** | **5** | Spoofing GPS absensi guru; CSV Formula Injection & HTTP Header Injection pada laporan; `$guarded = []` (mass assignment); enkripsi sesi & flag cookie HTTPS nonaktif; `GET /backup-database` mengekspor tabel kredensial/sesi via HTTP GET. |
| **Low** | **2** | Caching halaman `/login` ber-CSRF di Service Worker `sw.js`; ketiadaan pencatatan IP/User-Agent & cakupan audit log belum menyeluruh. |
| **Informational** | **2** | Dualisme paket `spatie/laravel-permission` yang tidak dipakai; tidak adanya kebijakan kompleksitas password selain `min:8` pada `UserController`. |

---

## 2. Rincian Temuan Kerentanan & Rekomendasi Perbaikan

### 2.1 Kategori CRITICAL

#### [SEC-01] Endpoint Registrasi Publik (`/register`) Aktif Tanpa Otorisasi
- **Tingkat Risiko:** **Critical** (OWASP A01: Broken Access Control / A07: Identification & Authentication Failures)
- **Lokasi File:** `routes/auth.php:15-18`, `app/Http/Controllers/Auth/RegisteredUserController.php:21-50`
- **Bukti Implementasi:**
  Route `GET /register` dan `POST /register` berada di dalam grup `middleware('guest')`. Ketika pengunjung mengisi form registrasi, `RegisteredUserController::store()` langsung membuat record `User::create(...)`, menjalankan `Auth::login($user)`, dan mengarahkan pengguna ke `/dashboard`. Selain itu, `App\Models\User` (`app/Models/User.php:9`) tidak mengimplementasikan `MustVerifyEmail`, sehingga middleware `verified` pada route `/dashboard` (`routes/web.php:21`) otomatis meloloskan akun baru tersebut.
- **Dampak Nyata:**
  Siapa pun di jaringan yang sama (termasuk siswa) dapat membuat akun sendiri tanpa persetujuan Admin IT. Begitu login, akun tersebut otomatis masuk ke grup `middleware('auth')` (`routes/web.php:27-52`) dan dapat:
  1. Melihat statistik internal sekolah di `/dashboard`.
  2. Membuka & mengunduh PDF profil kedisiplinan siswa siapa pun melalui `/students/{id}` dan `/students/{id}/export-pdf`.
  3. Menginput atau **menghapus** catatan absensi kelas mana pun melalui `/absences/create` & `POST /absences` (bila default kolom `role` di MySQL adalah `'guru'`).
  4. Mencatat pelanggaran palsu terhadap siswa mana pun melalui `/violations/create`.
  5. Mengakses endpoint `POST /students/import`.
- **Rekomendasi Perbaikan:**
  Hapus atau beri komentar route `register` di `routes/auth.php:15-18` agar pembuatan akun hanya dapat dilakukan oleh Admin IT melalui modul Manajemen Pengguna (`/users`).

---

#### [SEC-02] Risiko Eksposur `.env`, Arsip Kode Sumber (`.zip`), dan File Log di Root XAMPP `htdocs`
- **Tingkat Risiko:** **Critical** (OWASP A05: Security Misconfiguration)
- **Lokasi File:**
  - `C:\xampp\htdocs\sipiket-app\sipiket-app.zip` (35,05 MB)
  - `C:\xampp\htdocs\sipiket-app\update-sipiket.zip` (37,37 MB)
  - `C:\xampp\htdocs\sipiket-app\.env`
  - `C:\xampp\htdocs\sipiket-app\storage\logs\laravel.log`
  - `C:\xampp\htdocs\sipiket-app\.gitignore` (belum mengabaikan `*.zip`)
- **Bukti Implementasi:**
  Seluruh proyek Laravel diletakkan langsung di bawah `C:\xampp\htdocs\sipiket-app`, dan di root proyek terdapat dua file backup kode sumber utuh (`.zip`). File `.htaccess` proteksi hanya ada di `public/.htaccess`, **tidak ada `.htaccess` penolak akses di root `sipiket-app/`**.
- **Dampak Nyata:**
  Jika Apache XAMPP dijalankan dengan `DocumentRoot "C:/xampp/htdocs"` (konfigurasi standar XAMPP), penyerang dapat mengunduh langsung `http://host/sipiket-app/.env` (berisi kredensial DB & `APP_KEY`), `http://host/sipiket-app/sipiket-app.zip` (seluruh source code), dan `http://host/sipiket-app/storage/logs/laravel.log` (berisi session ID & token reset password aktif!).
- **Rekomendasi Perbaikan:**
  1. Konfigurasikan VirtualHost Apache agar `DocumentRoot` menunjuk langsung ke `C:\xampp\htdocs\sipiket-app\public` (atau letakkan folder inti proyek di luar `htdocs`).
  2. Pindahkan/hapus `sipiket-app.zip` dan `update-sipiket.zip` dari direktori web serta tambahkan `*.zip` ke `.gitignore`.
  3. Tambahkan `.htaccess` penolak akses di root proyek dan `storage/` sebagai pertahanan berlapis (*defense-in-depth*).

---

### 2.2 Kategori HIGH

#### [SEC-03] Kerentanan Cross-Site Scripting (XSS) & Kebocoran Error SQL melalui `{!! session('error') !!}`
- **Tingkat Risiko:** **High** (OWASP A03: Injection — XSS & Information Exposure)
- **Lokasi File:**
  - `resources/views/layouts/app.blade.php:408` (`text: "{!! session('error') !!}",`)
  - `resources/views/layouts/app.blade.php:395` (`text: "{{ session('success') }}",`)
  - `app/Http/Controllers/ClassRoomController.php:117` (`'...: ' . $e->getMessage()`)
  - `app/Http/Controllers/BackupController.php:43` (`'...: ' . $e->getMessage()`)
- **Bukti Implementasi:**
  Layout utama menggunakan sintaks Blade tanpa escaping `{!! session('error') !!}` langsung di dalam literal string JavaScript tanda kutip ganda `"..."`. Di saat bersamaan, beberapa controller meneruskan pesan eksepsi mentah `$e->getMessage()` ke `session('error')`.
- **Dampak Nyata:**
  1. Jika pesan error mengandung input pengguna atau payload `<script>...</script>` / `"; alert(1); //`, browser pengguna (termasuk Admin) akan mengeksekusi JavaScript berbahaya.
  2. Jika `$e->getMessage()` mengandung karakter newline atau tanda kutip `"`, blok script SweetAlert2 rusak (*SyntaxError*) dan pesan error gagal tampil, sekaligus membocorkan struktur query SQL di *View Source*.
- **Rekomendasi Perbaikan:**
  Gunakan direktif `@json(session('error'))` dan `@json(session('success'))` pada konfigurasi `Swal.fire({ text: @json(session('error')) })`, serta catat detail `$e->getMessage()` ke `Log::error($e)` tanpa menampilkannya mentah ke pengguna.

---

#### [SEC-04] Broken Access Control pada Endpoint Import Siswa & IDOR Data Kedisiplinan Siswa
- **Tingkat Risiko:** **High** (OWASP A01: Broken Access Control)
- **Lokasi File:**
  - `routes/web.php:45-48`
  - `app/Http/Controllers/StudentController.php:97-112, 158-183`
  - `app/Http/Controllers/AbsenceController.php:46-86`
- **Bukti Implementasi:**
  1. **Salah Grup Middleware pada Import Siswa**: Route `POST /students/import` (`routes/web.php:48`) diletakkan di grup `auth` umum (Akses Umum), dan method `StudentController::import()` (`baris 170`) **tidak memiliki pengecekan `abort_if(auth()->user()->role != 'admin', 403)`** (berbeda dengan `create`, `store`, `edit`, `update`, `destroy` yang semuanya memakai `abort_if`). Akibatnya user ber-role `guru` atau `piket` dapat memanggil `POST /students/import` secara langsung.
  2. **IDOR pada Detail & PDF Siswa**: Route `GET /students/{student}` dan `GET /students/{id}/export-pdf` (`routes/web.php:45-46`) dibuka untuk semua user login agar Wali Kelas bisa melihat profil siswanya, tetapi `StudentController::show()` dan `exportPdf()` **tidak memeriksa** apakah guru yang mengakses benar-benar Wali Kelas dari `$student->class_id` (atau `admin`/`piket`). Guru biasa dapat mengganti angka `{id}` secara berurutan (`/students/1/export-pdf`, `/students/2/export-pdf`, dst.) untuk mengunduh rekap seluruh siswa sekolah.
  3. **Manipulasi Parameter `attendance[$studentId]` Lintas Kelas**: Pada `AbsenceController::store()` (`baris 60`), `$studentId` diambil langsung dari key array POST `attendance[<id>]` tanpa memverifikasi bahwa siswa tersebut berada di `$request->class_id`, dan tanpa memvalidasi isi `$status` (`in:hadir,Sakit,Izin,Alpa`).
- **Rekomendasi Perbaikan:**
  1. Pindahkan route `POST /students/import` ke dalam grup `middleware('role:admin')`.
  2. Terapkan Laravel `StudentPolicy` pada `show` dan `exportPdf` (izinkan hanya `admin`, `piket`, atau `guru` yang merupakan Wali Kelas dari `$student->class_id`).
  3. Di `AbsenceController::store()`, validasi `'attendance.*' => 'required|in:hadir,Sakit,Izin,Alpa'` dan batasi query `Student::where('class_id', $request->class_id)->pluck('id')` saat memproses penyimpanan.

---

#### [SEC-05] Kebocoran Token Reset Password Aktif & Session ID di `storage/logs/laravel.log` + Mode `APP_DEBUG=true`
- **Tingkat Risiko:** **High** (OWASP A02/A09: Sensitive Data Exposure in Logs)
- **Lokasi File:** `storage/logs/laravel.log:6422, 6568, 7204, 7332, 7858`, `.env.example:4, 21, 50`
- **Bukti Implementasi:**
  1. Konfigurasi `MAIL_MAILER=log` dan `LOG_LEVEL=debug` menulis seluruh isi email reset password—termasuk URL lengkap beserta **plaintext reset token** yang berlaku 60 menit—ke dalam `storage/logs/laravel.log`.
  2. Saat koneksi MySQL terputus (`laravel.log:7204`), Laravel mencatat query lengkap `select * from sessions where id = <SESSION_ID_AKTIF>` ke dalam file log.
  3. Lingkungan aktif berjalan dengan `APP_ENV=local` dan `APP_DEBUG=true` yang menampilkan stack trace lengkap saat terjadi eksepsi.
- **Rekomendasi Perbaikan:**
  Saat naik ke tahap uji pengguna/produksi, wajib set `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=error` (atau `warning`), gunakan SMTP nyata untuk email reset password, dan bersihkan/rotasi file log lama.

---

#### [SEC-06] Kelemahan Keamanan Modul PJJ (PIN Hardcoded & Upload Base64 Tanpa Validasi)
- **Tingkat Risiko:** **High** (jika route diaktifkan)
- **Lokasi File:** `app/Http/Controllers/PjjAttendanceController.php:19-64`
- **Bukti Implementasi:**
  - Baris 30 menggunakan PIN statis hardcoded `$pinValid = '123456';` tanpa rate limiting (sangat mudah ditebak/brute-force).
  - Baris 42-51 memotong string `foto_selfie` dengan `explode(";base64,", ...)` tanpa mengecek format array, tanpa memverifikasi bahwa hasil `base64_decode` benar-benar citra PNG/JPEG valid (`getimagesizefromstring` / MIME validation), dan tanpa batas ukuran payload (berisiko DoS penyimpanan disk `storage/app/public/selfies/`).
- **Rekomendasi Perbaikan:**
  Jangan mengaktifkan route `PjjAttendanceController` sebelum PIN dikelola dinamis per sesi kelas dengan masa berlaku & throttling, serta upload citra divalidasi ukuran maksimal dan signature MIME-nya.

---

### 2.3 Kategori MEDIUM

#### [SEC-07] Bypass Validasi Lokasi GPS (Client-Side Geolocation Spoofing) pada Absensi Guru
- **Tingkat Risiko:** **Medium**
- **Lokasi File:** `app/Http/Controllers/TeacherAttendanceController.php:57-74`, `resources/views/teacher_attendances/create.blade.php:78-79`
- **Bukti & Dampak:** Koordinat `latitude` dan `longitude` dikirim melalui `<input type="hidden">` dari browser dan tidak divalidasi tipe datanya (`numeric|between:-90,90` / `between:-180,180`). Pengguna dapat mengubah nilai input hidden melalui Inspect Element atau ekstensi Fake GPS ke titik koordinat sekolah, serta input string non-numerik akan memicu `TypeError` pada `deg2rad()`. Server juga tidak menyimpan koordinat aktual, IP, maupun User-Agent guru ke tabel `teacher_attendances` untuk keperluan audit.
- **Rekomendasi:** Tambahkan validasi `numeric|between:...`, simpan koordinat + IP + device info pada saat clock-in/clock-out, dan kombinasikan dengan verifikasi jaringan Wi-Fi sekolah (IP/subnet) atau QR dinamis di ruang piket bila dibutuhkan akurasi tinggi.

#### [SEC-08] CSV Formula Injection & Raw HTTP Header pada Ekspor Laporan
- **Tingkat Risiko:** **Medium**
- **Lokasi File:** `app/Http/Controllers/ReportController.php:153-204, 220-233`
- **Bukti & Dampak:**
  1. `ReportController::excel()` menulis kolom nama siswa/kelas/NIS langsung ke `fputcsv()`. Jika terdapat data siswa/catatan yang diawali `=`, `+`, `-`, atau `@`, Microsoft Excel dapat mengeksekusinya sebagai formula berbahaya (*CSV Injection*) di komputer Admin/Kepala Sekolah.
  2. `ReportController::exportAbsenceExcel()` memanggil `header("Content-Disposition: attachment; filename=Laporan_Absensi_" . $start_date . "_sd_" . $end_date . ".xls")` secara mentah tanpa memvalidasi `$start_date` dan `$end_date` sebagai format tanggal `Y-m-d`.
- **Rekomendasi:** Validasi `start_date` & `end_date` dengan `date_format:Y-m-d`, gunakan response helper resmi Laravel atau `Maatwebsite\Excel` (yang sudah terpasang di `composer.json`!), dan netralisir awalan karakter formula dengan apostrof `'`.

#### [SEC-09] Perlindungan Mass Assignment Dinonaktifkan (`$guarded = []`) pada 7 Model
- **Tingkat Risiko:** **Medium**
- **Lokasi File:** `Absence.php:9`, `StudentPermit.php:12`, `TeacherAttendance.php:13`, `GuestBook.php:9`, `Student.php:12`, `Lateness.php:12`, `Violation.php:12`
- **Bukti & Dampak:** Mayoritas model menonaktifkan proteksi mass assignment dengan `$guarded = []` atau `$guarded = ['id']` (bahkan terdapat komentar `// Buka gembok keamanan mass assignment` di `StudentPermit.php:12`). Saat ini controller masih memetakan field satu per satu atau memakai `$request->validate()`, namun pola `$guarded = []` sangat berisiko apabila di tahap pengembangan berikutnya ada developer yang memanggil `Model::create($request->all())` (sebagaimana sempat terjadi di `SettingController` berdasarkan `laravel.log:5790`).
- **Rekomendasi:** Definisikan `protected $fillable = [...]` secara eksplisit di seluruh 11 model.

#### [SEC-10] Endpoint Backup Database Menggunakan HTTP `GET` & Menyertakan Tabel Sensitif
- **Tingkat Risiko:** **Medium**
- **Lokasi File:** `routes/web.php:88`, `app/Http/Controllers/BackupController.php:11-45`
- **Bukti & Dampak:** Route `/backup-database` menggunakan metode `GET` (dapat terpicu oleh *prefetching* browser atau link gambar) dan men-dump seluruh database termasuk tabel `users` (hash password), `sessions` (payload sesi aktif semua pengguna), dan `password_reset_tokens`. Jika proses dump gagal di tengah jalan, file `.sql` parsial di `storage/app/` tidak dihapus di blok `catch`.
- **Rekomendasi:** Ubah route menjadi `POST /backup-database` dengan konfirmasi password Admin (`password.confirm` middleware), kecualikan isi tabel `sessions` & `password_reset_tokens` (`exclude-tables` / `no-data`), dan bersihkan file sementara di blok `finally`/`catch`.

#### [SEC-11] Pengaturan Keamanan Cookie & Enkripsi Sesi untuk Produksi
- **Tingkat Risiko:** **Medium**
- **Lokasi File:** `config/session.php:50, 172, 202`, `.env.example:32`
- **Bukti & Dampak:** `SESSION_ENCRYPT=false` (payload sesi disimpan base64 plaintext di tabel `sessions`) dan `SESSION_SECURE_COOKIE` belum diaktifkan.
- **Rekomendasi:** Aktifkan `SESSION_ENCRYPT=true`, dan set `SESSION_SECURE_COOKIE=true` setelah HTTPS dikonfigurasi pada server produksi.

---

### 2.4 Kategori LOW & INFORMATIONAL

- **[SEC-12] [Low] Caching Halaman `/login` oleh Service Worker (`public/sw.js:2-4`)**: Meng-cache HTML `/login` menyimpan token CSRF lama yang memicu kegagalan login (redirect ulang karena token mismatch 419) saat disajikan dari cache. Jangan meng-cache dokumen HTML yang memuat `@csrf`; cukup cache aset statis (CSS, JS, ikon, halaman offline statis).
- **[SEC-13] [Low] Cakupan Audit Log (`ActivityLog`) Belum Lengkap & Tanpa Metadata Jaringan**: Penghapusan siswa (`StudentController@destroy`), edit siswa, pembuatan/edit/hapus user (`UserController`), pembuatan surat izin keluar (`StudentPermitController`), perubahan titik GPS (`SettingController`), dan login/gagal login belum dicatat ke `activity_logs`, serta tabel belum mencatat `ip_address`.
- **[SEC-14] [Informational] Kebijakan Kekuatan Password Tidak Seragam**: `RegisteredUserController` memakai `Rules\Password::defaults()`, sedangkan `UserController` dan `ProfileController` hanya memeriksa `string|min:8`. Disarankan menyamakan penggunaan `Rules\Password::min(8)->letters()->numbers()`.
- **[SEC-15] [Informational] Paket `spatie/laravel-permission` Tidak Terpakai**: Memiliki dua mekanisme otorisasi berbeda di dalam kode (`HasRoles` Spatie di `User` & `DatabaseSeeder` vs kolom string `users.role` di `RoleMiddleware`) berisiko menimbulkan salah konfigurasi hak akses di masa depan. Pilih salah satu secara konsisten.
