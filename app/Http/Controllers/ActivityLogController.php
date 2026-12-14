<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index()
    {
        // Hanya Admin yang boleh melihat Log Aktivitas
        abort_if(auth()->user()->role != 'admin', 403, 'Akses Ditolak!');

        // Ambil log terbaru, batasi 50 data per halaman (Pagination)
        $logs = ActivityLog::with('user')->latest()->paginate(50);

        return view('activity_logs.index', compact('logs'));
    }
}