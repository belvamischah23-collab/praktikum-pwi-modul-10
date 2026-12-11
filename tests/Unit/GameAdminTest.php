<?php

namespace Tests\Unit;

use App\Models\GameAdmin;
use Tests\TestCase;

class GameAdminTest extends TestCase
{
    public function test_admin_uses_separate_table(): void
    {
        $admin = new GameAdmin();

        $this->assertSame(
            'game_admins',
            $admin->getTable()
        );
    }

    public function test_admin_credentials_are_hidden(): void
    {
        $admin = new GameAdmin();

        $this->assertContains(
            'password',
            $admin->getHidden()
        );

        $this->assertContains(
            'remember_token',
            $admin->getHidden()
        );
    }
}