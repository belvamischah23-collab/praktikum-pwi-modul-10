<?php

namespace Database\Seeders;

use App\Models\Card;
use Illuminate\Database\Seeder;

class CardSeeder extends Seeder
{
    /**
     * Seed starter cards for the card battle game.
     */
    public function run(): void
    {
        $cards = [
            [
                'card_code' => 'card_paracetamol',
                'name' => 'Paracetamol Blast',
                'type' => 'attack',
                'damage' => 30,
                'effect_type' => 'burn',
                'effect_value' => 5,
                'effect_description' => 'Memberikan 5 damage bakar selama 2 turn',
                'max_uses_per_battle' => 3,
                'energy_cost' => 2,
                'description' => 'Serangan pereda demam berdamage tinggi.',
                'is_active' => true,
            ],
            [
                'card_code' => 'card_antibiotic',
                'name' => 'Antibiotic Strike',
                'type' => 'attack',
                'damage' => 25,
                'effect_type' => 'weaken',
                'effect_value' => 20,
                'effect_description' => 'Mengurangi attack musuh 20% selama 1 turn',
                'max_uses_per_battle' => 4,
                'energy_cost' => 1,
                'description' => 'Efektif melawan musuh tipe bakteri.',
                'is_active' => true,
            ],
            [
                'card_code' => 'card_vitaminc',
                'name' => 'Vitamin C Shield',
                'type' => 'defense',
                'damage' => 0,
                'effect_type' => 'shield',
                'effect_value' => 20,
                'effect_description' => 'Menambah 20 shield pertahanan pada player',
                'max_uses_per_battle' => 3,
                'energy_cost' => 1,
                'description' => 'Meningkatkan imunitas tubuh sementara.',
                'is_active' => true,
            ],
            [
                'card_code' => 'card_antiseptic',
                'name' => 'Antiseptic Heal',
                'type' => 'heal',
                'damage' => 0,
                'effect_type' => 'heal',
                'effect_value' => 25,
                'effect_description' => 'Memulihkan 25 HP player',
                'max_uses_per_battle' => 2,
                'energy_cost' => 2,
                'description' => 'Membersihkan luka dan memulihkan HP.',
                'is_active' => true,
            ],
        ];

        foreach ($cards as $card) {
            Card::updateOrCreate(
                ['card_code' => $card['card_code']],
                $card
            );
        }
    }
}
