<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Player extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $fillable = [
        'username',
        'password',
        'status',
        'last_login_at',
        'banned_at',
        'banned_until',
        'ban_reason',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'banned_at' => 'datetime',
            'banned_until' => 'datetime',
        ];
    }

    public function effectiveStatus(
        ?CarbonInterface $at = null
    ): string {
        $at ??= now();

        if ($this->status === 'active') {
            return 'active';
        }

        if ($this->status !== 'banned') {
            return 'unknown';
        }

        if ($this->banned_until === null) {
            return 'permanent';
        }

        if ($this->banned_until->lte($at)) {
            return 'active';
        }

        return 'temporary';
    }

    public function isActive(): bool
    {
        return $this->effectiveStatus() === 'active';
    }

    public function scopeEffectiveStatus(
        Builder $query,
        string $status,
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return match ($status) {

            'active' => $query->where(function (Builder $query) use ($at) {
                $query->where('status', 'active')
                    ->orWhere(function (Builder $query) use ($at) {
                        $query->where('status', 'banned')
                            ->whereNotNull('banned_until')
                            ->where('banned_until', '<=', $at);
                    });
            }),

            'temporary' => $query
                ->where('status', 'banned')
                ->where('banned_until', '>', $at),

            'permanent' => $query
                ->where('status', 'banned')
                ->whereNull('banned_until'),

            default => $query,
        };
    }
}
