<?php

namespace Tests\Feature;

use App\Models\GameCard;
use Database\Seeders\UnityCatalogSeeder;
use Database\Seeders\VerifiedCardCorrectionSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VerifiedCardCorrectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
        ]);
        DB::purge('sqlite');

        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
    }

    public function test_four_approved_cards_are_added_without_changing_original_catalog(): void
    {
        $this->seed(UnityCatalogSeeder::class);
        $original = GameCard::query()->orderBy('id')->get()->map->getAttributes()->all();
        $this->seed(VerifiedCardCorrectionSeeder::class);
        $this->seed(VerifiedCardCorrectionSeeder::class);

        $this->assertDatabaseCount('cards', 36);
        $this->assertSame($original, GameCard::query()->whereIn('id', array_column($original, 'id'))->orderBy('id')->get()->map->getAttributes()->all());

        foreach ([
            ['antiviral_dart', 'attack', 15, 'attack_reduction', -3],
            ['capsid_disruption_field', 'defense', 0, 'damage_reduction', 50],
            ['gut_sanitization_flush', 'defense', 0, 'damage_reduction', 50],
            ['oral_rehydration_jet', 'attack', 12, 'heal', 15],
        ] as [$code, $type, $damage, $effectType, $effectValue]) {
            $this->assertDatabaseHas('cards', [
                'card_code' => $code, 'type' => $type, 'damage' => $damage,
                'effect_type' => $effectType, 'effect_value' => $effectValue,
                'is_active' => true,
            ]);
        }
    }

    public function test_existing_card_is_corrected_without_changing_identity_or_admin_settings(): void
    {
        $card = GameCard::create([
            'card_code' => 'antiviral_dart', 'name' => 'Antiviral Dart',
            'type' => 'attack', 'damage' => 0, 'is_active' => false,
            'energy_cost' => 3, 'max_uses_per_battle' => 2,
        ]);

        $this->seed(VerifiedCardCorrectionSeeder::class);
        $this->seed(VerifiedCardCorrectionSeeder::class);

        $this->assertDatabaseCount('cards', 4);
        $this->assertDatabaseHas('cards', [
            'id' => $card->id, 'card_code' => 'antiviral_dart',
            'damage' => 15, 'effect_value' => -3, 'is_active' => false,
            'energy_cost' => 3, 'max_uses_per_battle' => 2,
        ]);
        $this->assertStringContainsString('permanen', $card->fresh()->effect_description);
        $this->assertStringContainsString('5 poin', GameCard::where('card_code', 'capsid_disruption_field')->firstOrFail()->effect_description);
        $this->assertStringContainsString('jika diserang', GameCard::where('card_code', 'gut_sanitization_flush')->firstOrFail()->effect_description);
        $this->assertStringContainsString('dehidrasi', GameCard::where('card_code', 'oral_rehydration_jet')->firstOrFail()->effect_description);
    }
}
