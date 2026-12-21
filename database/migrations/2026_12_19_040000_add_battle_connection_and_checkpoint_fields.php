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
        Schema::table('battles', function (Blueprint $table) {
            $table->dateTime('paused_at')->nullable();
            $table->dateTime('last_reconnected_at')->nullable();
            $table->string('disconnect_reason', 30)->nullable();
            $table->dateTime('opponent_disconnected_at')->nullable();
            $table->string('opponent_disconnect_reason', 30)->nullable();
            $table->dateTime('opponent_reported_at')->nullable();
            $table->string('opponent_reported_winner', 20)->nullable();
        });
        Schema::table('battle_logs', function (Blueprint $table) {
            $table->string('active_actor', 20)->nullable();
            $table->json('checkpoint_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        $this->guardDatabase();
        Schema::table('battle_logs', function (Blueprint $table) {
            $table->dropColumn(['active_actor', 'checkpoint_snapshot']);
        });
        Schema::table('battles', function (Blueprint $table) {
            $table->dropColumn(['paused_at', 'last_reconnected_at', 'disconnect_reason',
                'opponent_disconnected_at', 'opponent_disconnect_reason', 'opponent_reported_at', 'opponent_reported_winner']);
        });
    }

    private function guardDatabase(): void
    {
        if (DB::connection()->getDatabaseName() === 'db_pwi9') {
            throw new RuntimeException('Database praktikum tidak boleh diubah.');
        }
    }
};
