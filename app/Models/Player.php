<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Player extends Model
{
    use HasFactory;

    /**
     * Attributes that can be assigned in bulk.
     * Password is hashed automatically by the hashed cast below.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'password',
        'status',
        'last_login_at',
        'banned_at',
    ];

    /**
     * Attributes hidden when the model is converted to JSON or arrays.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'banned_at' => 'datetime',
        ];
    }
}
