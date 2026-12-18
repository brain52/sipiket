<?php

namespace Database\Seeders;

use App\Models\ClassRoom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat Akun Default Admin
        User::updateOrCreate(
            ['email' => 'admin@school.sch.id'],
            [
                'name' => 'Administrator IT',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        // 2. Buat Akun Default Guru Piket
        User::updateOrCreate(
            ['email' => 'piket@school.sch.id'],
            [
                'name' => 'Budi Santoso, S.Pd',
                'password' => Hash::make('password123'),
                'role' => 'piket',
            ]
        );

        // 3. Buat Akun Default Guru / Wali Kelas
        $guru = User::updateOrCreate(
            ['email' => 'guru@school.sch.id'],
            [
                'name' => 'Siti Rahmawati, S.Pd',
                'password' => Hash::make('password123'),
                'role' => 'guru',
            ]
        );

        // 4. Buat Data Kelas Contoh
        $kelas = ClassRoom::updateOrCreate(
            ['name' => 'XII RPL 1'],
            [
                'major' => 'Rekayasa Perangkat Lunak',
                'level' => 'XII',
                'user_id' => $guru->id,
            ]
        );

        // 5. Buat Data Siswa Contoh
        Student::updateOrCreate(
            ['nis' => '222310101'],
            ['name' => 'Ahmad Fauzi', 'gender' => 'L', 'class_id' => $kelas->id, 'is_alumni' => false]
        );
        Student::updateOrCreate(
            ['nis' => '222310102'],
            ['name' => 'Siti Aminah', 'gender' => 'P', 'class_id' => $kelas->id, 'is_alumni' => false]
        );
    }
}
