<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class GameAdmin extends Authenticatable
{
    protected $table = 'game_admins';

    protected $fillable = [
        'username',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }
}
