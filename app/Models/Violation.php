<?php

namespace App\Models;

use App\Models\Concerns\HasAcademicYear;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Violation extends Model
{
    use HasAcademicYear, HasFactory;

    protected $fillable = [
        'student_id',
        'violation_category_id',
        'violation_type',
        'points',
        'date',
        'handled_by',
        'academic_year',
        'is_archived',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'is_archived' => 'boolean',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function category()
    {
        return $this->belongsTo(ViolationCategory::class, 'violation_category_id');
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by')->withDefault([
            'name' => 'Petugas Nonaktif / Sistem',
        ]);
    }
}
