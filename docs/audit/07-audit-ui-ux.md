# 07 — HASIL AUDIT ANTARMUKA & PENGALAMAN PENGGUNA (UI/UX)
**Proyek:** Sistem Informasi SiPiket (`C:\xampp\htdocs\sipiket-app`)  
**Tanggal Audit:** 14 Desember 2026

---

## 1. Evaluasi Umum Desain & Konsistensi Visual

Secara visual pada halaman-halaman utama yang telah diperbarui (`auth/login.blade.php`, `layouts/app.blade.php`, `dashboard.blade.php`, `students/index.blade.php`, `absences/create.blade.php`, `teacher_attendances/create.blade.php`, `settings/index.blade.php`), antarmuka aplikasi memiliki estetika **Enterprise Dark-Sidebar + Clean Bootstrap 5 Cards** yang rapi, kontras warna jelas, dan mudah dipahami oleh staf sekolah.

Namun, hasil pemeriksaan menyeluruh terhadap seluruh 41 file Blade mengungkap adanya **ketidakseragaman desain antargenerasi pengembangan**, **elemen UI yang menjanjikan aksi berbeda dari perilaku sistem**, serta **celah umpan balik pengguna (validasi, loading, & error state)**.

---

## 2. Temuan Utama UI/UX per Area Evaluasi

### 2.1 Inkonsistensi Framework & Gaya Antarhalaman
1. **Benturan Dua Desain Sistem (Bootstrap 5 vs Tailwind Laravel Breeze)**:
   - Halaman utama memakai **Bootstrap 5.3 + Bootstrap Icons + Font Default/Poppins** dengan tema navy `#0f172a`.
   - Sebaliknya, `auth/register.blade.php`, `auth/confirm-password.blade.php`, `auth/verify-email.blade.php`, `profile/edit.blade.php`, dan `welcome.blade.php` masih menggunakan **Tailwind CSS bawaan Laravel Breeze** lengkap dengan logo SVG Laravel dan teks berbahasa Inggris (`Name`, `Confirm Password`, `Already registered?`).
2. **Ketidakselarasan Kualitas Visual Antarmodul Internal**:
   - Modul baru (`students/index`, `absences/index`, `users/index`, `reports/index`, `settings/index`) memakai komponen `.modern-card` (`border-radius: 15px`), header berikon Bootstrap Icons, dan empty state ilustratif.
   - Modul yang lebih awal (`guest_books/index.blade.php`, `class_rooms/edit.blade.php`, `users/edit.blade.php`, `students/create.blade.php`, `students/edit.blade.php`, `student_permits/create.blade.php`) masih memakai card standar sederhana tanpa header konsisten, sebagian masih memakai emoji Unicode (`📷`, `⚠️`, `🏃‍♂️`, `💾`, `👥`) alih-alih Bootstrap Icons (`bi-*`).
3. **Nama Aplikasi Statis vs Pengaturan Dinamis**:
   - Halaman `/settings` menyediakan input **"Nama Aplikasi / Sekolah"** (`settings.app_name`), tetapi `<title>` di `layouts/app.blade.php:7` tetap hardcoded `SI PIKET SMK`, sidebar tertulis `SI PIKET`, dan seluruh halaman login/PDF meng-hardcode `SMK CANDRA NAYA`.

---

### 2.2 Navigasi Sidebar & Top Navbar (`layouts/app.blade.php`)
1. **Menu Collapse Sidebar Tidak Otomatis Terbuka pada Halaman Aktif**:
   - Hanya link **Dashboard** (`layouts/app.blade.php:192`) yang memiliki logika `{{ request()->routeIs('dashboard') ? 'active' : '' }}`.
   - Seluruh menu lain (`Absen Guru`, submenu `Data Master`, `Rekap & Laporan`, `Pengaturan Sistem`) **tidak memiliki class `.active` maupun logika pembuka `collapse show`** berdasarkan route aktif! Akibatnya, saat pengguna berada di halaman `/students` atau `/reports`, grup menu sidebar tertutup kembali setiap kali halaman berpindah sehingga pengguna kehilangan orientasi posisi halaman (*breadcrumb/active state* tidak ada).
