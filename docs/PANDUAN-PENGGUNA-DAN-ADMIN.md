# PANDUAN OPERASIONAL PENGGUNA & ADMINISTRATOR SIPIKET

Panduan ringkas penggunaan **Sistem Informasi SiPiket** berdasarkan peran pengguna di sekolah.

---

## 1. Pembagian Peran Pengguna

| Peran | Tugas & Akses Utama |
|---|---|
| **Admin IT** | Mengelola Pengaturan Sistem/GPS/Kop PDF, Manajemen User, Manajemen Kelas & Wali Kelas, Reset Tahun Ajaran, Data Siswa (Tambah/Edit/Import Template Excel/Cetak Kartu QR), Master Tata Tertib, Catat Izin/Sakit & Ekspor Presensi Guru, Log Aktivitas, Backup Database, serta seluruh fitur Guru Piket. |
| **Guru Piket** | Mencatat Siswa Terlambat (Scan QR / Cari Nama) + Cetak Surat Dispensasi, Input/Hapus Absensi Kelas, Catat Pelanggaran, Buat Surat Izin Keluar/Pulang + Konfirmasi Siswa Kembali, Buku Tamu, Cetak Kartu QR Siswa, Broadcast WA Harian, Kirim WA Ortu 1-Klik, dan Cetak/Export Laporan Rekap & Rincian (`.xlsx` / PDF). |
| **Wali Kelas** | Seluruh akses Guru Mata Pelajaran ditambah menu khusus **Laporan Kelasku** untuk memantau rekap keterlambatan, pelanggaran, ketidakhadiran, dan tombol hubungi WA orang tua siswa di kelas binaannya. |
| **Guru Mapel** | Melakukan Presensi GPS Masuk & Pulang, menginput Absensi Harian Kelas, mencatat Pelanggaran Tata Tertib, serta melihat Profil & Rapor PDF Kedisiplinan Siswa. |

---

## 2. Panduan Alur Kerja Penting

### A. Pengaturan Awal Sekolah (Admin IT)
1. Buka menu **Pengaturan Sistem -> Pengaturan GPS**.
2. Isi **Nama Sekolah**, **Tahun Ajaran Aktif** (mis. `2026/2027`), **Alamat Lengkap Sekolah**, **Kota Surat**, dan **Nama & NIP Kepala Sekolah / Kesiswaan** (otomatis tampil di seluruh kop surat & tanda tangan PDF).
3. Atur **Titik Koordinat GPS Sekolah**, **Radius Maksimal Absen (Meter)**, serta **Batas Jam Masuk Guru (WIB)**.
4. Pada bagian **Konfigurasi Poin Tata Tertib**, biarkan sakelar **Nonaktif** jika belum memakai sistem poin, atau aktifkan kapan saja ketika bobot poin & batas **SP 1 / SP 2 / SP 3 / BK** siap diberlakukan.

### B. Import Data Siswa & Cetak Kartu QR Code
1. Buka **Data Master -> Data Siswa**.
2. Klik **Template Excel** untuk mengunduh file `.xlsx` resmi (berisi daftar Nama Kelas valid di sheet ke-2).
3. Isi `nis`, `nama`, `nama_kelas`, `gender` (`L`/`P`), dan `no_hp_ortu` (opsional) pada sheet pertama, lalu unggah melalui tombol **Import Excel**.
4. Untuk mencetak kartu/stiker QR siswa, pilih filter Kelas pada halaman **Data Siswa**, klik **Cetak Kartu QR**, lalu tekan **Cetak / Simpan PDF** (ukuran A4).

### C. Operasional Harian Meja Piket
- **Siswa Terlambat**: Buka *Catat Terlambat*, klik **Scan Kartu Pelajar** (arahkan ke QR Code siswa) atau cari nama siswa, isi alasan, simpan, lalu klik **Cetak Surat** (Dispensasi Masuk Kelas) dan **WA Ortu** untuk memberi tahu orang tua.
- **Izin Keluar / Pulang Cepat**: Buka *Buat Izin Keluar*, pilih jenis *Keluar Sebentar* atau *Pulang Cepat*, cetak slip untuk satpam, dan klik tombol **Kembali** saat siswa yang izin keluar sebentar telah kembali ke sekolah.
- **Absensi Kelas & Broadcast WA**: Buka *Input Absen*, pilih kelas & tanggal (data yang sudah diinput guru sebelumnya otomatis ter-preload), ubah status siswa yang tidak hadir (`S/I/A`), simpan, lalu gunakan menu **Broadcast WA** untuk menyalin rekap harian seluruh kelas.

### D. Presensi Guru & Pencatatan Izin/Sakit Guru
- Guru melakukan *Clock-In* dan *Clock-Out* melalui smartphone (wajib koneksi HTTPS dan izin lokasi GPS aktif di dalam radius sekolah).
- Jika ada guru yang berhalangan hadir (*Izin Dinas* atau *Sakit*), Admin dapat membuka **Rekap & Laporan -> Rekap Absen Guru**, lalu mengeklik **Catat Izin / Sakit Guru**. Rekap bulanan dapat diunduh melalui tombol **Export (`.xlsx`)** atau **Cetak PDF**.

### E. Pergantian Tahun Ajaran Baru & Melihat Arsip Lama
1. Sebelum memulai tahun ajaran baru, unduh **Backup DB** di pojok kanan atas dan pastikan seluruh kelas tingkat tujuan (misal `XIA`, `XIIA`) sudah tersedia di **Manajemen Kelas**.
2. Klik **Mulai Tahun Ajaran Baru**:
   - Seluruh catatan tahun berjalan diarsipkan atas label tahun ajaran tersebut.
   - Siswa aktif Kelas XII otomatis menjadi **Alumni**.
   - Siswa Kelas XI naik ke XII, dan siswa Kelas X naik ke XI.
   - Penugasan Wali Kelas dikosongkan untuk diatur ulang, dan Tahun Ajaran Aktif otomatis maju ke periode berikutnya.
3. Untuk membuka laporan tahun-tahun sebelumnya, buka **Laporan Rekap** lalu ubah filter **Periode Tahun Ajaran** ke `Arsip <Tahun>` atau `Semua Tahun Ajaran` (atau klik tombol **Semua Riwayat (Arsip)** pada halaman Profil Siswa).
