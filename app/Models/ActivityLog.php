<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'activity', 'description'];

    // Relasi ke tabel User untuk mengetahui nama pelakunya
    public function user()
    {
        return $this->belongsTo(User::class)->withDefault([
            'name' => 'Sistem / Pengguna Dihapus'
        ]);
    }

    // FUNGSI AJAIB: Tinggal panggil ActivityLog::record() untuk mencatat log
    public static function record($activity, $description = null)
    {
        self::create([
            'user_id' => auth()->id(), // Otomatis mengambil ID orang yang sedang login
            'activity' => $activity,
            'description' => $description,
        ]);
    }
}