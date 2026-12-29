#Requires -Version 5.1
<#
.SYNOPSIS
  Finish installing mPDF when `composer install` times out on large GitHub ZIPs.

.DESCRIPTION
  Uses curl.exe resume (-C -) to download the official mPDF v8.2.6 archive, extracts it
  into vendor/mpdf/mpdf, then runs `composer dump-autoload`.

  Run from this folder (the addon root), e.g.:
    cd C:\wamp64\www\hmis.com\wp-content\plugins\educare-results-emailer-mpdf-addon
    powershell -ExecutionPolicy Bypass -File .\install-mpdf-resume.ps1
#>
$ErrorActionPreference = 'Stop'
$PluginRoot = $PSScriptRoot
Set-Location $PluginRoot

$MpdfUrl = 'https://github.com/mpdf/mpdf/archive/refs/tags/v8.2.6.zip'
$ZipPath = Join-Path $PluginRoot 'mpdf-8.2.6-download.zip'
$ExtractRoot = Join-Path $PluginRoot 'mpdf-8.2.6-extract'
$TargetDir = Join-Path $PluginRoot 'vendor\mpdf\mpdf'

if (Test-Path (Join-Path $TargetDir 'src\Mpdf.php')) {
    Write-Host 'mPDF already present at vendor\mpdf\mpdf — running composer dump-autoload only.'
    composer dump-autoload -o --no-dev
    exit 0
}

Write-Host 'Installing other Composer packages first (if needed)...'
composer install --no-dev --prefer-dist 2>$null
if (-not (Test-Path (Join-Path $PluginRoot 'vendor\autoload.php'))) {
    Write-Error 'vendor\autoload.php missing. Fix composer install for non-mpdf packages first.'
    exit 1
}

Write-Host 'Downloading mPDF with curl resume (safe to re-run if it stops)...'
$attempt = 0
while ($true) {
    $attempt++
    # -C - resumes partial download; repeat until curl exits 0
    & curl.exe -L --connect-timeout 60 --retry 5 --retry-delay 10 --max-time 0 -C - -o $ZipPath $MpdfUrl
    if ($LASTEXITCODE -eq 0) { break }
    Write-Host "curl failed (exit $LASTEXITCODE), attempt $attempt — retrying in 15s..."
    Start-Sleep -Seconds 15
}

if (-not (Test-Path $ZipPath) -or ((Get-Item $ZipPath).Length -lt 1MB)) {
    Write-Error 'Download looks too small or missing. Delete mpdf-8.2.6-download.zip and try again.'
    exit 1
}

if (Test-Path $ExtractRoot) { Remove-Item -Recurse -Force $ExtractRoot }
New-Item -ItemType Directory -Path $ExtractRoot | Out-Null
Expand-Archive -LiteralPath $ZipPath -DestinationPath $ExtractRoot -Force

$Inner = Join-Path $ExtractRoot 'mpdf-8.2.6'
if (-not (Test-Path $Inner)) {
    Write-Error "Expected folder not found: $Inner (archive layout may have changed)."
    exit 1
}

$Parent = Split-Path $TargetDir -Parent
if (-not (Test-Path $Parent)) { New-Item -ItemType Directory -Path $Parent | Out-Null }
if (Test-Path $TargetDir) { Remove-Item -Recurse -Force $TargetDir }
Move-Item -Path $Inner -Destination $TargetDir

Remove-Item -Recurse -Force $ExtractRoot -ErrorAction SilentlyContinue
Remove-Item -Force $ZipPath -ErrorAction SilentlyContinue

Write-Host 'Regenerating Composer autoload...'
composer dump-autoload -o --no-dev

if (Test-Path (Join-Path $TargetDir 'src\Mpdf.php')) {
    Write-Host 'Done. Reload WordPress admin: Educare -> mPDF Settings.'
    exit 0
}
Write-Error 'mPDF still not found under vendor\mpdf\mpdf after install.'
exit 1
