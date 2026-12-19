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

        if (Schema::hasTable('battles') || Schema::hasTable('battle_logs')) {
            throw new RuntimeException('Skema battle sudah ada. Periksa database sebelum melanjutkan.');
        }

        Schema::create('battles', function (Blueprint $table) {
            $table->id();
            $table->uuid('battle_code')->unique();
            $table->foreignId('player_id')->nullable()->constrained('players')->nullOnDelete();
            $table->foreignId('opponent_player_id')->nullable()->constrained('players')->nullOnDelete();
            $table->string('player_name', 100);
            $table->string('opponent_name', 100);
            $table->string('source', 20)->default('unity')->index();
            $table->string('mode', 20)->index();
            $table->string('stage_code', 50)->nullable();
            $table->string('status', 20)->index();
            $table->unsignedInteger('current_turn')->default(0);
            $table->unsignedSmallInteger('player_hp');
            $table->unsignedSmallInteger('player_max_hp');
            $table->unsignedSmallInteger('opponent_hp');
            $table->unsignedSmallInteger('opponent_max_hp');
            $table->string('winner', 20)->nullable();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'mode']);
            $table->index(['player_id', 'started_at']);
        });
    }

    public function down(): void
    {
        $this->guardDatabase();
        Schema::dropIfExists('battles');
    }

    private function guardDatabase(): void
    {
        if (DB::connection()->getDatabaseName() === 'db_pwi9') {
            throw new RuntimeException('Database praktikum tidak boleh diubah.');
        }
    }
};
