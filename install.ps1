# MALOY VCommerce local deployment — Maloy Roy Orko / Web Security Insights
# Requires PowerShell 7+ and Docker Desktop Linux containers.
param([ValidateSet('install','configure','start','stop','status','update')][string]$Action='install')
$ErrorActionPreference='Stop'
Set-StrictMode -Version Latest
Push-Location -LiteralPath $PSScriptRoot
try {
    function New-Secret {
        $bytes = [byte[]]::new(32)
        [System.Security.Cryptography.RandomNumberGenerator]::Fill($bytes)
        return [Convert]::ToHexString($bytes).ToLowerInvariant()
    }
    function Initialize-Config {
        if (Test-Path -LiteralPath '.env') {
            $item = Get-Item -Force -LiteralPath '.env'
            if ($item.PSIsContainer -or ($item.Attributes -band [IO.FileAttributes]::ReparsePoint)) { throw 'Refusing non-regular .env.' }
            Write-Host 'Existing configuration preserved.'
            return
        }
        $lines = @('APP_NAME="MALOY VCommerce"','APP_ENV=local','APP_DEBUG=false','APP_URL=http://127.0.0.1:8080',"APP_KEY=$(New-Secret)",'APP_TIMEZONE=UTC','LOG_LEVEL=info','DB_CONNECTION=mysql','DB_HOST=mysql','DB_PORT=3306','DB_DATABASE=maloy_vcommerce','DB_USERNAME=maloy_vcommerce',"DB_PASSWORD=$(New-Secret)","MYSQL_ROOT_PASSWORD=$(New-Secret)",'CHECKOUT_TEST_PAYMENTS=false','OIDC_ENABLED=false','OIDC_ISSUER=http://127.0.0.1:8080','DOCUMENT_RENDERER=local',"DOCUMENT_SERVICE_TOKEN=$(New-Secret)")
        $stream = [IO.File]::Open((Join-Path $PWD.Path '.env'),[IO.FileMode]::CreateNew,[IO.FileAccess]::Write,[IO.FileShare]::None)
        try {
            $bytes = [Text.UTF8Encoding]::new($false).GetBytes(($lines -join "`n") + "`n")
            $stream.Write($bytes,0,$bytes.Length)
        } finally { $stream.Dispose() }
        Write-Host 'Created local configuration. Keep this directory private to your Windows account.'
    }
    function Invoke-Docker([string[]]$Arguments) {
        & docker @Arguments
        if ($LASTEXITCODE -ne 0) { throw 'Docker command failed.' }
    }
    if ($Action -eq 'configure') { Initialize-Config; return }
    Get-Command docker -ErrorAction Stop | Out-Null
    Invoke-Docker @('compose','version')
    & docker info --format '{{.ServerVersion}}'
    if ($LASTEXITCODE -ne 0) { throw 'Start Docker Desktop first.' }
    if ($Action -eq 'install') { Initialize-Config }
    if (!(Test-Path -LiteralPath '.env' -PathType Leaf)) { throw 'Run install first.' }
    $item = Get-Item -Force -LiteralPath '.env'
    if ($item.Attributes -band [IO.FileAttributes]::ReparsePoint) { throw 'Refusing linked .env.' }
    $base = @('compose','--env-file','.env','-f','docker-compose.yml','--project-directory',$PWD.Path,'-p','maloy-vcommerce')
    switch ($Action) {
        { $_ -in 'install','update','start' } {
            Invoke-Docker ($base + @('config','--quiet'))
            $up = @('up','-d','--wait','--wait-timeout','120')
            if ($Action -ne 'start') { $up += '--build' }
            Invoke-Docker ($base + $up + @('mysql','app','nginx'))
            Invoke-Docker ($base + @('exec','-T','app','php','bin/migrate.php'))
            Invoke-Docker ($base + @('exec','-T','app','php','bin/seed-roles.php'))
            if ($Action -eq 'install') { Invoke-Docker ($base + @('exec','-T','app','php','bin/seed-catalogue.php')) }
            $ready = $false
            for ($i=0; $i -lt 20; $i++) {
                try { $response = Invoke-WebRequest -Uri 'http://127.0.0.1:8080/health/ready' -NoProxy -TimeoutSec 3 -MaximumRedirection 0; if ($response.StatusCode -eq 200) { $ready = $true; break } } catch {}
                Start-Sleep -Seconds 1
            }
            if (!$ready) { throw 'Readiness check failed; inspect local Compose logs.' }
            Write-Host 'Ready: http://127.0.0.1:8080/'
        }
        'stop' { Invoke-Docker ($base + @('--profile','checkout-worker','--profile','document-service','stop')) }
        'status' { Invoke-Docker ($base + @('--profile','checkout-worker','--profile','document-service','ps')) }
    }
} finally { Pop-Location }
