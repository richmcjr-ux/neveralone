# Never Alone Core Deployment Notes

## TradePilot Dashboard Access Integration

Updated files:
- `includes/class-vr-game-lobby-core.php`
- `assets/lobby.css`

Live deployment steps:
1. Upload the updated `never-alone-core` plugin files.
2. Keep the Never Alone TradePilot SSO plugin active.
3. Confirm the WordPress SSO launch endpoint loads for eligible logged-in users:
   `/wp-admin/admin-post.php?action=na_tradepilot_sso`
4. Open the Never Alone member dashboard and confirm the TradePilot Crypto Training card appears.
5. Test as an admin or Plus/Pro member and confirm the button opens TradePilot at `/dashboard/member`.
6. Test as a non-premium member and confirm the card links to `/premium/`.
7. Test while logged out and confirm the dashboard does not expose the SSO launch URL.

Safety notes:
- TradePilot remains paper/simulation only.
- No live trading, broker orders, exchange orders, withdrawals, deposits, leverage, or exchange API-key trading were added.
- If the SSO plugin is inactive, only admins see the inactive-plugin warning.

## Founder Special Access

Updated files:
- `includes/class-vr-game-lobby-core.php`
- `assets/lobby.css`

Live deployment steps:
1. Upload the updated `never-alone-core` plugin files.
2. Confirm a test user has the existing `founder` badge assigned in Never Alone Ranks & Badges.
3. Open `/dashboard/` as that Founder user and confirm the `Special Access` section appears.
4. Confirm the buttons link to:
   - TradePilot SSO launch: `/wp-admin/admin-post.php?action=na_tradepilot_sso`
   - Marketing Command Center: `/marketing-command-center/`
   - Calendar Assistant: configured `na_calendar_assistant_url`, default `/calendar-assistant/`
5. Confirm a non-Founder user does not see the `Special Access` section and sees the Founder-only message on protected marketing tool pages.

Safety notes:
- Founder detection reuses the existing `na_user_badges` badge system with the `founder` key.
- Founder access applies to frontend marketing tools and the TradePilot access check only.
- Marketing AI Settings, API keys, TradePilot settings, and other wp-admin settings remain admin-only.
