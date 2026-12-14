<?php

namespace App\Imports;

use App\Models\Student; // Sesuaikan dengan model Anda
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow; // Agar baris pertama (judul) diabaikan

class StudentsImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        // Pastikan nama $row['...'] sesuai dengan header/judul kolom di file Excel Anda
        return new Student([
            'nis'           => $row['nis'],
            'name'          => $row['nama'],
            'class_room_id' => $row['id_kelas'], 
            'gender'        => $row['gender'], // L atau P
        ]);
    }
}