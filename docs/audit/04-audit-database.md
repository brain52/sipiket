# 04 — HASIL AUDIT DATABASE & ARSITEKTUR DATA
**Proyek:** Sistem Informasi SiPiket (`C:\xampp\htdocs\sipiket-app`)  
**Engine Aktual:** MySQL (`db_sipiket`, `127.0.0.1:3306`, Collation `utf8mb4_unicode_ci`)  
**Tanggal Audit:** 14 Desember 2026

---

## 1. Temuan Paling Kritis: *Schema Drift* Antara Migration vs Implementasi Aktual

Berdasarkan perbandingan seluruh 14 file di `database/migrations/` terhadap seluruh Model, Controller, View, dan `storage/logs/laravel.log`, ditemukan **5 kolom database inti** yang digunakan secara langsung oleh aplikasi tetapi **tidak pernah didefinisikan di file migration mana pun** (diindikasikan ditambahkan secara manual ke MySQL lokal melalui phpMyAdmin/SQL client):

| No | Tabel | Kolom yang Hilang dari Migration | Bukti Penggunaan di Kode Sumber | Dampak Jika `php artisan migrate` Dijalankan di Mesin Baru |
|---|---|---|---|---|
| 1 | `users` | `role` *(varchar/enum: `admin`, `piket`, `guru`)* | `User.php:17`, `RoleMiddleware.php:19`, `UserController.php:35`, `layouts/app.blade.php:178` | Seluruh otorisasi gagal; pembuatan user baru gagal menyimpan role; login user non-admin ditolak 403 pada semua grup `role:*`. |
| 2 | `classes` | `user_id` *(bigint unsigned nullable, FK ke `users.id`)* | `ClassRoom.php:13`, `layouts/app.blade.php:249`, `ClassRoomController.php:55,106`, `WaliKelasController.php:14`, `StudentController.php:24` | **Crash HTTP 500 di seluruh halaman terautentikasi** karena `layouts/app.blade.php:249` menjalankan query `WHERE user_id = ?` di setiap halaman! |
| 3 | `latenesses` | `is_archived` *(tinyint/boolean default `0`)* | `DashboardController.php:21,32,45,52,55`, `ClassRoomController.php:72` | **Crash HTTP 500 saat membuka `/dashboard`** dan saat menjalankan Reset Tahun Ajaran (`Unknown column 'is_archived'`). |
| 4 | `violations` | `is_archived` *(tinyint/boolean default `0`)* | `DashboardController.php:22,33,46,63,66`, `ClassRoomController.php:73` | **Crash HTTP 500 saat membuka `/dashboard`** dan Reset Tahun Ajaran. |
| 5 | `absences` | `is_archived` *(tinyint/boolean default `0`)* | `DashboardController.php:23,47,74,77`, `ClassRoomController.php:71` | **Crash HTTP 500 saat membuka `/dashboard`** dan Reset Tahun Ajaran. |

Selain itu terdapat **1 referensi kolom yatim di View** yang bahkan tidak pernah diisi oleh Controller:
- `latenesses.late_minutes` dipanggil di `resources/views/students/show.blade.php:143` dan `resources/views/students/pdf.blade.php:145`, tetapi tidak ada di migration `2026_06_18_072812_create_latenesses_table.php` maupun di `LatenessController::store()`.

---

## 2. Evaluasi Struktur Seluruh Tabel Database

### 2.1 Tabel Aplikasi Utama (11 Tabel)

