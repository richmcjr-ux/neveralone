# Never Alone MVP Test Matrix

Use this matrix before public MVP release and after every high-risk branch merge.

## Test Personas

| Persona | Expected Access |
| --- | --- |
| Logged out | Public pages, login/register, friendly private prompts |
| Normal user | App, dashboard, lobbies, friends, squads, match profile, rewards |
| Founder user | Normal user plus Special Access, TradePilot, Marketing, Calendar Assistant |
| Creator user | Normal user plus creator tools and creator dashboard |
| Admin | WP Admin, Never Alone admin tools, all frontend role tools |
| Mobile user | PWA/app shell, responsive nav, no overlap, readable cards/forms |

## Logged-Out Tests

| Flow | URL | Expected Result | Priority |
| --- | --- | --- | --- |
| Homepage loads | `/` | Public hero/content loads, no raw shortcodes | Critical |
| Login page | `/login/` | Branded login panel, no raw shortcode | Critical |
| Register page | `/register/` | Branded registration form or friendly disabled message | Critical |
| App page | `/app/` | Logged-out CTA with Create Account and Log In | High |
| Lobbies | `/lobbies/` | Public listing or friendly login prompt | High |
| Founder tool | `/calendar-assistant/` | Founder-only login message | High |
| TradePilot | `/tradepilot/` | Safe locked message, no private data | High |

## Normal User Tests

| Flow | URL | Expected Result | Priority |
| --- | --- | --- | --- |
| Login redirect | `/login/` | After login, lands on `/app/` | Critical |
| Dashboard | `/dashboard/` | Tabbed dashboard renders, no old debug markers | Critical |
| Match profile | `/match-profile/` | Saves and persists profile fields | Critical |
| Player matches | `/find-players/` | Shows matches or useful empty state | High |
| Create lobby | `/create-lobby/` | Can create lobby with nonce validation | Critical |
| Join lobby | `/lobbies/` | Can view/join eligible lobbies | Critical |
| Friends | `/friends/` | Can send/respond/remove friend requests | High |
| Squads | `/squads/`, `/create-squad/`, `/my-squads/` | Can create and manage own squads | High |
| Rewards | `/rewards/` | XP/rank/wallet render without fatal errors | Medium |
| Private founder page | `/calendar-assistant/` | Founder-only message, Back to Dashboard button | High |

## Founder User Tests

| Flow | URL | Expected Result | Priority |
| --- | --- | --- | --- |
| Special Access tab | `/dashboard/?na_dash_tab=special_access` | Founder tools card renders | Critical |
| Calendar Assistant | `/calendar-assistant/` | Founder page loads with cards and CTAs | Critical |
| TradePilot | `/tradepilot/` | Access works if configured, safe fallback otherwise | High |
| Marketing Command Center | `/marketing-command-center/` | Tool renders, no access denial | High |
| Marketing Calendar | `/marketing-calendar/` | Calendar UI renders or useful empty state | Medium |
| Brand Library | `/marketing-brand-library/` | Brand assets UI renders or useful empty state | Medium |

## Creator User Tests

| Flow | URL | Expected Result | Priority |
| --- | --- | --- | --- |
| Creator Hub | `/creator-hub/` | Creator landing/tool links render | High |
| Creator Dashboard | `/creator-dashboard/` | Creator dashboard renders for authorized creator | High |
| Creator Application | `/creator-application/` | Submission works with nonce and friendly errors | Critical |
| Featured Streamers | `/featured-streamers/` | Listings or empty state render | Medium |
| Creator Gear | `/creator-gear/` | Gear page renders without broken cards | Medium |

## Admin Tests

| Flow | URL | Expected Result | Priority |
| --- | --- | --- | --- |
| WP Admin access | `/wp-admin/` | Admin dashboard accessible | Critical |
| Never Alone menu | `/wp-admin/admin.php?page=never-alone` | Admin dashboard loads | Critical |
| Ranks & Badges | `/wp-admin/admin.php?page=never-alone-ranks-badges` | Page loads and search/save works | Critical |
| Create Missing Pages | `/wp-admin/admin.php?page=never-alone-create-missing-pages` | Creates/skips required pages safely | Critical |
| API Test | `/wp-admin/admin.php?page=never-alone-api-test` | Endpoint buttons return JSON/status | High |
| CPT screens | `edit.php?post_type=na_game_community`, `na_hangout_space`, `na_event` | Admin can add/edit/publish/delete | High |
| Settings pages | TradePilot/Marketing settings | Correct admin capabilities and no API key leakage | High |

## Mobile/PWA Tests

| Flow | URL | Expected Result | Priority |
| --- | --- | --- | --- |
| App shell | `/app/` | Mobile layout stable, no horizontal overflow | Critical |
| Bottom nav | `/app/`, `/dashboard/` | Does not cover final content/cards | Critical |
| Install metadata | `/manifest.json`, `/service-worker.js` | Correct content type and safe cache rules | High |
| Loading/error states | REST-backed panels | Friendly spinner/errors, 401/403 session messages | High |
| Dashboard tabs | `/dashboard/` | Tabs usable on small screens | High |

## Regression Checks

- No raw shortcode text appears on published pages.
- No global `wp_die()` on frontend permission failures.
- No subscriber access to admin pages.
- No accidental redirects out of `/wp-admin/` for admins.
- No emails exposed in leaderboard, friends, REST, or public cards.
- No private contact/gamertag fields shown when contact visibility is restricted.
- No service-worker caching of logged-in/private HTML or REST data.
- No duplicate PHP functions/classes.
- No conflict markers or temporary debug strings.
