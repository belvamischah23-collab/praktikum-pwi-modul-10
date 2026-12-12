<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Card extends Model
{
    use HasFactory;

    protected $fillable = [
        'card_code',
        'name',
        'type',
        'damage',
        'effect_type',
        'effect_value',
        'effect_description',
        'max_uses_per_battle',
        'energy_cost',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'damage' => 'integer',
            'effect_value' => 'integer',
            'max_uses_per_battle' => 'integer',
            'energy_cost' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
