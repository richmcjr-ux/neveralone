# Never Alone Android Auth / Session Tests

Use this checklist on an emulator and at least one physical Android device before Google Play closed testing.

| # | Test case | Steps | Expected result | Pass/Fail | Notes |
|---|---|---|---|---|---|
| 1 | Fresh install opens app | Install a fresh debug build and launch it. | App opens `https://neveralonegaming.com/app/` without a blank screen or reload loop. |  |  |
| 2 | Login with existing account | From the logged-out app state, choose Log In and sign in with a valid account. | Login page works inside the app and returns to `/app/`, dashboard, or another useful player page. |  |  |
| 3 | Close/reopen app, session persists | After login, fully close the app and reopen it. | The user remains logged in if the WordPress auth cookie is still valid. |  |  |
| 4 | Visit dashboard/app | Navigate to `/app/` and `/dashboard/` while logged in. | Protected app/dashboard pages load and remain usable. |  |  |
| 5 | Protected page while logged out | Log out or clear app data, then open a protected app/dashboard page. | WordPress redirects to login or shows a clear logged-out state; no blank screen. |  |  |
| 6 | Register new account | From logged-out state, choose Create Account and complete registration. | Register page is usable in WebView; after registration/login the user lands on `/app/`, dashboard, or onboarding. |  |  |
| 7 | Complete onboarding/match profile | As a new account, open Match Profile and save required profile fields if prompted. | The form saves and user remains signed in. |  |  |
| 8 | Logout | Use the in-app Log Out action. | WordPress logout completes, session cookies are flushed, and authenticated history/cache is cleared. |  |  |
| 9 | Back button after logout | Immediately press Android Back after logout. | The app must not show stale authenticated dashboard/app pages. |  |  |
| 10 | Offline/no network while logged out | Disable network before login and launch/retry. | Friendly connection error appears with a Retry button. |  |  |
| 11 | Offline/no network while previously logged in | Log in, close app, disable network, reopen app. | Friendly connection error appears; app does not crash or expose stale private pages as a replacement for live auth. |  |  |
| 12 | External link handling | Open mail, phone, Discord, social, or other off-domain link from the app. | Off-domain links hand off to Android external apps/browser; Never Alone domain links stay in-app. |  |  |

## Notes

- Third-party cookies are intentionally disabled in the Android WebView.
- JavaScript and DOM storage stay enabled because the WordPress/PWA app requires them.
- Mixed content and cleartext traffic remain blocked.
- Only `android.permission.INTERNET` should be present in the manifest.
- Do not use real production admin credentials for QA screenshots or recordings.