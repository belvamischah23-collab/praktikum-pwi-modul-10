<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Battle extends Model
{
    use HasFactory;

    protected $fillable = [
        'battle_code',
        'mode',
        'stage_code',
        'player_id',
        'opponent_player_id',
        'opponent_name',
        'status',
        'pause_reason',
        'disconnected_by_player_id',
        'disconnected_at',
        'reconnected_at',
        'current_turn',
        'active_actor',
        'player_hp',
        'player_max_hp',
        'opponent_hp',
        'opponent_max_hp',
        'card_usage_state',
        'checkpoint_state',
        'winner',
        'started_at',
        'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'player_id' => 'integer',
            'opponent_player_id' => 'integer',
            'disconnected_by_player_id' => 'integer',
            'current_turn' => 'integer',
            'player_hp' => 'integer',
            'player_max_hp' => 'integer',
            'opponent_hp' => 'integer',
            'opponent_max_hp' => 'integer',
            'card_usage_state' => 'array',
            'checkpoint_state' => 'array',
            'disconnected_at' => 'datetime',
            'reconnected_at' => 'datetime',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * Player utama yang memulai/memiliki battle.
     */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    /**
     * Lawan player jika mode PvP (null jika PvE/AI).
     */
    public function opponentPlayer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'opponent_player_id');
    }

    /**
     * Player yang memicu disconnect terakhir.
     */
    public function disconnectedBy(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'disconnected_by_player_id');
    }

    /**
     * Riwayat hit/damage, kartu yang dipakai, dan checkpoint battle.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(BattleLog::class)->orderBy('turn_number')->orderBy('sequence_number');
    }

    /**
     * Cek apakah player merupakan peserta battle ini.
     */
    public function hasParticipant(int $playerId): bool
    {
        return (int) $this->player_id === $playerId
            || ($this->opponent_player_id !== null && (int) $this->opponent_player_id === $playerId);
    }
}
