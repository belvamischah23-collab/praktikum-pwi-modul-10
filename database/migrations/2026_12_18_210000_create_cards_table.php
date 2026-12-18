<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->protectPracticumDatabase();

        if (Schema::hasTable('cards')) {
            throw new RuntimeException('Tabel cards sudah ada. Periksa skema sebelum melanjutkan.');
        }

        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->string('card_code', 60)->unique();
            $table->string('name', 100);
            $table->string('type', 30)->index();
            $table->unsignedSmallInteger('damage')->default(0);
            $table->string('effect_type', 50)->nullable();
            $table->integer('effect_value')->nullable();
            $table->string('effect_description', 500)->nullable();
            $table->unsignedSmallInteger('max_uses_per_battle')->nullable();
            $table->unsignedSmallInteger('energy_cost')->default(0);
            $table->string('description', 1000)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $this->protectPracticumDatabase();
        Schema::dropIfExists('cards');
    }

    private function protectPracticumDatabase(): void
    {
        if (DB::connection()->getDatabaseName() === 'db_pwi9') {
            throw new RuntimeException('The practicum database must not be modified.');
        }
    }
};
