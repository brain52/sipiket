<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'app_name',
        'school_address',
        'school_city',
        'principal_name',
        'principal_nip',
        'current_academic_year',
        'school_lat',
        'school_lng',
        'max_radius',
        'teacher_late_time',
        'show_violation_points',
        'sp1_threshold',
        'sp2_threshold',
        'sp3_threshold',
        'bk_threshold',
    ];

    protected function casts(): array
    {
        return [
            'max_radius' => 'integer',
            'show_violation_points' => 'boolean',
            'sp1_threshold' => 'integer',
            'sp2_threshold' => 'integer',
            'sp3_threshold' => 'integer',
            'bk_threshold' => 'integer',
        ];
    }

    public static function defaults(): object
    {
        return (object) [
            'app_name' => 'SI PIKET SMK',
            'school_address' => 'Jl. Jemb. Besi II No.26, Kec. Tambora, DKI Jakarta 11320',
            'school_city' => 'Jakarta',
            'principal_name' => null,
            'principal_nip' => null,
            'current_academic_year' => '2026/2027',
            'school_lat' => '-6.2088',
            'school_lng' => '106.8456',
            'max_radius' => 100,
            'teacher_late_time' => '07:00',
            'show_violation_points' => false,
            'sp1_threshold' => 25,
            'sp2_threshold' => 50,
            'sp3_threshold' => 75,
            'bk_threshold' => 100,
        ];
    }

    public static function current(): object
    {
        try {
            if (Schema::hasTable('settings')) {
                $setting = static::first();
                if ($setting) {
                    return $setting;
                }
            }
        } catch (\Throwable $e) {
            // Fallback aman saat migrasi awal
        }

        return static::defaults();
    }

    public static function teacherLateCutoff(): string
    {
        $raw = trim((string) (static::current()->teacher_late_time ?? '07:00'));
        return preg_match('/^\d{2}:\d{2}$/', substr($raw, 0, 5)) ? substr($raw, 0, 5) : '07:00';
    }

    public static function currentAcademicYear(): string
    {
        $year = static::current()->current_academic_year ?? '2026/2027';
        return trim((string) $year) !== '' ? trim((string) $year) : '2026/2027';
    }

    public static function nextAcademicYear(string $currentYear): string
    {
        if (preg_match('/^(\d{4})\s*\/\s*(\d{4})(.*)$/', trim($currentYear), $matches)) {
            $start = (int) $matches[1] + 1;
            $end = (int) $matches[2] + 1;
            return "{$start}/{$end}";
        }

        $nextStart = (int) date('Y');
        return $nextStart . '/' . ($nextStart + 1);
    }

    public static function evaluateSanction(int $points, ?object $setting = null): array
    {
        $cfg = $setting ?? static::current();
        $bk = (int) ($cfg->bk_threshold ?? 100);
        $sp3 = (int) ($cfg->sp3_threshold ?? 75);
        $sp2 = (int) ($cfg->sp2_threshold ?? 50);
        $sp1 = (int) ($cfg->sp1_threshold ?? 25);

        if ($points >= $bk) {
            return ['label' => 'Panggilan Ortu / Pembinaan BK', 'badge' => 'bg-dark text-white'];
        }
        if ($points >= $sp3) {
            return ['label' => 'SP 3', 'badge' => 'bg-danger text-white'];
        }
        if ($points >= $sp2) {
            return ['label' => 'SP 2', 'badge' => 'bg-warning text-dark'];
        }
        if ($points >= $sp1) {
            return ['label' => 'SP 1', 'badge' => 'bg-info text-dark'];
        }
        if ($points > 0) {
            return ['label' => 'Pembinaan Ringan', 'badge' => 'bg-secondary text-white'];
        }

        return ['label' => 'Tertib / Aman', 'badge' => 'bg-success text-white'];
    }
}
