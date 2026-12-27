# Installation — MALOY VCommerce 1.0.0
Credit to: Maloy Roy Orko — Web Security Insights.

This release candidate is a functional commerce application with defensive training and local synthetic fixtures. It is not an intentionally exploitable edition. Use only a disposable local environment.

## Download and verify

Download the [verified candidate ZIP and checksum](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52162886055/artifacts/17996717950) from GitHub Actions (an authenticated session may be required). The outer downloaded ZIP contains `MALOY-VCommerce-1.0.0.zip` and `SHA256SUMS.txt`. Extract the outer ZIP, verify the inner ZIP before extracting it, then open the resulting project directory. The artifact is attached to the verified commit `e46d881f279d5ac1650546d46ba25cac98d6d803`; newer documentation changes may appear in later CI artifacts. Actions artifacts have limited retention.

## Prerequisites

- Linux/Kali: Docker Engine with Compose v2, Bash, OpenSSL and curl. Use your distribution's supported Docker installation instructions. Start the Docker daemon and verify `docker info` and `docker compose version` before continuing. Docker installation itself is not performed by VCommerce.
- Windows: Docker Desktop running Linux containers (WSL2 recommended), PowerShell 7, extraction into your private user directory. Start Docker Desktop, wait until the engine is running, then check `docker info --format '{{.OSType}}'` (expected `linux`), `docker compose version`, and `$PSVersionTable.PSVersion` in PowerShell 7. Do not run two VCommerce installations concurrently.
- Allow Docker to download the PHP, MySQL and Nginx images on the first build. Port 8080 must be free. No live payment service is used.

Verify the inner archive against `SHA256SUMS.txt` before extraction.

Linux/Kali (from the outer archive's extracted directory):
```bash
sha256sum -c SHA256SUMS.txt
unzip MALOY-VCommerce-1.0.0.zip
cd MALOY-VCommerce-1.0.0
```

Windows PowerShell 7 (from the outer archive's extracted directory):
```powershell
$expected = ((Get-Content .\SHA256SUMS.txt -TotalCount 1) -split '\s+')[0]
$actual = (Get-FileHash .\MALOY-VCommerce-1.0.0.zip -Algorithm SHA256).Hash
if ($actual -ne $expected) { throw 'SHA-256 mismatch; do not install.' }
Expand-Archive -LiteralPath .\MALOY-VCommerce-1.0.0.zip -DestinationPath .
Set-Location .\MALOY-VCommerce-1.0.0
```

If the hash does not match, discard the download and obtain the original candidate again.

## Install

Extract the archive. From the extracted project directory:

Linux/Kali:
```bash
bash install.sh
```

Windows PowerShell 7:
```powershell
pwsh -File .\install.ps1
```

If script execution is restricted, review the script and use your organization's approved execution policy; do not disable system-wide controls. Both installers require Docker to be installed and running already. They generate independent local secrets without printing them, preserve an existing .env, build/start the Compose services, apply migrations, seed roles and synthetic catalogue, and wait for local readiness. The Windows configuration inherits directory ACLs; store it in a private directory. Linux sets .env mode 600.

Visit http://127.0.0.1:8080/ and /lab.html. Register a disposable account following [TRAINING-GUIDE.md](TRAINING-GUIDE.md). No default admin password is distributed. Only the Nginx loopback port is published; MySQL and the document worker remain internal.

## First-run verification and training

After installation, visit `/health/live` and `/health/ready`; both should respond with HTTP 200 when all services are healthy. Use `/catalogue.html` to verify the three synthetic listings on a fresh database, `/account.html` to register a disposable account, and `/lab.html` for the learning dashboard. See [TRAINING-GUIDE.md](TRAINING-GUIDE.md) for local account verification and supported training activities. Do not use real personal information or payment credentials.

For Windows-specific acceptance and evidence collection, follow [WINDOWS-ACCEPTANCE.md](WINDOWS-ACCEPTANCE.md).

## Lifecycle

| Action | Linux | PowerShell |
|---|---|---|
| Configure only | bash install.sh configure | pwsh -File .\install.ps1 configure |
| Start and initialize schema | bash install.sh start | pwsh -File .\install.ps1 start |
| Stop (preserve volumes) | bash install.sh stop | pwsh -File .\install.ps1 stop |
| Status | bash install.sh status | pwsh -File .\install.ps1 status |
| Rebuild and migrate after replacing source | bash install.sh update | pwsh -File .\install.ps1 update |

The installer uses the fixed Compose project maloy-vcommerce; do not run multiple copies concurrently. Re-running install preserves configuration and existing records. Update does not download code; first obtain the reviewed new source. Back up the existing database, storage volume and .env privately before replacing source or updating. Use Docker Desktop volume export or your local MySQL backup tooling; verify restoration into a separate test project. Never put backups, .env or private keys in Git. The installer does not delete volumes or overwrite your existing secrets. No automatic destructive reset is provided.

Test payments and local OIDC are disabled by default. See README for their explicit local opt-in, role seeding, private operator mailbox, and optional isolated worker. Recreate app containers after changing configuration. Keep training deployments loopback-only; do not publish to the internet.

## Troubleshooting

If Docker is unavailable, install/start it separately. If the loopback port is busy, stop the conflicting local service rather than exposing VCommerce on another interface. If readiness is unavailable, check Compose status and local logs (do not share secrets). For an existing database, retain its original password and .env; changing secrets does not rotate existing MySQL user credentials. Run migrations before serving updated application code.

## Validation

Linux container installation is exercised from the actual release-candidate ZIP in GitHub CI. Windows PowerShell configuration and syntax checks run on a Windows runner; native Docker Desktop installation requires manual validation on a Windows machine. The owner has approved stable publication conditional on native Windows acceptance and release integrity. The latter passed in CI; the former still requires a real Windows Docker Desktop environment. The package remains an unpublished release candidate.
