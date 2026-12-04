$ErrorActionPreference = 'Stop'

$root = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$theme = Join-Path $root 'wp-content\themes\vanregen'
$manifest = Join-Path $theme 'assets\dist\.vite\manifest.json'
$plugin = Join-Path $root 'wp-content\plugins\vanregen-content\vanregen-content.php'

if (-not (Test-Path $manifest)) {
    throw 'Missing Vite manifest. Run npm.cmd run build in the theme directory.'
}

$entry = Get-Content $manifest -Raw | ConvertFrom-Json
$bundle = $entry.'index.html'
if (-not $bundle.file) {
    throw 'The Vite manifest has no index.html JavaScript entry.'
}

$required = @((Join-Path $theme ("assets\dist\" + $bundle.file)))
$required += $bundle.css | ForEach-Object { Join-Path $theme ("assets\dist\" + $_) }
foreach ($path in $required) {
    if (-not (Test-Path $path)) {
        throw "Missing production asset: $path"
    }
}

& 'php.exe' -l $plugin
if ($LASTEXITCODE -ne 0) {
    throw 'The custom content plugin failed PHP lint.'
}

$forbidden = rg -n "http://localhost|https?://api\.vanregen\.admin" `
    (Join-Path $root 'wp-content\themes\vanregen') `
    (Join-Path $root 'wp-content\plugins\vanregen-content') `
    --glob '*.{php,js,ts,tsx,css,html}'
if ($LASTEXITCODE -eq 0 -and $forbidden) {
    throw "Local-only URLs remain in deployable code:`n$forbidden"
}

Write-Host 'Deployment checks passed.' -ForegroundColor Green
