# 10 — ROADMAP PENGEMBANGAN & REKOMENDASI PERBAIKAN BERPRIORITAS
**Proyek:** Sistem Informasi SiPiket (`C:\xampp\htdocs\sipiket-app`)  
**Tanggal Audit:** 14 Desember 2026

---

## Gambaran Strategi Perbaikan

Roadmap ini disusun berdasarkan tingkat keparahan risiko terhadap **keamanan sistem, keutuhan data sekolah, kelancaran operasional harian petugas piket, hingga skalabilitas jangka panjang**. Seluruh item dikelompokkan ke dalam **5 Fase Prioritas** yang terurut secara logis agar setiap perubahan aman dan tidak merusak fitur yang sudah berjalan.

```mermaid
flowchart LR
    P1["Prioritas 1\nKeamanan & Bug Kritis DB\n(Wajib Sebelum Uji Coba)"]
    P2["Prioritas 2\nPerbaikan Fungsionalitas\n& Alur Bisnis Inti"]
    P3["Prioritas 3\nPenyempurnaan UI/UX\n& Validasi Form"]
    P4["Prioritas 4\nOptimasi Performa,\nRefactoring & Testing"]
    P5["Prioritas 5\nPengembangan Fitur Baru\nLanjutan"]

    P1 --> P2 --> P3 --> P4 --> P5
```

---

## PRIORITAS 1 — Bug Kritis, Keamanan Darurat, & Integritas Skema Database
*(Harus diselesaikan pertama kali sebelum aplikasi digunakan di jaringan sekolah)*

### 1.1 Tutup Registrasi Publik (`/register`) & Amankan Direktori Web XAMPP
- **Tujuan:** Mencegah pihak luar/siswa membuat akun sendiri dan mencegah pengunduhan `.env`, `.zip` source code, serta `laravel.log`.
- **Alasan:** Saat ini `/register` terbuka bebas dan dua file `.zip` (total 72 MB) berada di root `htdocs/sipiket-app`.
- **File/Modul Terdampak:** `routes/auth.php`, `.gitignore`, konfigurasi VirtualHost Apache XAMPP, pemindahan `sipiket-app.zip` & `update-sipiket.zip` ke luar folder web.
- **Perkiraan Kesulitan:** Mudah (1–2 jam).
- **Risiko Perubahan:** Sangat rendah (akun guru memang dikelola Admin via `/users`).
- **Urutan Pengerjaan:** **Langkah #1**.

### 1.2 Sinkronisasi File Migration terhadap Skema Database Aktual (*Fix Schema Drift*)
- **Tujuan:** Membuat migration penambahan kolom yang belum tercatat (`users.role`, `classes.user_id`, `latenesses.is_archived`, `violations.is_archived`, `absences.is_archived`) secara idempoten (`Schema::hasColumn`), serta menyelaraskan panjang `students.name` (255) dan `violations.violation_type` (`TEXT`).
- **Alasan:** Tanpa ini, aplikasi tidak dapat di-install di server baru dan automated testing tidak dapat berjalan.
- **File/Modul Terdampak:** `database/migrations/*` (migration baru korektif), `database/seeders/DatabaseSeeder.php`.
- **Perkiraan Kesulitan:** Sedang (2–3 jam).
- **Risiko Perubahan:** Rendah jika setiap `Schema::table` memeriksa `!Schema::hasColumn(...)` terlebih dahulu agar aman pada DB lokal yang sudah memiliki kolom tersebut.
- **Urutan Pengerjaan:** **Langkah #2**.

### 1.3 Ubah Constraint Foreign Key Petugas dari `CASCADE` menjadi `SET NULL` / `RESTRICT`
- **Tujuan:** Mencegah hilangnya seluruh data historis absensi, keterlambatan, pelanggaran, dan surat izin siswa ketika akun seorang Guru/Guru Piket dihapus oleh Admin.
- **Alasan:** Empat tabel transaksi saat ini memakai `onDelete('cascade')` terhadap `users.id`.
- **File/Modul Terdampak:** Migration baru pengubah FK pada `absences.user_id`, `latenesses.handled_by`, `violations.handled_by`, `student_permits.handler_id` (ubah kolom menjadi `nullable` + `nullOnDelete()`) atau terapkan `SoftDeletes` / status aktif/nonaktif pada model `User`.
- **Perkiraan Kesulitan:** Sedang (2–3 jam).
- **Risiko Perubahan:** Sedang (pastikan seluruh view memakai null-safe `$item->handler?->name ?? 'Petugas Nonaktif'`).
- **Urutan Pengerjaan:** **Langkah #3**.

