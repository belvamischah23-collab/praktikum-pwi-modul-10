# MediClash v0.8.2 — Admin Usability

Base: v0.8.1 (f149152). No new packages, database migration, or changes to Unity API.

## Remember me

The admin login checkbox is optional and unchecked initially. The game_admin
session guard uses Laravel's remember token and a 30-day persistent recaller
cookie. Passwords are not saved by this feature. The existing remember_token
column and logout handler are reused. Logout expires the cookie and rotates the
remember token. The local-only middleware remains in place.

The 30 days describes the browser cookie lifetime from login, not a strict
server-side lifetime for a captured cookie or an already-active session.
Only enable the option on a private device. Clearing cookies removes the
browser's remembered login; logout is the proper way to revoke it.

## Sidebar

On desktop, the high-contrast, icon-only menu toggle remains visible in the
sticky topbar. It transitions between three bars and a close icon; its accessible
name changes with the menu state, without visible text. The sidebar and main content animate together
over 320 ms; the main content fills available space when the sidebar closes. The desktop preference is stored in browser
localStorage (no authentication data). On mobile (650px and below), the sidebar slides in as an overlay with a fading
backdrop and closes via its close button, backdrop, or Escape.
The mobile drawer starts closed each time; keyboard focus stays inside when open.
The animation honors prefers-reduced-motion. Without JavaScript, the original
visible navigation remains available.

## Verify

Run php artisan test --filter=AdminUsabilityTest and php artisan test.
The test suite uses an isolated SQLite in-memory database. No migration or
Composer/npm update is required to install the change set.

Manual browser checks:
- Sign in with the checkbox disabled and enabled. A normal session may persist
  across browser restarts due to the existing session configuration. To verify
  remember-me specifically, remove only the regular session cookie and retain the
  remember cookie, then revisit /website; logout should require login again.
- Check that the toggle displays only an icon, with no visible label. Toggle
  the sidebar, reload, and navigate among Dashboard, Players, Activity Log
  and Player Detail. Desktop state should persist.
- On a narrow viewport, open the menu and close it by button, backdrop and Escape.
  Check keyboard navigation and return focus.