2. **Aksesibilitas Tombol Aksi Cepat di Tablet (`768px – 991px`)**:
   - Tombol Aksi Cepat (*Input Absen, Pelanggaran, Buat Izin, Keterlambatan*) di dalam sidebar diberi class `d-md-none` (`baris 167`, hanya tampil di `<768px`), sedangkan di Top Navbar diberi class `d-none d-lg-inline-block` (`baris 305-316`, hanya tampil di `≥992px`).
   - Akibatnya, **pada layar Tablet (`768px` s.d. `991px`, breakpoint `md`), seluruh tombol Aksi Cepat menghilang baik dari Sidebar maupun dari Navbar**—dan karena tidak ada link *"Catat Terlambat"* atau *"Catat Pelanggaran"* di menu utama sidebar, pengguna tablet **sama sekali tidak memiliki tombol navigasi untuk membuka halaman Input Keterlambatan maupun Input Pelanggaran**!

---

### 2.3 Tombol Menyesatkan, Tidak Berfungsi, atau Memicu Error 403
| Halaman & Lokasi | Elemen / Tombol UI | Masalah Pengalaman Pengguna |
|---|---|---|
| `absences/index.blade.php:113-119` | Tombol merah **Hapus** di tiap baris ketidakhadiran | Ditampilkan kepada role `guru`, tetapi setelah guru mengklik *Ya, Hapus!* di SweetAlert, server menolak dengan layar error **403 Forbidden** (`AbsenceController.php:92`). Seharusnya tombol disembunyikan bagi role `guru`. |
| `latenesses/create.blade.php:48` | Tombol **"Simpan Data & Cetak Surat"** | Setelah diklik, sistem hanya menyimpan data dan me-redirect ke Dashboard **tanpa membuka/mencetak surat PDF**. Petugas harus mencari sendiri baris siswa di tabel bawah Dashboard lalu mengklik *Cetak Surat*. |
| `student_permits/create.blade.php:59` | Tombol **"Simpan & Cetak Surat"** | Sama seperti keterlambatan: hanya redirect ke `/student_permits` tanpa langsung memicu cetak surat izin. |
| `teacher_attendances/create.blade.php:91, 128` | Tombol **CATAT KEHADIRAN / KEPULANGAN** (`disabled`) | Terkunci `disabled` selamanya apabila aplikasi diakses melalui IP LAN sekolah via HTTP (`http://192.168.x.x`) karena browser memblokir `navigator.geolocation` pada origin non-HTTPS. |
| `guest_books/index.blade.php:20-35` | Tabel Buku Tamu | Tidak merender `{{ $guests->links() }}`, sehingga data tamu ke-11 dan seterusnya tidak pernah bisa dibuka oleh pengguna. Input **Nomor HP** juga tidak disediakan di form. |

---

### 2.4 Informasi & Label yang Membingungkan Pengguna
1. **Dashboard (`dashboard.blade.php:306, 317, 340`)**:
   - Judul tabel tertulis **"Riwayat Pelanggaran Terbaru (Hari Ini)"**, padahal data yang ditampilkan adalah 5 pelanggaran terakhir sepanjang tahun ajaran (bukan hari ini). Jika hari ini tidak ada pelanggaran tetapi kemarin ada, data kemarin tetap muncul di bawah label *(Hari Ini)*.
2. **Profil Siswa & PDF Siswa (`students/show.blade.php:143, 225, 274` & `students/pdf.blade.php:145, 198, 232`)**:
   - Kolom *Menit Telat* hanya menampilkan badge kuning bertuliskan **`" Menit"`** tanpa angka (karena properti `$l->late_minutes` kosong).
   - Kolom *Poin* pelanggaran selalu menampilkan **`+0`**.
   - Pada tabel *Riwayat Izin Keluar/Pulang*, siswa dengan jenis izin **Pulang Cepat** (yang memang pulang ke rumah dan tidak kembali) tetap ditulis **`Belum Kembali`** dengan warna hijau (`text-success`).
3. **Notifikasi Sukses Ganda (Double Alert)**:
   - `layouts/app.blade.php:389-401` sudah menampilkan popup modal **SweetAlert2** setiap kali `session('success')` ada. Namun `dashboard.blade.php:71`, `absences/create.blade.php:73`, `student_permits/index.blade.php:59`, dan `profile/index.blade.php:46` **juga** menampilkan `<div class="alert alert-success">` untuk `session('success')` yang sama.

---

