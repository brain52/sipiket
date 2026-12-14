<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\ClassRoom; // Panggil model ClassRoom

class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            // Membuat 8 digit angka acak unik untuk NIS
            'nis' => $this->faker->unique()->numerify('########'), 
            
            // Membuat nama orang acak (bisa nama asli ala Indonesia jika disetting, tapi defaultnya bahasa Inggris)
            'name' => $this->faker->name(), 
            
            // Memilih acak antara L atau P
            'gender' => $this->faker->randomElement(['L', 'P']), 
            
            // Mengambil ID kelas secara acak dari tabel class_rooms yang sudah ada di database Anda
            'class_id' => ClassRoom::inRandomOrder()->first()->id ?? 1, 
        ];
    }
}