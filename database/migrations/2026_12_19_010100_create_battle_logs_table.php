<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->guardDatabase();
        if (Schema::hasTable('battle_logs')) {
            throw new RuntimeException('Tabel battle_logs sudah ada.');
        }

        Schema::create('battle_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('battle_id')->constrained('battles')->cascadeOnDelete();
            $table->unsignedInteger('turn_number');
            $table->string('attacker_type', 20);
            $table->string('attacker_name', 100);
            $table->string('target_type', 20);
            $table->string('target_name', 100);
            $table->string('card_code', 60);
            $table->string('card_name', 100);
            $table->unsignedSmallInteger('damage');
            $table->unsignedSmallInteger('player_hp');
            $table->unsignedSmallInteger('opponent_hp');
            $table->string('effect_type', 50)->nullable();
            $table->integer('effect_value')->nullable();
            $table->string('effect_description', 500)->nullable();
            $table->timestamps();
            $table->unique(['battle_id', 'turn_number']);
        });
    }

    public function down(): void
    {
        $this->guardDatabase();
        Schema::dropIfExists('battle_logs');
    }

    private function guardDatabase(): void
    {
        if (DB::connection()->getDatabaseName() === 'db_pwi9') {
            throw new RuntimeException('Database praktikum tidak boleh diubah.');
        }
    }
};