### 2.5 Evaluasi Form Input, Pesan Validasi, Loading State, & Responsivitas
1. **Tidak Tampilnya Pesan Error Validasi (`$errors->any()`) pada Banyak Form**:
   - Form `students/create`, `students/edit`, `users/create`, `profile/index`, dan `teacher_attendances/create` sudah menampilkan pesan error validasi.
   - Sebaliknya, **`latenesses/create.blade.php`**, **`violations/create.blade.php`**, **`student_permits/create.blade.php`**, **`class_rooms/edit.blade.php`**, **`users/edit.blade.php`**, **`guest_books/index.blade.php`**, **`settings/index.blade.php`**, serta **Modal Import Excel (`students/index.blade.php:202`)** **sama sekali tidak merender `@if($errors->any())` maupun `@error(...)`**! Jika validasi gagal (mis. file Excel >2MB atau password baru di Edit User <8 karakter), form ter-reload diam-diam tanpa penjelasan apa pun kepada pengguna.
2. **Hilangnya Nilai Input Lama (`old()`) Saat Gagal Validasi**:
   - Pada `students/edit.blade.php:30, 35`, `users/edit.blade.php:18, 22`, dan `class_rooms/edit.blade.php:16, 21, 26`, atribut `value` langsung mengambil `$model->field` tanpa `old('field', $model->field)`.
3. **Konsistensi Dropdown Pencarian Siswa (Select2)**:
   - `latenesses/create` dan `violations/create` sudah memasang class `.pencarian-siswa` (diinisialisasi Select2 di `layouts/app.blade.php:379`), namun **`student_permits/create.blade.php:19`** terlewat tidak diberi class `.pencarian-siswa` sehingga sulit mencari siswa dari ratusan daftar nama. Selain itu, tema CSS Select2 default belum memakai `select2-bootstrap-5-theme`, sehingga tinggi dan border kotak Select2 terlihat berbeda dibanding `.form-select` Bootstrap 5.
4. **Loading State & Pencegahan Double-Submit**:
   - Hanya `absences/create.blade.php:192` yang sudah memiliki indikator spinner `"Menyimpan..."` dan `this.disabled=true` saat submit. Form transaksi lain (`latenesses/create`, `violations/create`, `student_permits/create`, `guest_books/index`) belum memiliki proteksi double-click submit, sehingga klik ganda pada koneksi lambat dapat mencatat 2 keterlambatan/pelanggaran identik sekaligus!
5. **Responsivitas Mobile & Cetak**:
   - Penggunaan `.table-responsive` dengan `.text-nowrap` pada tabel data sudah cukup responsif untuk digeser horizontal di smartphone.
   - Namun pada `absences/create.blade.php:28-36`, kustomisasi global `.form-control, .form-select { border-left: none; }` di dalam `<style>` halaman ikut menghilangkan border kiri pada input `<input type="text" name="notes[...]">` (`baris 182`) yang tidak dibungkus `.input-group`!

---

## 3. Ringkasan Rekomendasi Perbaikan UI/UX (Tanpa Mengubah Desain Saat Ini)

1. **Tambahkan Menu Input Transaksi ke Sidebar Utama** (atau tampilkan tombol Aksi Cepat juga pada breakpoint tablet `md`) agar pengguna iPad/tablet dapat mengakses form *Input Absen, Keterlambatan, Pelanggaran,* dan *Izin Keluar*.
2. **Tambahkan State Aktif (`request()->routeIs(...)`) & Auto-Expand Collapse** pada seluruh item menu dan submenu di `layouts/app.blade.php`.
3. **Pasang Komponen Partial `@include('partials.alerts')` Terpusat** untuk menampilkan error validasi `$errors->any()` secara seragam di semua form, serta pilih satu gaya notifikasi sukses yang konsisten (SweetAlert2 toast saja tanpa duplikasi Bootstrap alert).
4. **Sembunyikan Tombol Hapus Absensi** dari role `guru` di `absences/index.blade.php` (`@if(in_array(auth()->user()->role, ['admin', 'piket']))`).
5. **Sesuaikan Perilaku/Label Tombol Cetak** pada *Keterlambatan* dan *Surat Izin* (arahkan ke halaman preview/cetak setelah simpan atau sesuaikan label tombolnya), serta tambahkan class `.pencarian-siswa` + `select2-bootstrap-5-theme` pada `student_permits/create.blade.php`.
6. **Perbaiki Data Kosong/Menyesatkan di View**: tampilkan `$l->time_in` (atau hitung selisih menit dari jam masuk 07:00) pada Profil/PDF Siswa, tampilkan `-` (bukan `Belum Kembali`) untuk izin `pulang_cepat`, ganti `$log->action` menjadi `$log->activity` di Log Aktivitas, dan tambahkan `{{ $guests->links() }}` serta field `phone` di Buku Tamu.
