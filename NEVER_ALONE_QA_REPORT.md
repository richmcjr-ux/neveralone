# Never Alone QA Report - Broken Pages Bot

Branch: bot/qa-broken-pages
Base reviewed: main
Mode: read-only source audit
Functional code changed: no

## Scope

This audit reviewed the tracked Never Alone source now present in the GitHub repository:

- Plugin: `app/public/wp-content/plugins/never-alone-core/`
- Active theme candidate: `app/public/wp-content/themes/never-alonev8/`
- Compatibility theme: `app/public/wp-content/themes/never-alone/`
- Dashboard tabs and Special Access source in `includes/class-vr-game-lobby-core.php`
- Create Missing Pages definitions in the plugin
- Header, footer, front page, and page templates in both themes

This pass did not run browser checks or change PHP, CSS, or JavaScript. It is a source-level launch readiness audit.

## Executive Summary

The real source is now present in GitHub and most core shortcodes for lobbies, friends, squads, rewards, creator tools, gear, TradePilot, Calendar Assistant, and marketing tools are registered in the plugin.

The highest launch risk is not missing shortcode registration. The biggest risk is route and template coverage drift between the active `never-alonev8` theme and the older compatibility `never-alone` theme. Several public pages are created with empty content by the Create Missing Pages tool and depend on theme templates that exist only in the compatibility theme, not in the active `never-alonev8` theme. Those pages may render blank on the active site unless they already have manual content in WordPress.

The second major risk is link mismatch. The active theme links to `/cross-platform-hub/` in some places, while the actual audited page/template path is `/cross-platform-lobby-hub/`. The setup tool also does not currently create the hub pages.

## Confirmed Source Inventory

### Source Folders

- `app/public/wp-content/plugins/never-alone-core/` - present
- `app/public/wp-content/themes/never-alonev8/` - present
- `app/public/wp-content/themes/never-alone/` - present

### Important Plugin File

- `app/public/wp-content/plugins/never-alone-core/includes/class-vr-game-lobby-core.php`

### Registered Shortcodes Found

Core user and lobby shortcodes appear registered:

- `[na_user_dashboard]`
- `[vr_game_lobbies]`
- `[vr_create_lobby_form]`
- `[na_match_profile_form]`
- `[na_player_matches]`
- `[na_recommended_lobbies]`
- `[na_friend_system]`
- `[na_friend_notifications]`
- `[na_rank_progress]`
- `[na_rewards_wallet]`
- `[na_platform_invite]`
- `[na_leaderboard]`
- `[na_top_players]`
- `[na_mobile_app]`
- `[na_login_panel]`
- `[na_create_squad]`
- `[na_my_squads]`
- `[na_manage_squad]`
- `[na_squad_profile]`
- `[na_squad_leaderboard]`
- `[na_support_form]`
- `[na_gear_store]`
- `[na_official_gear]`
- `[na_creator_gear]`
- `[na_squad_gear]`
- `[na_tradepilot_bonus_lab]`
- `[na_calendar_assistant]`
- `[na_marketing_command_center]`
- `[na_marketing_skill_library]`
- `[na_marketing_calendar]`
- `[na_marketing_brand_library]`

### Active Theme Template Coverage

The active `never-alonev8` theme has templates for:

- `front-page.php`
- `page.php`
- `page-dashboard.php`
- `page-login.php`
- `page-register.php`
- `page-cross-platform-lobby-hub.php`
- `page-vr-lobby-hub.php`

The compatibility `never-alone` theme has additional richer templates that are missing from `never-alonev8`, including:

- `page-app.php`
- `page-community-guidelines.php`
- `page-creator-hub.php`
- `page-events.php`
- `page-games.php`
- `page-points-rules.php`
- `page-sitemap.php`
- `page-streamer-program.php`
- `page-streamer-rules.php`
- `single-game_lobby.php`

## High Risk Findings

### 1. Empty setup pages can render blank in active theme

