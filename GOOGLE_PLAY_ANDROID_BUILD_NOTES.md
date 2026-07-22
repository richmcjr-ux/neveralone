# Google Play Android Build Notes

## Project

- Android folder path: `mobile/android/`
- App name: `Never Alone Gaming`
- Package name/application ID: `com.neveralonegaming.app`
- Primary app URL: `https://neveralonegaming.com/app/`
- Implementation: minimal secure Android WebView wrapper
- Future preferred implementation: TWA/Bubblewrap after Digital Asset Links are ready
- GitHub Actions workflow: `.github/workflows/android-build.yml`
- Local setup guide: `GOOGLE_PLAY_LOCAL_ANDROID_SETUP.md`

## SDK

- minSdk: 26
- compileSdk: 36
- targetSdk: 36
- Java source/target: 17

## Versioning

- versionCode: 1
- versionName: 1.0.0
- debug application ID suffix: `.debug`
- debug version suffix: `-debug`

## Permissions

Declared permissions:

- `android.permission.INTERNET`

Not requested:

- Camera
- Microphone
- Location
- Contacts
- Storage
- Notifications
- SMS/calls
- Bluetooth
- Accessibility

## Local Tool Verification

From the repo root:

```powershell
cd mobile/android
.\scripts\verify-android-tools.ps1
```

The verification script checks:

- Java/JDK
- Gradle or Gradle wrapper
- Android SDK path
- adb
- Android Platform SDK 36
- Android Build Tools
- Android app folder and core Gradle files
- Whether a debug build can be attempted

It does not require administrator permissions and does not install anything automatically.

## Build Commands

From the repo root:

```powershell
cd mobile/android
.\scripts\verify-android-tools.ps1
.\scripts\build-debug.ps1
.\scripts\build-release-bundle.ps1
.\scripts\install-debug.ps1
.\scripts\clean.ps1
```

Equivalent Gradle commands from `mobile/android/`:

```powershell
gradle :app:assembleDebug
gradle :app:bundleRelease
gradle clean
```

## Expected Local Outputs

Debug APK:

`mobile/android/app/build/outputs/apk/debug/app-debug.apk`

Release Android App Bundle:

`mobile/android/app/build/outputs/bundle/release/app-release.aab`

Do not commit APK, AAB, `build/`, `.gradle/`, local SDK files, or signing keys.

## GitHub Actions CI

Workflow path:

`.github/workflows/android-build.yml`

Triggers:

- `pull_request` when Android/build docs/workflow files change
- manual `workflow_dispatch`

CI behavior:

- Uses Ubuntu runner
- Sets up JDK 17
- Sets up Android SDK
- Installs Platform Tools, Android Platform 36, and Build Tools 36.0.0
- Sets up Gradle 8.14.3
- Builds debug APK with `gradle :app:assembleDebug`
- Builds release app bundle with `gradle :app:bundleRelease`
- Uploads build artifacts only to the workflow run
- Does not upload to Google Play
- Does not require keystore secrets in this first pass

Expected CI artifacts if build succeeds:

- `never-alone-debug-apk`
- `never-alone-release-aab`

These artifacts are temporary CI outputs for review/testing. They should not be committed to the repository.

## Emulator Install

After building a debug APK:

```powershell
cd mobile/android
.\scripts\install-debug.ps1
```

This requires `adb` from Android Platform Tools.

## Current Known Local Blockers In This Shell

The verification script currently reports:

Available locally:

- Android SDK folder: `C:\Users\admin\AppData\Local\Android\Sdk`
- Android Build Tools: `36.0.0`
- `adb` from Android Platform Tools

Missing locally:

- Java/JDK on PATH
- Gradle or a Gradle wrapper
- Android Platform SDK `android-36`
- Bubblewrap on PATH

Because those tools are missing locally, Gradle sync/build cannot be completed in this shell yet. GitHub Actions is expected to provide the build environment for CI once this branch is pushed.

## Next Setup Steps

1. Install Android Studio.
2. Install Android SDK Platform 36 and Build Tools.
3. Install or configure JDK 17.
4. Add Android SDK Platform Tools to PATH for `adb`.
5. Add a Gradle wrapper or install Gradle.
6. Run `mobile/android/scripts/verify-android-tools.ps1`.
7. Run `mobile/android/scripts/build-debug.ps1`.
8. Test the debug APK on an emulator/device.
9. Decide final signing strategy before creating `assetlinks.json` or switching to TWA.