| Tabel | Model Eloquent | Primary Key | Foreign Keys & `ON DELETE` (Berdasarkan Migration) | Kolom Utama & Tipe Data | Catatan Evaluasi |
|---|---|---|---|---|---|
| `users` | `App\Models\User` | `id` (BIGINT) | — | `name` (varchar 255), `email` (varchar 255, **UNIQUE**), `email_verified_at` (timestamp null), `password` (varchar 255), `remember_token`, `timestamps` + *[DB Manual: `role`]* | Kolom `role` wajib dibuatkan migration resmi dengan default `'guru'` (atau enum/string terindeks). |
| `classes` | `App\Models\ClassRoom` | `id` (BIGINT) | *[DB Manual: `user_id` → `users.id`]* | `name` (varchar 50), `major` (varchar 50), `level` (`ENUM('X','XI','XII')`), `timestamps` + *[DB Manual: `user_id`]* | Nama tabel `classes` berbeda dari nama model `ClassRoom` (`protected $table = 'classes'`). Belum ada **UNIQUE** pada `name` (padahal `resetTahunAjaran` mencari kelas berdasarkan `WHERE name = ?`!) dan belum ada constraint **UNIQUE** pada `user_id`. |
| `students` | `App\Models\Student` | `id` (BIGINT) | `class_id` → `classes.id` (`CASCADE`) | `nis` (varchar 20, **UNIQUE**), `name` (varchar 100), `gender` (`ENUM('L','P')`), `class_id` (BIGINT **NOT NULL**), `timestamps` | 1) `onDelete('cascade')` pada `class_id` sangat berbahaya: menghapus kelas menghapus seluruh siswa beserta seluruh riwayatnya. 2) `class_id` `NOT NULL` bertabrakan dengan `ClassRoomController.php:91` yang meng-update `class_id => null` saat kelulusan kelas XII. 3) Panjang `name` di DB `100`, tapi validasi controller mengizinkan `max:255` (`Data too long` jika >100 karakter!). |
| `latenesses` | `App\Models\Lateness` | `id` (BIGINT) | `student_id` → `students.id` (`CASCADE`)<br>`handled_by` → `users.id` (**`CASCADE`**) | `time_in` (time), `date` (date), `reason` (text), `timestamps` + *[DB Manual: `is_archived`]* | **`handled_by` memakai `CASCADE` (risiko hapus data massal saat user dihapus)**. Tidak memiliki index pada `date` maupun `(is_archived, date)`. |
| `violations` | `App\Models\Violation` | `id` (BIGINT) | `student_id` → `students.id` (`CASCADE`)<br>`handled_by` → `users.id` (**`CASCADE`**) | `violation_type` (varchar 255), `points` (int default `0`), `date` (date), `timestamps` + *[DB Manual: `is_archived`]* | 1) **`handled_by` memakai `CASCADE`**. 2) Panjang `violation_type` di migration adalah `string` (`VARCHAR(255)`), tetapi `ViolationController.php:27` memvalidasi `max:1000` dan form memakai `<textarea rows="4">` → input >255 karakter akan **crash SQL `1406 Data too long for column 'violation_type'`**! |
| `absences` | `App\Models\Absence` | `id` (BIGINT) | `student_id` → `students.id` (`CASCADE`)<br>`user_id` → `users.id` (**`CASCADE`**) | `date` (date), `status` (varchar 255), `notes` (text null), `photo_evidence` (varchar 255 null), `timestamps` + *[DB Manual: `is_archived`]* | 1) **`user_id` memakai `CASCADE`**. 2) **Tidak ada UNIQUE constraint pada `(student_id, date)`**! Walaupun `AbsenceController` memakai `updateOrCreate`, kondisi *race condition* atau `PjjAttendanceController::submit()` (`Absence::create()`) dapat menciptakan duplikasi absensi siswa di tanggal yang sama. 3) `status` bertipe `VARCHAR(255)` bebas, bukan `ENUM('Sakit','Izin','Alpa')`, dengan inkonsistensi huruf besar/kecil (`'Sakit'` di form vs `'sakit'` di `ReportController`). |
| `student_permits` | `App\Models\StudentPermit` | `id` (BIGINT) | `student_id` → `students.id` (`CASCADE`)<br>`handler_id` → `users.id` (**`CASCADE`**) | `type` (`ENUM('keluar_sebentar','pulang_cepat')`), `reason` (varchar 255), `leave_time` (time), `return_time` (time null), `timestamps` | 1) **`handler_id` memakai `CASCADE`**. 2) Tidak memiliki kolom `date` tersendiri (bergantung pada `created_at`) dan tidak memiliki kolom `is_archived`. |
| `teacher_attendances` | `App\Models\TeacherAttendance` | `id` (BIGINT) | `user_id` → `users.id` (`CASCADE`) | `date` (date), `clock_in` (time null), `clock_out` (time null), `status` (`ENUM('hadir','terlambat','izin','sakit')`), `lateness_reason` (varchar 255 null), `timestamps` | **Tidak ada UNIQUE constraint pada `(user_id, date)`** sehingga rawan data ganda pada *concurrent request*. Kolom koordinat lokasi aktual guru saat absen (`check_in_lat`, `check_in_lng`) tidak disimpan untuk bukti audit. |
| `guest_books` | `App\Models\GuestBook` | `id` (BIGINT) | — | `name` (varchar 255), `institution` (varchar 255 **NOT NULL**), `purpose` (varchar 255), `visited_person` (varchar 255), `phone` (varchar 255), `timestamps` | `institution` bersifat `NOT NULL` di DB tetapi `nullable` di `GuestBookController.php:17` tanpa default value. Tidak menyimpan `handler_id`/`user_id` petugas piket penerima tamu. |
| `activity_logs` | `App\Models\ActivityLog` | `id` (BIGINT) | `user_id` → `users.id` (`SET NULL`) | `activity` (varchar 255), `description` (text null), `timestamps` | Satu-satunya tabel yang sudah tepat menggunakan `nullable()->constrained()->onDelete('set null')`. Belum menyimpan `ip_address` atau `user_agent`. |
| `settings` | `App\Models\Setting` | `id` (BIGINT) | — | `app_name` (varchar 255), `school_lat` (varchar 255), `school_lng` (varchar 255), `max_radius` (int default `100`), `timestamps` | Migration langsung melakukan `DB::table('settings')->insert(...)` di dalam method `up()`. Tipe `school_lat` & `school_lng` disimpan sebagai `VARCHAR` alih-alih `DECIMAL(10,7)`. |

