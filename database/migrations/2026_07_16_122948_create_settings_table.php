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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('app_name')->default('SI PIKET SMK');
            // Menyimpan koordinat sekolah (Default: Contoh koordinat Jakarta)
            $table->string('school_lat')->default('-6.2088'); 
            $table->string('school_lng')->default('106.8456');
            // Batas maksimal guru bisa absen dari titik sekolah (dalam satuan meter)
            $table->integer('max_radius')->default(100); 
            $table->timestamps();
        });

        // Langsung buat 1 data default saat di-migrate
        \DB::table('settings')->insert([
            'app_name' => 'SI PIKET SMK',
            'school_lat' => '-6.2088',
            'school_lng' => '106.8456',
            'max_radius' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
