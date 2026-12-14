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
        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            // Menghubungkan ke tabel students
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->date('date');
            // Status: Sakit, Izin, Alpa
            $table->string('status'); 
            $table->text('notes')->nullable(); // Catatan tambahan (misal: nomor surat dokter)
            // Menghubungkan ke tabel users (Guru Piket yang mencatat)
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absences');
    }
};
