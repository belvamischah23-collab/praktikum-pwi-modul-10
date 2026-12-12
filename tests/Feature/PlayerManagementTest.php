<?php

namespace Tests\Feature;

use App\Models\GameAdmin;
use App\Models\Player;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PDO;
use Tests\TestCase;

class PlayerManagementTest extends TestCase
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

        // Protect the real MySQL database.
        $this->assertSame(
            'sqlite',
            DB::connection()->getDriverName()
        );

        $this->assertSame(
            ':memory:',
            DB::connection()->getDatabaseName()
        );

        $this->artisan('migrate', [
            '--database' => 'sqlite',
            '--force' => true,
        ])->assertExitCode(0);

        // Allow local admin access during testing.
        $this->app->instance('env', 'local');

        $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
        ]);

        // Skip CSRF verification only for this test class.
        // The real website remains protected.
        $this->withoutMiddleware([
            ValidateCsrfToken::class,
            VerifyCsrfToken::class,
        ]);
    }

    private function loginAdmin(): void
    {
        $admin = GameAdmin::create([
            'username' => 'test_admin',
            'password' => 'AdminTestPassword123!',
        ]);

        $this->actingAs($admin, 'game_admin');
    }

    private function createPlayer(): Player
    {
        return Player::create([
            'username' => 'TestPlayer',
            'password' => Hash::make('PlayerTestPassword123!'),
            'status' => 'active',
        ]);
    }

    public function test_guest_cannot_create_player(): void
    {
        $this->post(route('game.players.store'), [
            'username' => 'TestPlayer',
            'password' => 'TestPassword123!',
            'password_confirmation' => 'TestPassword123!',
        ])->assertRedirect(route('game.admin.login'));

        $this->assertDatabaseCount('players', 0);
    }

    public function test_admin_can_create_player(): void
    {
        $this->loginAdmin();

        $this->post(route('game.players.store'), [
            'username' => 'TestPlayer',
            'password' => 'TestPassword123!',
            'password_confirmation' => 'TestPassword123!',
        ])->assertRedirect(route('game.players.index'));

        $player = Player::where(
            'username',
            'TestPlayer'
        )->firstOrFail();

        $this->assertTrue(
            Hash::check('TestPassword123!', $player->password)
        );

        $this->assertSame('active', $player->status);

        $this->assertArrayNotHasKey(
            'password',
            $player->toArray()
        );
    }

    public function test_duplicate_username_is_rejected(): void
    {
        $this->loginAdmin();
        $this->createPlayer();

        $this->post(route('game.players.store'), [
            'username' => 'TestPlayer',
            'password' => 'TestPassword123!',
            'password_confirmation' => 'TestPassword123!',
        ])->assertSessionHasErrors('username');

        $this->assertDatabaseCount('players', 1);
    }

    public function test_admin_can_edit_username_but_not_password(): void
    {
        $this->loginAdmin();

        $player = $this->createPlayer();

        $oldPassword = $player->password;

        $this->patch(route('game.players.update', $player), [
            'username' => 'UpdatedPlayer',
            'password' => 'UnauthorizedPassword123!',
        ])->assertRedirect(route('game.players.index'));

        $player->refresh();

        $this->assertSame(
            'UpdatedPlayer',
            $player->username
        );

        $this->assertSame(
            $oldPassword,
            $player->password
        );
    }

    public function test_temporary_ban_expires_automatically(): void
    {
        $this->loginAdmin();

        $player = $this->createPlayer();

        $this->patch(route('game.players.ban', $player), [
            'ban_type' => 'temporary',
            'duration_mode' => 'preset',
            'preset_days' => 1,
            'ban_reason' => 'Test temporary ban.',
        ])->assertRedirect(route('game.players.index'));

        $this->assertSame(
            'temporary',
            $player->fresh()->effectiveStatus()
        );

        $this->assertFalse(
            $player->fresh()->isActive()
        );

        $this->travel(2)->days();

        $this->assertTrue(
            $player->fresh()->isActive()
        );

        $this->assertSame(
            1,
            Player::query()->effectiveStatus('active')->count()
        );

        $this->travelBack();
    }

    public function test_permanent_ban_and_unban(): void
    {
        $this->loginAdmin();

        $player = $this->createPlayer();

        $this->patch(route('game.players.ban', $player), [
            'ban_type' => 'permanent',
            'ban_reason' => 'Test permanent ban.',
        ])->assertRedirect(route('game.players.index'));

        $player->refresh();

        $this->assertSame(
            'permanent',
            $player->effectiveStatus()
        );

        $this->assertNull($player->banned_until);

        $this->patch(
            route('game.players.unban', $player)
        )->assertRedirect(route('game.players.index'));

        $player->refresh();

        $this->assertTrue($player->isActive());
        $this->assertNull($player->banned_at);
        $this->assertNull($player->banned_until);
        $this->assertNull($player->ban_reason);
    }

    public function test_ban_requires_reason(): void
    {
        $this->loginAdmin();

        $player = $this->createPlayer();

        $this->patch(route('game.players.ban', $player), [
            'ban_type' => 'permanent',
            'ban_reason' => '',
        ])->assertSessionHasErrors('ban_reason');

        $this->assertTrue(
            $player->fresh()->isActive()
        );
    }

    public function test_custom_ban_duration(): void
    {
        $this->loginAdmin();

        $player = $this->createPlayer();

        $this->patch(route('game.players.ban', $player), [
            'ban_type' => 'temporary',
            'duration_mode' => 'custom',
            'custom_days' => 14,
            'ban_reason' => 'Test custom duration.',
        ])->assertRedirect(route('game.players.index'));

        $player->refresh();

        $this->assertSame(
            'temporary',
            $player->effectiveStatus()
        );

        $this->assertNotNull($player->banned_until);
    }

    public function test_ban_with_specific_datetime(): void
    {
        $this->loginAdmin();

        $player = $this->createPlayer();

        $until = now('Asia/Jakarta')
            ->addDays(2)
            ->format('Y-m-d\TH:i');

        $this->patch(route('game.players.ban', $player), [
            'ban_type' => 'temporary',
            'duration_mode' => 'datetime',
            'ends_at' => $until,
            'ban_reason' => 'Test datetime ban.',
        ])->assertRedirect(route('game.players.index'));

        $this->assertSame(
            $until,
            $player->fresh()->banned_until
                ->timezone('Asia/Jakarta')
                ->format('Y-m-d\TH:i')
        );
    }

    public function test_delete_requires_correct_confirmation(): void
    {
        $this->loginAdmin();

        $player = $this->createPlayer();

        $this->delete(route('game.players.destroy', $player), [
            'confirm_username' => 'WrongUsername',
        ])->assertSessionHasErrors('confirm_username');

        $this->assertDatabaseHas('players', [
            'id' => $player->id,
        ]);
    }

    public function test_admin_can_permanently_delete_player(): void
    {
        $this->loginAdmin();

        $player = $this->createPlayer();

        $this->delete(route('game.players.destroy', $player), [
            'confirm_username' => $player->username,
        ])->assertRedirect(route('game.players.index'));

        $this->assertDatabaseMissing('players', [
            'id' => $player->id,
        ]);
    }

    public function test_dashboard_search_and_filter(): void
    {
        $this->loginAdmin();

        $player = $this->createPlayer();

        $this->get(route('game.players.index', [
            'q' => 'TestPlayer',
            'status' => 'active',
        ]))->assertOk()
            ->assertViewHas('players', function ($players) use ($player) {
                return $players->total() === 1
                    && $players->getCollection()->contains('id', $player->id);
            });

        $this->get(route('game.players.index', [
            'q' => 'UnknownPlayer',
            'status' => 'all',
        ]))->assertOk()
            ->assertViewHas('players', function ($players) {
                return $players->total() === 0;
            });

        $this->get(route('game.players.index', [
            'q' => 'TestPlayer',
            'status' => 'permanent',
        ]))->assertOk()
            ->assertViewHas('players', function ($players) {
                return $players->total() === 0;
            });
    }
}
