<?php

namespace Tests\Feature;

use App\Models\GameAdmin;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_player_can_register_login_and_access_protected_routes(): void
    {
        $this->getJson('/api/story/progress')->assertStatus(401);

        $registerResponse = $this->postJson('/api/auth/register', [
            'username' => 'medic_hero',
            'password' => 'secret123',
        ]);

        $registerResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.player.username', 'medic_hero');

        $token = $registerResponse->json('data.token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.username', 'medic_hero');

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertStatus(200);
    }

    public function test_story_autosave_keeps_stage_2_progress_after_reopening(): void
    {
        $player = Player::create([
            'username' => 'story_player',
            'password' => 'secret123',
        ]);
        $token = $player->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/story/progress')
            ->assertStatus(200)
            ->assertJsonPath('data.current_stage', 1)
            ->assertJsonPath('data.stage_code', 'stage_1');

        $this->withToken($token)
            ->postJson('/api/story/autosave', [
                'current_chapter' => 1,
                'current_stage' => 2,
                'stage_code' => 'stage_2',
                'phase' => 'dialog',
                'dialog_node' => 'ch1_st2_intro_03',
                'unlocked_stages' => ['stage_1', 'stage_2'],
                'completed_stages' => ['stage_1'],
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.current_stage', 2);

        $this->withToken($token)
            ->getJson('/api/story/progress')
            ->assertStatus(200)
            ->assertJsonPath('data.current_stage', 2)
            ->assertJsonPath('data.stage_code', 'stage_2')
            ->assertJsonPath('data.dialog_node', 'ch1_st2_intro_03');
    }

    public function test_battle_hit_logging_card_usage_disconnect_pause_and_reconnect_flow(): void
    {
        $player = Player::create([
            'username' => 'battle_player',
            'password' => 'secret123',
        ]);
        $token = $player->createToken('test')->plainTextToken;

        $startResponse = $this->withToken($token)->postJson('/api/battles', [
            'mode' => 'story',
            'stage_code' => 'stage_2',
            'opponent_name' => 'Virus Boss',
            'player_max_hp' => 100,
            'opponent_max_hp' => 120,
            'card_usage_state' => [
                'remaining_cards' => [
                    'card_paracetamol' => 1,
                    'card_antibiotic' => 2,
                ],
            ],
        ]);

        $startResponse->assertStatus(201);
        $battleId = $startResponse->json('data.id');

        $hitResponse = $this->withToken($token)->postJson("/api/battles/{$battleId}/hits", [
            'turn_number' => 1,
            'attacker_type' => 'player',
            'attacker_player_id' => $player->id,
            'attacker_name' => 'battle_player',
            'target_type' => 'enemy',
            'target_name' => 'Virus Boss',
            'card_code' => 'card_paracetamol',
            'card_name' => 'Paracetamol Blast',
            'damage' => 30,
            'effect_type' => 'burn',
            'effect_value' => 5,
            'effect_description' => 'Memberikan 5 damage bakar selama 2 turn',
            'player_hp' => 100,
            'opponent_hp' => 90,
            'is_checkpoint' => true,
            'checkpoint_snapshot' => [
                'turn' => 1,
                'enemy_debuffs' => [['type' => 'burn', 'turns' => 2]],
            ],
        ]);

        $hitResponse->assertStatus(201)
            ->assertJsonPath('data.log.card_code', 'card_paracetamol')
            ->assertJsonPath('data.log.damage', 30)
            ->assertJsonPath('data.battle.card_usage_state.remaining_cards.card_paracetamol', 0);

        $this->withToken($token)->postJson("/api/battles/{$battleId}/hits", [
            'turn_number' => 2,
            'attacker_type' => 'player',
            'attacker_name' => 'battle_player',
            'target_type' => 'enemy',
            'target_name' => 'Virus Boss',
            'card_code' => 'card_paracetamol',
            'card_name' => 'Paracetamol Blast',
            'damage' => 30,
        ])->assertStatus(422);

        $this->withToken($token)->postJson("/api/battles/{$battleId}/disconnect", [
            'reason' => 'player_disconnected',
            'current_turn' => 2,
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'paused');

        $this->withToken($token)->postJson("/api/battles/{$battleId}/hits", [
            'turn_number' => 2,
            'attacker_type' => 'player',
            'attacker_name' => 'battle_player',
            'target_type' => 'enemy',
            'target_name' => 'Virus Boss',
            'card_code' => 'card_antibiotic',
            'card_name' => 'Antibiotic Strike',
            'damage' => 20,
        ])->assertStatus(409);

        $this->withToken($token)->postJson("/api/battles/{$battleId}/reconnect")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'ongoing')
            ->assertJsonPath('data.opponent_hp', 90)
            ->assertJsonPath('data.checkpoint_state.turn', 1);

        $this->withToken($token)->postJson("/api/battles/{$battleId}/finish", [
            'winner' => 'player',
            'opponent_hp' => 0,
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'finished');

        $this->assertSame(1, $player->fresh()->wins);
        $this->withToken($token)
            ->getJson('/api/story/progress')
            ->assertJsonPath('data.active_battle_id', null);
    }

    public function test_cards_crud_and_mediclash_admin_portal_pages(): void
    {
        $this->app->instance('env', 'local');

        $player = Player::create([
            'username' => 'crud_player',
            'password' => 'secret123',
        ]);
        $token = $player->createToken('test')->plainTextToken;

        $cardRes = $this->withToken($token)->postJson('/api/cards', [
            'card_code' => 'card_insulin',
            'name' => 'Insulin Surge',
            'type' => 'attack',
            'damage' => 40,
            'energy_cost' => 2,
            'is_active' => true,
        ]);
        $cardRes->assertStatus(201);
        $cardId = $cardRes->json('data.id');

        $this->getJson('/api/cards')->assertStatus(200)->assertJsonPath('total_data', 1);
        $this->withToken($token)->putJson("/api/cards/{$cardId}", ['damage' => 45])->assertStatus(200);
        $this->getJson('/api/leaderboard')->assertStatus(200)->assertJsonPath('total_data', 1);

        $admin = GameAdmin::create([
            'username' => 'admin_mediclash',
            'password' => 'admin12345',
        ]);

        $this->actingAs($admin, 'game_admin')
            ->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/website')
            ->assertOk();

        $this->actingAs($admin, 'game_admin')
            ->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/website/dashboard')
            ->assertOk();

        $this->actingAs($admin, 'game_admin')
            ->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/website/cards')
            ->assertOk();

        $this->actingAs($admin, 'game_admin')
            ->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/website/battles')
            ->assertOk();
    }
}
