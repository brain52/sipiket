<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\LatenessController;
use App\Http\Controllers\ViolationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AbsenceController;
use App\Http\Controllers\BroadcastController;
use App\Http\Controllers\ClassRoomController;
use App\Http\Controllers\StudentPermitController; 
use App\Http\Controllers\TeacherAttendanceController; 
use App\Http\Controllers\GuestBookController;

Route::redirect('/', '/login');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// ========================================================
// GRUP UTAMA (Wajib Login)
// ========================================================
Route::middleware('auth')->group(function () {
    
    // ========================================================
    // 1. AKSES UMUM (Admin, Piket, & Guru Bisa Akses)
    // ========================================================
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Modul Absensi Guru & Laporan Kelasku
    Route::resource('teacher_attendances', TeacherAttendanceController::class);
    Route::get('/laporan-kelasku', [\App\Http\Controllers\WaliKelasController::class, 'index'])->name('walikelas.index');

    Route::get('/violations/create', [ViolationController::class, 'create'])->name('violations.create');
    Route::post('/violations', [ViolationController::class, 'store'])->name('violations.store');
    Route::resource('absences', AbsenceController::class)->except(['show', 'edit', 'update']);

    // ---> BARU: Izinkan Guru / Wali Kelas melihat profil detail & cetak PDF <---
    Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');
    Route::get('/students/{id}/export-pdf', [StudentController::class, 'exportPdf'])->name('students.export_pdf');

    Route::post('/students/import', [App\Http\Controllers\StudentController::class, 'import'])->name('students.import');

    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'index'])->name('profile.index');
Route::put('/profile/password', [App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('profile.password.update');


    // ========================================================
    // 2. AKSES MENENGAH (Hanya Admin & Piket)
    // ========================================================
    Route::middleware('role:admin,piket')->group(function () {
        
        // ---> PERUBAHAN: Kecualikan 'show' karena sudah dipindah ke atas <---
        Route::resource('students', StudentController::class)->except(['show']);
        
        Route::get('/latenesses/create', [LatenessController::class, 'create'])->name('latenesses.create');
        Route::post('/latenesses', [LatenessController::class, 'store'])->name('latenesses.store');
        Route::get('/latenesses/{id}/print', [LatenessController::class, 'print'])->name('latenesses.print');
        
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');
        Route::get('/reports/excel', [ReportController::class, 'excel'])->name('reports.excel');
        
        Route::get('/reports/absences/pdf', [ReportController::class, 'exportAbsencePdf'])->name('reports.absences.pdf');
        Route::get('/reports/absences/excel', [ReportController::class, 'exportAbsenceExcel'])->name('reports.absences.excel');
        
        Route::get('/broadcast', [BroadcastController::class, 'index'])->name('broadcast.index');
        Route::resource('student_permits', StudentPermitController::class);
        Route::get('student_permits/{id}/print', [StudentPermitController::class, 'print'])->name('student_permits.print');
        Route::resource('guest_books', GuestBookController::class);
    });

    // ========================================================
    // 3. AKSES TINGKAT TINGGI (Hanya Admin IT)
    // ========================================================
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::resource('class-rooms', ClassRoomController::class)->except(['show', 'create', 'store', 'destroy']);
        Route::post('/reset-tahun-ajaran', [ClassRoomController::class, 'resetTahunAjaran'])->name('reset.tahun.ajaran');
        
        Route::get('/activity-logs', [\App\Http\Controllers\ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('/backup-database', [\App\Http\Controllers\BackupController::class, 'download'])->name('backup.database');
        
        Route::get('/settings', [\App\Http\Controllers\SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [\App\Http\Controllers\SettingController::class, 'update'])->name('settings.update');
    });
});

require __DIR__ . '/auth.php';