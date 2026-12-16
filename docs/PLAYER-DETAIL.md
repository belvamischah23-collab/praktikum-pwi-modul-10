# MediClash v0.8.1 — Player Management Enhancement

## Admin page

- GET `/website/players/{player}` (named route: `game.players.show`).
- Access via Detail in Players, or a recent player's username in Dashboard.
- Uses the same local-only game_admin middleware as v0.7.
- Account data and effective ban status; all displayed times are WIB.
- Player-specific admin activity, matched by stable player ID, with original usernames preserved in the activity snapshot.
- Stored authentication token metadata, not token secrets or passwords.
- Activity and token tables are independently paginated (10 per page).
- The page is read-only. Existing create, username edit, ban, unban, delete and player authentication rules are unchanged.

## Understanding sessions

The section reads the existing Sanctum personal_access_tokens table for this player.
Device names are client-provided labels. Last used represents authenticated API
request activity, not a heartbeat or live multiplayer presence. Available means
the account is effectively active and token expiry and ability checks allow it.
Expiry is the earlier of the per-token expiry and configured global lifetime
when both are present. An expired token may still be present in the database.
Revoked tokens disappear; this section is not historical login/logout logging.
Admin actions are recorded since v0.6; expired bans do not create admin actions.

## Install and verify

Apply the v0.8.1 change set on top of v0.7 (commit ee6d0e6).
No new migration, dependency, game API or Unity changes are included.
Ensure existing migrations have run and config cache is cleared.

```powershell
php artisan config:clear
php artisan route:list --path=website/players
php artisan migrate:status
php artisan test --filter=PlayerDetailTest
php artisan test
```

The new test suite uses SQLite in memory, never the MySQL database. Existing and
new tests must pass on the actual development environment before committing.

This update deliberately excludes cards, battle logging, reconnect behavior,
story saves, VPS deployment and all other Unity-dependent features.
