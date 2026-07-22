# Never Alone Agent Instructions

This repository coordinates finish-mode work for Never Alone Gaming. Future Codex agents should treat this as a production WordPress site with a LocalWP reference copy and a GitHub planning/release workflow.

## Source Map

- GitHub repo: `C:/Users/admin/Documents/GitHub-Repos/neveralone`
- Active LocalWP reference site: `C:/Users/admin/Local Sites/never-alone/app/public/`
- Core plugin reference: `wp-content/plugins/never-alone-core/`
- Main plugin class: `wp-content/plugins/never-alone-core/includes/class-vr-game-lobby-core.php`
- Active LocalWP theme: `wp-content/themes/never-alonev8/`
- Compatibility theme folder: `wp-content/themes/never-alone/`

At the time this file was created, the GitHub clone contained only lightweight docs. The LocalWP folders are the richer working reference. Before any functional work, confirm which files have been promoted into the GitHub repo and which still live only in LocalWP.

## Global Rules

- Do not edit `main` directly.
- Use focused feature branches with the `codex/` prefix unless the user gives a specific branch name.
- Do not make broad rewrites of the plugin or theme.
- Do not overwrite newer live/main changes with LocalWP files blindly.
- Do not delete or rename active theme/plugin folders unless the user explicitly asks.
- Do not touch WordPress core, uploads, cache, database files, `.env`, secrets, or LocalWP environment folders.
- Keep changes scoped to the assigned bot area.
- Preserve working login/register, app, dashboard, REST API, lobbies, friends, avatars, leaderboard, XP/points, badges, creator tools, founder tools, TradePilot, and marketing tools.
- Keep public users away from private/admin/founder screens.
- Prefer friendly in-page access messages on frontend shortcodes instead of global `wp_die()`.
- Never add global `admin_init` blockers or redirects that could lock administrators out of `/wp-admin/`.
- Preserve `activate_plugins` for Never Alone admin pages on this install unless the user directs otherwise.
- Do not introduce temporary auto-promote code, test-only buttons, diagnostics, or backdoors.

## Engineering Expectations

- Inspect before editing.
- Run `git status` and confirm the current branch before changes.
- Use the active LocalWP theme `never-alonev8` as the visual/runtime reference when requested, and keep `never-alone` compatible only when explicitly in scope.
- Use `rg` for searches.
- Use small patches, not whole-file replacement.
- Run PHP lint if PHP is available.
- Check for duplicate functions/classes, parse errors, conflict markers, raw shortcode output, and accidental debug markers.
- Report exact files changed, tests run, tests skipped, and residual risks.

## WordPress Boundaries

- Frontend shortcodes must escape output and respect capabilities.
- Admin forms must use nonces and capability checks.
- REST endpoints must not expose private data or emails.
- Service worker must not cache logged-in HTML, `/wp-admin/`, `/wp-login.php`, or `/wp-json/` responses.
- Do not cache private player, dashboard, founder, TradePilot, or Calendar Assistant pages.

## Release Discipline

- One bot, one branch, one focused concern.
- QA and Security branches merge late.
- Release Manager owns final packaging and deployment checklist.
- No push/deploy unless explicitly requested.
