# Never Alone Finish Plan

## 1. Master MVP Goal

Finish Never Alone Gaming as a stable public MVP and app-ready WordPress experience where players can join, create identity, find squads, create lobbies, manage friends, view rewards, and access role-based creator/founder tools without broken pages, raw shortcodes, admin lockouts, or mobile blockers.

## 2. Must-Pass User Flows

- Logged-out visitor can load the homepage, browse public content, register, log in, and understand private access prompts.
- Normal player can register, log in, land on `/app/`, complete Match Profile, edit avatar, find players, use friends, create/join lobbies, and view rewards/leaderboards.
- Founder user can access dashboard Special Access, TradePilot, Marketing Command Center, and Calendar Assistant without exposing those pages publicly.
- Creator user can reach creator hub, creator dashboard, creator application, featured streamers, gear tools, and creator-support flows.
- Admin can access WP Admin, Never Alone admin menu, Ranks & Badges, Create Missing Pages, Create Default Content, API Test, CPT add/edit screens, and site settings without plugin permission blockers.
- Mobile user can install/open the PWA, use app navigation, avoid bottom-nav overlap, and see fast friendly loading/error states.

## 3. Known Systems To Preserve

- Never Alone Core plugin: lobbies, friends, squads, matchmaking, avatars, XP, points, badges, leaderboard, REST API, recommended lobbies, player status, support, creator tools, gear, marketing tools, TradePilot access, Calendar Assistant.
- Active theme: `never-alonev8`.
- Compatibility theme: `never-alone`.
- Admin access uses `activate_plugins` for Never Alone admin tools on this install.
- Founder access relies on Founder badge plus admin/super admin capabilities.

## 4. Known Broken Or Unfinished Areas To Audit First

- GitHub repo may not yet contain the full LocalWP plugin/theme source.
- Some pages may exist only through Create Missing Pages and may need content verification.
- Dashboard tabs recently replaced collapsible sections and need regression testing.
- Old dashboard/collapsible CSS may still interfere with tabbed dashboard panels.
- Header/footer links may point to old slugs such as `/invite-friends/` versus `/invite/`.
- Some public sections may show empty states if default content was not created.
- Founder-only pages must be noindex and hidden from public nav/sitemaps.
- TradePilot, Marketing, and Calendar Assistant access must not block `/wp-admin/` globally.
- LocalWP route tests may fail if the site service is stopped; confirm service health before reporting page failures.

## 5. Bot Roles

- QA/Broken Pages Bot: route inventory, raw shortcodes, 404s, access-state verification, link crawl, broken menu/footer report.
- Dashboard/UI Bot: tabbed dashboard, mobile layout, old collapsible leftovers, app shell, bottom navigation, dashboard cards.
- Lobby/Friends/Squads Bot: lobbies, create/edit/cancel/reopen/join flows, friends, invites, squads, matchmaking, player status.
- Creator/Gear/Founder Bot: creator hub, creator applications, gear pages, founder tools, TradePilot, Marketing Command Center, Calendar Assistant.
- Performance Bot: slow pages, oversized assets, REST response time, service worker behavior, cache safety.
- Security Bot: capabilities, nonces, private data exposure, frontend permission gates, REST authorization, admin lockout risks.
- Release Manager Bot: branch order, final smoke tests, packaging, deployment notes, rollback plan.

## 6. Branch Strategy

- Base branch: confirm with user before functional work.
- Do not work on `main` directly.
- Suggested branches:
  - `codex/qa-broken-pages-audit`
  - `codex/dashboard-ui-finish`
  - `codex/lobbies-friends-squads-finish`
  - `codex/creator-gear-founder-finish`
  - `codex/performance-finish`
  - `codex/security-hardening-finish`
  - `codex/release-mvp-package`

## 7. Merge Order

1. QA/Broken Pages audit report branch.
2. Security hardening fixes that unblock safe admin/front-end access.
3. Dashboard/UI fixes.
4. Lobby/Friends/Squads fixes.
5. Creator/Gear/Founder fixes.
6. Performance fixes.
7. Final Release Manager packaging branch.

## 8. Priority Order

1. Confirm GitHub repo contains the correct plugin/theme source or import it safely from LocalWP.
2. Confirm WP Admin remains accessible for administrators.
3. Fix critical 404/raw-shortcode pages.
4. Verify Create Missing Pages covers all required slugs.
5. Verify dashboard tabbed experience and Special Access tab.
6. Verify login/register/player onboarding redirects.
7. Verify lobbies/friends/squads/matchmaking core player loops.
8. Verify creator/founder/private tools access gates.
9. Verify mobile PWA/app shell and navigation overlap.
10. Final performance/security/release checks.

## 9. Testing Matrix Summary

Detailed tests live in `NEVER_ALONE_MVP_TEST_MATRIX.md`. Every bot should test at least:

- Logged out
- Normal user
- Founder user
- Creator user
- Admin
- Mobile viewport
- Direct URL access
- Menu/footer button access
- Form submission with nonce
- Empty state and error state

## 10. Deployment Checklist

- Confirm repo branch and diff are clean except intended files.
- Confirm no debug markers, test-only tools, temporary admin bridges, or auto-promote code.
- Confirm no secrets, `.env`, database files, uploads, cache, LocalWP env folders, or old zips are included.
- Confirm PHP lint if PHP is available.
- Confirm no conflict markers.
- Confirm core routes return expected status.
- Confirm `/wp-admin/` works for admin.
- Confirm public pages do not expose private data.
- Confirm private/founder pages are noindex/hidden.
- Confirm service worker cache rules are safe.
- Create deployment zip only from intended plugin/theme files.
- Record rollback files and previous version.

## 11. What Not To Touch

- Do not rewrite the plugin.
- Do not rebuild the theme from scratch.
- Do not alter WordPress core.
- Do not alter database directly unless explicitly requested.
- Do not add broker/exchange/live trading behavior.
- Do not add secrets or API keys.
- Do not weaken admin/founder/private access gates.
- Do not remove dashboard crash protection.
- Do not remove working TradePilot, Marketing, Calendar Assistant, lobbies, friends, squads, avatars, XP, badges, leaderboard, REST API, or PWA behavior.

## 12. First 10 Tasks To Run

1. Confirm GitHub repo branch and source completeness versus LocalWP reference.
2. Create a route/status audit for all public, player, creator, founder, and admin pages.
3. Verify raw shortcode rendering on every normal WordPress page.
4. Verify dashboard tabs as admin, founder, creator, and normal user.
5. Verify header/footer links against real page slugs.
6. Run Create Missing Pages and document created/skipped pages on LocalWP.
7. Smoke test login, registration, app redirect, and WP Admin access.
8. Smoke test create lobby, join lobby, cancel/reopen lobby, friends, squads, and match profile.
9. Smoke test creator application, support form, gear pages, TradePilot, Marketing, and Calendar Assistant.
10. Run security/performance scans and prepare final MVP fix branches.
