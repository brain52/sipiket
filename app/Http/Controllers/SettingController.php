<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $setting = Setting::current();

        return view('settings.index', compact('setting'));
    }

    public function update(Request $request)
    {
        abort_if(auth()->user()->role !== 'admin', 403, 'Akses Ditolak!');

        $validated = $request->validate([
            'app_name' => 'required|string|max:255',
            'school_address' => 'nullable|string|max:255',
            'school_city' => 'nullable|string|max:100',
            'principal_name' => 'nullable|string|max:150',
            'principal_nip' => 'nullable|string|max:50',
            'current_academic_year' => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{4}$/'],
            'school_lat' => 'required|numeric|between:-90,90',
            'school_lng' => 'required|numeric|between:-180,180',
            'max_radius' => 'required|integer|min:10|max:5000',
            'teacher_late_time' => 'nullable|date_format:H:i',
            'show_violation_points' => 'nullable|boolean',
            'sp1_threshold' => 'required|integer|min:1|max:1000',
            'sp2_threshold' => 'required|integer|gte:sp1_threshold|max:1000',
            'sp3_threshold' => 'required|integer|gte:sp2_threshold|max:1000',
            'bk_threshold' => 'required|integer|gte:sp3_threshold|max:1000',
        ], [
            'app_name.required' => 'Nama aplikasi/sekolah wajib diisi.',
            'current_academic_year.required' => 'Tahun ajaran aktif wajib diisi.',
            'current_academic_year.regex' => 'Format Tahun Ajaran harus YYYY/YYYY (contoh: 2026/2027).',
            'school_lat.numeric' => 'Latitude harus berupa angka desimal valid (-90 s.d. 90).',
            'school_lat.between' => 'Latitude harus berada pada rentang -90 s.d. 90.',
            'school_lng.numeric' => 'Longitude harus berupa angka desimal valid (-180 s.d. 180).',
            'school_lng.between' => 'Longitude harus berada pada rentang -180 s.d. 180.',
            'max_radius.min' => 'Radius minimal adalah 10 meter.',
            'teacher_late_time.date_format' => 'Format batas jam masuk guru harus HH:MM (contoh: 07:00).',
            'sp2_threshold.gte' => 'Ambang poin SP 2 tidak boleh lebih kecil dari SP 1.',
            'sp3_threshold.gte' => 'Ambang poin SP 3 tidak boleh lebih kecil dari SP 2.',
            'bk_threshold.gte' => 'Ambang Panggilan Ortu / BK tidak boleh lebih kecil dari SP 3.',
        ]);

        $existing = Setting::first();

        $payload = [
            'app_name' => trim($validated['app_name']),
            'school_address' => $request->has('school_address')
                ? (trim((string) $request->school_address) ?: null)
                : ($existing->school_address ?? 'Jl. Jemb. Besi II No.26, Kec. Tambora, DKI Jakarta 11320'),
            'school_city' => $request->has('school_city')
                ? (trim((string) $request->school_city) ?: 'Jakarta')
                : ($existing->school_city ?? 'Jakarta'),
            'principal_name' => $request->has('principal_name')
                ? (trim((string) $request->principal_name) ?: null)
                : ($existing->principal_name ?? null),
            'principal_nip' => $request->has('principal_nip')
                ? (trim((string) $request->principal_nip) ?: null)
                : ($existing->principal_nip ?? null),
            'current_academic_year' => trim($validated['current_academic_year']),
            'school_lat' => $validated['school_lat'],
            'school_lng' => $validated['school_lng'],
            'max_radius' => (int) $validated['max_radius'],
            'teacher_late_time' => !empty($validated['teacher_late_time'])
                ? $validated['teacher_late_time']
                : ($existing->teacher_late_time ?? '07:00'),
            'show_violation_points' => $request->boolean('show_violation_points'),
            'sp1_threshold' => (int) $validated['sp1_threshold'],
            'sp2_threshold' => (int) $validated['sp2_threshold'],
            'sp3_threshold' => (int) $validated['sp3_threshold'],
            'bk_threshold' => (int) $validated['bk_threshold'],
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            Setting::create($payload);
        }

        $statusPoin = $payload['show_violation_points'] ? 'Aktif' : 'Disembunyikan';
        ActivityLog::record(
            'Ubah Pengaturan',
            "Memperbarui pengaturan sistem ({$payload['app_name']}, TA: {$payload['current_academic_year']}, Jam Masuk: {$payload['teacher_late_time']}, Poin: {$statusPoin})."
        );

        return back()->with('success', 'Pengaturan sistem, kop surat PDF, jadwal masuk, dan parameter tata tertib berhasil diperbarui!');
    }
}
