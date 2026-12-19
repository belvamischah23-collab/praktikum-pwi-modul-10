<?php

namespace Tests\Feature;

use App\Models\GameAdmin;
use App\Models\GameBattle;
use App\Models\Player;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDO;
use Tests\TestCase;

class BattleLogTest extends TestCase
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
            'session.driver' => 'array',
            'cache.default' => 'array',
            'hashing.bcrypt.rounds' => 4,
        ]);
        DB::purge('sqlite');
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        $this->app->instance('env', 'local');
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
    }

    private function admin(): void
    {
        $this->actingAs(GameAdmin::create([
            'username' => 'battle_admin', 'password' => 'AdminTestPassword123!',
        ]), 'game_admin');
    }

    private function battle(array $override = []): GameBattle
    {
        return GameBattle::create(array_replace([
            'battle_code' => (string) Str::uuid(), 'player_name' => 'Alpha_One',
            'opponent_name' => 'Beta', 'mode' => 'story', 'source' => 'unity',
            'stage_code' => 'babak_1', 'status' => 'ongoing', 'current_turn' => 1,
            'player_hp' => 100, 'player_max_hp' => 100,
            'opponent_hp' => 85, 'opponent_max_hp' => 100, 'started_at' => now(),
        ], $override));
    }

    private function hit(GameBattle $battle, int $turn): void
    {
        $battle->logs()->create([
            'turn_number' => $turn, 'attacker_type' => 'player', 'attacker_name' => $battle->player_name,
            'target_type' => 'opponent', 'target_name' => $battle->opponent_name,
            'card_code' => 'snapshot_card', 'card_name' => 'Original Card',
            'damage' => 15, 'player_hp' => 100, 'opponent_hp' => 85,
        ]);
    }

    public function test_guests_and_nonlocal_requests_cannot_access_battles(): void
    {
        $battle = $this->battle();
        $this->get(route('game.battles.index'))->assertRedirect(route('game.admin.login'));
        $this->get(route('game.battles.show', $battle))->assertRedirect(route('game.admin.login'));

        $this->admin();
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1']);
        $this->get(route('game.battles.index'))->assertNotFound();
        $this->get(route('game.battles.show', $battle))->assertNotFound();
    }

    public function test_admin_sees_empty_state_and_missing_battle_returns_404(): void
    {
        $this->admin();
        $this->get(route('game.battles.index'))->assertOk()->assertSee('Belum ada riwayat battle')
            ->assertViewHas('stats', fn ($stats) => $stats['total'] === 0);
        $this->get(route('game.battles.show', 999))->assertNotFound();
    }

    public function test_search_is_literal_and_filters_combine(): void
    {
        $this->admin();
        $this->battle(['player_name' => 'Alpha_One', 'mode' => 'pvp', 'status' => 'finished']);
        $this->battle(['player_name' => 'AlphaXOne', 'mode' => 'pvp', 'status' => 'finished']);
        $this->battle(['player_name' => 'Alpha_One', 'mode' => 'story']);
        $this->battle(['player_name' => 'Alpha_One', 'mode' => 'pvp', 'status' => 'finished', 'source' => 'demo']);

        $this->get(route('game.battles.index', ['q' => 'Alpha_One', 'mode' => 'pvp', 'status' => 'finished', 'source' => 'unity']))
            ->assertOk()->assertViewHas('battles', fn ($items) => $items->total() === 1);
        $this->get(route('game.battles.index', ['status' => ['bad'], 'mode' => 'invalid']))
            ->assertOk()->assertViewHas('battles', fn ($items) => $items->total() === 4);
    }

    public function test_pagination_preserves_filters_and_demo_is_excluded_from_stats(): void
    {
        $this->admin();
        foreach (range(1, 12) as $i) {
            $this->battle(['source' => 'demo', 'status' => 'finished']);
        }
        $this->battle(['source' => 'unity']);

        $this->get(route('game.battles.index', ['source' => 'demo']))
            ->assertOk()->assertSee('Demo')
            ->assertViewHas('battles', fn ($items) => $items->total() === 12 && $items->count() === 10 && str_contains($items->nextPageUrl(), 'source=demo'))
            ->assertViewHas('stats', fn ($stats) => $stats['total'] === 1 && $stats['finished'] === 0 && $stats['demo'] === 12);
    }

    public function test_hit_log_is_scoped_ordered_and_escapes_html(): void
    {
        $this->admin();
        $battle = $this->battle(['player_name' => '<script>unsafe</script>']);
        $other = $this->battle();
        $this->hit($battle, 2);
        $this->hit($battle, 1);
        $this->hit($other, 99);

        $this->get(route('game.battles.show', $battle))->assertOk()
            ->assertSee('Original Card')->assertDontSee('<script>unsafe</script>', false)
            ->assertViewHas('logs', fn ($logs) => $logs->pluck('turn_number')->map(fn ($turn) => (int) $turn)->all() === [1, 2]);
    }

    public function test_deleting_player_keeps_history_and_admin_cannot_delete_battle(): void
    {
        $this->admin();
        $player = Player::create(['username' => 'former_player', 'password' => 'TestPassword123!', 'status' => 'active']);
        $battle = $this->battle(['player_id' => $player->id, 'player_name' => $player->username]);
        $this->hit($battle, 1);
        $player->delete();

        $this->assertNull($battle->fresh()->player_id);
        $this->get(route('game.battles.show', $battle))->assertOk()->assertSee('former_player');
        $this->delete(route('game.battles.show', $battle))->assertStatus(405);
        $this->assertDatabaseCount('battles', 1);
        $this->assertDatabaseCount('battle_logs', 1);
    }

    public function test_demo_command_refuses_test_database(): void
    {
        $this->artisan('mediclash:battle-demo')->assertExitCode(1);
        $this->assertDatabaseCount('battles', 0);
    }

    public function test_detail_summary_uses_all_hits_even_when_filtered(): void
    {
        $this->admin();
        $battle = $this->battle();
        $other = $this->battle();
        $this->hit($battle, 1);
        $this->hit($battle, 2);
        $this->hit($other, 1);
        $battle->logs()->where('turn_number', 2)->update(['attacker_type' => 'opponent', 'damage' => 7]);

        $this->get(route('game.battles.show', [$battle, 'attacker' => 'opponent', 'card' => 'snapshot_card']))
            ->assertOk()->assertViewHas('logs', fn ($logs) => $logs->total() === 1)
            ->assertViewHas('summary', fn ($summary) => (int) $summary->get('player')->damage === 15 && (int) $summary->get('opponent')->damage === 7)
            ->assertViewHas('topCards', fn ($cards) => (int) $cards->first()->uses_count === 2);
    }

    public function test_detail_empty_and_finished_duration(): void
    {
        $this->admin();
        $start = now()->subMinutes(2);
        $battle = $this->battle(['started_at' => $start, 'ended_at' => $start->copy()->addSeconds(90), 'status' => 'finished']);
        $this->get(route('game.battles.show', $battle))->assertOk()->assertSee('1m 30s')
            ->assertSee('Belum ada kartu tercatat.')->assertViewHas('duration', 90);
    }
}
