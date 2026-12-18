<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Carbon\Carbon;
use Ifsnop\Mysqldump as IMysqldump;
use Illuminate\Support\Facades\Log;

class BackupController extends Controller
{
    public function download()
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $filePath = null;

        try {
            set_time_limit(300);

            $connection = config('database.default', 'mysql');
            $driver = config("database.connections.{$connection}.driver");

            if (!in_array($driver, ['mysql', 'mariadb'], true)) {
                return redirect()->back()->with('error', 'Fitur backup SQL hanya mendukung database MySQL/MariaDB.');
            }

            $date = Carbon::now()->format('d-m-Y_H-i-s');
            $fileName = 'Backup_SIPIKET_' . $date . '.sql';
            $filePath = storage_path('app/' . $fileName);

            $dbName = config("database.connections.{$connection}.database");
            $dbUser = config("database.connections.{$connection}.username");
            $dbPass = config("database.connections.{$connection}.password");
            $dbHost = config("database.connections.{$connection}.host", '127.0.0.1');
            $dbPort = config("database.connections.{$connection}.port", '3306');

            $dumpSettings = [
                'no-data' => ['sessions', 'password_reset_tokens', 'cache', 'cache_locks'],
                'add-drop-table' => true,
            ];

            $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName}";
            $dump = new IMysqldump\Mysqldump($dsn, $dbUser, $dbPass, $dumpSettings);
            $dump->start($filePath);

            ActivityLog::record(
                'Backup Database',
                "Mengunduh file backup database sistem ({$fileName})."
            );

            return response()->download($filePath)->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            if ($filePath && file_exists($filePath)) {
                @unlink($filePath);
            }
            Log::error('Gagal melakukan backup database: ' . $e->getMessage(), ['exception' => $e]);

            return redirect()->back()->with('error', 'Gagal melakukan backup database. Silakan periksa log server.');
        }
    }
}