The Create Missing Pages tool creates some pages with empty content. In the compatibility theme those pages have dedicated templates, but in the active `never-alonev8` theme the matching templates are missing. If these pages are created by the tool on a site using `never-alonev8`, they can render blank through the generic `page.php` template.

Likely impacted pages:

- `/games/`
- `/events/`
- `/points-rules/`
- `/streamer-rules/`
- `/community-guidelines/`
- `/sitemap/`

Likely files to fix:

- `app/public/wp-content/themes/never-alonev8/`
- `app/public/wp-content/themes/never-alone/`
- `app/public/wp-content/plugins/never-alone-core/includes/class-vr-game-lobby-core.php`

### 2. Cross-platform hub slug mismatch

The active theme still links to `/cross-platform-hub/` in places, while the active template and requested audit path are `/cross-platform-lobby-hub/`.

Likely files to fix:

- `app/public/wp-content/themes/never-alonev8/front-page.php`
- `app/public/wp-content/themes/never-alonev8/footer.php`
- `app/public/wp-content/themes/never-alone/front-page.php`
- `app/public/wp-content/themes/never-alone/footer.php`

### 3. Hub pages are not covered by Create Missing Pages

The active theme has templates for `/cross-platform-lobby-hub/` and `/vr-lobby-hub/`, but the Create Missing Pages tool does not appear to create pages for those slugs. WordPress page templates require a page with the matching slug to exist.

Likely files to fix:

- `app/public/wp-content/plugins/never-alone-core/includes/class-vr-game-lobby-core.php`

### 4. Invite slug mismatch

The audit includes `/invite-friends/`, but the setup tool creates `/invite/` and the footer links to `/invite/`. If `/invite-friends/` is used externally or in marketing links, it may be missing.

Likely files to fix:

- `app/public/wp-content/plugins/never-alone-core/includes/class-vr-game-lobby-core.php`
- `app/public/wp-content/themes/never-alonev8/footer.php`
- `app/public/wp-content/themes/never-alone/footer.php`

### 5. Public utility links may be missing

Footer/register related links reference pages not clearly covered by the setup tool:

- `/contact/`
- `/privacy-policy/`
- `/terms/`
- `/terms-of-service/`

These may exist manually in WordPress, but the source setup tool does not guarantee them.

## Page Audit

