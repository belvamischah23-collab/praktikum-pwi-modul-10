<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BattleLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'battle_id',
        'turn_number',
        'sequence_number',
        'attacker_type',
        'attacker_player_id',
        'attacker_name',
        'target_type',
        'target_player_id',
        'target_name',
        'card_code',
        'card_name',
        'damage',
        'effect_type',
        'effect_value',
        'effect_description',
        'effect_payload',
        'action_description',
        'attacker_hp_after',
        'target_hp_after',
        'is_checkpoint',
        'checkpoint_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'battle_id' => 'integer',
            'turn_number' => 'integer',
            'sequence_number' => 'integer',
            'attacker_player_id' => 'integer',
            'target_player_id' => 'integer',
            'damage' => 'integer',
            'effect_value' => 'integer',
            'effect_payload' => 'array',
            'attacker_hp_after' => 'integer',
            'target_hp_after' => 'integer',
            'is_checkpoint' => 'boolean',
            'checkpoint_snapshot' => 'array',
        ];
    }

    public function battle(): BelongsTo
    {
        return $this->belongsTo(Battle::class);
    }

    public function attackerPlayer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'attacker_player_id');
    }

    public function targetPlayer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'target_player_id');
    }
}
