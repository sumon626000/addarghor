param(
    [switch]$RunApp,
    [string]$Device = 'emulator-5554',
    [switch]$PhysicalPhone,
    [string]$Adb = 'adb',
    [string]$Flutter = 'flutter',
    [string]$ApiPort = $(if ($env:ADDAR_API_PORT) { $env:ADDAR_API_PORT } else { '8080' })
)
$ErrorActionPreference = 'Stop'
$env:ADDAR_API_PORT = $ApiPort

function Invoke-Checked([string]$Program, [string[]]$Arguments) {
    & $Program @Arguments
    if ($LASTEXITCODE -ne 0) { throw "$Program exited with code $LASTEXITCODE" }
}

Push-Location (Split-Path -Parent $PSScriptRoot)
try {
    if (!(Test-Path 'api/.env')) {
        $config = Get-Content -Raw 'api/.env.example'
        $dbSecret = [guid]::NewGuid().ToString('N')
        $storageSecret = [guid]::NewGuid().ToString('N')
        $reverbSecret = [guid]::NewGuid().ToString('N')
        $config = $config -replace '(?m)^(DB_PASSWORD|POSTGRES_PASSWORD)=[^\r\n]*', ('${1}=' + $dbSecret)
        $config = $config -replace '(?m)^(AWS_SECRET_ACCESS_KEY|MINIO_ROOT_PASSWORD)=[^\r\n]*', ('${1}=' + $storageSecret)
        $config = $config -replace '(?m)^REVERB_APP_SECRET=[^\r\n]*', ('REVERB_APP_SECRET=' + $reverbSecret)
        [IO.File]::WriteAllText((Join-Path (Get-Location) 'api/.env'), $config)
    }

    Invoke-Checked docker @('compose', 'build', 'api')
    Invoke-Checked docker @('compose', 'build', 'minio')
    Invoke-Checked docker @('compose', 'up', '-d', '--wait', 'postgres', 'redis', 'mailpit', 'minio')
    Invoke-Checked docker @('compose', 'run', '--rm', '--no-deps', 'api', 'composer', 'install', '--no-interaction', '--prefer-dist')
    if (Select-String -Path 'api/.env' -Pattern '^APP_KEY=\s*$' -Quiet) {
        Invoke-Checked docker @('compose', 'run', '--rm', '--no-deps', 'api', 'php', 'artisan', 'key:generate')
    }
    Invoke-Checked docker @('compose', 'run', '--rm', '--no-deps', 'api', 'php', 'artisan', 'migrate', '--force')
    Invoke-Checked docker @('compose', 'up', '-d', 'api', 'reverb', 'queue')

    if ($RunApp) {
        $apiHost = '10.0.2.2'
        if ($PhysicalPhone) {
            Invoke-Checked $Adb @('-s', $Device, 'reverse', "tcp:$ApiPort", "tcp:$ApiPort")
            $apiHost = '127.0.0.1'
        }
        Push-Location 'app'
        try {
            Invoke-Checked $Flutter @('run', '--flavor', 'dev', '-d', $Device, "--dart-define=API_BASE_URL=http://${apiHost}:$ApiPort")
        } finally { Pop-Location }
    }
} finally { Pop-Location }
