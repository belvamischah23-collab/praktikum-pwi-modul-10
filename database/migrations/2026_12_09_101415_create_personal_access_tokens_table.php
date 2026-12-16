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

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $this->protectPracticumDatabase();

        Schema::dropIfExists('personal_access_tokens');
    }

    private function protectPracticumDatabase(): void
    {
        if (DB::connection()->getDatabaseName() === 'db_pwi9') {
            throw new RuntimeException('The practicum database must not be modified.');
        }
    }
};
