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
        if (Schema::hasTable('story_progresses')) {
            throw new RuntimeException('Tabel story_progresses sudah ada. Periksa skema.');
        }
        Schema::create('story_progresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->unique()->constrained('players')->cascadeOnDelete();
            $table->unsignedTinyInteger('current_chapter');
            $table->unsignedTinyInteger('current_stage');
            $table->string('stage_code', 50);
            $table->string('phase', 20);
            $table->string('dialog_node', 100)->nullable();
            $table->json('unlocked_stages');
            $table->json('completed_stages');
            $table->timestamp('last_saved_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $this->guardDatabase();
        Schema::dropIfExists('story_progresses');
    }

    private function guardDatabase(): void
    {
        if (DB::connection()->getDatabaseName() === 'db_pwi9') {
            throw new RuntimeException('Database praktikum tidak boleh diubah.');
        }
    }
};
