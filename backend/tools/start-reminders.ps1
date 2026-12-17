param([string]$PhpPath = 'D:\AI\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe')
$ErrorActionPreference = 'Stop'
$taskBackend = [System.IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$taskArtisan = Join-Path $taskBackend 'artisan'
if (!(Test-Path -LiteralPath $PhpPath) -or !(Test-Path -LiteralPath $taskArtisan)) {
    throw 'PHP or backend entry point is missing.'
}
$taskOpenSsl = Join-Path (Split-Path -Parent $PhpPath) 'extras\ssl\openssl.cnf'
if (!$env:OPENSSL_CONF -and (Test-Path -LiteralPath $taskOpenSsl)) {
    $env:OPENSSL_CONF = $taskOpenSsl
}
Push-Location $taskBackend
try {
    @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!$app->environment('local') || !App\Reminders\Push::enabled()) exit(1);
'@ | & $PhpPath
    if ($LASTEXITCODE -ne 0) { throw 'Local Push is not configured. Run push:setup and push:status first.' }
    $taskExisting = Get-CimInstance Win32_Process -Filter "Name = 'php.exe'" | Where-Object {
        $_.CommandLine -and $_.CommandLine.Contains($taskArtisan) -and $_.CommandLine.Contains('schedule:work')
    }
    if ($taskExisting) { Write-Output 'Reminder worker is already running.'; return }
    $taskWorker = Start-Process -FilePath $PhpPath -ArgumentList @(('"' + $taskArtisan + '"'), 'schedule:work', '--no-interaction') -WorkingDirectory $taskBackend -WindowStyle Hidden -PassThru
    Write-Output ('Reminder worker started. PID: ' + $taskWorker.Id)
    Write-Output 'Keep this computer online. After a restart, run this script again.'
} finally { Pop-Location }
