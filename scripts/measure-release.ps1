[CmdletBinding()]
param(
    [string] $ApkPath,
    [string] $HealthUrl,
    [ValidateRange(5, 100)][int] $Requests = 25
)

$ErrorActionPreference = 'Stop'
if (-not $ApkPath -and -not $HealthUrl) { throw 'Supply an APK path, a health endpoint, or both.' }
$result = [ordered]@{ TimestampUtc = [DateTime]::UtcNow.ToString('o') }
if ($ApkPath) {
    $apk = Get-Item -LiteralPath $ApkPath
    if ($apk.PSIsContainer -or $apk.Extension -ne '.apk') { throw 'The artifact must be an APK.' }
    $result.Apk = [ordered]@{
        File = $apk.Name
        Bytes = $apk.Length
        MegabytesDecimal = [math]::Round($apk.Length / 1000000, 3)
        Passes25MB = $apk.Length -lt 25000000
        Sha256 = (Get-FileHash -LiteralPath $apk.FullName -Algorithm SHA256).Hash.ToLowerInvariant()
    }
}

if ($HealthUrl) {
    $uri = $null
    if (-not [Uri]::TryCreate($HealthUrl, [UriKind]::Absolute, [ref]$uri) -or
        $uri.AbsolutePath -ne '/api/v1/health' -or $uri.UserInfo -or $uri.Query -or $uri.Fragment -or
        ($uri.Scheme -ne 'https' -and -not ($uri.Scheme -eq 'http' -and $uri.IsLoopback))) {
        throw 'Supply the API health URL over HTTPS or local loopback HTTP.'
    }
    $samples = for ($index = 0; $index -le $Requests; $index++) {
        $watch = [Diagnostics.Stopwatch]::StartNew()
        $response = Invoke-WebRequest -Uri $uri -UseBasicParsing -TimeoutSec 10 -MaximumRedirection 0
        $watch.Stop()
        if ([int]$response.StatusCode -ne 200) { throw 'The health endpoint did not return HTTP 200.' }
        if ($index -gt 0) { [math]::Round($watch.Elapsed.TotalMilliseconds, 2) }
    }
    $sorted = @($samples | Sort-Object)
    $half = [int][math]::Floor($sorted.Count / 2)
    $median = if ($sorted.Count % 2) { $sorted[$half] } else { ($sorted[$half - 1] + $sorted[$half]) / 2 }
    $result.Health = [ordered]@{
        Requests = $sorted.Count
        WarmupRequestsExcluded = 1
        MedianMilliseconds = [math]::Round($median, 2)
        P95Milliseconds = $sorted[[int][math]::Ceiling($sorted.Count * 0.95) - 1]
        Passes200ms = $median -lt 200
        Scope = 'Sequential client-observed HTTP health latency'
    }
}
[pscustomobject]$result | ConvertTo-Json -Depth 5
