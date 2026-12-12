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
        Schema::create('story_progresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->unique()->constrained('players')->cascadeOnDelete();
            $table->unsignedInteger('current_chapter')->default(1);
            $table->unsignedInteger('current_stage')->default(1);
            $table->string('stage_code', 50)->default('stage_1');
            $table->string('phase', 30)->default('story');
            $table->string('dialog_node', 100)->nullable();
            $table->json('unlocked_stages')->nullable();
            $table->json('completed_stages')->nullable();
            $table->foreignId('active_battle_id')->nullable()->constrained('battles')->nullOnDelete();
            $table->json('player_deck_state')->nullable();
            $table->json('autosave_data')->nullable();
            $table->timestamp('last_saved_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('story_progresses');
    }
};
