<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove unused practicum tables.
     */
    public function up(): void
    {
        // Protect the original practicum database.
        if (DB::connection()->getDatabaseName() === 'db_pwi9') {
            throw new \RuntimeException(
                'The practicum database must not be modified.'
            );
        }

        Schema::dropIfExists('products');
        Schema::dropIfExists('category_product');
        Schema::dropIfExists('contoh2s');
    }

    /**
     * Restore the original table structures.
     */
    public function down(): void
    {
        Schema::create('contoh2s', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });

        Schema::create('category_product', function (Blueprint $table) {
            $table->id('id_category');
            $table->string('category_name', 150);
            $table->text('description');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id('id_product');
            $table->string('name_product', 150);
            $table->integer('stock_product');
            $table->integer('price_product');
            $table->text('desc_product');
            $table->integer('id_category');
            $table->timestamps();
        });
    }
};