# Unity API Compatibility — Phase 2 (v0.11.2)

Based on Packages.zip: Assets/Scripts/MediClashApi.cs and NetworkBattleManager.cs.
This phase adds host-reported battle start, hits and finish, not game simulation.
No migration. Existing battles, cards, story progress, and auth stay intact.

## Endpoints
POST /api/battles
POST /api/battles/{id}/hits
POST /api/battles/{id}/finish
Same endpoints under /api/v1/battles; token with player ability required.
JSON data.id is an integer for Unity. Other response fields are battle state.

Only the authenticated host can mutate a battle; opponent ID may be supplied
as a reported participant, and the server resolves their username. It is not
proof of opponent consent. Damage, HP, character names, card labels and winner
are client reports, not verified game simulation. No wins/losses are granted.
Unknown card codes can be recorded as historical reports. Card edits do not
recalculate those historical values. HP may reset between rounds (babak_4).
Checkpoint fields active_actor/is_checkpoint/checkpoint_snapshot are accepted
as extra data but are NOT persisted; reconnect/resume is not implemented yet.
The optional actor/target IDs and HP-after fields are checked against the battle.
A guest opponent may omit player ID. If an opponent's ID arrives late after
the battle was created without it, the inconsistent ID is rejected.

Identical hit retries are idempotent; new hits must use the next turn number.
Conflicting retries/out-of-order turns return 409. A completed result cannot
be changed. Finished/abandoned battle cannot accept new hits. Same winner and
same supplied HP finish retry preserves ended_at. Start retry only returns an
existing empty ongoing battle when the metadata match; otherwise active battle
must be finished/abandoned first. No request id in current Unity start format,
so full start idempotency is not guaranteed. A lost hit can cause future turns
to be rejected until recovery (Unity client does not retry missed hits).
No disconnected-player finish or reconnect/active endpoints yet (Phase 3).
Host may report abandoned to close stale battle. No automatic replacement.
Current Unity queues battle IDs in a shared field and suppresses network
failures, so live end-to-end multi-battle/offline testing remains necessary.

## Local test only
Send X-MediClash-Test: 1 on start in local loopback development; the created
record has source=demo, excluded from Unity counts. Only the host can update
it and only locally. Existing demo fixtures have no owner and are untouched.
Do not send source in JSON. Do not include the test header in actual Unity.
Demo records created by API are not the seeded fixtures and are NOT removed
by mediclash:battle-demo --clear.

## Verification
Apply on website v0.11.1. No migration needed.
php artisan optimize:clear
php artisan test --filter=BattleApiCompatibilityTest
php artisan test
php artisan route:list --path=api/battles
Expected: 10 new tests; 109 overall, no failed/skipped tests.
Static patch inspection completed; PHP executable and Unity runtime not
available in the preparation environment. Real execution is required locally.

## PowerShell manual smoke test (after tests pass)
Use a local Laravel server (127.0.0.1:8000), and the SAME terminal if the
Phase 1 test credentials are still in $body. If lost, register a fresh test
account instead. Do not print tokens or passwords. Each line is one command.

$baseUrl = "http://127.0.0.1:8000/api"
$login = Invoke-RestMethod -Uri "$baseUrl/auth/login" -Method Post -ContentType "application/json" -Body $body
$headers = @{Authorization = "Bearer $($login.data.token)"; Accept = "application/json"; "X-MediClash-Test" = "1"}
$startBody = @{mode="story"; stage_code="babak_1"; opponent_name="Tamu"; player_max_hp=100; opponent_max_hp=100} | ConvertTo-Json
$battle = Invoke-RestMethod -Uri "$baseUrl/battles" -Method Post -Headers $headers -ContentType "application/json" -Body $startBody
$battle.data
$id = $battle.data.id
$hitBody = @{turn_number=1; attacker_type="player"; attacker_name="Dokter"; target_type="opponent"; target_name="Virus"; card_code="aerosol_micro_spit"; card_name="Aerosol Micro-Spit"; damage=15; player_hp=100; opponent_hp=85; attacker_hp_after=100; target_hp_after=85; active_actor="opponent"; is_checkpoint=$true; checkpoint_snapshot=@{hp_dokter=100; hp_virus=85; giliran_berikutnya="virus"; karakter_dokter="Dokter"; karakter_virus="Virus"; babak=0; ronde=0; skor_dokter=0; skor_virus=0}} | ConvertTo-Json -Depth 5
$hit = Invoke-RestMethod -Uri "$baseUrl/battles/$id/hits" -Method Post -Headers $headers -ContentType "application/json" -Body $hitBody
$hit.data
$retry = Invoke-RestMethod -Uri "$baseUrl/battles/$id/hits" -Method Post -Headers $headers -ContentType "application/json" -Body $hitBody
$retry.message
$finishBody = @{winner="abandoned"; player_hp=100; opponent_hp=85} | ConvertTo-Json
$finish = Invoke-RestMethod -Uri "$baseUrl/battles/$id/finish" -Method Post -Headers $headers -ContentType "application/json" -Body $finishBody
$finish.data

Check /website/battles and Detail for $id: Demo, Abandoned, HP 100/85,
1 turn, 1 hit, damage 15; duplicate request did not add second hit. No change
to Unity statistics. Test result is not a verified game outcome.
Invoke-RestMethod -Uri "$baseUrl/auth/logout" -Method Post -Headers $headers

Commit only phase-2 files after verification. Keep credentials, ZIP and DB
outside Git. No changes to Unity project. No migration:fresh.
