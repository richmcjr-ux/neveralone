[CmdletBinding()]
param(
    [switch] $AttemptDebugBuild
)

$ErrorActionPreference = 'Continue'
$Script:MissingRequired = $false
$Script:Warnings = @()
$ScriptRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$AndroidRoot = Split-Path -Parent $ScriptRoot
$TargetSdk = '36'

function Write-Check {
    param(
        [string] $Name,
        [bool] $Ok,
        [string] $Detail = '',
        [bool] $Required = $true
    )

    $label = if ($Ok) { '[OK]' } elseif ($Required) { '[MISSING]' } else { '[WARN]' }
    $line = "$label $Name"
    if ($Detail) {
        $line += ": $Detail"
    }

    Write-Host $line

    if (-not $Ok) {
        if ($Required) {
            $Script:MissingRequired = $true
        } else {
            $Script:Warnings += $Name
        }
    }
}

function Get-CommandPath {
    param([string] $Name)
    $command = Get-Command $Name -ErrorAction SilentlyContinue
    if ($command) {
        return $command.Source
    }
    return $null
}

function Get-AndroidSdkPath {
    $candidates = @()
    if ($env:ANDROID_HOME) { $candidates += $env:ANDROID_HOME }
    if ($env:ANDROID_SDK_ROOT) { $candidates += $env:ANDROID_SDK_ROOT }
    if ($env:LOCALAPPDATA) { $candidates += (Join-Path $env:LOCALAPPDATA 'Android\Sdk') }

    foreach ($candidate in $candidates | Select-Object -Unique) {
        if ($candidate -and (Test-Path -LiteralPath $candidate -PathType Container)) {
            return (Resolve-Path -LiteralPath $candidate).ProviderPath
        }
    }

    return $null
}

Write-Host 'Never Alone Android Tool Verification'
Write-Host "Android project: $AndroidRoot"
Write-Host ''

$appFolder = Join-Path $AndroidRoot 'app'
Write-Check 'Android app folder' (Test-Path -LiteralPath $appFolder -PathType Container) $appFolder
Write-Check 'settings.gradle' (Test-Path -LiteralPath (Join-Path $AndroidRoot 'settings.gradle') -PathType Leaf) (Join-Path $AndroidRoot 'settings.gradle')
Write-Check 'app/build.gradle' (Test-Path -LiteralPath (Join-Path $appFolder 'build.gradle') -PathType Leaf) (Join-Path $appFolder 'build.gradle')
Write-Check 'AndroidManifest.xml' (Test-Path -LiteralPath (Join-Path $appFolder 'src\main\AndroidManifest.xml') -PathType Leaf) (Join-Path $appFolder 'src\main\AndroidManifest.xml')

$javaPath = Get-CommandPath 'java'
if ($javaPath) {
    $javaVersion = (& java -version 2>&1 | Select-Object -First 1) -join ''
    Write-Check 'Java/JDK' $true "$javaPath ($javaVersion)"
} else {
    Write-Check 'Java/JDK' $false 'Install JDK 17 or Android Studio bundled JDK and add java to PATH.'
}

$gradleWrapper = Join-Path $AndroidRoot 'gradlew.bat'
$gradleWrapperUnix = Join-Path $AndroidRoot 'gradlew'
$hasWrapper = (Test-Path -LiteralPath $gradleWrapper -PathType Leaf) -or (Test-Path -LiteralPath $gradleWrapperUnix -PathType Leaf)
$gradlePath = Get-CommandPath 'gradle'
if ($hasWrapper) {
    Write-Check 'Gradle wrapper' $true $gradleWrapper
} elseif ($gradlePath) {
    $gradleVersion = (& gradle --version 2>$null | Select-String -Pattern '^Gradle ' | Select-Object -First 1).ToString()
    Write-Check 'Gradle CLI' $true "$gradlePath $gradleVersion"
} else {
    Write-Check 'Gradle or Gradle wrapper' $false 'Install Gradle or add a Gradle wrapper in mobile/android/.'
}

$sdkPath = Get-AndroidSdkPath
Write-Check 'Android SDK path' ([bool] $sdkPath) ($(if ($sdkPath) { $sdkPath } else { 'Install Android Studio SDK and set ANDROID_HOME or ANDROID_SDK_ROOT.' }))

if ($sdkPath) {
    $platformPath = Join-Path $sdkPath "platforms\android-$TargetSdk"
    Write-Check "Android platform SDK android-$TargetSdk" (Test-Path -LiteralPath $platformPath -PathType Container) $platformPath

    $buildToolsRoot = Join-Path $sdkPath 'build-tools'
    $buildTools = @()
    if (Test-Path -LiteralPath $buildToolsRoot -PathType Container) {
        $buildTools = Get-ChildItem -LiteralPath $buildToolsRoot -Directory | Sort-Object Name -Descending
    }
    $targetBuildTools = $buildTools | Where-Object { $_.Name -like "$TargetSdk*" } | Select-Object -First 1
    $anyBuildTools = $buildTools | Select-Object -First 1
    Write-Check 'Android build tools' ([bool] ($targetBuildTools -or $anyBuildTools)) ($(if ($targetBuildTools) { $targetBuildTools.FullName } elseif ($anyBuildTools) { $anyBuildTools.FullName } else { "Install Android SDK Build Tools for API $TargetSdk." }))

    $adbFromSdk = Join-Path $sdkPath 'platform-tools\adb.exe'
    if (Test-Path -LiteralPath $adbFromSdk -PathType Leaf) {
        Write-Check 'adb' $true $adbFromSdk
    } else {
        $adbPath = Get-CommandPath 'adb'
        Write-Check 'adb' ([bool] $adbPath) ($(if ($adbPath) { $adbPath } else { 'Install Android SDK Platform Tools.' }))
    }
} else {
    Write-Check "Android platform SDK android-$TargetSdk" $false "Install platforms;android-$TargetSdk with Android SDK Manager."
    Write-Check 'Android build tools' $false 'Install Android SDK Build Tools with Android SDK Manager.'
    Write-Check 'adb' $false 'Install Android SDK Platform Tools.'
}

$canAttemptDebugBuild = (Test-Path -LiteralPath $appFolder -PathType Container) -and ($javaPath -ne $null) -and ($hasWrapper -or $gradlePath) -and ($sdkPath -ne $null)
Write-Check 'Debug build command can be attempted' $canAttemptDebugBuild ($(if ($canAttemptDebugBuild) { 'Run scripts/build-debug.ps1 or gradle :app:assembleDebug.' } else { 'Install missing tools above first.' })) -Required:$false

Write-Host ''
if ($AttemptDebugBuild) {
    if (-not $canAttemptDebugBuild) {
        Write-Host '[MISSING] Debug build was requested but required tools are missing.'
        exit 1
    }

    Push-Location $AndroidRoot
    try {
        if ($hasWrapper) {
            & .\gradlew.bat :app:assembleDebug
        } else {
            & gradle :app:assembleDebug
        }
    } finally {
        Pop-Location
    }
}

if ($Script:MissingRequired) {
    Write-Host 'Required Android build tools are missing. Nothing was installed automatically.'
    Write-Host 'Install Android Studio, JDK 17, Android SDK Platform 36, Build Tools, Platform Tools, and Gradle or a Gradle wrapper.'
    exit 1
}

Write-Host 'Android tool verification passed.'
exit 0