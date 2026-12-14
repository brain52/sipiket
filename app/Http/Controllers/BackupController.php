<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Ifsnop\Mysqldump as IMysqldump;
use Carbon\Carbon;

class BackupController extends Controller
{
    public function download()
    {
        // Pastikan hanya Admin yang boleh mendownload database
        abort_if(auth()->user()->role != 'admin', 403, 'Akses Ditolak!');

        try {
            set_time_limit(0);
            // 1. Siapkan nama file berdasarkan tanggal & jam saat ini
            $date = Carbon::now()->format('d-m-Y_H-i-s');
            $fileName = 'Backup_SIPIKET_' . $date . '.sql';
            $filePath = storage_path('app/' . $fileName);

            // 2. Ambil pengaturan database dari file .env
            $dbName = env('DB_DATABASE');
            $dbUser = env('DB_USERNAME');
            $dbPass = env('DB_PASSWORD');
            $dbHost = env('DB_HOST', '127.0.0.1');

            // 3. Lakukan proses backup menggunakan library
            $dump = new IMysqldump\Mysqldump("mysql:host={$dbHost};dbname={$dbName}", $dbUser, $dbPass);
            $dump->start($filePath);

            // 4. Catat aktivitas ini ke Log Aktivitas (Audit Trail)
            \App\Models\ActivityLog::record(
                'Backup Database',
                "Mengunduh file backup database sistem ({$fileName})."
            );

            // 5. Download file-nya, lalu otomatis hapus dari server setelah terkirim agar tidak memenuhi penyimpanan
            return response()->download($filePath)->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal melakukan backup: ' . $e->getMessage());
        }
    }
}