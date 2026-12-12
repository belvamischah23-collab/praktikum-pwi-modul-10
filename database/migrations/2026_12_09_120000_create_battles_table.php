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
        Schema::create('battles', function (Blueprint $table) {
            $table->id();
            $table->string('battle_code', 36)->unique();
            $table->string('mode', 20)->default('story')->index();
            $table->string('stage_code', 50)->nullable()->index();
            $table->foreignId('player_id')->constrained('players')->cascadeOnDelete();
            $table->foreignId('opponent_player_id')->nullable()->constrained('players')->nullOnDelete();
            $table->string('opponent_name', 100)->nullable();
            $table->string('status', 20)->default('ongoing')->index();
            $table->string('pause_reason', 50)->nullable();
            $table->foreignId('disconnected_by_player_id')->nullable()->constrained('players')->nullOnDelete();
            $table->timestamp('disconnected_at')->nullable();
            $table->timestamp('reconnected_at')->nullable();
            $table->unsignedInteger('current_turn')->default(1);
            $table->string('active_actor', 20)->default('player');
            $table->integer('player_hp')->default(100);
            $table->integer('player_max_hp')->default(100);
            $table->integer('opponent_hp')->default(100);
            $table->integer('opponent_max_hp')->default(100);
            $table->json('card_usage_state')->nullable();
            $table->json('checkpoint_state')->nullable();
            $table->string('winner', 20)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['player_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('battles');
    }
};
