# Native Windows Docker Desktop acceptance — M18.3

Credit to: Maloy Roy Orko — Web Security Insights.

**Status: awaiting execution on Windows.** Windows CI has passed script syntax and configuration generation/preservation, not the Docker Desktop runtime. Use a disposable newly extracted candidate with no existing VCommerce instance; the fixed Compose project name and persistent volumes are shared if you run multiple copies. Do not delete existing volumes, and use only synthetic data.

## 1. Prerequisites and checksum

Follow [INSTALLATION.md](INSTALLATION.md) to download the verified candidate, check the inner SHA-256 and extract into a private directory. Open PowerShell 7 in the project root with Docker Desktop running in Linux-container mode.

```powershell
$PSVersionTable.PSVersion
docker compose version
docker info --format '{{.OSType}}'
```

The Docker engine type must be `linux` and port 8080 must be available. Do not change the bind address.

## 2. Fresh installation and health

```powershell
pwsh -File .\install.ps1 configure
$before = (Get-FileHash .\.env -Algorithm SHA256).Hash
pwsh -File .\install.ps1 install
if ($LASTEXITCODE -ne 0) { throw 'Installation failed' }
pwsh -File .\install.ps1 status
(Invoke-WebRequest -Uri 'http://127.0.0.1:8080/health/live' -NoProxy).StatusCode
(Invoke-WebRequest -Uri 'http://127.0.0.1:8080/health/ready' -NoProxy).StatusCode
(Invoke-RestMethod -Uri 'http://127.0.0.1:8080/api/v1/catalogue/products' -NoProxy).total
if ((Get-FileHash .\.env -Algorithm SHA256).Hash -ne $before) { throw 'Configuration changed' }
```

Expected: application and MySQL running, both status codes 200, three catalogue products on a fresh database, unchanged configuration. Visit the storefront, catalogue and training dashboard in your browser. Check Docker Desktop's published ports: only Nginx 127.0.0.1:8080; no MySQL or worker host ports.

## 3. Lifecycle and migration replay

```powershell
pwsh -File .\install.ps1 stop
if ($LASTEXITCODE -ne 0) { throw 'Stop failed' }
pwsh -File .\install.ps1 start
if ($LASTEXITCODE -ne 0) { throw 'Start failed' }
pwsh -File .\install.ps1 update
if ($LASTEXITCODE -ne 0) { throw 'Update failed' }
docker compose -p maloy-vcommerce exec -T app php bin/migrate.php
(Invoke-WebRequest -Uri 'http://127.0.0.1:8080/health/ready' -NoProxy).StatusCode
(Invoke-RestMethod -Uri 'http://127.0.0.1:8080/api/v1/catalogue/products' -NoProxy).total
if ((Get-FileHash .\.env -Algorithm SHA256).Hash -ne $before) { throw 'Configuration changed' }
```

Expected: stop/start/update exit zero, migration replay reports no pending migrations, readiness 200, the same catalogue total, unchanged configuration. No automatic destructive reset is necessary.

## 4. Acceptance record

Record the candidate commit and inner ZIP hash, Windows version, PowerShell version, Docker Desktop and Compose versions, actual pass/fail of each checkpoint, and any error messages. Never include the contents of .env, mailbox files, cookies, tokens, database dumps or private keys. Stop the instance when finished using the documented stop action.

| Check | Actual result |
|---|---|
| Inner ZIP SHA-256 | Not run |
| Linux-container engine | Not run |
| Installation and migrations | Not run |
| Health and catalogue | Not run |
| Loopback-only publishing | Not run |
| Configuration preservation | Not run |
| Stop/start/update and migration replay | Not run |
| Persistent catalogue | Not run |

Stable release publication is gated by a successful record from this environment. A configuration-only CI result is not a substitute.
