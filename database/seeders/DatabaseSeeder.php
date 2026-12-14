<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\ClassRoom;
use App\Models\Student;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat Hak Akses (Role)
        $adminRole = Role::create(['name' => 'Admin']);
        $piketRole = Role::create(['name' => 'Guru Piket']);

        // 2. Buat Akun Default Admin
        $admin = User::create([
            'name' => 'Administrator IT',
            'email' => 'admin@school.sch.id',
            'password' => Hash::make('password123'),
        ]);
        $admin->assignRole($adminRole);

        // 3. Buat Akun Default Guru Piket
        $guruPiket = User::create([
            'name' => 'Budi Santoso, S.Pd',
            'email' => 'piket@school.sch.id',
            'password' => Hash::make('password123'),
        ]);
        $guruPiket->assignRole($piketRole);

        // 4. Buat 1 Data Kelas Dummy
        $kelas = ClassRoom::create([
            'name' => 'XII RPL 1',
            'major' => 'Rekayasa Perangkat Lunak',
            'level' => 'XII'
        ]);

        // 5. Buat 2 Data Siswa Dummy
        Student::create(['nis' => '222310101', 'name' => 'Ahmad Fauzi', 'gender' => 'L', 'class_id' => $kelas->id]);
        Student::create(['nis' => '222310102', 'name' => 'Siti Aminah', 'gender' => 'P', 'class_id' => $kelas->id]);
        Student::factory(100)->create();
    }
}
