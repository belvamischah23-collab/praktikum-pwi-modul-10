<?php

namespace App\Console\Commands;

use App\Models\GameBattle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BattleDemo extends Command
{
    protected $signature = 'mediclash:battle-demo {--clear : Remove only the demo records from this command}';

    protected $description = 'Create or clean up labelled Battle Log fixtures for local manual testing';

    public function handle(): int
    {
        if (! app()->environment('local') || DB::connection()->getDriverName() !== 'mysql'
            || DB::connection()->getDatabaseName() !== 'game_backend_local') {
            $this->error('Hanya diizinkan pada MySQL game_backend_local dengan APP_ENV=local.');

            return self::FAILURE;
        }

        $codes = array_map(
            fn (int $i) => sprintf('ded00000-0000-4000-8000-%012d', $i),
            range(1, 12)
        );

        if ($this->option('clear')) {
            $removed = DB::transaction(fn () => GameBattle::where('source', 'demo')->whereIn('battle_code', $codes)->delete());
            $this->info("Simulasi dibersihkan: {$removed} battle.");

            return self::SUCCESS;
        }

        DB::transaction(function () use ($codes) {
            foreach ($codes as $i => $code) {
                if (GameBattle::where('battle_code', $code)->exists()) {
                    continue;
                }

                $status = GameBattle::STATUSES[$i % 4];
                $finished = $status === 'finished';
                $start = now()->subHours($i + 1);
                $battle = GameBattle::create([
                    'battle_code' => $code,
                    'source' => 'demo',
                    'player_name' => 'Demo_Player_'.($i + 1),
                    'opponent_name' => 'Demo_Opponent',
                    'mode' => GameBattle::MODES[$i % 3],
                    'stage_code' => 'babak_1',
                    'status' => $status,
                    'current_turn' => 1,
                    'player_hp' => 100,
                    'player_max_hp' => 100,
                    'opponent_hp' => $finished ? 0 : 85,
                    'opponent_max_hp' => $finished ? 15 : 100,
                    'winner' => $finished ? 'player' : ($status === 'abandoned' ? 'abandoned' : null),
                    'started_at' => $start,
                    'ended_at' => in_array($status, ['finished', 'abandoned'], true) ? $start->copy()->addMinutes(2) : null,
                ]);
                $battle->logs()->create([
                    'turn_number' => 1,
                    'attacker_type' => 'player',
                    'attacker_name' => $battle->player_name,
                    'target_type' => 'opponent',
                    'target_name' => $battle->opponent_name,
                    'card_code' => 'aerosol_micro_spit',
                    'card_name' => 'Aerosol Micro-Spit',
                    'damage' => 15,
                    'player_hp' => 100,
                    'opponent_hp' => $battle->opponent_hp,
                ]);
            }
        });
        $this->info('Simulasi Battle Log tersedia. Jalankan mediclash:battle-demo --clear setelah pengujian.');

        return self::SUCCESS;
    }
}
