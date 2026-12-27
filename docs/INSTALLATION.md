# Installation — MALOY VCommerce 1.0.0
Credit to: Maloy Roy Orko — Web Security Insights.

This release candidate is a functional commerce application with defensive training and local synthetic fixtures. It is not an intentionally exploitable edition. Use only a disposable local environment.

## Download and verify

Download a successful run's release-candidate artifact from [GitHub Actions](https://github.com/Maloyroyorko/MALOY-VCommerce/actions) (an authenticated session may be required). Alternatively, obtain the repository source directly using Git. The outer downloaded ZIP contains `MALOY-VCommerce-1.0.0.zip` and `SHA256SUMS.txt`. Extract the outer ZIP, verify the inner ZIP before extracting it, then open the resulting project directory. Each artifact is tied to its own workflow run's source commit. Actions artifacts have limited retention.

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

## Manual Docker Compose setup

The installer is preferred; these equivalent commands support operators who want to manage each step manually. Run from the project root; keep the fixed project name consistent in all commands.

Linux/Kali:
```bash
bash install.sh configure
docker compose -p maloy-vcommerce config --quiet
docker compose -p maloy-vcommerce build app
docker compose -p maloy-vcommerce up -d --wait --wait-timeout 120 mysql app nginx
docker compose -p maloy-vcommerce exec -T app php bin/migrate.php
docker compose -p maloy-vcommerce exec -T app php bin/seed-roles.php
docker compose -p maloy-vcommerce exec -T app php bin/seed-catalogue.php
curl --noproxy '*' -fsS http://127.0.0.1:8080/health/ready
```

Windows PowerShell 7:
```powershell
pwsh -File .\install.ps1 configure
docker compose -p maloy-vcommerce config --quiet
docker compose -p maloy-vcommerce build app
docker compose -p maloy-vcommerce up -d --wait --wait-timeout 120 mysql app nginx
docker compose -p maloy-vcommerce exec -T app php bin/migrate.php
docker compose -p maloy-vcommerce exec -T app php bin/seed-roles.php
docker compose -p maloy-vcommerce exec -T app php bin/seed-catalogue.php
(Invoke-WebRequest -Uri 'http://127.0.0.1:8080/health/ready' -NoProxy).StatusCode
```

Stop if any command fails. The app build uses the root Dockerfile (PHP 8.4 FPM Alpine with PDO MySQL and a non-root user); Compose provides Nginx and MySQL. The standalone PHP-FPM image is not an HTTP web server and should not be published directly. Optional worker images are built via their documented Compose profiles.

## Native PHP and MySQL (local development)

Docker is recommended. The native alternative needs PHP 8.4 CLI, PDO with the MySQL driver, OpenSSL, JSON, Composer 2 and a separately installed local MySQL 8.4 server. Ensure the PHP process can write the private storage directory. This is a development setup, not a public web hosting guide.

1. Start your local MySQL service. Through your local database administration client, create a fresh database named `maloy_vcommerce` using utf8mb4 and a dedicated non-root account with privileges limited to that database (including schema migration permissions). Choose an independent strong password. Keep MySQL local.
2. From the project root, use the configure action for your operating system, which generates independent secrets. Edit the private `.env` to set `DB_HOST=127.0.0.1`, `DB_PORT=3306`, and the database name, username and password you created. Keep `APP_ENV=local`, `APP_DEBUG=false`, the loopback application URL, and local rendering.
3. Verify PHP and the PDO MySQL module; install the project's Composer dependencies. Run migrations and seed data:

```sh
php -v
php -m
composer install
php bin/migrate.php
php bin/seed-roles.php
php bin/seed-catalogue.php
php -S 127.0.0.1:8080 -t public
```

4. Open the loopback storefront. Stop the development server with Ctrl+C. The PHP development server differs from Nginx in access logging and edge controls; the full native setup is documented but not separately end-to-end validated in the release acceptance. Never make the repository root or private storage an HTTP document root.

## First-run verification and training

After installation, visit `/health/live` and `/health/ready`; both should respond with HTTP 200 when all services are healthy. Use `/catalogue.html` to verify the three synthetic listings on a fresh database, `/account.html` to register a disposable account, and `/lab.html` for the learning dashboard. See [WALKTHROUGH.md](WALKTHROUGH.md) for local account verification, shopping, role management and optional features; [TRAINING-GUIDE.md](TRAINING-GUIDE.md) covers defensive learning objectives. Do not use real personal information or payment credentials.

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

Test payments and local OIDC are disabled by default. See [WALKTHROUGH.md](WALKTHROUGH.md) for explicit local opt-in, role seeding, private operator mailbox and optional isolated worker. Recreate app containers after changing configuration. Keep training deployments loopback-only; do not publish to the internet.

## Troubleshooting

If Docker is unavailable, install/start it separately. If the loopback port is busy, stop the conflicting local service rather than exposing VCommerce on another interface. If readiness is unavailable, check Compose status and local logs (do not share secrets). For an existing database, retain its original password and .env; changing secrets does not rotate existing MySQL user credentials. Run migrations before serving updated application code.

## Validation

Linux container installation is exercised from the actual release-candidate ZIP in GitHub CI. Windows PowerShell configuration and syntax checks run on a Windows runner; native Docker Desktop installation requires manual validation on a Windows machine. The packaged Linux deployment is CI-verified; Windows PowerShell syntax and configuration have passed, but the native Windows Docker Desktop lifecycle is still awaiting verification.
