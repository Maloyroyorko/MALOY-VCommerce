# Installation — MALOY VCommerce 1.0.0
Credit to: Maloy Roy Orko — Web Security Insights.

This release candidate is a functional commerce application with defensive training and local synthetic fixtures. It is not an intentionally exploitable edition. Use only a disposable local environment.

## Prerequisites

- Linux/Kali: Docker Engine with Compose v2, Bash, OpenSSL and curl.
- Windows: Docker Desktop running Linux containers (WSL2 recommended), PowerShell 7, extraction into your private user directory.
- Allow Docker to download the PHP, MySQL and Nginx images on the first build. Port 8080 must be free. No live payment service is used.

Verify the downloaded archive against SHA256SUMS.txt before extraction. On Linux use `sha256sum -c SHA256SUMS.txt`; on Windows run `Get-FileHash .\MALOY-VCommerce-1.0.0.zip -Algorithm SHA256` and compare the full hash.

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

Linux container installation is exercised from the actual release-candidate ZIP in GitHub CI. Windows PowerShell configuration and syntax checks run on a Windows runner; native Docker Desktop installation requires manual validation on a Windows machine. The package is a candidate pending owner approval, not a published stable release.
