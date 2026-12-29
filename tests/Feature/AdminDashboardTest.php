<?php

namespace Tests\Feature;

use App\Models\AdminActivity;
use App\Models\GameAdmin;
use App\Models\Player;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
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
            'session.driver' => 'array',
            'cache.default' => 'array',
            'hashing.bcrypt.rounds' => 4,
        ]);

        DB::purge('sqlite');
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])
            ->assertExitCode(0);

        $this->app->instance('env', 'local');
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class]);
    }

    private function loginAdmin(): GameAdmin
    {
        $admin = GameAdmin::create([
            'username' => 'test_admin',
            'password' => 'AdminTestPassword123!',
        ]);

        $this->actingAs($admin, 'game_admin');

        return $admin;
    }

    private function player(string $username, array $attributes = []): Player
    {
        return Player::create(array_merge([
            'username' => $username,
            'password' => 'PlayerTestPassword123!',
            'status' => 'active',
        ], $attributes));
    }

    public function test_guest_cannot_access_dashboard_players_or_activity(): void
    {
        foreach (['game.dashboard.index', 'game.players.index', 'game.activity.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('game.admin.login'));
        }

        $this->assertDatabaseCount('admin_activities', 0);
    }

    public function test_admin_login_redirects_to_dashboard(): void
    {
        GameAdmin::create([
            'username' => 'test_admin',
            'password' => 'AdminTestPassword123!',
        ]);

        $this->post(route('game.admin.authenticate'), [
            'username' => 'test_admin',
            'password' => 'AdminTestPassword123!',
        ])->assertRedirect(route('game.dashboard.index'));

        $this->assertAuthenticated('game_admin');
        $this->get(route('game.admin.login'))->assertRedirect(route('game.dashboard.index'));
    }

    public function test_dashboard_counts_effective_status_and_wib_registrations(): void
    {
        $this->loginAdmin();
        $this->travelTo(CarbonImmutable::parse('2026-12-16 00:30:00', 'Asia/Jakarta'));

        $this->player('ActivePlayer');
        $this->player('ExpiredPlayer', [
            'status' => 'banned',
            'banned_until' => now()->subDay(),
        ]);
        $this->player('TempPlayer', [
            'status' => 'banned',
            'banned_until' => now()->addDay(),
        ]);
        $old = $this->player('PermanentPlayer', ['status' => 'banned']);
        $old->forceFill(['created_at' => now()->subDays(8)])->save();

        $this->get(route('game.dashboard.index'))
            ->assertOk()
            ->assertViewHas('stats', [
                'total' => 4, 'active' => 2, 'temporary' => 1, 'permanent' => 1,
            ])
            ->assertViewHas('registrations', function ($days) {
                return count($days) === 7
                    && $days[6]['label'] === '16 Dec'
                    && $days[6]['count'] === 3
                    && array_sum(array_column($days, 'count')) === 3;
            });

        $this->travelBack();
    }

    public function test_all_player_mutations_are_logged_and_history_survives_delete(): void
    {
        $admin = $this->loginAdmin();

        $this->post(route('game.players.store'), [
            'username' => 'LogPlayer',
            'password' => 'DoNotLogPassword123!',
            'password_confirmation' => 'DoNotLogPassword123!',
        ])->assertRedirect(route('game.players.index'));

        $player = Player::where('username', 'LogPlayer')->firstOrFail();
        $id = $player->id;

        $this->patch(route('game.players.update', $player), [
            'username' => 'RenamedPlayer',
        ])->assertRedirect(route('game.players.index'));

        $this->patch(route('game.players.ban', $player), [
            'ban_type' => 'temporary',
            'duration_mode' => 'preset',
            'preset_days' => 1,
            'ban_reason' => 'Test temporary ban.',
        ])->assertRedirect(route('game.players.index'));

        $this->patch(route('game.players.unban', $player))
            ->assertRedirect(route('game.players.index'));

        $this->patch(route('game.players.ban', $player), [
            'ban_type' => 'permanent',
            'ban_reason' => 'Test permanent ban.',
        ])->assertRedirect(route('game.players.index'));

        $this->delete(route('game.players.destroy', $player), [
            'confirm_username' => 'RenamedPlayer',
        ])->assertRedirect(route('game.players.index'));

        $this->assertDatabaseMissing('players', ['id' => $id]);
        $this->assertDatabaseCount('admin_activities', 6);

        $logs = AdminActivity::orderBy('id')->get();

        $this->assertSame(
            ['create', 'update', 'temporary_ban', 'unban', 'permanent_ban', 'delete'],
            $logs->pluck('action')->all()
        );
        $this->assertSame('LogPlayer', $logs[0]->player_username);
        $this->assertSame('RenamedPlayer', $logs[5]->player_username);
        $this->assertSame($admin->id, $logs[5]->admin_id);
        $this->assertSame($id, $logs[5]->player_id);
        $this->assertStringContainsString('LogPlayer', $logs[1]->details);
        $this->assertStringContainsString('Test temporary ban.', $logs[2]->details);
        $this->assertStringNotContainsString('DoNotLogPassword123!', $logs->toJson());
        $this->assertStringNotContainsString($player->password, $logs->toJson());

        $this->get(route('game.activity.index'))
            ->assertOk()
            ->assertSee('RenamedPlayer')
            ->assertSee('Delete player');
    }

    public function test_invalid_and_unchanged_updates_do_not_create_logs(): void
    {
        $this->loginAdmin();
        $player = $this->player('ExamplePlayer');

        $this->patch(route('game.players.update', $player), [
            'username' => 'ExamplePlayer',
        ])->assertRedirect(route('game.players.index'));

        $this->patch(route('game.players.ban', $player), [
            'ban_type' => 'permanent',
            'ban_reason' => '',
        ])->assertSessionHasErrors('ban_reason');

        $this->delete(route('game.players.destroy', $player), [
            'confirm_username' => 'WrongUsername',
        ])->assertSessionHasErrors('confirm_username');

        $this->assertDatabaseCount('admin_activities', 0);
        $this->assertDatabaseHas('players', ['id' => $player->id]);
    }

    public function test_activity_can_be_filtered_and_wildcards_are_literal(): void
    {
        $this->loginAdmin();
        $player = $this->player('First_Player');
        $other = $this->player('FirstXPlayer');

        $this->patch(route('game.players.ban', $player), [
            'ban_type' => 'permanent', 'ban_reason' => 'Reason one.',
        ])->assertRedirect();

        $this->patch(route('game.players.ban', $other), [
            'ban_type' => 'permanent', 'ban_reason' => 'Reason two.',
        ])->assertRedirect();

        $this->get(route('game.activity.index', [
            'q' => 'First_', 'action' => 'permanent_ban',
        ]))->assertOk()->assertViewHas('activities', function ($entries) use ($player) {
            return $entries->total() === 1 && $entries->first()->player_id === $player->id;
        });

        $this->get(route('game.activity.index', ['action' => 'delete']))
            ->assertOk()->assertViewHas('activities', fn ($entries) => $entries->total() === 0);
    }

    public function test_player_update_rolls_back_if_audit_write_fails(): void
    {
        $this->loginAdmin();
        $player = $this->player('OriginalPlayer');

        // Only the isolated SQLite database is affected.
        Schema::drop('admin_activities');

        $this->patch(route('game.players.update', $player), [
            'username' => 'ChangedPlayer',
        ])->assertStatus(500);

        $this->assertSame('OriginalPlayer', $player->fresh()->username);
    }

    public function test_new_admin_pages_require_admin_login_in_production(): void
    {
        $this->app->instance('env', 'production');

        $this->get(route('game.dashboard.index'))->assertRedirect(route('game.admin.login'));
        $this->get(route('game.activity.index'))->assertRedirect(route('game.admin.login'));

        $this->loginAdmin();
        $this->get(route('game.dashboard.index'))->assertOk();
        $this->get(route('game.activity.index'))->assertOk();
    }
}
