# Run AFTER pulling the root-layout commit, before composer install.
# Copies local data; does not delete, overwrite conflicting files, or change MySQL.
param(
    [string]$LegacyRoot = (Join-Path $PSScriptRoot '..\backend')
)
$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$oldEnv = Join-Path $LegacyRoot '.env'
$newEnv = Join-Path $root '.env'

function Check-TcoEnv([string]$File) {
    $db = @(Get-Content -LiteralPath $File | Where-Object { $_ -match '^\s*DB_DATABASE\s*=' })
    if ($db.Count -ne 1 -or $db[0] -notmatch '^\s*DB_DATABASE\s*=\s*(?:"tco_toyota"|''tco_toyota''|tco_toyota)\s*(?:#.*)?$') {
        throw 'DB_DATABASE is not uniquely set to tco_toyota. Check the existing .env without altering APP_KEY.'
    }
}

function Copy-SafeFile([string]$Source, [string]$Target) {
    if (Test-Path -LiteralPath $Target) {
        if (!(Test-Path -LiteralPath $Target -PathType Leaf) -or
            (Get-FileHash -LiteralPath $Source).Hash -ne (Get-FileHash -LiteralPath $Target).Hash) {
            throw "Conflicting file (no overwrite): $Target"
        }
        return
    }
    $parent = Split-Path -Parent $Target
    if (!(Test-Path -LiteralPath $parent)) { New-Item -ItemType Directory -Path $parent -Force | Out-Null }
    Copy-Item -LiteralPath $Source -Destination $Target
}

if (Test-Path -LiteralPath $oldEnv -PathType Leaf) {
    Check-TcoEnv $oldEnv
    Copy-SafeFile $oldEnv $newEnv
} elseif (!(Test-Path -LiteralPath $newEnv -PathType Leaf)) {
    throw 'Existing .env was not found. Restore your backup first. Do not generate a new APP_KEY.'
}
Check-TcoEnv $newEnv

# Preserve the existing dependency lock, if the old installation has one.
$oldLock = Join-Path $LegacyRoot 'composer.lock'
if (Test-Path -LiteralPath $oldLock -PathType Leaf) {
    Copy-SafeFile $oldLock (Join-Path $root 'composer.lock')
}

foreach ($relative in @('storage\app', 'storage\framework\sessions')) {
    $sourceDir = Join-Path $LegacyRoot $relative
    if (!(Test-Path -LiteralPath $sourceDir -PathType Container)) { continue }
    $sourceDir = (Resolve-Path -LiteralPath $sourceDir).Path.TrimEnd('\', '/')
    $targetDir = Join-Path $root $relative
    foreach ($file in Get-ChildItem -LiteralPath $sourceDir -File -Force -Recurse) {
        if ($file.Name -eq '.gitignore') { continue }
        $suffix = $file.FullName.Substring($sourceDir.Length + 1)
        Copy-SafeFile $file.FullName (Join-Path $targetDir $suffix)
    }
}
Write-Host 'Existing TCO configuration, media and file sessions copied without deleting the old files.'
Write-Host 'Next: composer install; php artisan config:clear; php artisan migrate; php artisan optimize:clear.'
Write-Host 'Keep the old folder until you verify the website, admin login and existing images.'
