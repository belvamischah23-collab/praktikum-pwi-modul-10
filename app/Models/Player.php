<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Player extends Authenticatable
{
    use HasApiTokens, HasFactory;

    /**
     * Attributes that can be assigned in bulk.
     * Password is hashed automatically by the hashed cast below.
     * wins dan losses sengaja tidak dimasukkan: nilainya hanya boleh
     * diubah lewat endpoint khusus di server, bukan dikirim bebas dari luar.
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
     * Attributes yang selalu ikut muncul di JSON.
     * display_name selalu sama dengan username.
     *
     * @var list<string>
     */
    protected $appends = [
        'display_name',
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
            'wins' => 'integer',
            'losses' => 'integer',
            'last_login_at' => 'datetime',
            'banned_at' => 'datetime',
        ];
    }

    /**
     * Display name tidak disimpan di database, nilainya diambil dari username
     * supaya keduanya pasti selalu sama.
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->username;
    }

    /**
     * Daftar battle yang dimulai oleh player ini.
     */
    public function battles(): HasMany
    {
        return $this->hasMany(Battle::class, 'player_id');
    }

    /**
     * Autosave progress story terakhir milik player ini.
     */
    public function storyProgress(): HasOne
    {
        return $this->hasOne(StoryProgress::class, 'player_id');
    }
}
