<?php

namespace App\Models;

use App\Models\Concerns\HasAcademicYear;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentPermit extends Model
{
    use HasAcademicYear, HasFactory;

    protected $fillable = [
        'student_id',
        'type',
        'reason',
        'leave_time',
        'return_time',
        'handler_id',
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
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handler_id')->withDefault([
            'name' => 'Petugas Nonaktif / Sistem',
        ]);
    }
}
