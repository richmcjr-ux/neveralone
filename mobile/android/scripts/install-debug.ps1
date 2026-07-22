$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $PSScriptRoot
$Apk = Join-Path $Root 'app\build\outputs\apk\debug\app-debug.apk'
if (-not (Test-Path -LiteralPath $Apk)) {
    throw "Debug APK not found at $Apk. Run scripts/build-debug.ps1 first."
}
if (-not (Get-Command adb -ErrorAction SilentlyContinue)) {
    throw 'adb is not installed or not on PATH. Install Android Platform Tools.'
}
& adb install -r $Apk