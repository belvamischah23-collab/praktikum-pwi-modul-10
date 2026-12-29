<?php

namespace Tests\Feature;

use App\Models\GameAdmin;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class AdminUsabilityTest extends TestCase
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

    private function admin(): GameAdmin
    {
        return GameAdmin::create([
            'username' => 'remember_admin',
            'password' => 'TestAdminPassword123!',
        ]);
    }

    private function loginData(array $extra = []): array
    {
        return array_merge([
            'username' => 'remember_admin',
            'password' => 'TestAdminPassword123!',
        ], $extra);
    }

    private function recallerName(): string
    {
        return Auth::guard('game_admin')->getRecallerName();
    }

    private function clearSessionAndGuard(): void
    {
        $this->app['session.store']->invalidate();
        Auth::forgetGuards();
    }

    public function test_login_form_has_opt_in_remember_checkbox(): void
    {
        $this->get(route('game.admin.login'))
            ->assertOk()
            ->assertSee('Ingat saya')
            ->assertSee('name="remember" value="1"', false)
            ->assertSee('30 hari');
    }

    public function test_normal_login_does_not_create_recaller_cookie(): void
    {
        $admin = $this->admin();

        $this->post(route('game.admin.authenticate'), $this->loginData())
            ->assertRedirect(route('game.dashboard.index'))
            ->assertCookieMissing($this->recallerName());

        $this->assertAuthenticatedAs($admin, 'game_admin');
        $this->assertNull($admin->fresh()->getRawOriginal('remember_token'));
    }

    public function test_remembered_login_creates_http_only_cookie_for_thirty_days(): void
    {
        $admin = $this->admin();

        $response = $this->post(route('game.admin.authenticate'), $this->loginData(['remember' => '1']))
            ->assertRedirect(route('game.dashboard.index'));

        $this->assertAuthenticatedAs($admin, 'game_admin');
        $cookie = $response->getCookie($this->recallerName(), false);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertGreaterThanOrEqual(30 * 86400 - 60, $cookie->getExpiresTime() - time());
        $this->assertLessThanOrEqual(30 * 86400 + 60, $cookie->getExpiresTime() - time());
        $this->assertNotEmpty($admin->fresh()->getRememberToken());
        $this->assertStringNotContainsString($admin->fresh()->getRememberToken(), $cookie->getValue());
        $this->assertStringNotContainsString('TestAdminPassword123!', $cookie->getValue());
    }

    public function test_bad_password_does_not_issue_recaller_cookie(): void
    {
        $admin = $this->admin();

        $this->from(route('game.admin.login'))
            ->post(route('game.admin.authenticate'), $this->loginData([
                'password' => 'WrongPassword123!',
                'remember' => '1',
            ]))
            ->assertRedirect(route('game.admin.login'))
            ->assertSessionHasErrors('username')
            ->assertCookieMissing($this->recallerName());

        $this->assertGuest('game_admin');
        $this->assertNull($admin->fresh()->getRawOriginal('remember_token'));
    }

    public function test_malformed_remember_value_is_rejected(): void
    {
        $this->admin();

        $this->from(route('game.admin.login'))
            ->post(route('game.admin.authenticate'), $this->loginData(['remember' => ['1']]))
            ->assertRedirect(route('game.admin.login'))
            ->assertSessionHasErrors('remember')
            ->assertCookieMissing($this->recallerName());

        $this->assertGuest('game_admin');
    }

    public function test_remember_cookie_restores_admin_after_session_is_lost(): void
    {
        $admin = $this->admin();
        $name = $this->recallerName();

        $response = $this->post(route('game.admin.authenticate'), $this->loginData(['remember' => '1']))
            ->assertRedirect(route('game.dashboard.index'));
        $cookie = $response->getCookie($name, false);
        $this->assertNotNull($cookie);

        $this->clearSessionAndGuard();

        $this->withUnencryptedCookie($name, $cookie->getValue())
            ->get(route('game.dashboard.index'))
            ->assertOk();

        $this->assertAuthenticatedAs($admin, 'game_admin');
        $this->assertTrue(Auth::guard('game_admin')->viaRemember());
    }

    public function test_logout_expires_cookie_and_revokes_previous_remember_token(): void
    {
        $admin = $this->admin();
        $name = $this->recallerName();

        $login = $this->post(route('game.admin.authenticate'), $this->loginData(['remember' => '1']))
            ->assertRedirect(route('game.dashboard.index'));
        $cookie = $login->getCookie($name, false);
        $this->assertNotNull($cookie);
        $oldToken = $admin->fresh()->getRememberToken();

        $this->clearSessionAndGuard();

        $logout = $this->withUnencryptedCookie($name, $cookie->getValue())
            ->post(route('game.admin.logout'))
            ->assertRedirect(route('game.admin.login'));

        $expired = $logout->getCookie($name, false);
        $this->assertNotNull($expired);
        $this->assertTrue($expired->isCleared());
        $this->assertNotSame($oldToken, $admin->fresh()->getRememberToken());

        $this->clearSessionAndGuard();

        $this->withUnencryptedCookie($name, $cookie->getValue())
            ->get(route('game.dashboard.index'))
            ->assertRedirect(route('game.admin.login'));

        $this->assertGuest('game_admin');
    }

    public function test_guest_without_remember_cookie_is_redirected_from_remote_ip(): void
    {
        $this->admin();
        $name = $this->recallerName();

        $login = $this->post(route('game.admin.authenticate'), $this->loginData(['remember' => '1']))
            ->assertRedirect(route('game.dashboard.index'));
        $cookie = $login->getCookie($name, false);
        $this->assertNotNull($cookie);

        $this->clearSessionAndGuard();

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->get(route('game.dashboard.index'))
            ->assertRedirect(route('game.admin.login'));

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->withUnencryptedCookie($name, $cookie->getValue())
            ->get(route('game.dashboard.index'))
            ->assertOk();
    }

    public function test_shared_admin_pages_include_sidebar_controls_and_assets(): void
    {
        $this->actingAs($this->admin(), 'game_admin');

        foreach (['game.dashboard.index', 'game.players.index', 'game.activity.index'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('id="sidebar-toggle"', false)
                ->assertSee('aria-controls="admin-sidebar"', false)
                ->assertSee('aria-label="Tutup menu"', false)
                ->assertSee('class="menu-bars"', false)
                ->assertDontSee('id="sidebar-toggle-label"', false)
                ->assertSee('class="sidebar-rail"', false)
                ->assertSee('id="admin-sidebar"', false)
                ->assertSee('mediclash-sidebar.js')
                ->assertSee('mediclash-usability.css');
        }
    }
}
