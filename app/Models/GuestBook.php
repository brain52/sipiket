<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestBook extends Model
{
    protected $fillable = [
        'name',
        'institution',
        'purpose',
        'visited_person',
        'phone',
    ];
}
