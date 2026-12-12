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
        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->string('card_code', 60)->unique();
            $table->string('name', 100);
            $table->string('type', 30)->default('attack')->index();
            $table->integer('damage')->default(0);
            $table->string('effect_type', 50)->nullable();
            $table->integer('effect_value')->nullable();
            $table->text('effect_description')->nullable();
            $table->unsignedInteger('max_uses_per_battle')->nullable();
            $table->unsignedInteger('energy_cost')->default(1);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cards');
    }
};
