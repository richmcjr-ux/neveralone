# Google Play App Finish Plan

## 1. Current App Architecture Found

Current repo source of truth: `main` at `C:/Users/admin/Documents/GitHub-Repos/neveralone`.

Inspection found no existing native Android project or Android build pipeline in the repository.

Found:
- WordPress plugin source: `app/public/wp-content/plugins/never-alone-core/`
- Active theme source: `app/public/wp-content/themes/never-alonev8/`
- Compatibility theme source: `app/public/wp-content/themes/never-alone/`
- PWA manifest files:
  - `app/public/wp-content/themes/never-alonev8/manifest.json`
  - `app/public/wp-content/themes/never-alone/manifest.json`
- Service worker files:
  - `app/public/wp-content/themes/never-alonev8/service-worker.js`
  - `app/public/wp-content/themes/never-alone/service-worker.js`

Not found:
- `android/`
- `app/build.gradle`
- `settings.gradle`
- project-level `build.gradle`
- `capacitor.config.*`
- `twa-manifest.json`
- `package.json`
- APK or AAB build scripts
- committed `.apk` or `.aab` artifacts

Current app assumption:
- Never Alone is currently a WordPress/PWA-style app experience at `https://neveralonegaming.com/app/`.
- The Android effort should wrap or package this existing experience first, instead of rebuilding the app natively.

Architecture risk found:
- The active `never-alonev8` manifest references icons under `/wp-content/themes/never-alone/assets/images/...` instead of `/wp-content/themes/never-alonev8/...`.
- This may be intentional compatibility, but the Android foundation bot should verify actual live icon URLs before generating store assets or launcher icons.

## 2. Recommended Android Approach

Recommended fastest path: Trusted Web Activity (TWA) or Capacitor-style Android wrapper around `https://neveralonegaming.com/app/`.

Preferred first attempt: TWA/Bubblewrap-style app.

Why:
- The site already has a PWA manifest and a safe service worker.
- A TWA keeps the app close to the web experience and avoids rebuilding login, dashboard, lobbies, friends, squads, matchmaking, and rewards in native Android.
- TWA works well when the domain is controlled and Digital Asset Links can be added.
- Build output can produce a Google Play-ready Android App Bundle.

Fallback: Capacitor WebView shell.

Use Capacitor if:
- Login/session persistence is unreliable in TWA testing.
- Back button behavior or deep links require app-side control.
- Play review or device testing shows TWA limitations for Never Alone flows.

Do not choose full native rebuild for MVP unless both TWA and Capacitor fail important tests.

## 3. Play Store Readiness Requirements

### Build and Platform

- Produce an Android App Bundle `.aab` for Play publishing.
- Keep debug APK builds for emulator/device testing only.
- Use a stable package name, recommended candidate: `com.neveralonegaming.app`.
- App name: `Never Alone Gaming`.
- Short launcher label: `Never Alone`.
- Min SDK: choose a conservative value after Android foundation setup, likely Android 8.0/API 26 or newer unless wrapper tooling requires otherwise.
- Target SDK: target Android 16/API 36 if building near or after August 31, 2026.
- Versioning: start with `versionCode 1` and `versionName 1.0.0` for first closed testing build.

Official source notes:
- Google Play target API requirement: starting August 31, 2026, new apps and updates must target Android 16/API 36 or higher.
- Android App Bundle is the publishing format supported by Google Play; `.aab` is for publishing, while APK is installable for devices.

### Security and Permissions

- Do not request sensitive permissions unless absolutely required.
- Likely permissions for wrapper MVP:
  - Internet/network access only.
- Avoid contacts, location, microphone, camera, storage, notification, SMS, call log, background location, accessibility, VPN, package query, or other sensitive permissions unless a later feature explicitly requires them.
- Do not embed WordPress admin credentials, API keys, signing keys, Play Console credentials, or production secrets.
- Do not expose private TradePilot download URLs or admin-only tools.
- Confirm logout clears the app session.
- Confirm normal WordPress admin login remains untouched.

### Web and Domain Requirements

- App start URL should open `https://neveralonegaming.com/app/`.
- Verify manifest is served as JSON from `https://neveralonegaming.com/manifest.json`.
- Verify service worker is served from `https://neveralonegaming.com/service-worker.js`.
- For TWA, add and verify Digital Asset Links at `https://neveralonegaming.com/.well-known/assetlinks.json` after the Android signing certificate is known.
- External links should open outside the app when appropriate.
- Internal app links should stay in the app.

### Play Console Content

- Store listing text.
- App icon.
- Feature graphic.
- Phone screenshots.
- Tablet screenshots if tablet support is claimed.
- Privacy Policy URL.
- Data Safety form.
- Content rating questionnaire.
- App access instructions for review if login is required.
- Test account instructions if reviewers need a login.
- Closed testing tester list and opt-in link.

