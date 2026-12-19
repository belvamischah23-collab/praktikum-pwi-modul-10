<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoryProgress extends Model
{
    protected $table = 'story_progresses';


    public const STAGES = ['babak_1', 'babak_2', 'babak_3', 'babak_4'];
    public const PHASES = ['story', 'dialog', 'battle', 'reward', 'completed'];

    protected $fillable = [
        'current_chapter', 'current_stage', 'stage_code', 'phase', 'dialog_node',
        'unlocked_stages', 'completed_stages', 'last_saved_at',
    ];

    protected function casts(): array
    {
        return ['unlocked_stages' => 'array', 'completed_stages' => 'array', 'last_saved_at' => 'datetime'];
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public static function defaults(): array
    {
        return [
            'current_chapter' => 1, 'current_stage' => 1, 'stage_code' => 'babak_1',
            'phase' => 'story', 'dialog_node' => null, 'unlocked_stages' => ['babak_1'],
            'completed_stages' => [], 'last_saved_at' => null,
        ];
    }

    public function payload(): array
    {
        return [
            'current_chapter' => (int) $this->current_chapter, 'current_stage' => (int) $this->current_stage,
            'stage_code' => $this->stage_code, 'phase' => $this->phase, 'dialog_node' => $this->dialog_node,
            'unlocked_stages' => $this->unlocked_stages, 'completed_stages' => $this->completed_stages,
            'last_saved_at' => $this->last_saved_at?->toIso8601String(),
        ];
    }
}