### 1.4 Tutup Celah XSS `{!! session('error') !!}` & Perketat Otorisasi Route (`students.import` & IDOR)
- **Tujuan:** Menghilangkan potensi eksekusi JavaScript berbahaya di layout utama, memindahkan `POST /students/import` ke khusus Admin, dan membatasi akses detail/PDF siswa sesuai peran.
- **Alasan:** `layouts/app.blade.php:408` merender HTML mentah di dalam JS, dan route `students.import` berada di grup `auth` umum.
- **File/Modul Terdampak:** `resources/views/layouts/app.blade.php`, `routes/web.php`, `app/Http/Controllers/StudentController.php`, `app/Http/Controllers/AbsenceController.php`, `app/Http/Controllers/ClassRoomController.php`, `app/Http/Controllers/BackupController.php`.
- **Perkiraan Kesulitan:** Mudah–Sedang (2–3 jam).
- **Risiko Perubahan:** Rendah.
- **Urutan Pengerjaan:** **Langkah #4**.

### 1.5 Perbaiki Fitur Rusak Total: Import Excel Siswa & Backup Database
- **Tujuan:** Memulihkan fungsi Import Excel Siswa dan Backup Database SQL.
- **Alasan:** `StudentsImport.php:17` salah menulis `class_room_id` (seharusnya `class_id` + validasi `WithValidation`), dan `BackupController.php:24-27` memakai `env()` yang bernilai `null` saat config di-cache.
- **File/Modul Terdampak:** `app/Imports/StudentsImport.php`, `app/Http/Controllers/StudentController.php`, `app/Http/Controllers/BackupController.php`, `routes/web.php` (ubah backup ke `POST`), serta jalankan `php artisan optimize:clear` di development.
- **Perkiraan Kesulitan:** Mudah–Sedang (2–3 jam).
- **Risiko Perubahan:** Rendah.
- **Urutan Pengerjaan:** **Langkah #5**.

---

## PRIORITAS 2 — Perbaikan Fungsionalitas & Konsistensi Logika Bisnis

### 2.1 Pre-load Status Absensi Harian pada Form `absences/create` & Unique Constraint `(student_id, date)`
- **Tujuan:** Memastikan form input absensi menampilkan status `Sakit/Izin/Alpa` dan keterangan yang sudah dicatat sebelumnya pada kelas & tanggal terpilih, sehingga penyimpanan berikutnya tidak menghapus data yang sudah ada.
- **Alasan:** Mencegah kehilangan data absensi harian ketika lebih dari satu guru/piket membuka kelas yang sama.
- **File/Modul Terdampak:** `app/Http/Controllers/AbsenceController.php`, `resources/views/absences/create.blade.php`, migration `UNIQUE(student_id, date)` pada `absences`.
- **Perkiraan Kesulitan:** Mudah–Sedang (2 jam).
- **Risiko Perubahan:** Rendah (bersihkan duplikat lama jika ada sebelum memasang unique index).
- **Urutan Pengerjaan:** **Langkah #6**.

### 2.2 Perbaiki Logika Reset Tahun Ajaran, Penanganan Alumni Kelas XII, & Konsistensi `is_archived`
- **Tujuan:** Menangani kelulusan siswa kelas XII secara aman (mis. kolom `status` `'aktif' | 'lulus'` alih-alih `class_id = null`), memeriksa ketersediaan kelas tujuan sebelum promosi, dan memfilter `is_archived = 0` secara konsisten di Profil Siswa, PDF Siswa, Laporan Wali Kelas, serta Riwayat Absensi aktif.
- **Alasan:** Mencegah crash SQL `class_id cannot be null`, mencegah alumni bercampur dengan siswa aktif, dan menyelaraskan angka rekap tahun berjalan di seluruh halaman.
- **File/Modul Terdampak:** `ClassRoomController.php`, `StudentController.php`, `WaliKelasController.php`, `AbsenceController.php`, `BroadcastController.php`, `Student.php` (scope `active()`).
- **Perkiraan Kesulitan:** Sedang–Tinggi (4–6 jam; menunggu konfirmasi aturan bisnis pemilik proyek).
- **Risiko Perubahan:** Tinggi (menyentuh mutasi data seluruh siswa; wajib diuji dengan transaksi & test).
- **Urutan Pengerjaan:** **Langkah #7**.