Official source notes:
- Google Play Data Safety is required for apps published on Play, including closed, open, and production testing tracks. Apps active only on internal testing are exempt from Data Safety display requirements, but the form should still be prepared before closed testing.
- New personal developer accounts created after November 13, 2023 may need a closed test with at least 12 testers opted in continuously for at least 14 days before production access.

## 4. Emulator Testing Checklist

Test on at least:
- Recent Pixel emulator on current Android release.
- One lower API emulator matching min SDK target.
- One physical Android device if available.

Core launch tests:
- App installs cleanly.
- App opens to `/app/`.
- Splash screen appears briefly and does not hang.
- No blank WebView/TWA screen.
- Back button does not exit unexpectedly from primary app screens.
- External browser links open correctly.
- Deep links back into Never Alone open correctly.

Logged-out tests:
- Logged-out app screen loads.
- Login button opens branded `/login/` or equivalent safe path.
- Create Account opens branded `/register/` if enabled.
- Password reset remains available.
- No raw shortcode text appears.

Logged-in tests:
- Login succeeds.
- Session persists after app restart.
- Logout clears session.
- Dashboard loads.
- Lobbies load.
- Create Lobby page opens.
- Friends page loads.
- Invite Friends page loads.
- Squads pages load.
- Matchmaking page loads.
- Rewards page loads.
- Avatar page loads.
- Special Access stays gated.
- Admin-only screens do not leak into the app.

Network/error tests:
- No network shows a friendly error, not an infinite spinner.
- Expired session shows login/session-expired state.
- 401/403 states are readable.
- REST API failures do not crash the app shell.

## 5. Closed Testing Checklist

Before closed testing:
- Build signed release `.aab`.
- Upload to internal testing first.
- Smoke test install from internal testing.
- Prepare at least 12 real testers if using a new personal developer account created after November 13, 2023.
- Prefer 15 to 25 invited testers to avoid churn.
- Provide tester instructions.
- Provide feedback form or email.
- Prepare test account path if testers do not self-register.
- Prepare review/tester privacy notes.

During closed testing:
- Keep at least 12 testers opted in continuously for 14 days if required.
- Track tester opt-in status daily.
- Collect issues by date, device, Android version, and flow.
- Fix critical login/navigation crashes before production access application.
- Do not submit production until closed testing requirement is satisfied.

After closed testing:
- Apply for production access if required.
- Summarize testing process and production readiness.
- Keep closed testing track available while waiting for review.

## 6. Release Checklist

Code/build:
- Android project exists and builds locally.
- Release `.aab` builds reproducibly.
- Version code increments for every Play upload.
- Signing config uses safe local secret handling.
- Signing keys are not committed.
- No debug flags in release build.
- No test endpoints or fake credentials in release.

Store listing:
- App name and short description ready.
- Full description ready.
- App icon ready.
- Feature graphic ready.
- Screenshots ready.
- Privacy Policy URL live.
- Support contact ready.
- App category chosen.
- Content rating completed.
- Data Safety completed.

Policy:
- No copyrighted game logos in store assets unless licensed.
- No misleading financial/trading claims from TradePilot content.
- TradePilot remains paper/simulation only if accessible.
- Community and user-generated content policies are covered.
- User account creation and deletion/support path are documented.
- Any ads, purchases, subscriptions, or rewards are declared correctly if enabled later.

Final smoke:
- Fresh install.
- Login.
- Dashboard.
- Lobbies.
- Friends.
- Squads.
- Matchmaking.
- Avatar.
- Logout.
- Offline/no network.
- External link handling.

## 7. Risks and Blockers

Current blockers:
- No Android project exists yet.
- No package name selected/confirmed.
- No signing key strategy selected.
- No Digital Asset Links file exists yet for TWA.
- Live icon URL should be verified because active theme manifest references compatibility theme icon paths.
- Google Play developer account type and creation date are unknown, so closed testing requirement should be planned for.
- Privacy Policy/Data Safety answers need a real user-data audit.
- Store screenshots and feature graphics are not prepared in repo.

Possible technical risks:
- WordPress login/session cookies may behave differently in TWA or WebView.
- App review may need guest/test credentials if the app requires login.
- Some links may open out of the app unless deep links are mapped.
- Service worker must not cache logged-in/private pages.
- Push notifications should not be added unless privacy and permission flows are ready.

## 8. Bot Branch Plan

### `bot/android-app-foundation`

Goal:
- Create or finish the Android project foundation.

Allowed work:
- Android wrapper/TWA/Capacitor project.
- Package name.
- App name.
- Launcher icon placeholders.
- Splash screen.
- Target SDK and min SDK.
- Version code/version name.
- Debug APK build.
- Release `.aab` build.

