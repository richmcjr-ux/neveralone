# Never Alone Android App

This is the initial Google Play Android foundation for Never Alone Gaming.

## App

- App name: Never Alone Gaming
- Package/application ID: com.neveralonegaming.app
- Primary URL: https://neveralonegaming.com/app/
- Current implementation: minimal secure Android WebView wrapper
- Preferred future path: TWA/Bubblewrap once the release signing fingerprint and Digital Asset Links are finalized

## Why WebView first

A Trusted Web Activity is still the preferred Play-ready destination for a PWA-style app, but it needs a valid Digital Asset Links connection between the Android package/signing certificate and neveralonegaming.com. The release signing fingerprint is not finalized yet, and Bubblewrap/Android tooling is not available in this shell. This WebView foundation gives the project a small buildable Android baseline without adding unnecessary permissions or production secrets.

## Build commands

From `mobile/android/`:

```powershell
.\scripts\build-debug.ps1
.\scripts\build-release-bundle.ps1
.\scripts\install-debug.ps1
.\scripts\clean.ps1
```

If a Gradle wrapper is added later, the scripts will use it automatically. Otherwise they require `gradle` on PATH.

## Permissions

The only Android permission declared is:

- `android.permission.INTERNET`

Do not add camera, microphone, contacts, location, storage, notification, or other sensitive permissions unless a later approved feature truly requires them.

## Generated files

Do not commit generated APK/AAB/build outputs, local SDK files, or signing keys.