### 2.3 Bersihkan Route Bermasalah (HTTP 500) & Lengkapi Operasi CRUD Modul Parsial
- **Tujuan:**
  1. Menghapus duplikasi route `/profile` dan membatasi `Route::resource` dengan `->only([...])` sesuai method yang benar-benar tersedia.
  2. Menambahkan fitur **Tambah & Hapus Kelas** di `ClassRoomController`, validasi `level` (`in:X,XI,XII`), dan pembatasan 1 Wali Kelas = 1 Kelas.
  3. Memperbaiki bug `institution` `NULL` di `GuestBookController`, memperbaiki `$log->activity` di `activity_logs/index.blade.php`, memperbaiki query `BroadcastController` (hapus `orWhereDate('created_at', $today)`), dan menambahkan fitur hapus/koreksi kesalahan input pada Keterlambatan, Pelanggaran, serta konfirmasi jam kembali pada Surat Izin Keluar.
- **Alasan:** Menghilangkan 16 endpoint HTTP 500 dan memberikan kemampuan koreksi salah input bagi petugas piket.
- **File/Modul Terdampak:** `routes/web.php`, `ClassRoomController`, `GuestBookController`, `LatenessController`, `ViolationController`, `StudentPermitController`, `BroadcastController`, `activity_logs/index.blade.php`.
- **Perkiraan Kesulitan:** Sedang (5–8 jam).
- **Risiko Perubahan:** Rendah–Sedang.
- **Urutan Pengerjaan:** **Langkah #8**.

### 2.4 Keputusan Arsitektural untuk Presensi GPS Guru di LAN & Modul PJJ
- **Tujuan:** Memastikan presensi guru berjalan di jaringan Wi-Fi sekolah (dengan konfigurasi SSL/HTTPS lokal atau mekanisme fallback validasi IP Wi-Fi sekolah + pencegahan timpa `clock_in` pagi) serta menonaktifkan/memisahkan tabel modul PJJ dari tabel `absences`.
- **Alasan:** Geolocation browser gagal pada HTTP non-localhost, dan PJJ merusak data ketidakhadiran bila memakai tabel `absences`.
- **File/Modul Terdampak:** `TeacherAttendanceController.php`, `teacher_attendances/create.blade.php`, `PjjAttendanceController.php` & `resources/views/pjj/index.blade.php`.
- **Perkiraan Kesulitan:** Sedang (3–5 jam).
- **Risiko Perubahan:** Sedang.
- **Urutan Pengerjaan:** **Langkah #9**.

---

## PRIORITAS 3 — Penyempurnaan UI/UX & Konsistensi Antarmuka

### 3.1 Perbaikan Navigasi Sidebar/Tablet, Validasi Form, & Elemen UI Menyesatkan
- **Tujuan:**
  1. Menampilkan menu input transaksi di Sidebar/Tablet (`768px–991px`) serta memberi state `.active` & auto-expand pada submenu sidebar aktif.
  2. Menyeragamkan komponen error validasi (`$errors->any()`), `old()` input, proteksi double-submit, dan menghapus duplikasi notifikasi sukses (SweetAlert2 + Bootstrap alert).
  3. Menyembunyikan tombol Hapus Absensi dari role `guru`, mengaktifkan Select2 pada *Buat Surat Izin*, menghubungkan `settings.app_name` ke seluruh layout/PDF, menampilkan selisih menit/jam datang pada Profil/PDF Siswa, dan menampilkan pagination + field Nomor HP pada Buku Tamu.
  4. Memindahkan aset CDN utama (Bootstrap, Icons, jQuery, Select2, SweetAlert2, Chart.js) ke lokal (`public/vendor/` atau Vite) agar aplikasi tetap berjalan lancar saat internet sekolah gangguan (intranet offline), serta memperbaiki `public/sw.js`.
