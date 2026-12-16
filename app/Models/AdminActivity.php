<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminActivity extends Model
{
    public const ACTIONS = [
        'create' => 'Create player',
        'update' => 'Update username',
        'temporary_ban' => 'Temporary ban',
        'permanent_ban' => 'Permanent ban',
        'unban' => 'Unban player',
        'delete' => 'Delete player',
    ];

    protected $fillable = [
        'admin_id',
        'admin_username',
        'player_id',
        'player_username',
        'action',
        'details',
    ];

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }
}
