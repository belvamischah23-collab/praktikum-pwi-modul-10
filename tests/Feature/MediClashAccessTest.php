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

    public function test_admin_portal_requires_login_in_production(): void
    {
        $this->app->instance('env', 'production');

        config([
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);

        $this->withServerVariables([
            'REMOTE_ADDR' => '192.0.2.10',
        ])->get('/website')
            ->assertRedirect('/website/login');

        $this->withServerVariables([
            'REMOTE_ADDR' => '192.0.2.10',
        ])->get('/website/login')
            ->assertOk()
            ->assertSee('MediClash');
    }
}
