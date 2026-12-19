# v0.11.2 — MySQL battle started_at corrective migration

Manual testing revealed the local MariaDB/MySQL DDL:
started_at timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
The automatic update overwrites the historical start time on hit/finish.
SQLite feature tests did not reproduce this engine-specific behavior.

The new migration explicitly sets DEFAULT CURRENT_TIMESTAMP and removes
ON UPDATE only from battles.started_at on MySQL/MariaDB. The existing
application always supplies started_at explicitly when creating a battle.
No tables/rows/indexes are removed, no data backfill or connection timezone
change is performed. Do not edit already-applied migration files, do not
run migrate:fresh or rollback. Down intentionally does not restore the bug.

Before migrate export important local data as a precaution, verify the
database is the intended game_backend_local, and stop if any test fails.
php artisan test --filter=BattleApiCompatibilityTest (11 expected)
php artisan test (110 expected)
php artisan migrate
php artisan migrate:status

Verify SHOW CREATE TABLE battles no longer shows ON UPDATE in started_at.
Existing corrupted historical start times are not recoverable by schema
change alone. Inspect the demo #13 created_at before considering an
explicit targeted repair. Do not bulk replace dates or guess lost dates.
Retest a new labelled demo battle: record start, hit, finish after >1 second,
then confirm stored started_at remains unchanged and duration is displayed.
This MySQL verification is required in addition to SQLite feature tests.
No PHP/MySQL runtime was available in the preparation environment.
