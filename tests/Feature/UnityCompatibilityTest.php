<?php

namespace Tests\Feature;

use App\Models\Player;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PDO;
use Tests\TestCase;

class UnityCompatibilityTest extends TestCase
{
    private const PASSWORD = 'UnityTestPassword123!';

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

    private function credentials(string $name = 'unity_test'): array
    {
        return ['username' => $name, 'password' => self::PASSWORD, 'device_name' => 'mediclash-unity'];
    }

    private function player(string $name = 'unity_test'): Player
    {
        return Player::create(['username' => $name, 'password' => Hash::make(self::PASSWORD), 'status' => 'active']);
    }

    private function headers(string $token): array
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return ['Authorization' => 'Bearer '.$token];
    }

    private function progress(): array
    {
        // Exact fields sent by MediClashApi.SimpanProgresStory after chapter 1.
        return [
            'current_chapter' => 1, 'current_stage' => 1, 'stage_code' => 'babak_1',
            'phase' => 'reward', 'unlocked_stages' => ['babak_1', 'babak_2'],
            'completed_stages' => ['babak_1'],
            'autosave_data' => ['babak_terbuka' => 2, 'tamat' => false],
        ];
    }

    public function test_unity_register_returns_session_with_expected_shape(): void
    {
        $response = $this->postJson('/api/auth/register', $this->credentials())->assertCreated()
            ->assertJsonPath('data.player.username', 'unity_test')
            ->assertJsonStructure(['data' => ['token', 'player' => ['id', 'username']]]);
        $player = Player::where('username', 'unity_test')->firstOrFail();
        $this->assertTrue(Hash::check(self::PASSWORD, $player->password));
        $this->getJson('/api/auth/me', $this->headers($response->json('data.token')))
            ->assertOk()->assertJsonPath('data.id', $player->id);
    }

    public function test_registration_preserves_validation_and_v1_confirmation(): void
    {
        $this->postJson('/api/v1/register', $this->credentials())->assertUnprocessable()
            ->assertJsonValidationErrors('password');
        $this->postJson('/api/auth/register', array_replace($this->credentials(), ['password' => 'short']))
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/auth/register', $this->credentials() + ['password_confirmation' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseCount('players', 0);
    }

    public function test_login_profile_and_logout_share_v1_token_system(): void
    {
        $player = $this->player();
        $token = $this->postJson('/api/auth/login', $this->credentials())->assertOk()
            ->assertJsonPath('data.player.id', $player->id)->json('data.token');
        $this->getJson('/api/v1/me', $this->headers($token))->assertOk()->assertJsonPath('data.id', $player->id);
        $this->postJson('/api/auth/logout', [], $this->headers($token))->assertOk();
        $this->getJson('/api/auth/me', $this->headers($token))->assertUnauthorized();
    }

    public function test_story_uses_same_saved_data_as_v1(): void
    {
        $player = $this->player();
        $token = $player->createToken('unity', ['player'], now()->addDay())->plainTextToken;
        $this->getJson('/api/story/progress', $this->headers($token))->assertOk()
            ->assertJsonPath('data.unlocked_stages', ['babak_1']);
        $this->postJson('/api/story/autosave', $this->progress(), $this->headers($token))->assertOk()
            ->assertJsonPath('data.completed_stages', ['babak_1']);
        $this->getJson('/api/v1/story/progress', $this->headers($token))->assertOk()
            ->assertJsonPath('data.unlocked_stages', ['babak_1', 'babak_2']);
        $this->assertDatabaseCount('story_progresses', 1);
        $other = $this->player('unity_other');
        $otherToken = $other->createToken('unity', ['player'], now()->addDay())->plainTextToken;
        $this->getJson('/api/story/progress', $this->headers($otherToken))->assertOk()
            ->assertJsonPath('data.completed_stages', []);
    }

    public function test_legacy_routes_reject_guests_and_blocked_players(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
        $this->getJson('/api/story/progress')->assertUnauthorized();
        $this->postJson('/api/story/autosave', $this->progress())->assertUnauthorized();
        $player = $this->player();
        $token = $player->createToken('unity', ['player'], now()->addDay())->plainTextToken;
        $player->update(['status' => 'banned', 'banned_at' => now()]);
        $this->postJson('/api/story/autosave', $this->progress(), $this->headers($token))->assertForbidden();
        $this->assertDatabaseCount('story_progresses', 0);
    }

    public function test_login_rate_limit_is_shared_between_route_versions(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $path = $i % 2 === 0 ? '/api/auth/login' : '/api/v1/login';
            $this->postJson($path, $this->credentials())->assertUnauthorized();
        }
        $this->postJson('/api/v1/login', $this->credentials())->assertTooManyRequests();
    }
}
