<?php

namespace Tests\Feature;

use App\Models\GameAdmin;
use App\Models\GameBattle;
use App\Models\Player;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDO;
use Tests\TestCase;

class BattleApiCompatibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('PDO SQLite is required.');
        }
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.foreign_key_constraints' => true,
            'session.driver' => 'array', 'cache.default' => 'array', 'hashing.bcrypt.rounds' => 4,
        ]);
        DB::purge('sqlite');
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        $this->app->instance('env', 'local');
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
    }

    private function player(string $name = 'battle_host'): Player
    {
        return Player::create(['username' => $name, 'password' => 'TestPassword123!', 'status' => 'active']);
    }

    private function token(Player $player): string
    {
        return $player->createToken('mediclash-unity', ['player'], now()->addDay())->plainTextToken;
    }

    private function headers(string $token, bool $demo = false): array
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return ['Authorization' => 'Bearer '.$token] + ($demo ? ['X-MediClash-Test' => '1'] : []);
    }

    private function startData(array $overrides = []): array
    {
        return array_replace([
            'mode' => 'story', 'stage_code' => 'babak_1', 'opponent_name' => 'Tamu',
            'player_max_hp' => 100, 'opponent_max_hp' => 100,
        ], $overrides);
    }

    private function hitData(array $overrides = []): array
    {
        // Shape from NetworkBattleManager.ApiCatatHit; Phase 3 saves the checkpoint.
        return array_replace([
            'turn_number' => 1, 'attacker_type' => 'player', 'attacker_name' => 'Dokter',
            'target_type' => 'opponent', 'target_name' => 'Virus',
            'card_code' => 'aerosol_micro_spit', 'card_name' => 'Aerosol Micro-Spit',
            'damage' => 15, 'player_hp' => 100, 'opponent_hp' => 85,
            'attacker_hp_after' => 100, 'target_hp_after' => 85,
            'active_actor' => 'opponent', 'is_checkpoint' => true,
            'checkpoint_snapshot' => ['hp_dokter' => 100, 'hp_virus' => 85,
                'giliran_berikutnya' => 'virus', 'karakter_dokter' => 'Dokter',
                'karakter_virus' => 'Virus', 'babak' => 0, 'ronde' => 0,
                'skor_dokter' => 0, 'skor_virus' => 0],
        ], $overrides);
    }

    private function start(string $token, array $overrides = [], bool $demo = false): int
    {
        return $this->postJson('/api/battles', $this->startData($overrides), $this->headers($token, $demo))
            ->assertCreated()->assertJsonPath('data.status', 'ongoing')->json('data.id');
    }

    public function test_unity_start_hit_finish_and_admin_detail_persist(): void
    {
        $host = $this->player();
        $opponent = $this->player('battle_opponent');
        $token = $this->token($host);
        $id = $this->start($token, ['opponent_player_id' => $opponent->id, 'opponent_name' => 'untrusted_alias']);
        $this->assertDatabaseHas('battles', ['id' => $id, 'player_id' => $host->id, 'player_name' => $host->username,
            'opponent_player_id' => $opponent->id, 'opponent_name' => $opponent->username, 'source' => 'unity']);
        $this->postJson("/api/battles/$id/hits", $this->hitData([
            'attacker_player_id' => $host->id, 'target_player_id' => $opponent->id,
        ]), $this->headers($token))->assertCreated()->assertJsonPath('data.current_turn', 1);
        $this->postJson("/api/battles/$id/finish", ['winner' => 'player', 'player_hp' => 100, 'opponent_hp' => 0],
            $this->headers($token))->assertOk()->assertJsonPath('data.status', 'finished');
        $this->assertDatabaseHas('battle_logs', ['battle_id' => $id, 'turn_number' => 1, 'damage' => 15, 'opponent_hp' => 85]);
        $this->assertDatabaseHas('battles', ['id' => $id, 'winner' => 'player', 'opponent_hp' => 0]);
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->actingAs(GameAdmin::create(['username' => 'battle_admin', 'password' => 'AdminPassword123!']), 'game_admin');
        $this->get(route('game.battles.show', $id))->assertOk()->assertSee('Aerosol Micro-Spit')->assertSee('battle_host');
    }

    public function test_guest_banned_and_nonplayer_token_are_denied(): void
    {
        $this->postJson('/api/battles', $this->startData())->assertUnauthorized();
        $this->postJson('/api/battles/1/hits', $this->hitData())->assertUnauthorized();
        $this->postJson('/api/battles/1/finish', ['winner' => 'player'])->assertUnauthorized();
        $host = $this->player();
        $badAbility = $host->createToken('wrong', ['other'], now()->addDay())->plainTextToken;
        $this->postJson('/api/battles', $this->startData(), $this->headers($badAbility))->assertUnauthorized();
        $token = $this->token($host);
        $host->update(['status' => 'banned', 'banned_at' => now()]);
        $this->postJson('/api/battles', $this->startData(), $this->headers($token))->assertForbidden();
        $this->assertDatabaseCount('battles', 0);
    }

    public function test_opponent_and_other_players_cannot_mutate_host_battle(): void
    {
        $host = $this->player();
        $opponent = $this->player('battle_opponent');
        $other = $this->player('other_player');
        $id = $this->start($this->token($host), ['opponent_player_id' => $opponent->id]);
        foreach ([$opponent, $other] as $actor) {
            $token = $this->token($actor);
            $this->postJson("/api/battles/$id/hits", $this->hitData(), $this->headers($token))->assertNotFound();
            $this->postJson("/api/battles/$id/finish", ['winner' => 'opponent'], $this->headers($token))->assertNotFound();
        }
        $this->assertDatabaseCount('battle_logs', 0);
        $this->assertDatabaseHas('battles', ['id' => $id, 'status' => 'ongoing']);
    }

    public function test_start_rejects_invalid_stage_hp_identity_and_source(): void
    {
        $host = $this->player();
        $token = $this->token($host);
        foreach ([
            ['stage_code' => 'babak_99'], ['player_max_hp' => 0], ['mode' => 'bad'],
            ['opponent_player_id' => $host->id], ['opponent_player_id' => 999],
            ['source' => 'demo'], ['player_id' => 999],
        ] as $override) {
            $this->postJson('/api/battles', $this->startData($override), $this->headers($token))->assertUnprocessable();
        }
        $this->assertDatabaseCount('battles', 0);
    }

    public function test_retry_start_reuses_empty_battle_and_never_replaces_active_history(): void
    {
        $token = $this->token($this->player());
        $id = $this->start($token);
        $this->postJson('/api/v1/battles', $this->startData(), $this->headers($token))->assertOk()->assertJsonPath('data.id', $id);
        $this->postJson("/api/battles/$id/hits", $this->hitData(), $this->headers($token))->assertCreated();
        $this->postJson('/api/battles', $this->startData(), $this->headers($token))->assertStatus(409);
        $this->assertDatabaseCount('battles', 1);
        $this->assertDatabaseCount('battle_logs', 1);
    }

    public function test_invalid_hit_cannot_mutate_battle_and_gap_is_rejected(): void
    {
        $host = $this->player();
        $token = $this->token($host);
        $id = $this->start($token);
        foreach ([
            ['player_hp' => 101], ['damage' => -1], ['target_type' => 'player'],
            ['attacker_player_id' => 999], ['target_hp_after' => 0], ['card_code' => 'bad/code'],
        ] as $override) {
            $this->postJson("/api/battles/$id/hits", $this->hitData($override), $this->headers($token))->assertUnprocessable();
        }
        $this->postJson("/api/battles/$id/hits", $this->hitData(['turn_number' => 2]), $this->headers($token))->assertStatus(409);
        $this->assertDatabaseCount('battle_logs', 0);
        $this->assertDatabaseHas('battles', ['id' => $id, 'current_turn' => 0, 'player_hp' => 100]);
    }

    public function test_duplicate_hit_is_idempotent_and_conflict_cannot_change_history(): void
    {
        $token = $this->token($this->player());
        $id = $this->start($token);
        $this->postJson("/api/battles/$id/hits", $this->hitData(), $this->headers($token))->assertCreated();
        $this->postJson("/api/v1/battles/$id/hits", $this->hitData(), $this->headers($token))->assertOk();
        $this->postJson("/api/battles/$id/hits", $this->hitData(['damage' => 20]), $this->headers($token))->assertStatus(409);
        $this->assertDatabaseCount('battle_logs', 1);
        $this->assertDatabaseHas('battle_logs', ['battle_id' => $id, 'damage' => 15]);
    }

    public function test_story_round_reset_and_reported_best_of_three_result_are_accepted(): void
    {
        $token = $this->token($this->player());
        $id = $this->start($token, ['stage_code' => 'babak_4']);
        $first = $this->hitData([
            'opponent_hp' => 0, 'target_hp_after' => 0, 'damage' => 100, 'active_actor' => 'selesai',
        ]);
        $first['checkpoint_snapshot']['hp_virus'] = 0;
        $first['checkpoint_snapshot']['babak'] = 3;
        $this->postJson("/api/battles/$id/hits", $first, $this->headers($token))->assertCreated();
        $second = $this->hitData(['turn_number' => 2]);
        $second['checkpoint_snapshot']['babak'] = 3;
        $second['checkpoint_snapshot']['ronde'] = 1;
        $this->postJson("/api/battles/$id/hits", $second, $this->headers($token))
            ->assertCreated()->assertJsonPath('data.opponent_hp', 85);
        $this->postJson("/api/battles/$id/finish", ['winner' => 'player', 'player_hp' => 0, 'opponent_hp' => 100],
            $this->headers($token))->assertOk()->assertJsonPath('data.winner', 'player');
    }

    public function test_finish_is_idempotent_and_closed_battle_rejects_new_hits(): void
    {
        $token = $this->token($this->player());
        $id = $this->start($token);
        $this->postJson("/api/battles/$id/finish", ['winner' => 'unknown'], $this->headers($token))->assertUnprocessable();
        $first = $this->postJson("/api/battles/$id/finish", ['winner' => 'abandoned'], $this->headers($token))
            ->assertOk()->assertJsonPath('data.status', 'abandoned')->json('data.ended_at');
        $this->postJson("/api/v1/battles/$id/finish", ['winner' => 'abandoned'], $this->headers($token))
            ->assertOk()->assertJsonPath('data.ended_at', $first);
        $this->postJson("/api/battles/$id/finish", ['winner' => 'player'], $this->headers($token))->assertStatus(409);
        $this->postJson("/api/battles/$id/hits", $this->hitData(), $this->headers($token))->assertStatus(409);
        $this->assertDatabaseCount('battle_logs', 0);
    }

    public function test_local_demo_is_excluded_from_unity_counts_and_remote_demo_denied(): void
    {
        $token = $this->token($this->player());
        $id = $this->start($token, [], true);
        $this->assertDatabaseHas('battles', ['id' => $id, 'source' => 'demo']);
        $this->postJson("/api/battles/$id/hits", $this->hitData(), $this->headers($token))->assertCreated();
        $this->postJson("/api/battles/$id/finish", ['winner' => 'draw'], $this->headers($token))->assertOk();
        // Existing unowned seed fixtures cannot be modified via the API.
        $fixture = GameBattle::create([
            'battle_code' => (string) Str::uuid(), 'source' => 'demo', 'mode' => 'practice', 'status' => 'ongoing',
            'player_name' => 'Fixture', 'opponent_name' => 'Fixture Opponent',
            'player_hp' => 100, 'opponent_hp' => 100, 'player_max_hp' => 100, 'opponent_max_hp' => 100, 'started_at' => now(),
        ]);
        $this->postJson("/api/battles/{$fixture->id}/finish", ['winner' => 'draw'], $this->headers($token))->assertNotFound();
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1']);
        $this->postJson('/api/battles', $this->startData(), $this->headers($token, true))->assertForbidden();
        $this->assertSame(0, GameBattle::where('source', 'unity')->count());
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->actingAs(GameAdmin::create(['username' => 'battle_admin', 'password' => 'AdminPassword123!']), 'game_admin');
        $this->get(route('game.battles.index'))->assertOk()->assertViewHas('stats', fn ($stats) => $stats['total'] === 0 && $stats['demo'] === 2);
    }
    public function test_started_at_stays_unchanged_when_hit_and_finish_update_battle(): void
    {
        $start = now()->startOfSecond();
        $this->travelTo($start);
        try {
            $token = $this->token($this->player());
            $id = $this->start($token);
            $this->assertSame($start->toDateTimeString(), GameBattle::findOrFail($id)->started_at->toDateTimeString());

            $this->travelTo($start->copy()->addMinute());
            $this->postJson("/api/battles/$id/hits", $this->hitData(), $this->headers($token))->assertCreated();
            $this->assertSame($start->toDateTimeString(), GameBattle::findOrFail($id)->started_at->toDateTimeString());

            $this->travelTo($start->copy()->addMinutes(2));
            $this->postJson("/api/battles/$id/finish", ['winner' => 'abandoned'], $this->headers($token))->assertOk();
            $battle = GameBattle::findOrFail($id);
            $this->assertSame($start->toDateTimeString(), $battle->started_at->toDateTimeString());
            $this->assertSame(120, (int) $battle->started_at->diffInSeconds($battle->ended_at));

            Auth::forgetGuards();
            Auth::shouldUse('web');
            $this->actingAs(GameAdmin::create(['username' => 'duration_admin', 'password' => 'AdminPassword123!']), 'game_admin');
            $this->get(route('game.battles.show', $id))->assertOk()->assertViewHas('duration', 120);
        } finally {
            $this->travelBack();
        }
    }

    public function test_active_returns_null_and_filters_demo_by_header(): void
    {
        $token = $this->token($this->player());
        $this->getJson('/api/battles/active', $this->headers($token))->assertOk()->assertJsonPath('data', null);
        $id = $this->start($token, [], true);
        $this->getJson('/api/battles/active', $this->headers($token))->assertOk()->assertJsonPath('data', null);
        $this->getJson('/api/v1/battles/active', $this->headers($token, true))->assertOk()
            ->assertJsonPath('data.id', $id)->assertJsonPath('data.role', 'player');
    }

    public function test_host_disconnect_reconnect_is_idempotent_and_preserves_state(): void
    {
        $token = $this->token($this->player());
        $id = $this->start($token);
        $this->postJson("/api/battles/$id/hits", $this->hitData(), $this->headers($token))->assertCreated();
        $start = GameBattle::findOrFail($id)->started_at->toDateTimeString();
        $paused = $this->postJson("/api/battles/$id/disconnect", ['reason' => 'app_paused'], $this->headers($token))
            ->assertOk()->assertJsonPath('data.status', 'paused')->json('data.paused_at');
        $this->postJson("/api/v1/battles/$id/disconnect", ['reason' => 'app_paused'], $this->headers($token))
            ->assertOk()->assertJsonPath('data.paused_at', $paused);
        $this->getJson('/api/battles/active', $this->headers($token))->assertOk()->assertJsonPath('data.status', 'paused');
        $this->postJson("/api/battles/$id/hits", $this->hitData(['turn_number' => 2]), $this->headers($token))->assertStatus(409);
        $response = $this->postJson("/api/battles/$id/reconnect", [], $this->headers($token))->assertOk()
            ->assertJsonPath('data.status', 'ongoing')->assertJsonPath('data.current_turn', 1)
            ->assertJsonPath('data.opponent_hp', 85)->assertJsonPath('data.checkpoint_turn', 1);
        $this->postJson("/api/v1/battles/$id/reconnect", [], $this->headers($token))->assertOk()
            ->assertJsonPath('data.last_reconnected_at', $response->json('data.last_reconnected_at'));
        $this->assertSame($start, GameBattle::findOrFail($id)->started_at->toDateTimeString());
        $this->postJson("/api/battles/$id/hits", $this->hitData(['turn_number' => 2]), $this->headers($token))->assertCreated();
    }

    public function test_closed_battle_cannot_reconnect_or_disconnect(): void
    {
        $token = $this->token($this->player());
        $id = $this->start($token);
        $this->postJson("/api/battles/$id/disconnect", ['reason' => 'keluar_sendiri'], $this->headers($token))->assertOk();
        $this->postJson("/api/battles/$id/finish", ['winner' => 'abandoned'], $this->headers($token))->assertOk();
        $this->postJson("/api/battles/$id/reconnect", [], $this->headers($token))->assertStatus(409);
        $this->postJson("/api/battles/$id/disconnect", ['reason' => 'app_paused'], $this->headers($token))->assertStatus(409);
        $this->getJson('/api/battles/active', $this->headers($token))->assertOk()->assertJsonPath('data', null);
    }

    public function test_checkpoint_validation_and_conflicting_retry_preserve_snapshot(): void
    {
        $token = $this->token($this->player());
        $id = $this->start($token);
        $bad = $this->hitData();
        $bad['checkpoint_snapshot']['hp_virus'] = 42;
        $this->postJson("/api/battles/$id/hits", $bad, $this->headers($token))->assertUnprocessable();
        $bad = $this->hitData();
        $bad['checkpoint_snapshot']['extra'] = 'untrusted';
        $this->postJson("/api/battles/$id/hits", $bad, $this->headers($token))->assertUnprocessable();
        $bad = $this->hitData();
        unset($bad['checkpoint_snapshot']);
        $this->postJson("/api/battles/$id/hits", $bad, $this->headers($token))->assertUnprocessable();
        $this->assertDatabaseCount('battle_logs', 0);
        $good = $this->hitData();
        $this->postJson("/api/battles/$id/hits", $good, $this->headers($token))->assertCreated();
        $good['checkpoint_snapshot'] = array_reverse($good['checkpoint_snapshot'], true);
        $this->postJson("/api/battles/$id/hits", $good, $this->headers($token))->assertOk();
        $good['checkpoint_snapshot']['ronde'] = 1;
        $this->postJson("/api/battles/$id/hits", $good, $this->headers($token))->assertStatus(409);
        $this->getJson('/api/battles/active', $this->headers($token))->assertOk()
            ->assertJsonPath('data.checkpoint_turn', 1)->assertJsonPath('data.checkpoint_snapshot.ronde', 0)
            ->assertJsonPath('data.checkpoint_snapshot.hp_virus', 85);
        $this->assertDatabaseCount('battle_logs', 1);
    }

    public function test_missing_current_checkpoint_does_not_return_stale_snapshot(): void
    {
        $token = $this->token($this->player());
        $id = $this->start($token);
        $this->postJson("/api/battles/$id/hits", $this->hitData(), $this->headers($token))->assertCreated();
        $plain = $this->hitData(['turn_number' => 2]);
        unset($plain['is_checkpoint'], $plain['checkpoint_snapshot'], $plain['active_actor']);
        $this->postJson("/api/battles/$id/hits", $plain, $this->headers($token))->assertCreated();
        $this->getJson('/api/battles/active', $this->headers($token))->assertOk()
            ->assertJsonPath('data.current_turn', 2)->assertJsonPath('data.checkpoint_snapshot', null)
            ->assertJsonPath('data.checkpoint_turn', null);
    }

    public function test_guests_and_unrelated_players_cannot_use_connection_routes(): void
    {
        $host = $this->player();
        $id = $this->start($this->token($host));
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->getJson('/api/battles/active')->assertUnauthorized();
        $this->postJson("/api/battles/$id/disconnect", ['reason' => 'app_paused'])->assertUnauthorized();
        $this->postJson("/api/battles/$id/reconnect", [])->assertUnauthorized();
        $otherToken = $this->token($this->player('other_connection'));
        $this->getJson('/api/battles/active', $this->headers($otherToken))->assertOk()->assertJsonPath('data', null);
        $this->postJson("/api/battles/$id/disconnect", ['reason' => 'lawan_terputus'], $this->headers($otherToken))->assertNotFound();
        $this->postJson("/api/battles/$id/reconnect", [], $this->headers($otherToken))->assertNotFound();
    }

    public function test_opponent_report_cannot_close_change_hp_or_reconnect_host_battle(): void
    {
        $host = $this->player();
        $opponent = $this->player('connection_opponent');
        $hostToken = $this->token($host);
        $opponentToken = $this->token($opponent);
        $id = $this->start($hostToken, ['opponent_player_id' => $opponent->id]);
        $this->postJson("/api/battles/$id/hits", $this->hitData(), $this->headers($hostToken))->assertCreated();
        $this->getJson('/api/battles/active', $this->headers($opponentToken))->assertOk()
            ->assertJsonPath('data.id', $id)->assertJsonPath('data.role', 'opponent')
            ->assertJsonMissingPath('data.checkpoint_snapshot');
        $this->postJson("/api/battles/$id/reconnect", [], $this->headers($opponentToken))->assertNotFound();
        $this->postJson("/api/battles/$id/disconnect", ['reason' => 'app_paused'], $this->headers($opponentToken))->assertForbidden();
        $this->postJson("/api/battles/$id/finish", ['winner' => 'opponent'], $this->headers($opponentToken))->assertNotFound();
        $this->postJson("/api/battles/$id/disconnect", ['reason' => 'lawan_terputus'], $this->headers($opponentToken))
            ->assertOk()->assertJsonPath('data.status', 'ongoing');
        $this->postJson("/api/battles/$id/finish", ['winner' => 'player'], $this->headers($opponentToken))->assertStatus(409);
        $this->postJson("/api/battles/$id/finish", ['winner' => 'opponent', 'player_hp' => 0], $this->headers($opponentToken))->assertUnprocessable();
        $this->postJson("/api/battles/$id/finish", ['winner' => 'opponent'], $this->headers($opponentToken))->assertOk()
            ->assertJsonPath('data.opponent_reported_winner', 'opponent')->assertJsonPath('data.winner', null)
            ->assertJsonPath('data.status', 'ongoing')->assertJsonPath('data.player_hp', 100);
        $this->getJson('/api/battles/active', $this->headers($opponentToken))->assertOk()->assertJsonPath('data', null);
        $this->getJson('/api/battles/active', $this->headers($hostToken))->assertOk()->assertJsonPath('data.id', $id);
        $this->postJson("/api/battles/$id/finish", ['winner' => 'abandoned'], $this->headers($hostToken))->assertOk();
        $this->assertDatabaseHas('battles', ['id' => $id, 'winner' => 'abandoned', 'opponent_hp' => 85,
            'opponent_reported_winner' => 'opponent']);
    }

    public function test_multiple_active_matches_are_not_guessed(): void
    {
        $actor = $this->player();
        $token = $this->token($actor);
        $this->start($token);
        $other = $this->player('other_host');
        $this->start($this->token($other), ['opponent_player_id' => $actor->id]);
        $this->getJson('/api/battles/active', $this->headers($token))->assertStatus(409);
    }

}
