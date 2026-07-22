$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $PSScriptRoot
Push-Location $Root
try {
    if (Test-Path -LiteralPath '.\gradlew.bat') {
        & .\gradlew.bat :app:assembleDebug
    } elseif (Get-Command gradle -ErrorAction SilentlyContinue) {
        & gradle :app:assembleDebug
    } else {
        throw 'Gradle is not installed and no Gradle wrapper is present. Install Android Studio/Gradle or add a Gradle wrapper.'
    }
} finally {
    Pop-Location
}