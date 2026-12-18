<?php

namespace App\Models;

use App\Models\Concerns\HasAcademicYear;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lateness extends Model
{
    use HasAcademicYear, HasFactory;

    protected $fillable = [
        'student_id',
        'time_in',
        'date',
        'reason',
        'handled_by',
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
        return $this->belongsTo(User::class, 'handled_by')->withDefault([
            'name' => 'Petugas Nonaktif / Sistem',
        ]);
    }
}
