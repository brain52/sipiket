<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sistem otorisasi SiPiket menggunakan kolom users.role + RoleMiddleware secara terpusat.
        // Hapus 5 tabel bawaan spatie/laravel-permission yang tidak digunakan agar database & backup SQL lebih bersih.
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('permissions');
    }

    public function down(): void
    {
        // Tabel Spatie tidak digunakan oleh runtime SiPiket.
    }
};
