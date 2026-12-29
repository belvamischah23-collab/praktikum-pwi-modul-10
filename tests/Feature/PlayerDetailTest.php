<?php

namespace Tests\Feature;

use App\Models\AdminActivity;
use App\Models\GameAdmin;
use App\Models\Player;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class PlayerDetailTest extends TestCase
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
            'sanctum.expiration' => 10080,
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
            'username' => 'detail_admin',
            'password' => 'AdminTestPassword123!',
        ]);

        $this->actingAs($admin, 'game_admin');

        return $admin;
    }

    private function player(string $username = 'DetailPlayer', array $attributes = []): Player
    {
        return Player::create(array_merge([
            'username' => $username,
            'password' => 'PlayerTestPassword123!',
            'status' => 'active',
        ], $attributes));
    }

    private function activity(GameAdmin $admin, Player $player, string $details = 'Test activity'): AdminActivity
    {
        return AdminActivity::create([
            'admin_id' => $admin->id,
            'admin_username' => $admin->username,
            'player_id' => $player->id,
            'player_username' => $player->username,
            'action' => 'create',
            'details' => $details,
        ]);
    }

    public function test_guest_cannot_open_player_detail(): void
    {
        $player = $this->player();

        $this->get(route('game.players.show', $player))
            ->assertRedirect(route('game.admin.login'));
    }

    public function test_player_bearer_token_does_not_grant_admin_access(): void
    {
        $player = $this->player();
        $token = $player->createToken('GuestPhone', ['player'])->plainTextToken;

        $this->withToken($token)->get(route('game.players.show', $player))
            ->assertRedirect(route('game.admin.login'));
    }

    public function test_detail_works_for_authenticated_admin_in_production_and_remote_ip(): void
    {
        $this->loginAdmin();
        $player = $this->player();

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->get(route('game.players.show', $player))->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->app->instance('env', 'production');
        $this->get(route('game.players.show', $player))->assertOk();
    }

    public function test_missing_and_invalid_player_ids_return_404(): void
    {
        $this->loginAdmin();

        $this->get(route('game.players.show', 99999))->assertNotFound();
        $this->get('/website/players/not-an-id')->assertNotFound();
    }

    public function test_admin_can_view_account_without_password_and_with_wib_times(): void
    {
        $this->loginAdmin();
        $this->travelTo(CarbonImmutable::parse('2026-12-16 23:45:00', 'Asia/Jakarta'));

        $player = $this->player('DetailPlayer', ['last_login_at' => now()]);

        $response = $this->get(route('game.players.show', $player))
            ->assertOk()
            ->assertViewIs('game.players.show')
            ->assertViewHas('state', 'active')
            ->assertViewHas('player', function (Player $record) use ($player) {
                return $record->id === $player->id
                    && ! array_key_exists('password', $record->getAttributes());
            })
            ->assertSee('DetailPlayer')
            ->assertSee('16 Dec 2026')
            ->assertSee('23:45 WIB')
            ->assertDontSee($player->password, false)
            ->assertDontSee('PlayerTestPassword123!', false);

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->travelBack();
    }

    public function test_empty_activity_and_session_states_are_shown(): void
    {
        $this->loginAdmin();

        $this->get(route('game.players.show', $this->player()))
            ->assertOk()
            ->assertSee('Belum ada aktivitas admin')
            ->assertSee('Belum ada sesi tersimpan');
    }

    public function test_temporary_ban_expires_without_mutating_the_player(): void
    {
        $this->loginAdmin();
        $player = $this->player('TempPlayer', [
            'status' => 'banned',
            'banned_at' => now(),
            'banned_until' => now()->addDay(),
            'ban_reason' => 'Temporary restriction',
        ]);

        $this->get(route('game.players.show', $player))
            ->assertOk()->assertViewHas('state', 'temporary')
            ->assertSee('Temporary restriction');

        $this->travel(2)->days();

        $this->get(route('game.players.show', $player))
            ->assertOk()->assertViewHas('state', 'active')
            ->assertSee('Masa temporary ban telah berakhir');

        $this->assertSame('banned', $player->fresh()->status);
        $this->assertSame('Temporary restriction', $player->fresh()->ban_reason);
        $this->travelBack();
    }

    public function test_permanent_ban_and_escaped_reason_are_visible(): void
    {
        $this->loginAdmin();
        $reason = '<script>alert(123)</script>';
        $player = $this->player('BannedPlayer', [
            'status' => 'banned',
            'banned_at' => now(),
            'ban_reason' => $reason,
        ]);

        $this->get(route('game.players.show', $player))
            ->assertOk()->assertViewHas('state', 'permanent')
            ->assertSee($reason)
            ->assertDontSee($reason, false);
    }

    public function test_activity_is_scoped_by_id_and_survives_rename(): void
    {
        $admin = $this->loginAdmin();
        $player = $this->player('OldPlayer');
        $this->activity($admin, $player, 'Original account action');
        $other = $this->player('AnotherPlayer');
        $this->activity($admin, $other, 'Other account action');

        $this->patch(route('game.players.update', $player), ['username' => 'RenamedPlayer'])
            ->assertRedirect(route('game.players.index'));

        $this->get(route('game.players.show', $player))
            ->assertOk()
            ->assertViewHas('activities', function ($records) use ($player) {
                return $records->total() === 2
                    && $records->getCollection()->first()->player_username === 'RenamedPlayer'
                    && $records->getCollection()->last()->player_username === 'OldPlayer';
            })
            ->assertSee('Original account action')
            ->assertSee('RenamedPlayer')
            ->assertDontSee('Other account action', false);
    }

    public function test_sessions_show_only_own_metadata_and_never_token_secrets(): void
    {
        $this->loginAdmin();
        $player = $this->player();
        $other = $this->player('OtherPlayer');
        $device = '<script>alert(321)</script>';
        $token = $player->createToken($device, ['player'], now()->addDays(7));
        $other->createToken('OtherPhone', ['player']);
        $token->accessToken->forceFill(['last_used_at' => now()->subHour()])->save();
        $lastUsed = $token->accessToken->fresh()->last_used_at;

        $this->get(route('game.players.show', $player))
            ->assertOk()
            ->assertViewHas('sessions', function ($sessions) use ($device) {
                $row = $sessions->getCollection()->first();

                return $sessions->total() === 1
                    && $row['name'] === $device
                    && $row['state'] === 'available'
                    && $row['last_used_at'] !== null
                    && array_keys($row) === ['name', 'created_at', 'last_used_at', 'expires_at', 'state'];
            })
            ->assertSee($device)
            ->assertDontSee($device, false)
            ->assertDontSee('OtherPhone', false)
            ->assertDontSee($token->plainTextToken, false)
            ->assertDontSee($token->accessToken->token, false);

        $this->assertTrue($token->accessToken->fresh()->last_used_at->eq($lastUsed));
    }

    public function test_session_states_respect_both_expiry_limits_and_abilities(): void
    {
        $this->loginAdmin();
        $player = $this->player();

        $player->createToken('ExplicitExpired', ['player'], now()->subMinute());
        $long = $player->createToken('GlobalExpired', ['player'], now()->addDay())->accessToken;
        $long->forceFill(['created_at' => now()->subDays(8)])->save();
        $short = $player->createToken('ShortLifetime', ['player'], now()->addHour())->accessToken;
        $longer = $player->createToken('GlobalLimit', ['*'], now()->addDays(30))->accessToken;
        $player->createToken('RestrictedPhone', ['other']);

        $this->get(route('game.players.show', $player))->assertOk()
            ->assertViewHas('sessions', function ($sessions) use ($short, $longer) {
                $rows = $sessions->getCollection()->keyBy('name');

                return $rows['ExplicitExpired']['state'] === 'expired'
                    && $rows['GlobalExpired']['state'] === 'expired'
                    && $rows['ShortLifetime']['state'] === 'available'
                    && $rows['ShortLifetime']['expires_at']->eq($short->fresh()->expires_at)
                    && $rows['GlobalLimit']['state'] === 'available'
                    && $rows['GlobalLimit']['expires_at']->eq($longer->fresh()->created_at->addDays(7))
                    && $rows['RestrictedPhone']['state'] === 'restricted';
            });
    }

    public function test_blocked_account_sessions_are_not_displayed_as_available(): void
    {
        $this->loginAdmin();
        $player = $this->player('BlockedPlayer', ['status' => 'banned']);
        $player->createToken('LegacyPhone', ['player']);

        $this->get(route('game.players.show', $player))
            ->assertOk()
            ->assertViewHas('sessions', fn ($sessions) => $sessions->getCollection()->first()['state'] === 'blocked')
            ->assertSee('Account blocked');
    }

    public function test_admin_ban_revokes_tokens_and_remains_visible_in_activity(): void
    {
        $this->loginAdmin();
        $player = $this->player();
        $player->createToken('RevokedPhone', ['player']);

        $this->patch(route('game.players.ban', $player), [
            'ban_type' => 'permanent',
            'ban_reason' => 'Test permanent ban',
        ])->assertRedirect(route('game.players.index'));

        $this->assertSame(0, $player->tokens()->count());
        $this->get(route('game.players.show', $player))
            ->assertOk()->assertViewHas('state', 'permanent')
            ->assertViewHas('sessions', fn ($sessions) => $sessions->total() === 0)
            ->assertViewHas('activities', fn ($activities) => $activities->total() === 1)
            ->assertDontSee('RevokedPhone', false);
    }

    public function test_activity_and_sessions_have_independent_pagination(): void
    {
        $admin = $this->loginAdmin();
        $player = $this->player();

        for ($i = 1; $i <= 11; $i++) {
            $this->activity($admin, $player, 'Action '.$i);
            $player->createToken('Phone '.$i, ['player']);
        }

        $this->get(route('game.players.show', [
            'player' => $player,
            'activity_page' => 2,
            'session_page' => 2,
        ]))->assertOk()
            ->assertViewHas('activities', function ($records) {
                return $records->total() === 11
                    && $records->count() === 1
                    && $records->currentPage() === 2
                    && str_contains($records->url(1), 'session_page=2')
                    && str_ends_with($records->url(1), '#activity');
            })
            ->assertViewHas('sessions', function ($sessions) {
                return $sessions->total() === 11
                    && $sessions->count() === 1
                    && $sessions->currentPage() === 2
                    && str_contains($sessions->url(1), 'activity_page=2')
                    && str_ends_with($sessions->url(1), '#sessions');
            });
    }

    public function test_dashboard_and_player_directory_link_to_detail(): void
    {
        $this->loginAdmin();
        $player = $this->player();
        $url = route('game.players.show', $player);

        $this->get(route('game.players.index'))->assertOk()->assertSee($url);
        $this->get(route('game.dashboard.index'))->assertOk()->assertSee($url);
    }
}
