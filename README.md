# Sistem Informasi SiPiket (Sistem Informasi Guru Piket & Ketertiban Sekolah)

Aplikasi manajemen operasional piket harian, ketertiban siswa, presensi GPS tenaga pendidik, dan pelaporan kesiswaan berbasis **Laravel 12** & **Bootstrap 5**.

---

## Fitur Utama

- **Presensi Kehadiran Siswa Harian**: Pencatatan *exception-based* (`Sakit`, `Izin`, `Alpa`) dengan *pre-load* otomatis antarjam pelajaran, rekap Broadcast WhatsApp harian per kelas, dan notifikasi **WA Orang Tua 1-Klik**.
- **Pencatatan Keterlambatan & Pemindai QR Code**: Mendukung pencarian cepat Select2 maupun pemindaian kamera **QR Code NIS Kartu Pelajar**, cetak PDF *Surat Izin Masuk Kelas (Dispensasi)*, dan generator **Kartu QR Siswa** siap cetak A4 (100% offline).
- **Pelanggaran Tata Tertib & Master Kategori Sanksi**: Dilengkapi **Master Jenis Tata Tertib** (*Ringan, Sedang, Berat*), bobot poin, serta sakelar tampilan poin dan ambang peringatan otomatis (**SP 1, SP 2, SP 3, Panggilan Ortu / BK**).
- **Surat Izin Meninggalkan Sekolah**: Penerbitan slip izin *Keluar Sebentar* (lengkap dengan konfirmasi 1-klik jam kembali) dan *Pulang Cepat*.
- **Presensi Geolocation (GPS) Guru & Staf**: Validasi jarak radius Haversine dari titik koordinat sekolah, batas jam masuk dinamis, pencatatan Izin/Sakit guru oleh Admin, serta ekspor rekap `.xlsx` & PDF.
- **Buku Tamu Sekolah & Portal Wali Kelas**: Pencatatan tamu eksternal serta dashboard khusus **Laporan Kelasku** bagi guru yang ditugaskan sebagai Wali Kelas (1 akun Wali Kelas = 1 kelas).
- **Manajemen Multi-Tahun Ajaran & Alumni**: Otomatisasi kenaikan kelas (`X -> XI`, `XI -> XII`, `XII -> Alumni`), pengarsipan per periode tahun ajaran, serta filter laporan historis lintas tahun ajaran (Web, PDF, dan Excel `.xlsx`).
- **Keamanan & Audit Internal**: Role-Based Access Control (`admin`, `piket`, `guru`), pencatatan **Log Aktivitas**, proteksi *Spreadsheet Formula Injection*, dan fitur **Backup Database SQL** sekali klik.

---

## Persyaratan Sistem

- **PHP**: `>= 8.2` (ekstensi `pdo_mysql`, `mbstring`, `gd`/`zip`, `xml`, `fileinfo`)
- **Database**: MySQL `8.0+` atau MariaDB `10.4+`
- **Composer**: `2.x`
- **Web Server**: Apache (dengan `mod_rewrite` & SSL/HTTPS aktif untuk fitur kamera QR dan GPS Geolocation di perangkat mobile)

---

## Instalasi & Menjalankan Lokal

1. Salin konfigurasi environment dan sesuaikan koneksi database di `.env`:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
2. Jalankan migrasi dan seeder akun awal:
   ```bash
   php artisan migrate --seed
   ```
3. Bersihkan cache konfigurasi (opsional saat development):
   ```bash
   php artisan optimize:clear
   ```

---

## Pengujian Otomatis (Automated Testing)

Proyek ini dilengkapi **37 pengujian otomatis (191 assertions)** menggunakan PHPUnit & SQLite in-memory (aman dijalankan tanpa menyentuh database operasional):

```bash
php vendor/phpunit/phpunit/phpunit
```

---

## Indeks Dokumentasi Proyek (`docs/`)

- **[docs/DOKUMENTASI-PERBAIKAN-DAN-FITUR-BARU.md](docs/DOKUMENTASI-PERBAIKAN-DAN-FITUR-BARU.md)** — Catatan teknis lengkap seluruh perbaikan keamanan, sinkronisasi skema database, ERD terkini, fitur baru, serta panduan deployment ke cPanel.
- **[docs/PANDUAN-PENGGUNA-DAN-ADMIN.md](docs/PANDUAN-PENGGUNA-DAN-ADMIN.md)** — Panduan operasional harian berdasarkan peran pengguna (*Admin IT, Guru Piket, Wali Kelas, Guru Mapel*).
- **[docs/audit/LAPORAN-AUDIT-LENGKAP.md](docs/audit/LAPORAN-AUDIT-LENGKAP.md)** *(beserta dokumen `01` s/d `10` di `docs/audit/`)* — Arsip laporan audit awal proyek (baseline sebelum perbaikan).
