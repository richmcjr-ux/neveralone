# Never Alone Bot Prompts

Copy one prompt per Codex agent/thread. Each bot must inspect first, avoid `main`, and report before risky changes.

## QA/Broken Pages Bot

Goal: Audit every public/player/creator/founder route for 404s, raw shortcodes, broken links, placeholder content, access-state problems, and obvious layout failures.

Allowed files/folders:
- `wp-content/plugins/never-alone-core/`
- `wp-content/themes/never-alonev8/`
- `wp-content/themes/never-alone/` only for compatibility checks
- Documentation files at repo root

Forbidden areas:
- WordPress core
- uploads/cache/database files
- functional fixes unless separately approved

Branch name:
- `codex/qa-broken-pages-audit`

Exact tests:
- Visit `/`, `/dashboard/`, `/app/`, `/lobbies/`, `/create-lobby/`, `/find-players/`, `/friends/`, `/match-profile/`, `/squads/`, `/games/`, `/rewards/`, `/creator-hub/`, `/gear/`, `/support/`, `/tradepilot/`, `/calendar-assistant/`.
- Check logged-out, normal user, Founder user, Creator user, and admin states where possible.
- Check header/footer links and button targets.
- Search source for raw shortcode text and old debug markers.

Report requirements:
- Route, status, expected audience, actual result, owner file, priority.
- List critical fixes first.
- No code edits unless user approves a follow-up fix task.

## Dashboard/UI Bot

Goal: Stabilize the tabbed dashboard and mobile app layout while removing visual leftovers from the old collapsible dashboard.

Allowed files/folders:
- `wp-content/plugins/never-alone-core/includes/class-vr-game-lobby-core.php`
- `wp-content/plugins/never-alone-core/assets/lobby.css`
- `wp-content/plugins/never-alone-core/assets/dashboard-tabs.js`
- `wp-content/themes/never-alonev8/page-dashboard.php`
- `wp-content/themes/never-alonev8/style.css`
- Compatibility copies in `wp-content/themes/never-alone/` only if required

Forbidden areas:
- Auth, XP, badges, REST schema, database writes beyond normal dashboard behavior
- TradePilot live trading or broker/exchange behavior

Branch name:
- `codex/dashboard-ui-finish`

Exact tests:
- `/dashboard/` as admin, Founder, Creator, and normal user.
- `/dashboard/?na_dash_tab=special_access` as Founder/admin and normal user.
- Mobile viewport: dashboard tabs, bottom nav, cards, no overlap.
- Confirm no debug text: `render_dashboard_tabs() reached`, `Dashboard template active`, `Calling VR_Game_Lobby_Core`.

Report requirements:
- Files changed, visual fixes, access-state results, mobile results, risks.

## Lobby/Friends/Squads Bot

Goal: Finish and verify the core player loop: create/join/manage lobbies, find players, friends, squads, and match profile.

Allowed files/folders:
- `wp-content/plugins/never-alone-core/`
- `wp-content/plugins/never-alone-core/assets/lobby.css`
- Theme templates only if a page template blocks shortcode rendering

Forbidden areas:
- Founder tools, marketing tools, TradePilot, admin menu, unrelated homepage redesign

Branch name:
- `codex/lobbies-friends-squads-finish`

Exact tests:
- `/lobbies/`, `/create-lobby/`, single lobby page, cancel/reopen behavior.
- `/find-players/`, `/match-profile/`, `/friends/`, `/squads/`, `/create-squad/`, `/my-squads/`, `/squad-leaderboard/`.
- Normal user can complete match profile, find matching players, send friend request, create squad, create lobby.
- Logged-out users see friendly prompts.

Report requirements:
- Broken flow list, exact reproduction, fixed files, remaining risks.

## Creator/Gear/Founder Bot

Goal: Finish creator, gear, founder, TradePilot, Marketing, and Calendar Assistant flows without exposing private tools.

Allowed files/folders:
- `wp-content/plugins/never-alone-core/`
- `wp-content/plugins/never-alone-core/assets/lobby.css`
- `wp-content/plugins/never-alone-core/assets/marketing-command-center.js`
- `wp-content/themes/never-alonev8/`
- `wp-content/themes/never-alone/` compatibility only if needed

Forbidden areas:
- Lobby/friend/squad logic unless a shared shortcode breaks page rendering
- Live trading/broker/exchange behavior
- Admin lockout redirects

Branch name:
- `codex/creator-gear-founder-finish`

Exact tests:
- `/creator-hub/`, `/creator-dashboard/`, `/creator-application/`, `/featured-streamers/`, `/streamer-program/`, `/gear/`, `/official-gear/`, `/creator-gear/`, `/squad-gear/`.
- `/tradepilot/`, `/marketing-command-center/`, `/marketing-skill-library/`, `/marketing-calendar/`, `/marketing-brand-library/`, `/calendar-assistant/`.
- Verify Founder/admin access and normal/logged-out locked messages.
- Verify creator application submission and support links.

Report requirements:
- Public/private classification, access results, files changed, noindex/sitemap behavior, risks.

## Performance Bot

Goal: Identify and fix MVP performance blockers without changing product behavior.

Allowed files/folders:
- Theme CSS/JS/templates
- Plugin assets
- Service worker and manifest files
- Plugin performance-safe query helpers if needed

Forbidden areas:
- Functional rewrites, database schema changes, auth/access changes, feature redesigns

Branch name:
- `codex/performance-finish`

Exact tests:
- Homepage, `/app/`, `/dashboard/`, `/lobbies/`, `/games/`, `/marketing-command-center/` load time sampling.
- Inspect oversized CSS/JS/images.
- Verify service worker does not cache logged-in HTML, `/wp-admin/`, `/wp-login.php`, or `/wp-json/`.
- Confirm private pages send no-cache headers where intended.

Report requirements:
- Hotspots, before/after notes, safe optimizations, skipped risky optimizations.

## Security Bot

Goal: Harden permissions, nonces, private data boundaries, REST access, and admin safety.

Allowed files/folders:
- `wp-content/plugins/never-alone-core/`
- Theme login/register templates if directly related to auth safety
- Documentation files

Forbidden areas:
- Visual redesigns
- New features
- Any code that blocks admins from `/wp-admin/` globally

Branch name:
- `codex/security-hardening-finish`

Exact tests:
- `/wp-admin/` as admin remains accessible.
- Normal subscriber cannot access Never Alone admin pages or private founder tools.
- Frontend unauthorized users get in-page messages, not global fatal pages.
- Forms use nonces and capability checks.
- REST endpoints do not leak email/private invite/contact data.
- CPT capabilities use normal safe WordPress caps unless intentionally admin-only.

Report requirements:
- Vulnerability/risk list, capability changes, files changed, tests run, residual risks.

## Release Manager Bot

Goal: Prepare final MVP release branch/package after all fix branches are merged.

Allowed files/folders:
- Repo docs
- Packaging scripts/docs if present
- Plugin/theme files only for version/readme/deployment metadata when approved

Forbidden areas:
- Feature work
- Unreviewed fixes
- Secrets, database, uploads, cache, old zips

Branch name:
- `codex/release-mvp-package`

Exact tests:
- `git status` clean except intended release files.
- PHP lint if available.
- No conflict markers.
- No temporary debug/test strings.
- Smoke test public pages, player flows, founder tools, WP Admin, PWA app shell.
- Build deployment zip excluding `.env`, database files, cache folders, uploads, old zips, and secrets only when user requests packaging.

Report requirements:
- Final branch, commit hash if committed, files packaged, exclusions, test results, rollback instructions, no-push confirmation unless push requested.
