<?php

namespace Database\Seeders;

use App\Models\GameCard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VerifiedCardCorrectionSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::connection()->getDatabaseName() === 'db_pwi9') {
            throw new \RuntimeException('The practicum database must not be modified.');
        }

        // Approved catalog values only. Unity remains responsible for gameplay.
        $cards = [
            'antiviral_dart' => [
                'name' => 'Antiviral Dart',
                'type' => 'attack',
                'damage' => 15,
                'effect_type' => 'attack_reduction',
                'effect_value' => -3,
                'effect_description' => 'Mengurangi kekuatan serangan lawan 3 poin secara permanen.',
                'description' => 'Zat antivirus menghambat perkembangbiakan virus, memberikan 15 damage, dan mengurangi kekuatan serangan lawan 3 poin secara permanen.',
            ],
            'capsid_disruption_field' => [
                'name' => 'Capsid Disruption Field',
                'type' => 'defense',
                'damage' => 0,
                'effect_type' => 'damage_reduction',
                'effect_value' => 50,
                'effect_description' => 'Mengurangi 50% damage dan menurunkan pertahanan lawan 5 poin pada ronde berikutnya.',
                'description' => 'Merusak kapsid virus, mengurangi 50% damage, dan menurunkan pertahanan lawan 5 poin pada ronde berikutnya.',
            ],
            'gut_sanitization_flush' => [
                'name' => 'Gut Sanitization Flush',
                'type' => 'defense',
                'damage' => 0,
                'effect_type' => 'damage_reduction',
                'effect_value' => 50,
                'effect_description' => 'Mengurangi 50% damage dan menghambat gerakan bakteri usus pada ronde berikutnya jika diserang bakteri tersebut.',
                'description' => 'Mengurangi 50% damage dan menghambat gerakan bakteri usus pada ronde berikutnya jika diserang bakteri tersebut.',
            ],
            'oral_rehydration_jet' => [
                'name' => 'Oral Rehydration Jet',
                'type' => 'attack',
                'damage' => 12,
                'effect_type' => 'heal',
                'effect_value' => 15,
                'effect_description' => 'Memulihkan 15 HP dan mengatasi dehidrasi.',
                'description' => 'Oralit mengganti cairan dan garam tubuh, memberikan 12 damage, memulihkan 15 HP, serta mengatasi dehidrasi.',
            ],
        ];

        DB::transaction(function () use ($cards): void {
            foreach ($cards as $code => $attributes) {
                $card = GameCard::firstOrNew(['card_code' => $code]);
                if (! $card->exists) {
                    $card->fill(['is_active' => true, 'energy_cost' => 0]);
                }
                // Preserve existing identity, activation, energy and usage limits.
                $card->fill($attributes);
                if (! $card->exists || $card->isDirty()) {
                    $card->save();
                }
            }
        });
    }
}
