# Google Play Android Build Notes

## Project

- Android folder path: `mobile/android/`
- App name: `Never Alone Gaming`
- Package name/application ID: `com.neveralonegaming.app`
- Primary app URL: `https://neveralonegaming.com/app/`
- Implementation: minimal secure Android WebView wrapper
- Future preferred implementation: TWA/Bubblewrap after Digital Asset Links are ready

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

## Build Commands

From the repo root:

```powershell
cd mobile/android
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

## Expected Outputs

Debug APK:

`mobile/android/app/build/outputs/apk/debug/app-debug.apk`

Release Android App Bundle:

`mobile/android/app/build/outputs/bundle/release/app-release.aab`

Do not commit APK, AAB, `build/`, `.gradle/`, local SDK files, or signing keys.

## Emulator Install

After building a debug APK:

```powershell
cd mobile/android
.\scripts\install-debug.ps1
```

This requires `adb` from Android Platform Tools.

## Known Blockers In This Shell

- Java/JDK is not on PATH.
- Gradle is not on PATH.
- Android SDK path is not configured through `ANDROID_HOME` or `ANDROID_SDK_ROOT`.
- `adb` is not on PATH.
- Bubblewrap is not on PATH.

Because those tools are missing, Gradle sync/build cannot be completed in this shell yet.

## Next Setup Steps

1. Install Android Studio.
2. Install Android SDK Platform 36 and Build Tools.
3. Install or configure JDK 17.
4. Add Android SDK Platform Tools to PATH for `adb`.
5. Add a Gradle wrapper or install Gradle.
6. Run `mobile/android/scripts/build-debug.ps1`.
7. Test the debug APK on an emulator/device.
8. Decide final signing strategy before creating `assetlinks.json` or switching to TWA.