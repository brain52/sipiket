<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            // Menyimpan ID pengguna yang melakukan aksi (jika user dihapus, log tetap ada)
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('activity'); // Contoh: "Menambah Keterlambatan", "Reset Tahun Ajaran"
            $table->text('description')->nullable(); // Detail aksi: "Mencatat keterlambatan Siswa A"
            $table->timestamps(); // Otomatis mencatat tanggal dan jam (created_at)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
