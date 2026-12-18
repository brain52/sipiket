<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'nis',
        'name',
        'gender',
        'parent_phone',
        'class_id',
        'is_alumni',
    ];

    protected function casts(): array
    {
        return [
            'is_alumni' => 'boolean',
        ];
    }

    public static function normalizePhone(?string $rawPhone): ?string
    {
        if ($rawPhone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', trim($rawPhone));
        if ($digits === '' || strlen($digits) < 8) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return $digits;
    }

    public function normalizedParentPhone(): ?string
    {
        return static::normalizePhone($this->parent_phone);
    }

    public function whatsappParentUrl(string $message): ?string
    {
        $phone = $this->normalizedParentPhone();
        if (!$phone) {
            return null;
        }

        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($message);
    }

    public function scopeActive($query)
    {
        return $query->where('is_alumni', false);
    }

    public function scopeAlumni($query)
    {
        return $query->where('is_alumni', true);
    }

    public function classRoom()
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    public function latenesses()
    {
        return $this->hasMany(Lateness::class);
    }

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
