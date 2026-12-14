<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentPermit extends Model
{
    use HasFactory;

    protected $guarded = []; // Buka gembok keamanan mass assignment

    // Relasi ke Siswa
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    // Relasi ke Guru Piket/Petugas
    public function handler()
    {
        return $this->belongsTo(User::class, 'handler_id');
    }
}