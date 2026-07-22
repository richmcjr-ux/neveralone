# Never Alone Local Android Setup

This guide prepares a Windows machine to build and test the Never Alone Android app locally.

## Project

- Android folder: `mobile/android/`
- App name: `Never Alone Gaming`
- Package name: `com.neveralonegaming.app`
- App URL: `https://neveralonegaming.com/app/`
- Current implementation: secure WebView wrapper
- Play upload: not part of local setup
- Release signing: later step

## 1. Install Android Studio

1. Download Android Studio from the official Android developer site.
2. Install Android Studio with the Android SDK, Emulator, and Platform Tools options selected.
3. Open Android Studio once so it can finish first-run setup.

## 2. Install or Configure JDK 17

Use one of these options:

- Android Studio bundled JDK, recommended for local Android builds.
- Temurin/OpenJDK 17 installed separately and added to PATH.

Verify in a new terminal:

```powershell
java -version
```

## 3. Install Android SDK Packages

In Android Studio:

1. Open SDK Manager.
2. Install Android SDK Platform 36.
3. Install Android SDK Build Tools.
4. Install Android SDK Platform-Tools.
5. Install Android Emulator.

Set one of these environment variables if your terminal cannot find the SDK:

```powershell
$env:ANDROID_HOME = "$env:LOCALAPPDATA\Android\Sdk"
$env:ANDROID_SDK_ROOT = "$env:LOCALAPPDATA\Android\Sdk"
```

For permanent setup, add those variables through Windows Environment Variables.

## 4. Install Gradle or Add a Gradle Wrapper

Current scripts support either:

- `gradle` on PATH, or
- a future Gradle wrapper at `mobile/android/gradlew.bat`

Verify:

```powershell
gradle --version
```

If Gradle is not installed, install Gradle or open the project in Android Studio and let it sync/build.

## 5. Verify Tooling

From the repo root:

```powershell
cd mobile/android
.\scripts\verify-android-tools.ps1
```

The script reports missing tools and does not install anything automatically.

## 6. Open the Project in Android Studio

Open this folder in Android Studio:

`mobile/android/`

Let Gradle sync finish. If prompted, use JDK 17.

## 7. Create an Emulator

1. Open Device Manager in Android Studio.
2. Create a Pixel emulator.
3. Choose a recent Android system image.
4. Start the emulator.

## 8. Build Debug APK

From `mobile/android/`:

```powershell
.\scripts\build-debug.ps1
```

Expected output:

`mobile/android/app/build/outputs/apk/debug/app-debug.apk`

## 9. Install Debug APK

With an emulator or Android device connected:

```powershell
.\scripts\install-debug.ps1
```

## 10. Build Release AAB For Testing

From `mobile/android/`:

```powershell
.\scripts\build-release-bundle.ps1
```

Expected output:

`mobile/android/app/build/outputs/bundle/release/app-release.aab`

Do not upload this to Google Play until signing, policy, store listing, and closed testing setup are ready.

## Safety Rules

Do not commit:

- APK files
- AAB files
- `build/` folders
- `.gradle/` folders
- `local.properties`
- keystore files
- signing passwords
- Play Console credentials
- production secrets

Release signing and Play upload come later, after explicit approval.