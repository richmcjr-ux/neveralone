# Never Alone QA Top 10 Fixes

Branch: bot/qa-broken-pages
Mode: documentation-only planning

These are the first 10 fixes recommended for launch readiness, ordered by user impact and app-blocking risk.

## 1. Restore active theme coverage for blank public pages

Priority: Critical

The active `never-alonev8` theme is missing several rich templates that exist in the compatibility `never-alone` theme. Some matching pages are created with empty content, so they may render blank.

First pages to fix:

- `/games/`
- `/events/`
- `/community-guidelines/`
- `/points-rules/`
- `/streamer-rules/`
- `/sitemap/`

Likely files:

- `app/public/wp-content/themes/never-alonev8/`
- `app/public/wp-content/themes/never-alone/`
- `app/public/wp-content/plugins/never-alone-core/includes/class-vr-game-lobby-core.php`

Recommended fix:

Either port the missing templates into `never-alonev8`, or update Create Missing Pages so these pages get real content/shortcodes instead of relying on missing templates.

## 2. Add hub pages to Create Missing Pages

Priority: High

The active theme has templates for these pages, but the setup tool does not appear to create the required WordPress pages:

- `/cross-platform-lobby-hub/`
- `/vr-lobby-hub/`

Likely file:

- `app/public/wp-content/plugins/never-alone-core/includes/class-vr-game-lobby-core.php`

Recommended fix:

Add both page slugs to the Create Missing Pages page list with safe content or template-compatible placeholders.

## 3. Normalize cross-platform hub links

Priority: High

Some theme links point to `/cross-platform-hub/`, while the active template and audited route are `/cross-platform-lobby-hub/`.

Likely files:

- `app/public/wp-content/themes/never-alonev8/front-page.php`
- `app/public/wp-content/themes/never-alonev8/footer.php`
- `app/public/wp-content/themes/never-alone/front-page.php`
- `app/public/wp-content/themes/never-alone/footer.php`

Recommended fix:

Choose `/cross-platform-lobby-hub/` as canonical and update old links. If live traffic already uses `/cross-platform-hub/`, add a safe redirect or alias page.

## 4. Resolve `/invite-friends/` versus `/invite/`

Priority: High

The audit and user-facing language reference `/invite-friends/`, but the setup tool and footer use `/invite/`.

Likely files:

- `app/public/wp-content/plugins/never-alone-core/includes/class-vr-game-lobby-core.php`
- `app/public/wp-content/themes/never-alonev8/footer.php`
- `app/public/wp-content/themes/never-alone/footer.php`

Recommended fix:

Choose one canonical route. For public clarity, create `/invite-friends/` with `[na_platform_invite]` and optionally keep `/invite/` as a backward-compatible alias.

## 5. Cover legal and utility footer links

Priority: High

Footer and registration flows reference utility/legal pages that are not clearly guaranteed by the setup tool:

- `/contact/`
- `/privacy-policy/`
- `/terms/`
- `/terms-of-service/`

Likely files:

- `app/public/wp-content/plugins/never-alone-core/includes/class-vr-game-lobby-core.php`
- `app/public/wp-content/themes/never-alonev8/footer.php`
- `app/public/wp-content/themes/never-alonev8/page-register.php`
- compatibility theme equivalents if they contain matching links

Recommended fix:

Add missing page setup entries or normalize links to existing WordPress privacy/terms pages.

## 6. Fix front-page community links

Priority: Medium-high

The active front page appears to link to `/communities` and `/community`, but setup coverage for those slugs is unclear.

Likely files:

- `app/public/wp-content/themes/never-alonev8/front-page.php`
- `app/public/wp-content/themes/never-alone/front-page.php`
- plugin setup tool if a Communities page should exist

Recommended fix:

Create a canonical communities page or update links to the correct existing destination, likely game communities or games.

## 7. Runtime smoke test dashboard tabs and Special Access

Priority: High

Source inspection confirms dashboard tabs and Special Access code exist, but runtime behavior must be verified by role.

Test roles:

- Logged-out visitor
- Normal subscriber
- Founder/Special Access user
- Creator user
- Administrator

Pages:

- `/dashboard/`
- `/tradepilot/`
- `/calendar-assistant/`

Likely files if broken:

- `app/public/wp-content/plugins/never-alone-core/includes/class-vr-game-lobby-core.php`
- `app/public/wp-content/themes/never-alonev8/page-dashboard.php`

## 8. Runtime smoke test core player flows

Priority: High

The shortcodes exist, but app readiness depends on form and state behavior.

Flows:

- Create lobby
- Join lobby
- Cancel lobby
- Friend request send/respond/remove
- Match profile save
- Player matches render
- Squad create/join/manage

Likely files if broken:

- `app/public/wp-content/plugins/never-alone-core/includes/class-vr-game-lobby-core.php`
- `app/public/wp-content/plugins/never-alone-core/assets/lobby.css`
- plugin JavaScript assets if action handlers are involved

## 9. Runtime smoke test creator and support submissions

Priority: Medium-high

Creator application and support form shortcodes exist, but submission behavior should be verified before public launch.

Pages:

- `/creator-application/`
- `/creator-dashboard/`
- `/support/`
- `/submit-clip/`

Checks:

- Nonce validation
- Friendly in-page errors
- Success states
- No `wp_die()` for ordinary frontend permission failures
- No email/private data leakage

Likely file:

- `app/public/wp-content/plugins/never-alone-core/includes/class-vr-game-lobby-core.php`

## 10. Run a mobile navigation and footer link pass

Priority: Medium

The active footer and mobile drawer include many launch-critical links. After route fixes, every header/footer/mobile nav destination should be clicked in a mobile viewport.

Likely files:

- `app/public/wp-content/themes/never-alonev8/header.php`
- `app/public/wp-content/themes/never-alonev8/footer.php`
- `app/public/wp-content/themes/never-alonev8/style.css`
- compatibility theme equivalents if maintained

Checks:

- No 404 links
- No blank pages
- Bottom nav does not cover final cards
- Logged-out users see login/register paths
- Logged-in users reach app/dashboard paths

## Do Not Touch During These Fixes

- Live trading or broker/exchange functionality
- WordPress core
- Uploads
- Cache folders
- Database files
- `wp-config.php`
- Existing XP, points, badge, and leaderboard rules unless a test directly proves they are blocking launch

## Suggested Branch Order

1. `bot/dashboard-ui`
2. `bot/lobby-friends-squads`
3. `bot/creator-gear-founder`
4. `bot/security-access`
5. `bot/performance`
6. `bot/release-manager`

Each branch should stay narrowly scoped and include its own before/after QA notes.
