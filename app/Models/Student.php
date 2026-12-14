<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    // Relasi ke Kelas (yang sudah ada sebelumnya)
    public function classRoom()
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    // TAMBAHKAN INI: Relasi ke data Keterlambatan (Satu siswa bisa banyak terlambat)
    public function latenesses()
    {
        return $this->hasMany(Lateness::class);
    }

    // TAMBAHKAN INI: Relasi ke data Pelanggaran (Satu siswa bisa banyak melanggar)
    public function violations()
    {
        return $this->hasMany(Violation::class);
    }
    public function absences()
    {
        return $this->hasMany(Absence::class);
    }
    public function studentPermits()
    {
        return $this->hasMany(StudentPermit::class, 'student_id', 'id');
    }
}
