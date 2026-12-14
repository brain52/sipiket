<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up()
    {
        Schema::create('teacher_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Mengaitkan ke akun Guru/Staf
            $table->date('date');
            $table->time('clock_in')->nullable(); // Jam Datang
            $table->time('clock_out')->nullable(); // Jam Pulang
            $table->enum('status', ['hadir', 'terlambat', 'izin', 'sakit']);
            $table->string('lateness_reason')->nullable(); // Alasan jika terlambat
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teacher_attendances');
    }
};
