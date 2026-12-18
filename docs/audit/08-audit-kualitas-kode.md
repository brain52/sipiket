# 08 — HASIL AUDIT KUALITAS KODE & PERFORMA APLIKASI
**Proyek:** Sistem Informasi SiPiket (`C:\xampp\htdocs\sipiket-app`)  
**Tanggal Audit:** 14 Desember 2026

---

## 1. Evaluasi Kualitas Arsitektur Kode & Maintainability

Kode sumber SiPiket ditulis dengan gaya prosedural-MVC yang lugas dan diberi komentar berbahasa Indonesia yang mudah diikuti oleh pengembang pemula. Meskipun belum ada *God Controller* berukuran ekstrem (controller terpanjang adalah `ReportController.php` dengan 234 baris dan `StudentController.php` dengan 184 baris), terdapat sejumlah masalah struktural yang menghambat pemeliharaan jangka panjang (*maintainability*):

### 1.1 Pencampuran Logika Bisnis, Query Database, dan Presentasi
1. **Query Database Langsung di File Blade**:
   - `resources/views/layouts/app.blade.php:248-250` mengeksekusi `DB::table('classes')->where('user_id', auth()->id())->first()` di setiap halaman yang dirender. Seharusnya dibagikan melalui `View::composer` di `AppServiceProvider` atau relasi ter-cache pada `auth()->user()`.
   - `resources/views/dashboard.blade.php:78-80` mengeksekusi query `TeacherAttendance` langsung di dalam blok `@php` view.
2. **Duplikasi Logika Otorisasi (Middleware + Inline `abort_if` + View)**:
   - Meskipun route sudah dilindungi `middleware('role:admin')` (`routes/web.php:82`), `ClassRoomController`, `SettingController`, `ActivityLogController`, dan `BackupController` masih mengulang `abort_if(auth()->user()->role != 'admin', 403)` di setiap method.
   - Sebaliknya, pada `StudentController`, route berada di `role:admin,piket`, lalu pembatasan `admin` dilakukan manual dengan `abort_if` di 5 method—namun **terlupa** pada method `import()` (`StudentController.php:170`)! Penggunaan **Laravel Policy (`Gate`/`Policy`)** akan mencegah kelalaian semacam ini.
3. **Duplikasi Query Kompleks & Inline CSS**:
   - `ReportController::print()` (`baris 76-108`) dan `ReportController::excel()` (`baris 120-151`) menduplikasi 35 baris blok query `Student::withCount([...])` dan `sortByDesc(...)` yang 100% identik.
   - Blok CSS `.modern-card`, `.widget-card`, `.btn-action` disalin ulang (*copy-paste*) di dalam tag `<style>` pada sedikitnya **10 file Blade berbeda** alih-alih disatukan dalam satu file CSS bersama (`public/css/sipiket.css` atau bundle Vite).
4. **Tidak Digunakannya Form Request Validation**:
   - Seluruh controller menulis aturan validasi inline `$request->validate([...])` dengan tingkat ketelitian yang tidak konsisten (mis. `StudentController::store()` dan `update()` mengulang array pesan validasi yang sama di baris 69-82 dan 126-139).

---

## 2. Audit Performa Database & Daftar Lengkap Masalah N+1 Query

Aplikasi belum memanfaatkan caching (`Cache::remember`), pengelompokan agregasi SQL (`GROUP BY`), maupun eager loading secara konsisten. Berikut daftar titik perlambatan performa yang teridentifikasi secara pasti dari kode aktual:

### 2.1 Tabel Temuan Query Tidak Efisien & N+1 Query

