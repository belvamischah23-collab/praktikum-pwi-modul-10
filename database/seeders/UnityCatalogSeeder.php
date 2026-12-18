<?php

namespace Database\Seeders;

use App\Models\GameCard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Optional import from the current Unity SampleScene. Conflicting values are left for review.
class UnityCatalogSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::connection()->getDatabaseName() === 'db_pwi9') {
            throw new \RuntimeException('The practicum database must not be modified.');
        }
        $cards = [
            ['aerosol_micro_spit', 'Aerosol Micro-Spit', 'attack', 15],
            ['antigenic_shift_drift', 'Antigenic Shift & Drift', 'attack', 20],
            ['bronchial_decontamination', 'Bronchial Decontamination', 'attack', 15],
            ['choleragen_enterotoxin', 'Choleragen Enterotoxin', 'defense', 0],
            ['curved_rod_latch', 'Curved Rod Latch', 'attack', 15],
            ['droplet_interception', 'Droplet Interception', 'attack', 25],
            ['enteric_sterilization', 'Enteric Sterilization', 'attack', 25],
            ['epidemic_mucosal_flood', 'Epidemic Mucosal Flood', 'attack', 35],
            ['epitope_recognition', 'Epitope Recognition', 'passive', 0],
            ['fluid_shock_strike', 'Fluid Shock Strike', 'attack', 25],
            ['ha_spike_strike', 'HA Spike Strike', 'attack', 15],
            ['hyperbaric_decontamination', 'Hyperbaric Decontamination', 'attack', 35],
            ['hypovolemic_shock_wave', 'Hypovolemic Shock Wave', 'attack', 35],
            ['intravenous_mega_infusion', 'Intravenous Mega-Infusion', 'attack', 35],
            ['lipid_envelope_shield', 'Lipid Envelope Shield', 'passive', 0],
            ['monoclonal_antibody_barrage', 'Monoclonal Antibody Barrage', 'attack', 35],
            ['mucosal_epithelial_adhesion', 'Mucosal Epithelial Adhesion', 'defense', 0],
            ['n95_air_lockdown', 'N95 Air Lockdown', 'defense', 0],
            ['naked_capsid_agility', 'Naked Capsid Agility', 'passive', 0],
            ['nasal_congestion_clamp', 'Nasal Congestion Clamp', 'defense', 0],
            ['nebulizer_mist_spray', 'Nebulizer Mist Spray', 'attack', 15],
            ['neuraminidase_blocker', 'Neuraminidase Blocker', 'attack', 25],
            ['osmotic_equilibrium', 'Osmotic Equilibrium', 'passive', 0],
            ['pandemic_proliferation_outbreak', 'Pandemic Proliferation Outbreak', 'attack', 35],
            ['polar_flagellar_mobility', 'Polar Flagellar Mobility', 'passive', 0],
            ['rapid_sneezing_disruption', 'Rapid Sneezing Disruption', 'attack', 25],
            ['respiratory_barrier', 'Respiratory Barrier', 'passive', 0],
            ['saline_solution_jet', 'Saline Solution Jet', 'attack', 15],
            ['sneezing_storm', 'Sneezing Storm', 'attack', 15],
            ['systemic_viremia', 'Systemic Viremia', 'attack', 25],
            ['watery_flush', 'Watery Flush', 'attack', 10],
            ['mrna_vaccine_synthesis', 'mRNA Vaccine Synthesis', 'attack', 20],
        ];
        foreach ($cards as [$code, $name, $type, $damage]) {
            GameCard::firstOrCreate(['card_code' => $code], [
                'name' => $name, 'type' => $type, 'damage' => $damage,
                'max_uses_per_battle' => $type === 'attack' ? 1 : null,
                'description' => 'Imported from Unity scene. Catalog metadata only.',
                'is_active' => true,
            ]);
        }
    }
}
