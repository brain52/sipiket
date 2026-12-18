<?php

namespace App\Models;

use App\Models\Concerns\HasAcademicYear;
use Illuminate\Database\Eloquent\Model;

class Absence extends Model
{
    use HasAcademicYear;

    protected $fillable = [
        'student_id',
        'date',
        'status',
        'notes',
        'photo_evidence',
        'user_id',
        'academic_year',
        'is_archived',
    ];

    protected function casts(): array
    {
        return [
            'is_archived' => 'boolean',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault([
            'name' => 'Petugas Nonaktif / Sistem',
        ]);
    }
}
