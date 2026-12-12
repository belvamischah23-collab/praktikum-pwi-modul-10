<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dateTime('banned_until')->nullable();
            $table->string('ban_reason', 500)->nullable();

            $table->index(['status', 'banned_until']);
        });
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropIndex(['status', 'banned_until']);
            $table->dropColumn(['banned_until', 'ban_reason']);
        });
    }
};
