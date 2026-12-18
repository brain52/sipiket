<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassRoom extends Model
{
    protected $table = 'classes';

    protected $fillable = [
        'name',
        'major',
        'level',
        'user_id',
    ];

    public function students()
    {
        return $this->hasMany(Student::class, 'class_id');
    }

    public function activeStudents()
    {
        return $this->hasMany(Student::class, 'class_id')->where('is_alumni', false);
    }

    public function waliKelas()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
