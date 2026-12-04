[CmdletBinding()]
param(
    [ValidateSet('Direct', 'Play')][string] $Flavor = 'Direct',
    [switch] $Build,
    [string] $ApiOrigin,
    [string] $VersionName,
    [int] $VersionCode,
    [string] $OutputDirectory
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$app = Join-Path $root 'app'
$flavorName = $Flavor.ToLowerInvariant()
$signingNames = @('ADDAR_SIGNING_STORE', 'ADDAR_SIGNING_STORE_PASSWORD', 'ADDAR_SIGNING_ALIAS', 'ADDAR_SIGNING_KEY_PASSWORD')
$missingSigning = @($signingNames | Where-Object { [string]::IsNullOrWhiteSpace([Environment]::GetEnvironmentVariable($_)) })

if (-not $Build) {
    [pscustomobject]@{
        Flavor = $Flavor
        Artifact = $(if ($Flavor -eq 'Direct') { 'Signed APKs split by ABI' } else { 'Signed Play upload AAB' })
        SigningInputsPresent = $missingSigning.Count -eq 0
        MissingSigningVariableNames = $missingSigning
        BuildExecuted = $false
    }
    return
}

if ($missingSigning.Count -gt 0) {
    throw ('Missing signing inputs: ' + ($missingSigning -join ', '))
}
if (-not (Test-Path -LiteralPath $env:ADDAR_SIGNING_STORE -PathType Leaf)) {
    throw 'The signing store does not exist.'
}
$origin = $null
if (-not [Uri]::TryCreate($ApiOrigin, [UriKind]::Absolute, [ref]$origin) -or
    $origin.Scheme -ne 'https' -or $origin.AbsolutePath -ne '/' -or
    $origin.UserInfo -or $origin.Query -or $origin.Fragment) {
    throw 'Enter an HTTPS API origin with no path, credentials or query.'
}
if ($VersionName -notmatch '^\d+\.\d+\.\d+$' -or $VersionCode -lt 1 -or $VersionCode -gt 2100000000) {
    throw 'Use a numeric three-part version name and an Android version code between 1 and 2100000000.'
}
if ([string]::IsNullOrWhiteSpace($OutputDirectory)) {
    $OutputDirectory = Join-Path $env:LOCALAPPDATA "AddarGhor/releases/$VersionCode/$flavorName"
}
$destination = [IO.Path]::GetFullPath($OutputDirectory)
[IO.Directory]::CreateDirectory($destination) | Out-Null
$symbolDirectory = Join-Path $destination 'symbols'
$flutter = (Get-Command flutter.bat -ErrorAction Stop).Source
$apksigner = $null
$jarsigner = $null
if ($Flavor -eq 'Direct') {
    $sdk = if ($env:ANDROID_HOME) { $env:ANDROID_HOME } else { Join-Path $env:LOCALAPPDATA 'Android/Sdk' }
    $apksigner = Get-ChildItem -LiteralPath (Join-Path $sdk 'build-tools') -Directory |
        Where-Object { $_.Name -match '^\d+\.\d+\.\d+$' -and (Test-Path -LiteralPath (Join-Path $_.FullName 'apksigner.bat')) } |
        Sort-Object { [version]$_.Name } -Descending |
        ForEach-Object { Join-Path $_.FullName 'apksigner.bat' } |
        Select-Object -First 1
    if (-not $apksigner) { throw 'Android SDK build-tools with apksigner are required.' }
} else {
    $jarsigner = (Get-Command jarsigner.exe -ErrorAction Stop).Source
}

$flags = @(
    '--release', '--flavor', $flavorName, '--build-name', $VersionName,
    '--build-number', "$VersionCode", '--obfuscate', '--split-debug-info', $symbolDirectory,
    "--dart-define=API_BASE_URL=$($origin.GetLeftPart([UriPartial]::Authority))"
)
foreach ($name in @('FIREBASE_PROJECT_ID', 'FIREBASE_APP_ID', 'FIREBASE_API_KEY', 'FIREBASE_MESSAGING_SENDER_ID', 'REVERB_WS_URL')) {
    $value = [Environment]::GetEnvironmentVariable($name)
    if ($value) { $flags += "--dart-define=$name=$value" }
}

$started = [DateTime]::UtcNow
Push-Location -LiteralPath $app
try {
    if ($Flavor -eq 'Direct') {
        & $flutter build apk @flags --split-per-abi
    } else {
        & $flutter build appbundle @flags
    }
    if ($LASTEXITCODE -ne 0) { throw 'Flutter release build failed.' }
} finally {
    Pop-Location
}

if ($Flavor -eq 'Direct') {
    $artifacts = @(Get-ChildItem -LiteralPath (Join-Path $app 'build/app/outputs/flutter-apk') -File -Filter '*.apk' |
        Where-Object { $_.LastWriteTimeUtc -ge $started -and $_.Name -match 'direct' -and $_.Name -match 'release' })
    if (-not ($artifacts.Name -match 'arm64-v8a')) { throw 'The fresh Direct ARM64 artifact was not found.' }
    foreach ($artifact in $artifacts) {
        & $apksigner verify --verbose $artifact.FullName
        if ($LASTEXITCODE -ne 0) { throw "APK signature verification failed for $($artifact.Name)." }
    }
} else {
    $bundleDirectory = Join-Path $app 'build/app/outputs/bundle/playRelease'
    $artifacts = @(Get-ChildItem -LiteralPath $bundleDirectory -File -Filter '*.aab' | Where-Object LastWriteTimeUtc -ge $started)
    if ($artifacts.Count -ne 1) { throw 'Exactly one fresh Play AAB was expected.' }
    $verification = & $jarsigner '-J-Duser.language=en' -verify $artifacts[0].FullName 2>&1
    if ($LASTEXITCODE -ne 0 -or ($verification -join [Environment]::NewLine) -notmatch '(?im)^jar verified\.') {
        throw 'AAB signature verification failed.'
    }
}
$manifest = foreach ($artifact in $artifacts) {
    $target = Join-Path $destination $artifact.Name
    if (Test-Path -LiteralPath $target) { throw "The artifact already exists in the output directory: $($artifact.Name)" }
    Copy-Item -LiteralPath $artifact.FullName -Destination $target
    [pscustomobject]@{
        Name = $artifact.Name
        Bytes = $artifact.Length
        Sha256 = (Get-FileHash -LiteralPath $target -Algorithm SHA256).Hash.ToLowerInvariant()
        Under25MB = if ($Flavor -eq 'Direct') { $artifact.Length -lt 25000000 } else { $null }
    }
}
[pscustomobject]@{
    Flavor = $Flavor
    VersionName = $VersionName
    VersionCode = $VersionCode
    SignatureVerified = $true
    Artifacts = @($manifest)
} | ConvertTo-Json -Depth 5 | Set-Content -LiteralPath (Join-Path $destination 'artifacts.json') -Encoding utf8
Write-Output $destination
