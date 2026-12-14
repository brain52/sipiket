<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassRoom extends Model
{
    protected $table = 'classes'; // Merujuk ke tabel classes
    protected $fillable = [
        'name',
        'major',
        'level',
        'user_id', // <-- Tambahkan baris ini
    ];
    public function students()
    {
        return $this->hasMany(Student::class, 'class_id');
    }
}