Forbidden:
- Play upload.
- Production secrets.
- Native rebuild of all app features.

Required report:
- Android approach selected.
- Files added.
- Build commands.
- Debug install result.
- `.aab` result or blocker.

### `bot/android-auth-session`

Goal:
- Make login/register/session behavior reliable inside the Android app.

Allowed work:
- Session persistence tests.
- Cookie behavior fixes inside Android shell.
- Logout behavior.
- Logged-out state improvements if needed.

Forbidden:
- Breaking WordPress admin login.
- Storing raw passwords.
- Hardcoded credentials.

Required report:
- Login result.
- Register result.
- Restart session result.
- Logout result.
- Any loop/blocker found.

### `bot/android-navigation-deeplinks`

Goal:
- Make Android navigation feel app-like.

Allowed work:
- Start URL.
- Back button behavior.
- Deep links.
- External link handling.
- Internal route allowlist.

Forbidden:
- Changing core website routes unless needed and documented.
- Breaking PWA web navigation.

Required report:
- Start route.
- Back stack behavior.
- Internal/external link handling.
- Deep link test results.

### `bot/android-emulator-qa`

Goal:
- Test the app on emulator/device and produce a QA report.

Allowed work:
- Debug build/install.
- Emulator testing.
- Device testing if available.
- QA docs.

Forbidden:
- Feature development beyond small test-only fixes approved by owner.
- Play upload.

Required report:
- Emulator/device matrix.
- Flow results.
- Bugs found.
- Priority list.
- Screenshots if practical.

### `bot/play-store-assets`

Goal:
- Prepare store listing asset requirements and drafts.

Allowed work:
- Asset checklist.
- Icon requirements.
- Feature graphic requirements.
- Screenshot checklist.
- Short description draft.
- Full description draft.
- Store listing draft.

Forbidden:
- Copyrighted game logos.
- Misleading claims.
- Uploading to Play Console.

Required report:
- Required asset list.
- Missing assets.
- Draft listing copy.
- Screenshot plan.

### `bot/play-policy-data-safety`

Goal:
- Prepare policy, privacy, and Data Safety readiness.

Allowed work:
- Permissions audit.
- Data collection/sharing notes.
- Privacy Policy checklist.
- Data Safety draft answers.
- Content rating notes.
- Child safety notes.

Forbidden:
- Guessing unknown data practices as final legal truth.
- Requesting sensitive Android permissions without need.

Required report:
- Declared data categories draft.
- Permission list.
- Privacy blockers.
- Policy risks.

### `bot/play-closed-testing`

Goal:
- Prepare closed testing rollout.

Allowed work:
- Tester instructions.
- Feedback template.
- 14-day plan.
- Production access application draft.
- Tester status checklist.

Forbidden:
- Uploading builds.
- Inviting testers directly unless explicitly asked.
- Submitting production access.

Required report:
- Tester plan.
- Day-by-day checklist.
- Feedback form/template.
- Production access draft answers.

### `bot/android-release-manager`

Goal:
- Coordinate final Android build and release readiness.

Allowed work:
- Final build checklist.
- Signing checklist.
- Play App Signing checklist.
- Versioning checklist.
- Rollback plan.
- Release notes.
- Cross-branch release report.

Forbidden:
- Publishing or uploading without explicit owner approval.
- Committing secrets.

Required report:
- Release readiness status.
- Open blockers.
- Build artifact status.
- Go/no-go recommendation.

## 9. First Bot To Run

Run first: `bot/android-app-foundation`.

Reason:
- The repo currently has no Android project. All other Android Play work depends on having a runnable wrapper project and a package/signing/versioning baseline.

Suggested first prompt:

```text
Run the Never Alone Android App Foundation Bot.
Repo: C:/Users/admin/Documents/GitHub-Repos/neveralone
Branch: bot/android-app-foundation
Goal: Create the fastest secure Android wrapper/TWA/Capacitor foundation around https://neveralonegaming.com/app/ that can build a debug APK and prepare a release AAB. Do not upload to Google Play. Do not commit secrets. Report build commands, package name, SDK targets, and manual emulator test steps.
```

## 10. Reference Links

- Google Play target API requirements: https://developer.android.com/google/play/requirements/target-sdk
- Android App Bundle FAQ: https://developer.android.com/guide/app-bundle/faq
- Google Play Data Safety form: https://support.google.com/googleplay/android-developer/answer/10787469
- Google Play app testing requirements for new personal developer accounts: https://support.google.com/googleplay/android-developer/answer/14151465
- Google Play testing tracks setup: https://support.google.com/googleplay/android-developer/answer/9845334