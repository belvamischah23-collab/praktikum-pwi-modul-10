<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('battle_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('battle_id')->constrained('battles')->cascadeOnDelete();
            $table->unsignedInteger('turn_number')->default(1);
            $table->unsignedInteger('sequence_number')->default(1);
            $table->string('attacker_type', 20);
            $table->foreignId('attacker_player_id')->nullable()->constrained('players')->nullOnDelete();
            $table->string('attacker_name', 100);
            $table->string('target_type', 20);
            $table->foreignId('target_player_id')->nullable()->constrained('players')->nullOnDelete();
            $table->string('target_name', 100);
            $table->string('card_code', 60);
            $table->string('card_name', 100);
            $table->integer('damage')->default(0);
            $table->string('effect_type', 50)->nullable();
            $table->integer('effect_value')->nullable();
            $table->text('effect_description')->nullable();
            $table->json('effect_payload')->nullable();
            $table->text('action_description')->nullable();
            $table->integer('attacker_hp_after')->nullable();
            $table->integer('target_hp_after')->nullable();
            $table->boolean('is_checkpoint')->default(false)->index();
            $table->json('checkpoint_snapshot')->nullable();
            $table->timestamps();

            $table->index(['battle_id', 'turn_number', 'sequence_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('battle_logs');
    }
};
