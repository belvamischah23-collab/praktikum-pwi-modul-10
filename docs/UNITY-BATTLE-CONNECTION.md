# Unity API Compatibility — Phase 3 (v0.11.3)

Supersedes the checkpoint and disconnect limitations in UNITY-BATTLE-API.md.
Based on Packages.zip (Assets/Scripts/MediClashApi.cs and NetworkBattleManager.cs).
Backend only; no Unity changes.

## API
All routes require the player bearer token and are also available under /api/v1.
- GET /api/battles/active: returns data:null if there is no active battle;
  returns 409 if there is more than one candidate. The returned data.id is numeric.
  Host sees the checkpoint from the current turn, if present; opponent does not.
- POST /api/battles/{id}/disconnect: reason is app_paused, keluar_sendiri,
  or lawan_terputus. Host pauses; a repeat preserves the original pause time.
- POST /api/battles/{id}/reconnect: empty JSON; host resumes. Repeated reconnect
  does not reset the reconnect time. Closed matches cannot be reopened.
- POST /api/battles/{id}/hits: optional active_actor, is_checkpoint and
  checkpoint_snapshot, as sent by current Unity. Required snapshot fields
  are validated and stored with the hit; identical retries do not add rows.
  Missing current snapshot is returned as null, never an older snapshot.
- POST /api/battles/{id}/finish: host behavior is unchanged. Registered opponent
  can report a winner only after reporting a disconnect, and only matching
  their reason (keluar_sendiri -> player, lawan_terputus -> opponent).
  Opponent report is stored separately and does not change host status,
  winner, HP or ended_at. The host still needs to close the battle.

Host is player (Dokter); client is opponent (Virus). Reported opponent
identity is not proof of opponent consent. No result is independently verified.
Game damage and recovery remain the Unity client's responsibility. Current
Unity does not read a checkpoint on reconnect. No automatic restoration after
restart, missed request retry, server-side game simulation or timeout closure
is provided. If multiple active matches exist, the server does not guess.
Unity needs end-to-end testing, including abrupt disconnects and queue races.

## Migration and tests
Apply after Phase 2 and its timestamp fix. New migration adds nullable columns
to battles and battle_logs; no existing column or row is removed. Existing
logs have no checkpoint. MySQL DDL across two tables is not atomic, so back up
game_backend_local and stop if migration fails partway. Never migrate:fresh.
Run tests first; expected 19 BattleApiCompatibilityTest and 118 overall
assuming the prior 110-test baseline. Tests use SQLite in memory. PHP and
Unity runtime are unavailable in the patch preparation environment.
php artisan optimize:clear
php artisan test --filter=BattleApiCompatibilityTest
php artisan test
php artisan tinker --execute="dump(config('database.default'), \\Illuminate\\Support\\Facades\\DB::connection()->getDatabaseName());"
php artisan migrate --path=database/migrations/2026_12_19_040000_add_battle_connection_and_checkpoint_fields.php
php artisan migrate:status
php artisan route:list --path=api/battles

## Manual smoke test (local only; run each PowerShell line separately)
Use same terminal as Phase 2, with $body containing the test account credentials.
If lost, register a new test account; don't print or share tokens or passwords.
Ensure the preceding demo battle was closed.
$baseUrl = "http://127.0.0.1:8000/api"
$login = Invoke-RestMethod -Uri "$baseUrl/auth/login" -Method Post -ContentType "application/json" -Body $body
$headers = @{Authorization="Bearer $($login.data.token)"; Accept="application/json"; "X-MediClash-Test"="1"}
$startBody = @{mode="story"; stage_code="babak_1"; opponent_name="Tamu"; player_max_hp=100; opponent_max_hp=100} | ConvertTo-Json
$battle = Invoke-RestMethod -Uri "$baseUrl/battles" -Method Post -Headers $headers -ContentType "application/json" -Body $startBody
$id = $battle.data.id
$hitBody = @{turn_number=1; attacker_type="player"; attacker_name="Dokter"; target_type="opponent"; target_name="Virus"; card_code="aerosol_micro_spit"; card_name="Aerosol Micro-Spit"; damage=15; player_hp=100; opponent_hp=85; active_actor="opponent"; is_checkpoint=$true; checkpoint_snapshot=@{hp_dokter=100; hp_virus=85; giliran_berikutnya="virus"; karakter_dokter="Dokter"; karakter_virus="Virus"; babak=0; ronde=0; skor_dokter=0; skor_virus=0}} | ConvertTo-Json -Depth 5
Invoke-RestMethod -Uri "$baseUrl/battles/$id/hits" -Method Post -Headers $headers -ContentType "application/json" -Body $hitBody
$pause = Invoke-RestMethod -Uri "$baseUrl/battles/$id/disconnect" -Method Post -Headers $headers -ContentType "application/json" -Body '{"reason":"app_paused"}'
$pause.data
$active = Invoke-RestMethod -Uri "$baseUrl/battles/active" -Method Get -Headers $headers
$active.data.checkpoint_snapshot
Check website Battle Detail at /website/battles/{id}: Paused, HP 100/85, 1 hit.
$resume = Invoke-RestMethod -Uri "$baseUrl/battles/$id/reconnect" -Method Post -Headers $headers -ContentType "application/json" -Body '{}'
$resume.data
Check website: Ongoing, same HP/turn, Last Reconnect present.
$finish = Invoke-RestMethod -Uri "$baseUrl/battles/$id/finish" -Method Post -Headers $headers -ContentType "application/json" -Body '{"winner":"abandoned","player_hp":100,"opponent_hp":85}'
$finish.data
$active = Invoke-RestMethod -Uri "$baseUrl/battles/active" -Method Get -Headers $headers
$null -eq $active.data
Expected true. This demo does not enter Unity stats. Check duration on website.
Invoke-RestMethod -Uri "$baseUrl/auth/logout" -Method Post -Headers $headers

Review changes and commit only after successful tests and manual verification.
