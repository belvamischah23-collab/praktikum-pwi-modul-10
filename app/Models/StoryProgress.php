<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoryProgress extends Model
{
    use HasFactory;

    protected $table = 'story_progresses';

    protected $fillable = [
        'player_id',
        'current_chapter',
        'current_stage',
        'stage_code',
        'phase',
        'dialog_node',
        'unlocked_stages',
        'completed_stages',
        'active_battle_id',
        'player_deck_state',
        'autosave_data',
        'last_saved_at',
    ];

    protected function casts(): array
    {
        return [
            'player_id' => 'integer',
            'current_chapter' => 'integer',
            'current_stage' => 'integer',
            'unlocked_stages' => 'array',
            'completed_stages' => 'array',
            'active_battle_id' => 'integer',
            'player_deck_state' => 'array',
            'autosave_data' => 'array',
            'last_saved_at' => 'datetime',
        ];
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function activeBattle(): BelongsTo
    {
        return $this->belongsTo(Battle::class, 'active_battle_id');
    }
}
