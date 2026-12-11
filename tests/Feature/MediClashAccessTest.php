<?php

namespace Tests\Feature;

use Tests\TestCase;

class MediClashAccessTest extends TestCase
{
    public function test_home_redirects_to_mediclash(): void
    {
        $this->get('/')
            ->assertRedirect('/website');
    }

    public function test_guest_must_login(): void
    {
        $this->app->instance('env', 'local');

        config([
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);

        $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
        ])->get('/website')
            ->assertRedirect('/website/login');
    }

    public function test_admin_login_page_is_available(): void
    {
        $this->app->instance('env', 'local');

        config([
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);

        $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
        ])->get('/website/login')
            ->assertOk()
            ->assertSee('MediClash');
    }

    public function test_admin_portal_is_not_public_yet(): void
    {
        $this->app->instance('env', 'production');

        $this->get('/website')
            ->assertNotFound();
    }
}
