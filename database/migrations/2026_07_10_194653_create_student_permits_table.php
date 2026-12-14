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
        Schema::create('student_permits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['keluar_sebentar', 'pulang_cepat']); 
            $table->string('reason'); // Alasan: Sakit, Lomba, dll.
            $table->time('leave_time'); // Jam keluar
            $table->time('return_time')->nullable(); // Jam kembali (Kosong jika pulang cepat)
            $table->foreignId('handler_id')->constrained('users')->onDelete('cascade'); // Guru piket yang mengizinkan
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_permits');
    }
};
