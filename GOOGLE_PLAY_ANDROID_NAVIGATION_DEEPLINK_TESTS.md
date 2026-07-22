# Never Alone Android Navigation / Deep Link Tests

Use this checklist on an emulator and at least one physical Android device before Google Play closed testing.

| # | Test case | Steps | Expected result | Pass/Fail | Notes |
|---|---|---|---|---|---|
| 1 | Fresh app opens `/app/` | Install a fresh debug build and launch it from the launcher. | App opens `https://neveralonegaming.com/app/` inside the WebView without a blank screen. |  |  |
| 2 | Internal dashboard link | Tap a dashboard link or open `https://neveralonegaming.com/dashboard/`. | Dashboard stays inside the app WebView. |  |  |
| 3 | Lobbies link | Tap/open `https://neveralonegaming.com/lobbies/`. | Lobbies page stays inside the app WebView. |  |  |
| 4 | Create Lobby link | Tap/open `https://neveralonegaming.com/create-lobby/`. | Create Lobby page stays inside the app WebView. |  |  |
| 5 | Find Players link | Tap/open `https://neveralonegaming.com/find-players/`. | Find Players page stays inside the app WebView. |  |  |
| 6 | Friends link | Tap/open `https://neveralonegaming.com/friends/`. | Friends page stays inside the app WebView. |  |  |
| 7 | Squads link | Tap/open `https://neveralonegaming.com/squads/`. | Squads page stays inside the app WebView. |  |  |
| 8 | Gear link | Tap/open `https://neveralonegaming.com/gear/`. | Gear page stays inside the app WebView. |  |  |
| 9 | External link | Tap an off-domain HTTPS link. | Android opens the system browser or relevant app; Never Alone app does not show a blank page. |  |  |
| 10 | Mailto link | Tap a `mailto:` link if present. | Android opens the email app chooser/client. |  |  |
| 11 | Tel link | Tap a `tel:` link if present. | Android opens the dialer or appropriate handler. |  |  |
| 12 | Android Back from inner page | Navigate several pages deep, then press Android Back. | WebView goes back through in-app history. |  |  |
| 13 | Android Back from `/app/` | Open `/app/`, then press Android Back. | App moves to background instead of bouncing through noisy history. |  |  |
| 14 | Android Back after logout | Log out, then press Android Back. | App does not reveal stale protected pages. |  |  |
| 15 | Open supported link from browser/email | From browser/email, open a supported `https://neveralonegaming.com/...` app link. | Android offers/opens Never Alone app after Digital Asset Links are configured; before verification, chooser behavior is acceptable. |  |  |
| 16 | No-network retry | Disable network, launch/open a page, then tap Retry after restoring network. | Friendly Never Alone offline view appears and Retry reloads `/app/`. |  |  |

## Supported App-Link Paths

- `/`
- `/app/`
- `/dashboard/`
- `/lobbies/`
- `/create-lobby/`
- `/find-players/`
- `/friends/`
- `/squads/`
- `/gear/`

## Notes

- Android App Links use `autoVerify`, but full verification requires the website-hosted `assetlinks.json` file with the final signing fingerprint.
- Do not treat deep links as fully production-verified until `https://neveralonegaming.com/.well-known/assetlinks.json` is live and correct.
- Existing auth/session behavior should remain intact while testing navigation.