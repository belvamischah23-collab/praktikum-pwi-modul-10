<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameBattleLog extends Model
{
    protected $table = 'battle_logs';

    protected $fillable = [
        'turn_number', 'attacker_type', 'attacker_name', 'target_type', 'target_name',
        'card_code', 'card_name', 'damage', 'player_hp', 'opponent_hp',
        'effect_type', 'effect_value', 'effect_description',
    ];
}
