<?php

namespace Tests\Feature;

use App\Models\GameAdmin;
use App\Models\Player;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use PDO;
use Tests\TestCase;

class PlayerAuthApiTest extends TestCase
{
    private const PASSWORD = 'TestPlayerPassword123!';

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

        // Never run these tests against the developer's MySQL database.
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());

        $this->artisan('migrate', [
            '--database' => 'sqlite',
            '--force' => true,
        ])->assertExitCode(0);

        $this->app->instance('env', 'local');
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->withoutMiddleware([
            ValidateCsrfToken::class,
            VerifyCsrfToken::class,
        ]);
    }

    private function registrationData(array $overrides = []): array
    {
        return array_replace([
            'username' => 'TestPlayer',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'device_name' => 'test-phone',
        ], $overrides);
    }

    private function createPlayer(array $overrides = []): Player
    {
        return Player::create(array_replace([
            'username' => 'TestPlayer',
            'password' => Hash::make(self::PASSWORD),
            'status' => 'active',
        ], $overrides));
    }

    private function loginAdmin(): void
    {
        $this->resetAuth();

        $admin = GameAdmin::create([
            'username' => 'test_admin',
            'password' => Hash::make('AdminPassword123!'),
        ]);

        $this->actingAs($admin, 'game_admin');
    }

    private function resetAuth(): void
    {
        // A feature test can make multiple requests in the same PHP process.
        // Clear cached guards so a revoked token is actually checked again.
        Auth::forgetGuards();
        Auth::shouldUse('web');
    }

    private function tokenHeaders(string $token): array
    {
        $this->resetAuth();

        return ['Authorization' => 'Bearer '.$token];
    }

    public function test_registration_creates_player_and_hashed_token(): void
    {
        $response = $this->postJson('/api/v1/register', $this->registrationData())
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.player.username', 'TestPlayer')
            ->assertJsonPath('data.player.display_name', 'TestPlayer')
            ->assertJsonPath('data.player.status', 'active')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.player.password')
            ->assertJsonMissingPath('data.player.ban_reason');

        $player = Player::where('username', 'TestPlayer')->firstOrFail();
        $this->assertTrue(Hash::check(self::PASSWORD, $player->password));
        $this->assertNotNull($player->last_login_at);
        $this->assertDatabaseCount('players', 1);
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $token = $response->json('data.token');
        $stored = PersonalAccessToken::findToken($token);

        $this->assertNotNull($stored);
        $this->assertSame(hash('sha256', explode('|', $token, 2)[1]), $stored->token);
        $this->assertSame(['player'], $stored->abilities);
        $this->assertNotNull($stored->expires_at);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertDatabaseCount('admin_activities', 0);

        $this->getJson('/api/v1/me', $this->tokenHeaders($token))
            ->assertOk()
            ->assertJsonPath('data.id', $player->id)
            ->assertJsonMissingPath('data.password');
    }

    public function test_duplicate_username_is_rejected(): void
    {
        $this->createPlayer();

        $this->postJson('/api/v1/register', $this->registrationData())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('username');

        $this->assertDatabaseCount('players', 1);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_registration_validates_username_and_confirmation(): void
    {
        $this->postJson('/api/v1/register', $this->registrationData([
            'username' => 'invalid name!',
            'password_confirmation' => 'different',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['username', 'password']);

        $this->assertDatabaseCount('players', 0);
    }

    public function test_registration_rejects_short_or_oversized_passwords(): void
    {
        foreach (['short', str_repeat('é', 37), "validPassword\0suffix"] as $password) {
            $this->postJson('/api/v1/register', $this->registrationData([
                'password' => $password,
                'password_confirmation' => $password,
            ]))->assertUnprocessable()->assertJsonValidationErrors('password');
        }

        $this->assertDatabaseCount('players', 0);
    }

    public function test_login_works_for_account_created_by_admin(): void
    {
        $this->loginAdmin();

        $this->post(route('game.players.store'), $this->registrationData())
            ->assertRedirect(route('game.players.index'));

        $this->resetAuth();

        $response = $this->postJson('/api/v1/login', [
            'username' => 'TestPlayer',
            'password' => self::PASSWORD,
        ])->assertOk()->assertJsonPath('success', true);

        $player = Player::where('username', 'TestPlayer')->firstOrFail();
        $this->assertNotNull($player->last_login_at);

        $this->getJson('/api/v1/me', $this->tokenHeaders($response->json('data.token')))
            ->assertOk()
            ->assertJsonPath('data.id', $player->id);

        $this->assertDatabaseCount('admin_activities', 1);
    }

    public function test_invalid_credentials_and_unknown_username_receive_same_error(): void
    {
        $this->createPlayer();

        $incorrect = $this->postJson('/api/v1/login', [
            'username' => 'TestPlayer',
            'password' => 'WrongPassword123!',
        ])->assertUnauthorized();

        $unknown = $this->postJson('/api/v1/login', [
            'username' => 'UnknownPlayer',
            'password' => 'WrongPassword123!',
        ])->assertUnauthorized();

        $this->assertSame($incorrect->json(), $unknown->json());
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_credentials_are_not_player_credentials(): void
    {
        GameAdmin::create([
            'username' => 'test_admin',
            'password' => Hash::make('AdminPassword123!'),
        ]);

        $this->postJson('/api/v1/login', [
            'username' => 'test_admin',
            'password' => 'AdminPassword123!',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_active_temporary_ban_blocks_login(): void
    {
        $player = $this->createPlayer([
            'status' => 'banned',
            'banned_at' => now(),
            'banned_until' => now()->addDay(),
            'ban_reason' => 'Test temporary ban',
        ]);

        $this->postJson('/api/v1/login', [
            'username' => $player->username,
            'password' => self::PASSWORD,
        ])->assertForbidden()
            ->assertJsonPath('data.status', 'temporary')
            ->assertJsonMissingPath('data.ban_reason');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_permanent_ban_blocks_login(): void
    {
        $player = $this->createPlayer([
            'status' => 'banned',
            'banned_at' => now(),
            'banned_until' => null,
        ]);

        $this->postJson('/api/v1/login', [
            'username' => $player->username,
            'password' => self::PASSWORD,
        ])->assertForbidden()
            ->assertJsonPath('data.status', 'permanent');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_expired_temporary_ban_allows_login(): void
    {
        $player = $this->createPlayer([
            'status' => 'banned',
            'banned_at' => now()->subDays(2),
            'banned_until' => now()->subDay(),
        ]);

        $this->postJson('/api/v1/login', [
            'username' => $player->username,
            'password' => self::PASSWORD,
        ])->assertOk()
            ->assertJsonPath('data.player.status', 'active');

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_guests_receive_json_even_without_accept_header(): void
    {
        $this->get('/api/v1/me')->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message']);

        $this->resetAuth();

        $this->postJson('/api/v1/logout')->assertUnauthorized();

        $this->post('/api/v1/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('username');
    }

    public function test_profile_belongs_only_to_token_owner(): void
    {
        $player = $this->createPlayer();
        $other = $this->createPlayer(['username' => 'OtherPlayer']);
        $token = $player->createToken('phone', ['player'], now()->addDay())->plainTextToken;

        $this->getJson('/api/v1/me?player_id='.$other->id, $this->tokenHeaders($token))
            ->assertOk()
            ->assertJsonPath('data.id', $player->id)
            ->assertJsonMissingPath('data.password');
    }

    public function test_invalid_or_expired_token_is_rejected(): void
    {
        $player = $this->createPlayer();
        $expired = $player->createToken('phone', ['player'], now()->subMinute())->plainTextToken;

        $this->getJson('/api/v1/me', $this->tokenHeaders('invalid'))
            ->assertUnauthorized();

        $this->getJson('/api/v1/me', $this->tokenHeaders($expired))
            ->assertUnauthorized();
    }

    public function test_token_without_player_ability_is_rejected(): void
    {
        $token = $this->createPlayer()->createToken('other', ['other'])->plainTextToken;

        $this->getJson('/api/v1/me', $this->tokenHeaders($token))->assertUnauthorized();
    }

    public function test_logout_revokes_only_current_token(): void
    {
        $player = $this->createPlayer();
        $first = $player->createToken('phone1', ['player'])->plainTextToken;
        $second = $player->createToken('phone2', ['player'])->plainTextToken;

        $this->postJson('/api/v1/logout', [], $this->tokenHeaders($first))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->getJson('/api/v1/me', $this->tokenHeaders($first))->assertUnauthorized();
        $this->getJson('/api/v1/me', $this->tokenHeaders($second))->assertOk();
    }

    public function test_admin_ban_revokes_all_tokens_and_unban_requires_new_login(): void
    {
        $player = $this->createPlayer();
        $first = $player->createToken('phone1', ['player'])->plainTextToken;
        $second = $player->createToken('phone2', ['player'])->plainTextToken;

        $this->loginAdmin();

        $this->patch(route('game.players.ban', $player), [
            'ban_type' => 'permanent',
            'ban_reason' => 'Test ban',
        ])->assertRedirect(route('game.players.index'));

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->patch(route('game.players.unban', $player))
            ->assertRedirect(route('game.players.index'));

        $this->getJson('/api/v1/me', $this->tokenHeaders($first))->assertUnauthorized();
        $this->getJson('/api/v1/me', $this->tokenHeaders($second))->assertUnauthorized();

        $this->resetAuth();

        $this->postJson('/api/v1/login', [
            'username' => $player->username,
            'password' => self::PASSWORD,
        ])->assertOk();
    }

    public function test_existing_token_cannot_access_api_if_player_is_banned(): void
    {
        $player = $this->createPlayer();
        $token = $player->createToken('phone', ['player'])->plainTextToken;

        // Simulate a status change outside the normal admin controller.
        $player->update(['status' => 'banned', 'banned_at' => now()]);

        $this->getJson('/api/v1/me', $this->tokenHeaders($token))
            ->assertForbidden()
            ->assertJsonPath('data.status', 'permanent');
    }

    public function test_admin_delete_removes_tokens_and_preserves_activity_history(): void
    {
        $player = $this->createPlayer();
        $token = $player->createToken('phone', ['player'])->plainTextToken;

        $this->loginAdmin();

        $this->delete(route('game.players.destroy', $player), [
            'confirm_username' => $player->username,
        ])->assertRedirect(route('game.players.index'));

        $this->assertDatabaseMissing('players', ['id' => $player->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('admin_activities', [
            'player_id' => $player->id,
            'action' => 'delete',
        ]);

        $this->getJson('/api/v1/me', $this->tokenHeaders($token))->assertUnauthorized();
    }

    public function test_admin_session_does_not_authorize_player_api(): void
    {
        $this->loginAdmin();

        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_player_token_does_not_authorize_admin_portal(): void
    {
        $token = $this->createPlayer()->createToken('phone', ['player'])->plainTextToken;

        $this->get('/website', $this->tokenHeaders($token))
            ->assertRedirect(route('game.admin.login'));
    }

    public function test_failed_ban_audit_rolls_back_status_and_token_revocation(): void
    {
        $player = $this->createPlayer();
        $token = $player->createToken('phone', ['player'])->plainTextToken;

        $this->loginAdmin();

        // Isolated SQLite only: simulate a failed admin audit write.
        DB::statement('DROP TABLE admin_activities');

        $this->patch(route('game.players.ban', $player), [
            'ban_type' => 'permanent',
            'ban_reason' => 'Test rollback',
        ])->assertStatus(500);

        $this->assertTrue($player->fresh()->isActive());
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->getJson('/api/v1/me', $this->tokenHeaders($token))->assertOk();
    }

    public function test_issued_token_expires_after_seven_days(): void
    {
        $token = $this->postJson('/api/v1/register', $this->registrationData())
            ->assertCreated()->json('data.token');

        $this->travel(8)->days();

        $this->getJson('/api/v1/me', $this->tokenHeaders($token))->assertUnauthorized();

        $this->travelBack();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $this->createPlayer();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', [
                'username' => 'TestPlayer',
                'password' => 'WrongPassword123!',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/v1/login', [
            'username' => 'testplayer',
            'password' => 'WrongPassword123!',
        ])->assertTooManyRequests();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
