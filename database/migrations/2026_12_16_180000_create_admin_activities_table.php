<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDatabaseName() === 'db_pwi9') {
            throw new \RuntimeException('The practicum database must not be modified.');
        }

        Schema::create('admin_activities', function (Blueprint $table) {
            $table->id();
            // Snapshots deliberately survive deletion of the player or administrator.
            $table->unsignedBigInteger('admin_id');
            $table->string('admin_username', 30);
            $table->unsignedBigInteger('player_id');
            $table->string('player_username', 20);
            $table->string('action', 30)->index();
            $table->text('details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activities');
    }
};