| Lokasi File & Baris | Implementasi Saat Ini | Masalah Performa (Skala 500–1.000 Siswa) | Rekomendasi Optimasi |
|---|---|---|---|
| `LatenessController.php:13` + `latenesses/create.blade.php:36` | `$students = Student::all();` lalu loop `$s->classRoom->name` di Blade. | **N+1 Parah (501+ Query SQL)** setiap kali membuka form *Catat Terlambat*! | Gunakan `Student::with('classRoom:id,name')->select('id','nis','name','class_id')->orderBy('name')->get()` atau endpoint AJAX Select2. |
| `DashboardController.php:41-48` | Loop `for ($i = 6; $i >= 0; $i--)` yang masing-masing memanggil `Lateness::count()`, `Violation::count()`, `Absence::count()`. | **21 Query `COUNT(*)` terpisah** hanya untuk merender 1 grafik batang 7 hari! Ditambah 7 query statistik + 2 query recent + 3 query Top 5 + **15 N+1 query** + 2 query di Blade = **~50 Query SQL setiap kali membuka `/dashboard`**! | Gunakan 3 query agregasi `selectRaw('date, COUNT(*) as total')->whereBetween('date', ...)->groupBy('date')->pluck('total', 'date')`. |
| `DashboardController.php:51-81` + `dashboard.blade.php:216,238,260` | `$topLatenesses`, `$topViolations`, `$topAbsences` dipanggil dengan `Student::withCount(...)` **tanpa `->with('classRoom')`**. | **Hingga 15 N+1 Query tambahan** saat merender nama kelas di 3 kartu Top 5. | Tambahkan `->with('classRoom:id,name')` pada ketiga query Top 5. |
| `ReportController.php:76-105` & `120-148` + `reports/pdf.blade.php:75` | `Student::withCount([...])->get()` **tanpa `->with('classRoom')`**, lalu pengurutan dilakukan di memori PHP (`$students->sortByDesc(...)`). | **N+1 Parah (501+ Query SQL)** saat mencetak PDF atau mengekspor CSV semua kelas, serta memakan RAM besar di DomPDF karena menarik siswa yang skornya 0 lalu difilter belakangan di Blade/PHP! | Tambahkan `->with('classRoom:id,name')`, filter di SQL dengan `having` / `where(fn($q) => $q->whereHas('latenesses', ...)->orWhereHas(...))`, dan urutkan di SQL. |
| `ClassRoomController.php:76-102` | `foreach (Student::all() as $student)` memanggil `ClassRoom::find(...)`, `ClassRoom::where('name', ...)->first()`, dan `Student::where('id', ...)->update(...)` satu per satu! | **~1.500 Query SQL berurutan** di dalam satu transaksi database untuk 500 siswa saat *Reset Tahun Ajaran Baru*! | Preload peta kelas `ClassRoom::all()->keyBy('id')` & `keyBy('name')`, lalu lakukan **3 query bulk `UPDATE`** per tingkat kelas (`XII` → `XI` → `X`). |
| `AbsenceController.php:60-79` | Loop `foreach ($request->attendance as $studentId => $status)` mengeksekusi 36–40 query `DELETE` atau `SELECT + INSERT/UPDATE` per kelas **tanpa `DB::transaction()`**. | ~40–80 query per submit kelas; jika gagal di tengah jalan, data absensi kelas menjadi setengah tersimpan. | Bungkus dalam `DB::transaction()`, gunakan satu `whereIn(...)->delete()` untuk siswa hadir dan `Absence::upsert(...)` untuk siswa tidak hadir. |
| `StudentController.php:98-108` + `students/show.blade.php:261,276` | `$student->load(['classRoom', 'latenesses.handler', 'violations.handler', 'absences.handler'])` — **lupa memuat `studentPermits.handler`**. | Lazy loading + **N+1 Query** sejumlah riwayat surat izin keluar siswa tersebut. | Tambahkan `'studentPermits.handler'` ke dalam array `$student->load([...])`. |
| `StudentController.php:161` + `students/pdf.blade.php:147,199` | `Student::with(['latenesses', 'absences', 'violations', 'studentPermits', 'classRoom'])` — **lupa memuat `.handler`**. | **N+1 Query** saat DomPDF merender nama petugas pada tabel keterlambatan dan pelanggaran. | Ubah menjadi `with(['latenesses.handler', 'violations.handler', 'absences', 'studentPermits', 'classRoom'])`. |
| `ClassRoomController.php:19-20` + `class_rooms/index.blade.php:74` | Menarik `User::all()` (seluruh kolom semua user) hanya untuk dicocokkan manual di Blade `$users->where('id', $kelas->user_id)->first()`. | Memuat seluruh objek `User` ke memori secara tidak perlu. | Definisikan relasi `waliKelas()` di model `ClassRoom` dan gunakan `ClassRoom::with('waliKelas:id,name')->get()`. |
| `ReportController.php:45, 54, 63` | Query tabel web laporan memakai `->get()` tanpa `->paginate()`. | Jika rentang tanggal dipilih 1 semester/1 tahun, ribuan baris DOM dirender sekaligus hingga memperlambat browser dan memakai memori PHP tinggi. | Gunakan `->paginate(25)->withQueryString()` untuk tampilan tabel web `reports.index`. |

