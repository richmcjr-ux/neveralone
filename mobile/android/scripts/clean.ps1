$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $PSScriptRoot
Push-Location $Root
try {
    if (Test-Path -LiteralPath '.\gradlew.bat') {
        & .\gradlew.bat clean
    } elseif (Get-Command gradle -ErrorAction SilentlyContinue) {
        & gradle clean
    } else {
        throw 'Gradle is not installed and no Gradle wrapper is present.'
    }
} finally {
    Pop-Location
}