### 2.2 Tabel Infrastruktur Laravel & Paket Tambahan (10 Tabel)
- **Infrastruktur Laravel**: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.
- **Tabel `spatie/laravel-permission` (5 Tabel — TIDAK DIGUNAKAN RUNTIME)**: `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`. Seluruh otorisasi aktual membaca kolom `users.role`, sehingga kelima tabel Spatie ini tidak terpakai sama sekali di produksi.

---

## 3. Entity-Relationship Diagram (ERD) Aktual

Diagram berikut menggambarkan skema aktual yang diharapkan oleh kode aplikasi (termasuk kolom manual bertanda `*` yang belum ada di file migration):

```mermaid
erDiagram
    USERS ||--o| CLASSES : "user_id* (Wali Kelas)"
    USERS ||--o{ TEACHER_ATTENDANCES : "user_id (CASCADE)"
    USERS ||--o{ ABSENCES : "user_id (CASCADE - BAHAYA!)"
    USERS ||--o{ LATENESSES : "handled_by (CASCADE - BAHAYA!)"
    USERS ||--o{ VIOLATIONS : "handled_by (CASCADE - BAHAYA!)"
    USERS ||--o{ STUDENT_PERMITS : "handler_id (CASCADE - BAHAYA!)"
    USERS ||--o{ ACTIVITY_LOGS : "user_id (SET NULL)"

    CLASSES ||--o{ STUDENTS : "class_id (CASCADE)"

    STUDENTS ||--o{ ABSENCES : "student_id (CASCADE)"
    STUDENTS ||--o{ LATENESSES : "student_id (CASCADE)"
    STUDENTS ||--o{ VIOLATIONS : "student_id (CASCADE)"
    STUDENTS ||--o{ STUDENT_PERMITS : "student_id (CASCADE)"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role "TIDAK ADA DI MIGRATION*"
        timestamp email_verified_at
    }
    CLASSES {
        bigint id PK
        string name
        string major
        enum level "X, XI, XII"
        bigint user_id FK "TIDAK ADA DI MIGRATION*"
    }
    STUDENTS {
        bigint id PK
        string nis UK
        string name "varchar(100)"
        enum gender "L, P"
        bigint class_id FK "NOT NULL"
    }
    ABSENCES {
        bigint id PK
        bigint student_id FK
        date date
        string status "Sakit, Izin, Alpa"
        text notes
        string photo_evidence
        bigint user_id FK
        boolean is_archived "TIDAK ADA DI MIGRATION*"
    }
    LATENESSES {
        bigint id PK
        bigint student_id FK
        time time_in
        date date
        text reason
        bigint handled_by FK
        boolean is_archived "TIDAK ADA DI MIGRATION*"
    }
    VIOLATIONS {
        bigint id PK
        bigint student_id FK
        string violation_type "varchar(255)"
        int points "default 0"
        date date
        bigint handled_by FK
        boolean is_archived "TIDAK ADA DI MIGRATION*"
    }
    STUDENT_PERMITS {
        bigint id PK
        bigint student_id FK
        enum type "keluar_sebentar, pulang_cepat"
        string reason
        time leave_time
        time return_time
        bigint handler_id FK
    }
    TEACHER_ATTENDANCES {
        bigint id PK
        bigint user_id FK
        date date
        time clock_in
        time clock_out
        enum status "hadir, terlambat, izin, sakit"
        string lateness_reason
    }
    GUEST_BOOKS {
        bigint id PK
        string name
        string institution "NOT NULL"
        string purpose
        string visited_person
        string phone
    }
    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK
        string activity
        text description
    }
    SETTINGS {
        bigint id PK
        string app_name
        string school_lat
        string school_lng
        int max_radius
    }
```

