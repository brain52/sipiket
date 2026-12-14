<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles; // Tambahkan baris ini

class User extends Authenticatable
{
    use Notifiable, HasRoles; // Tambahkan HasRoles di sini

    protected $fillable = [
        'name',
        'email',
        'password',
        'role', // <-- Tambahkan baris ini agar role bisa disimpan
    ];
    protected $hidden = ['password', 'remember_token',];
    protected function casts(): array {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed',];
    }
}