| Page | Expected access | Likely shortcode/template | Create Missing Pages covers it | Shortcode exists | Active template exists | Likely broken/missing links | Priority | Likely files to fix |
|---|---|---|---|---|---|---|---|---|
| `/dashboard/` | Logged-in user; admin sees full tools | `page-dashboard.php` -> `[na_user_dashboard]` | Yes | Yes | Yes | Needs runtime tab/access smoke test | High | Plugin dashboard renderer, active theme dashboard template |
| `/lobbies/` | Public browsing; logged-in actions | `[vr_game_lobbies]` | Yes | Yes | Generic `page.php` | Runtime join/create checks needed | Medium | Plugin lobby shortcode |
| `/cross-platform-lobby-hub/` | Public | `page-cross-platform-lobby-hub.php` | No | Yes via lobby shortcodes | Yes | Theme also links `/cross-platform-hub/`; page may not exist | High | Plugin setup tool, active/compat theme links |
| `/vr-lobby-hub/` | Public | `page-vr-lobby-hub.php` | No | Yes via lobby shortcodes | Yes | Page may not exist unless manually created | High | Plugin setup tool |
| `/create-lobby/` | Logged-in player | `[vr_create_lobby_form]` | Yes | Yes | Generic `page.php` | Runtime form/auth checks needed | High | Plugin create lobby shortcode |
| `/find-players/` | Logged-in player | `[na_player_matches]` | Yes | Yes | Generic `page.php` | Runtime match quality/access checks needed | High | Plugin matchmaking renderer |
| `/friends/` | Logged-in player | `[na_friend_notifications]`, `[na_friend_system]` | Yes | Yes | Generic `page.php` | Runtime friend request checks needed | High | Plugin friend system |
| `/invite-friends/` | Logged-in player | Likely `[na_platform_invite]` | No, setup creates `/invite/` | Yes | No | Slug mismatch; likely missing page | High | Plugin setup tool, theme links |
| `/match-profile/` | Logged-in player | `[na_match_profile_form]` | Yes | Yes | Generic `page.php` | Runtime save/persist check needed | High | Plugin match profile form |
| `/squads/` | Logged-in player | `[na_my_squads]`, `[na_squad_leaderboard]` | Yes | Yes | Generic `page.php` | Runtime squad empty states needed | Medium | Plugin squad shortcodes |
| `/create-squad/` | Logged-in player | `[na_create_squad]` | Yes | Yes | Generic `page.php` | Runtime create/save check needed | High | Plugin squad creation |
| `/my-squads/` | Logged-in player | `[na_my_squads]` | Yes | Yes | Generic `page.php` | Runtime ownership checks needed | Medium | Plugin squad renderer |
| `/squad-leaderboard/` | Public or logged-in | `[na_squad_leaderboard]` | Yes | Yes | Generic `page.php` | Runtime ranking data check needed | Medium | Plugin squad leaderboard |
| `/games/` | Public | Empty setup content; rich template only in compat theme | Yes, but empty | N/A | No in active theme | Likely blank in active theme unless page has manual content | Critical | Active theme template or setup content |
| `/game-updates/` | Public | `[na_game_updates]` | Yes | Yes | Generic `page.php` | Data availability check needed | Low | Plugin game updates shortcode |
| `/recommended-games/` | Logged-in or public | `[na_recommended_games]` | Yes | Yes | Generic `page.php` | Personalization runtime check needed | Medium | Plugin recommended games |
| `/rewards/` | Logged-in player | `[na_rank_progress]`, `[na_rewards_wallet]` | Yes | Yes | Generic `page.php` | Runtime XP/wallet check needed | Medium | Plugin rewards shortcodes |
| `/points-rules/` | Public | Empty setup content; rich template only in compat theme | Yes, but empty | N/A | No in active theme | Likely blank in active theme | High | Active theme template or setup content |
| `/trophy-clips/` | Public/logged-in | `[na_trophy_clips]` | Yes | Yes | Generic `page.php` | Runtime media/card check needed | Medium | Plugin trophy clips |
| `/submit-clip/` | Logged-in player | `[na_submit_trophy_clip]` | Yes | Yes | Generic `page.php` | Runtime nonce/upload checks needed | Medium | Plugin submit clip form |
| `/clip-winners/` | Public | `[na_trophy_clips show="winners"]` | Yes | Yes | Generic `page.php` | Empty state check needed | Low | Plugin trophy clips |
| `/creator-hub/` | Public/creator | `[na_creator_hub]` | Yes | Yes | Generic `page.php`; compat has template | Runtime creator CTA checks needed | Medium | Plugin creator hub; optional active template |
| `/streamer-program/` | Public | `[na_streamer_program]` | Yes | Yes | Generic `page.php`; compat has template | Runtime application links needed | Medium | Plugin streamer program |
| `/creator-dashboard/` | Creator-only | `[na_creator_dashboard]` | Yes | Yes | Generic `page.php` | Access control runtime test needed | High | Plugin creator dashboard |
| `/creator-application/` | Public or logged-in applicant | `[na_creator_application]` | Yes | Yes | Generic `page.php` | Submission flow runtime test needed | High | Plugin creator application |
| `/featured-streamers/` | Public | `[na_featured_streamers limit="12"]` | Yes | Yes | Generic `page.php` | Empty/featured data check needed | Low | Plugin featured streamers |
| `/streamer-rules/` | Public | Empty setup content; rich template only in compat theme | Yes, but empty | N/A | No in active theme | Likely blank in active theme | Medium | Active theme template or setup content |
| `/creator-gear/` | Public/creator | `[na_creator_gear]` | Yes | Yes | Generic `page.php` | Store data and empty state check needed | Medium | Plugin gear shortcodes |
| `/gear/` | Public | `[na_gear_store]` | Yes | Yes | Generic `page.php` | Store data and link checks needed | Medium | Plugin gear store |
| `/official-gear/` | Public | `[na_official_gear]` | Yes | Yes | Generic `page.php` | Store data and empty state check needed | Medium | Plugin official gear |
| `/squad-gear/` | Public/squad | `[na_squad_gear]` | Yes | Yes | Generic `page.php` | Squad association check needed | Medium | Plugin squad gear |
| `/support/` | Public or logged-in | Text plus `[na_support_form]` | Yes | Yes | Generic `page.php` | Submission flow runtime test needed | High | Plugin support form |
| `/community-guidelines/` | Public | Empty setup content; rich template only in compat theme | Yes, but empty | N/A | No in active theme | Likely blank in active theme | High | Active theme template or setup content |
| `/sitemap/` | Public | Empty setup content; rich template only in compat theme | Yes, but empty | N/A | No in active theme | Likely blank in active theme | Medium | Active theme template or setup content |
| `/tradepilot/` | Founder/Special Access | `[na_tradepilot_bonus_lab]` | Yes | Yes | Generic `page.php` | Access/download runtime test needed | High | Plugin TradePilot/Special Access |
| `/calendar-assistant/` | Founder/admin/Special Access | `[na_calendar_assistant]` | Yes | Yes | Generic `page.php` | Access/runtime output check needed | High | Plugin Calendar Assistant |

