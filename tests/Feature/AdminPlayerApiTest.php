<?php

namespace Tests\Feature;

use App\Models\GameAdmin;
use App\Models\Player;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PDO;
use Tests\TestCase;

class AdminPlayerApiTest extends TestCase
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
            'services.mediclash_api.url' => null,
        ]);

        DB::purge('sqlite');
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        $this->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class]);
    }

    public function test_guests_and_player_tokens_cannot_access_admin_api(): void
    {
        $this->getJson('/api/admin/players')->assertUnauthorized();

        $player = Player::create([
            'username' => 'regular_player',
            'password' => 'SecretPass123!',
            'status' => 'active',
        ]);
        $playerToken = $player->createToken('unity-client', ['player'], now()->addDay())->plainTextToken;

        $this->withToken($playerToken)
            ->getJson('/api/admin/players')
            ->assertUnauthorized();
    }

    public function test_admin_token_can_perform_crud_via_admin_api(): void
    {
        $admin = GameAdmin::create([
            'username' => 'api_admin',
            'password' => 'AdminPass123!',
        ]);
        $adminToken = $admin->createToken('admin-cli', ['admin'], now()->addDay())->plainTextToken;

        // Create
        $create = $this->withToken($adminToken)->postJson('/api/admin/players', [
            'username' => 'api_new_player',
            'password' => 'PlayerPass123!',
            'password_confirmation' => 'PlayerPass123!',
        ])->assertCreated();

        $playerId = $create->json('data.id');

        // Read
        $this->withToken($adminToken)
            ->getJson('/api/admin/players')
            ->assertOk()
            ->assertJsonPath('data.stats.total', 1)
            ->assertJsonPath('data.players.data.0.username', 'api_new_player');

        // Update
        $this->withToken($adminToken)
            ->patchJson("/api/admin/players/{$playerId}", [
                'username' => 'api_renamed_player',
            ])
            ->assertOk()
            ->assertJsonPath('data.username', 'api_renamed_player');

        // Ban & Unban
        $this->withToken($adminToken)
            ->patchJson("/api/admin/players/{$playerId}/ban", [
                'ban_type' => 'permanent',
                'ban_reason' => 'Testing ban via API.',
            ])
            ->assertOk()
            ->assertJsonPath('data.effective_status', 'permanent');

        $this->withToken($adminToken)
            ->patchJson("/api/admin/players/{$playerId}/unban")
            ->assertOk()
            ->assertJsonPath('data.effective_status', 'active');

        // Delete
        $this->withToken($adminToken)
            ->deleteJson("/api/admin/players/{$playerId}", [
                'confirm_username' => 'api_renamed_player',
            ])
            ->assertOk();

        $this->assertDatabaseMissing('players', ['id' => $playerId]);
    }

    public function test_web_controller_uses_http_client_when_mediclash_api_url_is_set(): void
    {
        $admin = GameAdmin::create([
            'username' => 'http_admin',
            'password' => 'AdminPass123!',
        ]);
        $this->actingAs($admin, 'game_admin');

        config(['services.mediclash_api.url' => 'https://api.example.test']);

        Http::fake([
            'https://api.example.test/api/admin/players*' => Http::response([
                'success' => true,
                'message' => 'OK',
                'data' => [
                    'stats' => ['total' => 1, 'active' => 1, 'temporary' => 0, 'permanent' => 0],
                    'search' => '',
                    'filter' => 'all',
                    'at' => now()->toIso8601String(),
                    'players' => [
                        'data' => [[
                            'id' => 99,
                            'username' => 'http_fetched_player',
                            'status' => 'active',
                            'last_login_at' => null,
                            'banned_at' => null,
                            'banned_until' => null,
                            'ban_reason' => null,
                            'created_at' => now()->toIso8601String(),
                            'updated_at' => now()->toIso8601String(),
                        ]],
                        'total' => 1,
                        'per_page' => 10,
                        'current_page' => 1,
                        'last_page' => 1,
                    ],
                ],
            ], 200),
        ]);

        $this->get(route('game.players.index'))
            ->assertOk()
            ->assertSee('http_fetched_player');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/api/admin/players') && $request->hasHeader('Authorization'));
    }
}