- **Alasan:** Meningkatkan keandalan pemakaian harian di berbagai ukuran layar dan kondisi jaringan sekolah.
- **File/Modul Terdampak:** `resources/views/layouts/app.blade.php`, view form & tabel pada `resources/views/*`, `public/sw.js`.
- **Perkiraan Kesulitan:** Sedang (5–7 jam).
- **Risiko Perubahan:** Rendah.
- **Urutan Pengerjaan:** **Langkah #10**.

---

## PRIORITAS 4 — Optimasi Performa, Kualitas Kode, & Automated Testing

### 4.1 Eliminasi N+1 Query, Penambahan Index Database, & Refactoring Service/Policy
- **Tujuan:**
  1. Memperbaiki seluruh N+1 query di `LatenessController@create`, `DashboardController`, `ReportController`, `StudentController`, dan `ClassRoomController`, serta mengganti 21 query loop grafik Dashboard menjadi 3 query `GROUP BY`.
  2. Menambahkan pagination pada tabel web `ReportController@index` dan menambahkan composite/unique index pada tabel `absences`, `latenesses`, `violations`, `teacher_attendances`, `classes`.
  3. Merapikan `$fillable` eksplisit di semua Model, menghapus paket/tabel `spatie/laravel-permission` serta view Breeze Tailwind yang tidak dipakai, mengekstrak `FormRequest` & `Policy`, dan melengkapi pencatatan `ActivityLog`.
  4. Membangun automated Feature & Unit Tests untuk seluruh alur utama SiPiket.
- **Alasan:** Menurunkan jumlah query Dashboard dari ~50 query menjadi <12 query, serta menurunkan query halaman Keterlambatan/Laporan dari 500+ query menjadi 2–3 query, sekaligus mencegah regresi bug di masa depan.
- **File/Modul Terdampak:** `app/Models/*`, `app/Http/Controllers/*`, `app/Policies/*`, `app/Http/Requests/*`, `database/migrations/*`, `tests/Feature/*`.
- **Perkiraan Kesulitan:** Sedang–Tinggi (8–12 jam).
- **Risiko Perubahan:** Rendah–Sedang (terlindungi oleh automated test).
- **Urutan Pengerjaan:** **Langkah #11**.

---

## PRIORITAS 5 — Pengembangan Fitur Baru (Rekomendasi Nilai Tambah)

Setelah fondasi Prioritas 1–4 stabil, fitur berikut direkomendasikan untuk meningkatkan kematangan sistem informasi sekolah:
1. **Master Kategori Pelanggaran & Bobot Poin Otomatis + Ambang Sanksi (SP1/SP2/Panggilan Orang Tua)**: Memanfaatkan kolom `violations.points` yang sudah ada di skema database agar poin terhitung otomatis dan memberikan peringatan dini bagi Guru BK & Wali Kelas.
2. **Notifikasi WhatsApp Otomatis ke Orang Tua Siswa**: Menambahkan kolom `parent_phone` pada tabel `students` dan integrasi WhatsApp Gateway (atau tombol kirim cepat WA langsung ke orang tua saat siswa tercatat Alpa, Terlambat, atau Pulang Cepat).
3. **Pencatatan Kembali Siswa (`Check-In Return`) pada Surat Izin Keluar Sebentar**: Tombol 1-klik bagi Guru Piket/Satpam untuk mencatat jam siswa kembali ke sekolah dan indikator peringatan bagi siswa yang belum kembali melewati estimasi waktu.
4. **Manajemen Tahun Ajaran Multi-Periode (`academic_years`)**: Mengganti boolean sederhana `is_archived` menjadi relasi `academic_year_id` (mis. `2026/2027 Ganjil`) sehingga Kepala Sekolah dan BK tetap dapat memfilter laporan historis per semester/tahun ajaran tanpa kehilangan konteks kelas siswa pada tahun tersebut.
5. **Template Unduhan Excel & Ekspor `.xlsx` Asli**: Menyediakan tombol *Download Template Excel* (menggunakan Nama Kelas seperti `X RPL 1`, bukan angka `id_kelas` internal DB!) dan memanfaatkan `Maatwebsite\Excel` untuk ekspor laporan `.xlsx` rapi bebas masalah CSV Injection.
