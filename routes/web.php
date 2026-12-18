<?php

use App\Http\Controllers\AbsenceController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BroadcastController;
use App\Http\Controllers\ClassRoomController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestBookController;
use App\Http\Controllers\LatenessController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentPermitController;
use App\Http\Controllers\TeacherAttendanceController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ViolationCategoryController;
use App\Http\Controllers\ViolationController;
use App\Http\Controllers\WaliKelasController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('dashboard');

// ========================================================
// GRUP UTAMA (Wajib Login)
// ========================================================
Route::middleware('auth')->group(function () {

    // ========================================================
    // 1. AKSES UMUM (Admin, Piket, & Guru Bisa Akses)
    // ========================================================
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Modul Absensi Guru & Laporan Kelasku
    Route::resource('teacher_attendances', TeacherAttendanceController::class)->only(['index', 'create', 'store']);
    Route::get('/laporan-kelasku', [WaliKelasController::class, 'index'])->name('walikelas.index');

    // Modul Pelanggaran & Absensi Siswa
    Route::get('/violations', [ViolationController::class, 'index'])->name('violations.index');
    Route::get('/violations/create', [ViolationController::class, 'create'])->name('violations.create');
    Route::post('/violations', [ViolationController::class, 'store'])->name('violations.store');
    Route::resource('absences', AbsenceController::class)->only(['index', 'create', 'store', 'destroy']);

    // Profil Detail & Cetak PDF Siswa (whereNumber mencegah tabrakan dengan /students/create)
    Route::get('/students/{student}', [StudentController::class, 'show'])
        ->whereNumber('student')
        ->name('students.show');
    Route::get('/students/{id}/export-pdf', [StudentController::class, 'exportPdf'])
        ->whereNumber('id')
        ->name('students.export_pdf');

    // ========================================================
    // 2. AKSES MENENGAH (Hanya Admin & Piket)
    // ========================================================
    Route::middleware('role:admin,piket')->group(function () {
        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/students/cards', [StudentController::class, 'printCards'])->name('students.cards');

        Route::get('/latenesses', [LatenessController::class, 'index'])->name('latenesses.index');
        Route::get('/latenesses/create', [LatenessController::class, 'create'])->name('latenesses.create');
        Route::post('/latenesses', [LatenessController::class, 'store'])->name('latenesses.store');
        Route::get('/latenesses/{id}/print', [LatenessController::class, 'print'])->whereNumber('id')->name('latenesses.print');
        Route::delete('/latenesses/{lateness}', [LatenessController::class, 'destroy'])->name('latenesses.destroy');

        Route::delete('/violations/{violation}', [ViolationController::class, 'destroy'])->name('violations.destroy');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');
        Route::get('/reports/excel', [ReportController::class, 'excel'])->name('reports.excel');
        Route::get('/reports/detail-excel', [ReportController::class, 'detailExcel'])->name('reports.detail_excel');
        Route::get('/reports/absences/pdf', [ReportController::class, 'exportAbsencePdf'])->name('reports.absences.pdf');
        Route::get('/reports/absences/excel', [ReportController::class, 'exportAbsenceExcel'])->name('reports.absences.excel');

        Route::get('/broadcast', [BroadcastController::class, 'index'])->name('broadcast.index');

        Route::resource('student_permits', StudentPermitController::class)->only(['index', 'create', 'store', 'destroy']);
        Route::patch('/student_permits/{student_permit}/return', [StudentPermitController::class, 'markReturned'])->name('student_permits.return');
        Route::get('/student_permits/{id}/print', [StudentPermitController::class, 'print'])->whereNumber('id')->name('student_permits.print');

        Route::resource('guest_books', GuestBookController::class)->only(['index', 'store', 'destroy']);
    });

    // ========================================================
    // 3. AKSES TINGKAT TINGGI (Hanya Admin IT)
    // ========================================================
    Route::middleware('role:admin')->group(function () {
        Route::get('/students/template', [StudentController::class, 'downloadTemplate'])->name('students.template');
        Route::resource('students', StudentController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
        Route::post('/students/import', [StudentController::class, 'import'])->name('students.import');

        Route::resource('users', UserController::class)->except(['show']);
        Route::resource('class-rooms', ClassRoomController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);
        Route::resource('violation-categories', ViolationCategoryController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::post('/reset-tahun-ajaran', [ClassRoomController::class, 'resetTahunAjaran'])->name('reset.tahun.ajaran');

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::post('/backup-database', [BackupController::class, 'download'])->name('backup.database');

        Route::post('/teacher_attendances/manual', [TeacherAttendanceController::class, 'storeManual'])->name('teacher_attendances.store_manual');
        Route::get('/teacher_attendances/export-excel', [TeacherAttendanceController::class, 'exportExcel'])->name('teacher_attendances.export_excel');
        Route::get('/teacher_attendances/export-pdf', [TeacherAttendanceController::class, 'exportPdf'])->name('teacher_attendances.export_pdf');
        Route::delete('/teacher_attendances/{teacher_attendance}', [TeacherAttendanceController::class, 'destroy'])->name('teacher_attendances.destroy');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});

require __DIR__ . '/auth.php';
