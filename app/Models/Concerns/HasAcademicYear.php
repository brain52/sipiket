<?php

namespace App\Models\Concerns;

use App\Models\Setting;

trait HasAcademicYear
{
    protected static function bootHasAcademicYear(): void
    {
        static::creating(function ($model) {
            if (empty($model->academic_year)) {
                $model->academic_year = Setting::currentAcademicYear();
            }
        });
    }

    public function scopeActiveYear($query)
    {
        return $query->where('is_archived', false);
    }

    public function scopeFilterPeriod($query, ?string $period)
    {
        $period = trim((string) ($period ?? 'aktif'));

        if ($period === '' || $period === 'aktif') {
            return $query->where('is_archived', false);
        }

        if ($period === 'semua') {
            return $query;
        }

        if ($period === 'arsip') {
            return $query->where('is_archived', true);
        }

        return $query->where('academic_year', $period);
    }
}
