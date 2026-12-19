<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDatabaseName() === 'db_pwi9') {
            throw new RuntimeException('Database praktikum tidak boleh diubah.');
        }

        // Older MySQL/MariaDB configurations implicitly attach ON UPDATE to
        // the first TIMESTAMP column unless its default is declared explicitly.
        // SQLite and other engines do not have this implicit-update behavior.
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE battles MODIFY COLUMN started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
        }
    }

    public function down(): void
    {
        // Intentionally do not reintroduce an implicit update on historical start times.
        // No data was created, deleted or backfilled by this migration.
    }
};