---

## 4. Evaluasi Konsistensi Penamaan, Index, Relasi Model, & Soft Deletes

### 4.1 Inkonsistensi Penamaan Foreign Key & Tabel
1. **Empat Nama Berbeda untuk Foreign Key Petugas (`users.id`)**:
   - `absences` memakai **`user_id`**
   - `latenesses` memakai **`handled_by`**
   - `violations` memakai **`handled_by`**
   - `student_permits` memakai **`handler_id`**
   Walaupun di Model ketiganya disatukan dengan nama relasi `handler()`, ketidakkonsistenan kolom fisik menyulitkan pembuatan query laporan lintas tabel.
2. **Ketidakkonsistenan Nama Kelas (`classes` vs `ClassRoom` vs `class_id` vs `class_room_id`)**:
   - Tabel bernama `classes`, Model bernama `ClassRoom`, kolom FK di `students` bernama `class_id`, tetapi input form di `StudentController` bernama `class_room_id`. Kebingungan penamaan ini terbukti memicu bug fatal di `StudentsImport.php:17` (`'class_room_id' => $row['id_kelas']`) serta error historis `Unknown column 'class_room_id'` di `laravel.log:5604`.

### 4.2 Relasi Eloquent yang Belum Lengkap
- `User` (`app/Models/User.php`) **tidak mendefinisikan satu pun relasi balik** (`classRoom()` untuk Wali Kelas, `teacherAttendances()`, `activityLogs()`, dkk.), sehingga kode di `layouts/app.blade.php` dan `WaliKelasController` terpaksa menggunakan `DB::table('classes')` mentah dan `class_rooms/index.blade.php:74` memuat `User::all()` lalu memfilter koleksi di memori PHP (`$users->where('id', $kelas->user_id)->first()`).
- `ClassRoom` (`app/Models/ClassRoom.php`) **tidak mendefinisikan relasi `waliKelas()` / `homeroomTeacher()`** (`belongsTo(User::class, 'user_id')`).

### 4.3 Evaluasi Index & Unique Constraint yang Hilang
Tabel transaksi harian akan terus membesar sepanjang tahun ajaran, namun saat ini **sama sekali belum memiliki index selain Primary Key dan Foreign Key**:
1. **Unique Index Wajib**:
   - `absences`: `UNIQUE(student_id, date)` untuk mencegah duplikasi status ketidakhadiran siswa pada hari yang sama di level database.
   - `teacher_attendances`: `UNIQUE(user_id, date)` untuk menjamin 1 baris presensi per guru per hari.
   - `classes`: `UNIQUE(name)` (karena logika kenaikan kelas bergantung penuh pada pencarian `ClassRoom::where('name', $nextClassName)->first()`) dan pertimbangkan `UNIQUE(user_id)` jika 1 guru hanya boleh menjadi Wali Kelas untuk 1 kelas.
2. **Composite Index untuk Performa Query Filter & Dashboard**:
   - `latenesses`: `INDEX(is_archived, date)`
   - `violations`: `INDEX(is_archived, date)`
   - `absences`: `INDEX(is_archived, date, status)`
   - `teacher_attendances`: `INDEX(date, status)`
   - `students`: `INDEX(name)` untuk mempercepat pencarian `LIKE`.

### 4.4 Tidak Digunakannya `SoftDeletes`
Tidak ada satu pun model (`User`, `Student`, `ClassRoom`, `Absence`, `Lateness`, `Violation`, `StudentPermit`) yang menerapkan `SoftDeletes`. Dikombinasikan dengan `onDelete('cascade')` di hampir semua tabel, satu kali klik tombol **Hapus** pada User atau Siswa akan memusnahkan seluruh data transaksional terkait secara permanen tanpa kemungkinan pemulihan selain dari backup SQL penuh.
