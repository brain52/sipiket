<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absence extends Model
{
    protected $guarded = [];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    // Tambahkan 'user_id' di dalam kurung agar sistem tidak bingung
    public function handler() 
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}