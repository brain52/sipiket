<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;

class SettingController extends Controller
{
    public function index()
    {
        // Pengecekan admin dipindah ke sini (Gaya Laravel 11/12)
        abort_if(auth()->user()->role != 'admin', 403, 'Akses Ditolak!');

        // Ambil data setting pertama, jika kosong buat object default
        $setting = Setting::first() ?? (object) [
            'app_name' => 'SI PIKET SMK',
            'school_lat' => '-6.2088',
            'school_lng' => '106.8456',
            'max_radius' => 100
        ];

        return view('settings.index', compact('setting'));
    }

    public function update(Request $request)
    {
        // Pengecekan admin
        abort_if(auth()->user()->role != 'admin', 403, 'Akses Ditolak!');

        // 1. Tampung data yang sudah tervalidasi ke dalam variabel $validated
        $validated = $request->validate([
            'app_name' => 'required|string|max:255',
            'school_lat' => 'required|string',
            'school_lng' => 'required|string',
            'max_radius' => 'required|integer|min:10',
        ]);

        $setting = Setting::first();
        
        // 2. Simpan menggunakan data $validated (Bukan $request->all() lagi)
        if ($setting) {
            $setting->update($validated);
        } else {
            Setting::create($validated);
        }

        return back()->with('success', 'Pengaturan sistem berhasil diperbarui!');
    }
}