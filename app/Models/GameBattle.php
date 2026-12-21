<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameBattle extends Model
{
    protected $table = 'battles';

    public const MODES = ['story', 'pvp', 'practice'];
    public const STATUSES = ['ongoing', 'paused', 'finished', 'abandoned'];
    public const SOURCES = ['unity', 'demo'];

    protected $fillable = [
        'battle_code', 'player_id', 'opponent_player_id', 'player_name', 'opponent_name',
        'source', 'mode', 'stage_code', 'status', 'current_turn', 'player_hp',
        'player_max_hp', 'opponent_hp', 'opponent_max_hp', 'winner', 'started_at', 'ended_at',
        'paused_at', 'last_reconnected_at', 'disconnect_reason', 'opponent_disconnected_at',
        'opponent_disconnect_reason', 'opponent_reported_at', 'opponent_reported_winner',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'paused_at' => 'datetime', 'last_reconnected_at' => 'datetime',
            'opponent_disconnected_at' => 'datetime', 'opponent_reported_at' => 'datetime',
        ];
    }

    public function logs(): HasMany
    {
        return $this->hasMany(GameBattleLog::class, 'battle_id');
    }

    public function winnerLabel(): string
    {
        return match ($this->winner) {
            'player' => $this->player_name,
            'opponent' => $this->opponent_name,
            'draw' => 'Draw',
            'abandoned' => 'Abandoned',
            default => '—',
        };
    }
}
