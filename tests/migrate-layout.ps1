$ErrorActionPreference = 'Stop'
$testRoot = Join-Path ([System.IO.Path]::GetTempPath()) ('tco-layout-' + [guid]::NewGuid())
try {
    $legacy = Join-Path $testRoot 'backend'
    $scriptDir = Join-Path $testRoot 'scripts'
    $oldMedia = Join-Path $legacy 'storage/app/private/media'
    $oldSessions = Join-Path $legacy 'storage/framework/sessions'
    foreach ($dir in @($scriptDir, $oldMedia, $oldSessions)) {
        New-Item -ItemType Directory -Path $dir -Force | Out-Null
    }
    $script = Join-Path $scriptDir 'migrate-laragon-layout.ps1'
    Copy-Item (Join-Path $PSScriptRoot '../scripts/migrate-laragon-layout.ps1') $script
    $envFile = Join-Path $legacy '.env'
    Set-Content -LiteralPath $envFile -Value @('APP_ENV=local','APP_KEY=test-key','DB_DATABASE=tco_toyota')
    Set-Content -LiteralPath (Join-Path $oldMedia 'test.png') -Value 'test media'
    Set-Content -LiteralPath (Join-Path $oldSessions 'test-session') -Value 'test session'
    Set-Content -LiteralPath (Join-Path $legacy 'composer.lock') -Value 'test lock'
    & $script -LegacyRoot $legacy
    & $script -LegacyRoot $legacy
    foreach ($relative in @('.env','composer.lock','storage/app/private/media/test.png','storage/framework/sessions/test-session')) {
        $source = Join-Path $legacy $relative
        $target = Join-Path $testRoot $relative
        if (!(Test-Path -LiteralPath $source) -or !(Test-Path -LiteralPath $target) -or
            (Get-FileHash -LiteralPath $source).Hash -ne (Get-FileHash -LiteralPath $target).Hash) {
            throw "Migration did not preserve $relative"
        }
    }
    $targetMedia = Join-Path $testRoot 'storage/app/private/media/test.png'
    Set-Content -LiteralPath $targetMedia -Value 'local change'
    $blocked = $false
    try { & $script -LegacyRoot $legacy } catch { $blocked = $_.Exception.Message -like 'Conflicting file*' }
    if (!$blocked -or (Get-Content -LiteralPath $targetMedia) -ne 'local change') {
        throw 'Migration must reject rather than overwrite conflicting media.'
    }
    Set-Content -LiteralPath $envFile -Value 'DB_DATABASE=project_fleet_hk_db'
    $blocked = $false
    try { & $script -LegacyRoot $legacy } catch { $blocked = $_.Exception.Message -like 'DB_DATABASE*' }
    if (!$blocked) { throw 'Migration must reject a non-TCO database.' }
    Write-Host 'PASS: legacy configuration, media, sessions and lock preserved; rerun safe; conflicts and wrong database rejected.'
} finally {
    if (Test-Path -LiteralPath $testRoot) { Remove-Item -LiteralPath $testRoot -Recurse -Force }
}