---

## 3. Evaluasi Transaksi Database, Error Handling, Logging, & Aset

### 3.1 Penggunaan Database Transaction (`DB::transaction`)
- **Sudah baik** diterapkan pada `ClassRoomController::resetTahunAjaran()` (`baris 68-116`).
- **Belum diterapkan** pada operasi multi-query yang memodifikasi banyak baris sekaligus:
  1. `AbsenceController::store()` (loop penyimpanan absensi 1 kelas + `ActivityLog::record`).
  2. `StudentsImport` / `StudentController::import()` (import ratusan baris Excel tanpa `WithBatchInserts`, `WithChunkReading`, maupun transaksi; jika baris ke-50 gagal, baris 1–49 sudah telanjur masuk sebagian!).

### 3.2 Error Handling & Logging
- Blok `try-catch (\Exception $e)` hanya ada di 3 tempat: `StudentController::import()`, `ClassRoomController::resetTahunAjaran()`, dan `BackupController::download()`.
- Ketiganya **tidak memanggil `Log::error($e)`**, sehingga ketika terjadi kegagalan import Excel atau reset tahun ajaran, penyebab teknisnya hilang (tidak tercatat di `laravel.log`) atau malah dilempar mentah ke layar pengguna (`$e->getMessage()`).
- Pada `BackupController.php:17`, pemanggilan `set_time_limit(0)` berisiko menahan worker proses Apache tanpa batas waktu apabila koneksi MySQL menggantung.

### 3.3 Pengelolaan Aset & Konflik Konfigurasi Build
- `package.json` memiliki konflik dependensi CSS: mencantumkan `tailwindcss: ^3.1.0` (Tailwind v3 via PostCSS `postcss.config.js` & `tailwind.config.js`) sekaligus `@tailwindcss/vite: ^4.0.0` (plugin Tailwind v4 yang bahkan tidak dipanggil di `vite.config.js`).
- `welcome.blade.php:18` menyertakan ~80 KB inline CSS Tailwind v4 bawaan skeleton Laravel 12 meskipun route `/` langsung di-redirect ke `/login` (`routes/web.php:18`).
- Terdapat file sampah shortcut Windows `resources/views/layouts/sipiket-app.lnk` dan dua file `.zip` total **72,4 MB** di root repositori.

---

## 4. Rekomendasi Refactoring Terukur

1. **Bersihkan Cache Artefak Development**: Jalankan `php artisan optimize:clear` agar `bootstrap/cache/config.php` dan `routes-v7.php` tidak mengganggu pengembangan lokal, serta ganti seluruh pemanggilan `env()` di luar `config/` menjadi `config()`.
2. ** Perkenalkan `FormRequest` & `Policy`**:
   - Buat `StoreStudentRequest`, `UpdateStudentRequest`, `StoreAbsenceRequest`, `StorePermitRequest`, `UpdateSettingRequest`.
   - Buat `StudentPolicy` untuk mengatur hak akses detail & PDF siswa secara terpusat, lalu bersihkan sisa pengecekan role `'walikelas'` / `'gurukelas'`.
3. **Ekstrak Service / Query Class untuk Modul Padat Logika**:
   - `ReportSummaryQuery` untuk menyatukan query rekapitulasi antara `ReportController@print` dan `ReportController@excel` (atau migrasi ekspor ke `Maatwebsite\Excel` Export class).
   - `AcademicYearPromotionService` untuk menangani *Reset Tahun Ajaran* berbasis bulk query dan validasi kelengkapan kelas tujuan sebelum eksekusi.
   - `GeofenceService` untuk memisahkan perhitungan Haversine dari `TeacherAttendanceController`.
4. **Gunakan AJAX Select2 untuk Pencarian Siswa**: Saat jumlah siswa mencapai >1.000 orang, merender ribuan `<option>` sekaligus di `latenesses/create`, `violations/create`, dan `student_permits/create` akan memperberat ukuran HTML halaman; ganti dengan endpoint pencarian JSON ringan (`/students/search?q=...`).