## Header, Footer, and Front Page Link Audit

### Active theme `never-alonev8`

Potential link risks found:

- `/cross-platform-hub/` appears and likely should be `/cross-platform-lobby-hub/`
- `/communities` and `/community` appear on the front page, but setup coverage is unclear
- `/invite/` is used, while the audit route requests `/invite-friends/`
- `/contact/`, `/privacy-policy/`, `/terms/`, and `/rewards-rules/` are linked, but setup coverage is partial or unclear

### Compatibility theme `never-alone`

Likely needs the same link normalization once active theme fixes are chosen, so fallback or live compatibility copies do not drift again.

## Dashboard Tabs and Special Access

Source inspection confirms the dashboard tab registry exists in the plugin and includes:

- Overview
- Lobbies
- Friends
- Squads
- Rewards
- Creator
- Game Intel
- Gear
- Special Access
- Account

Special Access source references were found for:

- TradePilot Bonus Lab
- Founder Special Access
- Calendar Assistant
- Marketing Command Center access-related tools

Runtime testing still needs to verify role-based visibility for:

- logged-out visitors
- normal subscribers
- Founder users
- Creator users
- administrators

## Create Missing Pages Coverage Gaps

The setup tool covers many shortcode pages, but source-level gaps likely remain:

- Missing page creation for `/cross-platform-lobby-hub/`
- Missing page creation for `/vr-lobby-hub/`
- `/invite-friends/` not covered; `/invite/` is covered instead
- Empty content for pages that rely on templates not present in active `never-alonev8`
- Utility/legal pages are not consistently covered: `/contact/`, `/privacy-policy/`, `/terms/`, `/terms-of-service/`

## Recommended Next QA Pass

A browser/runtime QA pass should run after the first fixes because source inspection cannot confirm WordPress database page existence, logged-in state behavior, role gates, or form submissions.

Suggested runtime matrix:

- Logged out
- Subscriber/player
- Founder/Special Access user
- Creator user
- Administrator
- Mobile viewport

## Code Change Confirmation

This branch intentionally changed documentation only:

- `NEVER_ALONE_QA_REPORT.md`
- `NEVER_ALONE_QA_TOP_10_FIXES.md`

No PHP, CSS, JavaScript, image, or theme/plugin behavior files were edited.
