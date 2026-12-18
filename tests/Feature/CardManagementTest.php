<?php

namespace Tests\Feature;

use App\Models\GameAdmin;
use App\Models\GameCard;
use Database\Seeders\UnityCatalogSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class CardManagementTest extends TestCase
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
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);

        $this->app->instance('env', 'local');
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->withoutMiddleware([ValidateCsrfToken::class, VerifyCsrfToken::class]);
    }

    private function admin(): void
    {
        $this->actingAs(GameAdmin::create([
            'username' => 'card_admin',
            'password' => 'AdminTestPassword123!',
        ]), 'game_admin');
    }

    private function cardData(array $overrides = []): array
    {
        return array_replace([
            'card_code' => 'nebulizer_mist_spray',
            'name' => 'Nebulizer Mist Spray',
            'type' => 'attack',
            'damage' => 15,
            'energy_cost' => 0,
            'max_uses_per_battle' => 1,
            'is_active' => 1,
        ], $overrides);
    }

    public function test_guests_cannot_view_or_create_cards(): void
    {
        $this->get(route('game.cards.index'))->assertRedirect(route('game.admin.login'));
        $this->post(route('game.cards.store'), $this->cardData())->assertRedirect(route('game.admin.login'));
        $this->assertDatabaseCount('cards', 0);
    }

    public function test_admin_can_create_edit_deactivate_and_reactivate_card(): void
    {
        $this->admin();
        $this->get(route('game.cards.create'))->assertOk();
        $this->post(route('game.cards.store'), $this->cardData())->assertRedirect(route('game.cards.index'));
        $card = GameCard::firstOrFail();
        $this->get(route('game.cards.index'))->assertOk()->assertSee('Nebulizer Mist Spray');
        $this->get(route('game.cards.edit', $card))->assertOk();
        $this->patch(route('game.cards.update', $card), $this->cardData(['description' => 'Catalog test.']))
            ->assertRedirect(route('game.cards.index'));
        $this->assertSame('Catalog test.', $card->fresh()->description);
        $this->patch(route('game.cards.archive', $card), ['confirm_code' => $card->card_code])
            ->assertRedirect(route('game.cards.index'));
        $this->assertFalse($card->fresh()->is_active);
        $this->assertDatabaseCount('cards', 1);
        $this->patch(route('game.cards.update', $card), $this->cardData(['is_active' => 1]))
            ->assertRedirect(route('game.cards.index'));
        $this->assertTrue($card->fresh()->is_active);
    }

    public function test_invalid_values_duplicate_codes_and_wrong_confirmation_are_rejected(): void
    {
        $this->admin();
        $this->post(route('game.cards.store'), $this->cardData(['damage' => -1, 'type' => 'unknown']))
            ->assertSessionHasErrors(['damage', 'type']);
        $card = GameCard::create($this->cardData());
        $this->post(route('game.cards.store'), $this->cardData())->assertSessionHasErrors('card_code');
        $this->patch(route('game.cards.update', $card), $this->cardData(['card_code' => 'another_code']))
            ->assertSessionHasErrors('card_code');
        $this->patch(route('game.cards.archive', $card), ['confirm_code' => 'incorrect'])->assertSessionHasErrors('confirm_code');
        $this->assertTrue($card->fresh()->is_active);
        $this->assertSame('nebulizer_mist_spray', $card->fresh()->card_code);
        $this->assertDatabaseCount('cards', 1);
    }

    public function test_search_filters_and_pagination_preserve_query(): void
    {
        $this->admin();
        GameCard::create($this->cardData());
        GameCard::create($this->cardData(['card_code' => 'second_card', 'name' => 'Second Card', 'is_active' => 0]));
        $this->get(route('game.cards.index', ['q' => 'nebulizer', 'status' => 'active', 'type' => 'attack']))
            ->assertOk()->assertSee('Nebulizer Mist Spray')->assertDontSee('Second Card');
        foreach (range(1, 11) as $i) {
            GameCard::create($this->cardData(['card_code' => 'skill_'.$i, 'name' => 'Skill '.$i]));
        }
        $this->get(route('game.cards.index', ['q' => 'Skill', 'status' => 'active']))
            ->assertOk()->assertViewHas('cards', fn ($cards) => $cards->total() === 11 && $cards->hasPages());
    }

    public function test_optional_seeder_skips_conflicts_and_preserves_existing_cards(): void
    {
        $card = GameCard::create($this->cardData(['name' => 'Existing name']));
        $this->seed(UnityCatalogSeeder::class);
        $this->seed(UnityCatalogSeeder::class);
        $this->assertDatabaseCount('cards', 32);
        $this->assertSame('Existing name', $card->fresh()->name);
        $this->assertDatabaseMissing('cards', ['card_code' => 'oral_rehydration_jet']);
    }
}
