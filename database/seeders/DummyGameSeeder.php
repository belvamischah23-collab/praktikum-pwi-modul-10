<?php

namespace Database\Seeders;

use App\Models\Battle;
use App\Models\BattleLog;
use App\Models\Card;
use App\Models\GameAdmin;
use App\Models\Player;
use App\Models\StoryProgress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DummyGameSeeder extends Seeder
{
    /**
     * Isi data dummy lengkap untuk menguji dashboard web MediClash & API Unity.
     */
    public function run(): void
    {
        $this->call(CardSeeder::class);

        $extraCards = [
            [
                'card_code' => 'card_insulin',
                'name' => 'Insulin Surge',
                'type' => 'attack',
                'damage' => 40,
                'effect_type' => 'pierce',
                'effect_value' => 10,
                'effect_description' => 'Menembus 10 shield pertahanan lawan',
                'max_uses_per_battle' => 2,
                'energy_cost' => 3,
                'description' => 'Serangan metabolik berdaya tembus tinggi.',
                'is_active' => true,
            ],
            [
                'card_code' => 'card_vaccine',
                'name' => 'Vaccine Barrier',
                'type' => 'buff',
                'damage' => 0,
                'effect_type' => 'immunity',
                'effect_value' => 1,
                'effect_description' => 'Kebal terhadap debuff selama 1 turn',
                'max_uses_per_battle' => 1,
                'energy_cost' => 2,
                'description' => 'Memberikan perlindungan imun sementara.',
                'is_active' => true,
            ],
        ];

        foreach ($extraCards as $card) {
            Card::updateOrCreate(['card_code' => $card['card_code']], $card);
        }

        // Buat admin default jika belum ada admin sama sekali
        if (GameAdmin::count() === 0) {
            GameAdmin::create([
                'username' => 'admin',
                'password' => 'admin12345',
            ]);
        }

        $playersData = [
            [
                'username' => 'dr_arya',
                'status' => 'active',
                'wins' => 12,
                'losses' => 3,
                'last_login_at' => now()->subMinutes(15),
                'banned_at' => null,
            ],
            [
                'username' => 'nurse_sinta',
                'status' => 'active',
                'wins' => 8,
                'losses' => 4,
                'last_login_at' => now()->subMinutes(5),
                'banned_at' => null,
            ],
            [
                'username' => 'medic_bima',
                'status' => 'active',
                'wins' => 5,
                'losses' => 6,
                'last_login_at' => now()->subHours(2),
                'banned_at' => null,
            ],
            [
                'username' => 'intern_rina',
                'status' => 'active',
                'wins' => 2,
                'losses' => 5,
                'last_login_at' => now()->subDays(1),
                'banned_at' => null,
            ],
            [
                'username' => 'cheater_x',
                'status' => 'banned',
                'wins' => 0,
                'losses' => 9,
                'last_login_at' => now()->subDays(3),
                'banned_at' => now()->subDays(2),
            ],
        ];

        $players = [];
        foreach ($playersData as $row) {
            $player = Player::firstOrNew(['username' => $row['username']]);
            $player->password = 'password123';
            $player->status = $row['status'];
            $player->last_login_at = $row['last_login_at'];
            $player->banned_at = $row['banned_at'];
            $player->wins = $row['wins'];
            $player->losses = $row['losses'];
            $player->save();

            $players[$row['username']] = $player;
        }

        // Hindari duplikasi battle dummy bila seeder dijalankan ulang
        if (Battle::count() > 0) {
            return;
        }

        // 1. Battle selesai (Story Stage 2 - dr_arya menang)
        $battle1 = Battle::create([
            'battle_code' => (string) Str::uuid(),
            'mode' => 'story',
            'stage_code' => 'stage_2',
            'player_id' => $players['dr_arya']->id,
            'opponent_name' => 'Virus Boss',
            'status' => 'finished',
            'current_turn' => 3,
            'active_actor' => 'player',
            'player_hp' => 75,
            'player_max_hp' => 100,
            'opponent_hp' => 0,
            'opponent_max_hp' => 100,
            'card_usage_state' => [
                'remaining_cards' => [
                    'card_paracetamol' => 1,
                    'card_antibiotic' => 3,
                    'card_antiseptic' => 1,
                ],
                'used_cards' => [
                    'card_paracetamol' => 2,
                    'card_antibiotic' => 1,
                    'card_antiseptic' => 1,
                ],
            ],
            'checkpoint_state' => [
                'turn' => 3,
                'wave' => 1,
                'status' => 'victory',
            ],
            'winner' => 'player',
            'started_at' => now()->subHours(4),
            'ended_at' => now()->subHours(3)->subMinutes(50),
        ]);

        BattleLog::insert([
            [
                'battle_id' => $battle1->id,
                'turn_number' => 1,
                'sequence_number' => 1,
                'attacker_type' => 'player',
                'attacker_player_id' => $players['dr_arya']->id,
                'attacker_name' => 'dr_arya',
                'target_type' => 'enemy',
                'target_player_id' => null,
                'target_name' => 'Virus Boss',
                'card_code' => 'card_paracetamol',
                'card_name' => 'Paracetamol Blast',
                'damage' => 30,
                'effect_type' => 'burn',
                'effect_value' => 5,
                'effect_description' => 'Memberikan 5 damage bakar selama 2 turn',
                'effect_payload' => json_encode(['type' => 'burn', 'turns' => 2]),
                'action_description' => 'dr_arya menyerang Virus Boss menggunakan Paracetamol Blast (30 DMG) + efek burn 5',
                'attacker_hp_after' => 100,
                'target_hp_after' => 70,
                'is_checkpoint' => false,
                'checkpoint_snapshot' => null,
                'created_at' => now()->subHours(4),
                'updated_at' => now()->subHours(4),
            ],
            [
                'battle_id' => $battle1->id,
                'turn_number' => 2,
                'sequence_number' => 2,
                'attacker_type' => 'enemy',
                'attacker_player_id' => null,
                'attacker_name' => 'Virus Boss',
                'target_type' => 'player',
                'target_player_id' => $players['dr_arya']->id,
                'target_name' => 'dr_arya',
                'card_code' => 'enemy_cough_wave',
                'card_name' => 'Viral Surge',
                'damage' => 25,
                'effect_type' => null,
                'effect_value' => null,
                'effect_description' => null,
                'effect_payload' => null,
                'action_description' => 'Virus Boss menyerang dr_arya menggunakan Viral Surge (25 DMG)',
                'attacker_hp_after' => 70,
                'target_hp_after' => 75,
                'is_checkpoint' => true,
                'checkpoint_snapshot' => json_encode(['turn' => 2, 'player_hp' => 75, 'opponent_hp' => 70]),
                'created_at' => now()->subHours(3)->subMinutes(56),
                'updated_at' => now()->subHours(3)->subMinutes(56),
            ],
            [
                'battle_id' => $battle1->id,
                'turn_number' => 3,
                'sequence_number' => 3,
                'attacker_type' => 'player',
                'attacker_player_id' => $players['dr_arya']->id,
                'attacker_name' => 'dr_arya',
                'target_type' => 'enemy',
                'target_player_id' => null,
                'target_name' => 'Virus Boss',
                'card_code' => 'card_insulin',
                'card_name' => 'Insulin Surge',
                'damage' => 70,
                'effect_type' => 'pierce',
                'effect_value' => 10,
                'effect_description' => 'Serangan penutup menembus pertahanan boss',
                'effect_payload' => json_encode(['type' => 'pierce', 'critical' => true]),
                'action_description' => 'dr_arya menyerang Virus Boss menggunakan Insulin Surge (70 DMG)',
                'attacker_hp_after' => 75,
                'target_hp_after' => 0,
                'is_checkpoint' => true,
                'checkpoint_snapshot' => json_encode(['turn' => 3, 'player_hp' => 75, 'opponent_hp' => 0]),
                'created_at' => now()->subHours(3)->subMinutes(51),
                'updated_at' => now()->subHours(3)->subMinutes(51),
            ],
        ]);

        // 2. Battle PAUSED akibat disconnect (Story Stage 2 - nurse_sinta siap reconnect)
        $battle2 = Battle::create([
            'battle_code' => (string) Str::uuid(),
            'mode' => 'story',
            'stage_code' => 'stage_2',
            'player_id' => $players['nurse_sinta']->id,
            'opponent_name' => 'Bacteria Queen',
            'status' => 'paused',
            'pause_reason' => 'player_disconnected',
            'disconnected_by_player_id' => $players['nurse_sinta']->id,
            'disconnected_at' => now()->subMinutes(5),
            'current_turn' => 2,
            'active_actor' => 'player',
            'player_hp' => 65,
            'player_max_hp' => 100,
            'opponent_hp' => 45,
            'opponent_max_hp' => 110,
            'card_usage_state' => [
                'remaining_cards' => [
                    'card_paracetamol' => 2,
                    'card_antibiotic' => 3,
                    'card_vitaminc' => 2,
                ],
                'used_cards' => [
                    'card_paracetamol' => 1,
                    'card_antibiotic' => 1,
                    'card_vitaminc' => 1,
                ],
            ],
            'checkpoint_state' => [
                'turn' => 2,
                'player_shield' => 20,
                'enemy_debuffs' => [['type' => 'weaken', 'turns' => 1]],
            ],
            'started_at' => now()->subMinutes(12),
        ]);

        BattleLog::insert([
            [
                'battle_id' => $battle2->id,
                'turn_number' => 1,
                'sequence_number' => 1,
                'attacker_type' => 'player',
                'attacker_player_id' => $players['nurse_sinta']->id,
                'attacker_name' => 'nurse_sinta',
                'target_type' => 'enemy',
                'target_player_id' => null,
                'target_name' => 'Bacteria Queen',
                'card_code' => 'card_antibiotic',
                'card_name' => 'Antibiotic Strike',
                'damage' => 35,
                'effect_type' => 'weaken',
                'effect_value' => 20,
                'effect_description' => 'Mengurangi attack musuh 20% selama 1 turn',
                'effect_payload' => json_encode(['type' => 'weaken', 'percent' => 20]),
                'action_description' => 'nurse_sinta menyerang Bacteria Queen menggunakan Antibiotic Strike (35 DMG) + efek weaken 20',
                'attacker_hp_after' => 100,
                'target_hp_after' => 75,
                'is_checkpoint' => true,
                'checkpoint_snapshot' => json_encode(['turn' => 1, 'player_hp' => 100, 'opponent_hp' => 75]),
                'created_at' => now()->subMinutes(10),
                'updated_at' => now()->subMinutes(10),
            ],
            [
                'battle_id' => $battle2->id,
                'turn_number' => 2,
                'sequence_number' => 2,
                'attacker_type' => 'player',
                'attacker_player_id' => $players['nurse_sinta']->id,
                'attacker_name' => 'nurse_sinta',
                'target_type' => 'enemy',
                'target_player_id' => null,
                'target_name' => 'Bacteria Queen',
                'card_code' => 'card_paracetamol',
                'card_name' => 'Paracetamol Blast',
                'damage' => 30,
                'effect_type' => 'burn',
                'effect_value' => 5,
                'effect_description' => 'Memberikan 5 damage bakar selama 2 turn',
                'effect_payload' => json_encode(['type' => 'burn', 'turns' => 2]),
                'action_description' => 'nurse_sinta menyerang Bacteria Queen menggunakan Paracetamol Blast (30 DMG) + efek burn 5',
                'attacker_hp_after' => 65,
                'target_hp_after' => 45,
                'is_checkpoint' => true,
                'checkpoint_snapshot' => json_encode(['turn' => 2, 'player_hp' => 65, 'opponent_hp' => 45]),
                'created_at' => now()->subMinutes(7),
                'updated_at' => now()->subMinutes(7),
            ],
        ]);

        // 3. Battle PvP ongoing (medic_bima vs intern_rina)
        $battle3 = Battle::create([
            'battle_code' => (string) Str::uuid(),
            'mode' => 'pvp',
            'stage_code' => null,
            'player_id' => $players['medic_bima']->id,
            'opponent_player_id' => $players['intern_rina']->id,
            'opponent_name' => 'intern_rina',
            'status' => 'ongoing',
            'current_turn' => 2,
            'active_actor' => 'opponent',
            'player_hp' => 85,
            'player_max_hp' => 100,
            'opponent_hp' => 70,
            'opponent_max_hp' => 100,
            'card_usage_state' => [
                'remaining_cards' => ['card_paracetamol' => 2, 'card_antiseptic' => 2],
            ],
            'checkpoint_state' => ['turn' => 2, 'arena' => 'icu_ward'],
            'started_at' => now()->subMinutes(3),
        ]);

        BattleLog::create([
            'battle_id' => $battle3->id,
            'turn_number' => 1,
            'sequence_number' => 1,
            'attacker_type' => 'player',
            'attacker_player_id' => $players['medic_bima']->id,
            'attacker_name' => 'medic_bima',
            'target_type' => 'opponent',
            'target_player_id' => $players['intern_rina']->id,
            'target_name' => 'intern_rina',
            'card_code' => 'card_paracetamol',
            'card_name' => 'Paracetamol Blast',
            'damage' => 30,
            'effect_type' => 'burn',
            'effect_value' => 5,
            'effect_description' => 'Efek burn ke lawan PvP',
            'action_description' => 'medic_bima menyerang intern_rina menggunakan Paracetamol Blast (30 DMG)',
            'attacker_hp_after' => 100,
            'target_hp_after' => 70,
            'is_checkpoint' => true,
            'checkpoint_snapshot' => ['turn' => 1, 'player_hp' => 100, 'opponent_hp' => 70],
        ]);

        // 4. Story Progress autosave masing-masing player
        StoryProgress::create([
            'player_id' => $players['dr_arya']->id,
            'current_chapter' => 1,
            'current_stage' => 3,
            'stage_code' => 'stage_3',
            'phase' => 'dialog',
            'dialog_node' => 'ch1_st3_intro_02',
            'unlocked_stages' => ['stage_1', 'stage_2', 'stage_3'],
            'completed_stages' => ['stage_1', 'stage_2'],
            'active_battle_id' => null,
            'last_saved_at' => now()->subMinutes(15),
        ]);

        StoryProgress::create([
            'player_id' => $players['nurse_sinta']->id,
            'current_chapter' => 1,
            'current_stage' => 2,
            'stage_code' => 'stage_2',
            'phase' => 'battle',
            'dialog_node' => 'ch1_st2_boss_start',
            'unlocked_stages' => ['stage_1', 'stage_2'],
            'completed_stages' => ['stage_1'],
            'active_battle_id' => $battle2->id,
            'last_saved_at' => now()->subMinutes(5),
        ]);

        StoryProgress::create([
            'player_id' => $players['medic_bima']->id,
            'current_chapter' => 1,
            'current_stage' => 2,
            'stage_code' => 'stage_2',
            'phase' => 'story',
            'dialog_node' => 'ch1_st2_intro_01',
            'unlocked_stages' => ['stage_1', 'stage_2'],
            'completed_stages' => ['stage_1'],
            'active_battle_id' => null,
            'last_saved_at' => now()->subHours(2),
        ]);

        StoryProgress::create([
            'player_id' => $players['intern_rina']->id,
            'current_chapter' => 1,
            'current_stage' => 1,
            'stage_code' => 'stage_1',
            'phase' => 'story',
            'dialog_node' => 'ch1_st1_tutorial',
            'unlocked_stages' => ['stage_1'],
            'completed_stages' => [],
            'active_battle_id' => null,
            'last_saved_at' => now()->subDays(1),
        ]);
    }
}
