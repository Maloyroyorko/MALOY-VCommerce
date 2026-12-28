# MALOY VCommerce

<img src="public/assets/images/wsi-logo.webp" alt="Web Security Insights" width="110">

**A hands-on e-commerce application for Web and API security education.**

MALOY VCommerce brings together a real storefront, persistent commerce workflows, REST APIs, role-based access control, local OAuth 2.0 and OpenID Connect, and isolated document services. Designed for local defensive security training with synthetic data, it lets learners explore application behavior, identity, permissions and business-logic safeguards without relying on external services or real payments.

[Installation](docs/INSTALLATION.md) · [Application walkthrough](docs/WALKTHROUGH.md) · [Training guide](docs/TRAINING-GUIDE.md) · [OpenAPI](docs/openapi.json) · [Release notes](docs/RELEASE-NOTES.md)

## Features

| Module | Capabilities |
|---|---|
| Storefront | Product catalogue, search, filters, variants, inventory and product images |
| Customer accounts | Registration, local email verification, recovery, profiles, addresses and session management |
| Shopping | Persistent cart, wishlist, coupons and server-side price calculation |
| Checkout | Orders, inventory reservations, local test payments and receipts |
| Seller | Store profile, catalogue and stock management, fulfilment and sales summaries |
| Administration | Account and store management, catalogue moderation, inventory, order and audit views |
| REST API | Versioned JSON API, documented request/response contracts and bearer sessions |
| Identity provider | Local authorization code flow, PKCE, consent, discovery and signed ID tokens |
| Documents | Private text notes and generated test invoices; optional isolated rendering service |
| Training | Local learning dashboard, six live HTTP verification exercises, 25 guided security topics, audit events and synthetic fixtures |

Built with PHP 8.4, MySQL 8.4, HTML, CSS, JavaScript, Nginx, Docker Compose and PHPUnit.

## Supported platforms

| Platform | Installation | Validation |
|---|---|---|
| Kali Linux | Docker Engine + Compose v2, Bash installer | Linux CI passed on Ubuntu; Kali-specific runtime not separately tested |
| Ubuntu / Debian | Docker Engine + Compose v2, Bash installer | Ubuntu CI passed; Debian-specific runtime not separately tested |
| Windows 10/11 | Docker Desktop (Linux containers), PowerShell 7 | Configuration checks passed; native Docker Desktop runtime pending |
| Native PHP / MySQL | PHP 8.4, Composer 2, MySQL 8.4 | Manual setup documented; separate runtime validation pending |

## Quick start

Download or clone this repository. Docker must already be installed and running with Compose v2. Extract or clone into a private working directory and open a terminal at the project root.

**Kali Linux / Ubuntu / Debian**

```bash
git clone https://github.com/Maloyroyorko/MALOY-VCommerce.git
cd MALOY-VCommerce
bash install.sh
```

For a previously extracted download, just run `bash install.sh` from the project directory.

**Windows (PowerShell 7, Docker Desktop running Linux containers)**

```powershell
pwsh -File .\install.ps1
```

The installers create local configuration with independent secrets, build and start the containers, apply database migrations, initialize roles and seed a three-product synthetic catalogue.

Open **http://127.0.0.1:8080/**. Use the [installation guide](docs/INSTALLATION.md) for prerequisites, manual Docker builds, a native PHP/MySQL development setup, archive verification, configuration, lifecycle commands and troubleshooting.

### Lifecycle commands

| Action | Kali / Ubuntu / Debian | Windows PowerShell |
|---|---|---|
| Status | `bash install.sh status` | `pwsh -File .\install.ps1 status` |
| Start | `bash install.sh start` | `pwsh -File .\install.ps1 start` |
| Stop | `bash install.sh stop` | `pwsh -File .\install.ps1 stop` |
| Rebuild and migrate | `bash install.sh update` | `pwsh -File .\install.ps1 update` |

The update action rebuilds your local source; it does not download new code. Stop preserves persistent volumes. See the [installation guide](docs/INSTALLATION.md) before updating.

## Explore the application

| Page | Path |
|---|---|
| Storefront | `/` |
| Product catalogue | `/catalogue.html` |
| Account centre | `/account.html` |
| Cart and wishlist | `/cart.html` |
| Checkout and orders | `/checkout.html` |
| Seller catalogue editor | `/seller.html` |
| Seller management | `/management.html` |
| Administrator management | `/management.html?mode=admin` |
| Local identity demo | `/oidc-callback.html` |
| Document centre | `/documents.html` |
| Training dashboard | `/lab.html` |
| Live verification exercises | `/verification.html` |
| Web and API security curriculum | `/curriculum.html` |

The [walkthrough](docs/WALKTHROUGH.md) explains how to register a local account, verify email, explore catalogue and shopping workflows, configure optional local payments and identity, and use the protected workspaces. The repository does not distribute a default administrator password.

## Architecture

```text
Browser / REST client
        |
        | 127.0.0.1:8080
        v
      Nginx
        |
        v
   PHP application ---- private document worker (optional)
        |
        v
      MySQL
```

Nginx is the only published service. Database records and private application storage persist in Docker volumes. The optional document worker has no public port. Configuration and generated secrets remain local.

## API and quality checks

- [OpenAPI specification](docs/openapi.json)
- [Local Postman collection](docs/MALOY-VCommerce-local.postman_collection.json)
- [API inventory](docs/api-inventory.json)
- [GitHub Actions checks](https://github.com/Maloyroyorko/MALOY-VCommerce/actions)

The automated checks cover PHP/MySQL integration, an actual Docker deployment, local Web and API contracts, browser navigation, network boundaries, package integrity and installer configuration. The Windows Docker Desktop runtime still requires native-machine acceptance; PowerShell configuration checks have passed.

## Documentation

| Guide | Purpose |
|---|---|
| [Installation](docs/INSTALLATION.md) | Docker, Linux/Kali, Windows, native PHP/MySQL, configuration and operation |
| [Walkthrough](docs/WALKTHROUGH.md) | Guided application workflows using synthetic accounts and data |
| [Training guide](docs/TRAINING-GUIDE.md) | Defensive learning objectives and progress tracking |
| [Training architecture](docs/TRAINING-ARCHITECTURE.md) | Local service boundaries, synthetic fixture setup and read-only verification |
| [Live verification exercises](docs/VERIFICATION-EXERCISES.md) | Six fixed, read-only checks against the real running local application |
| [OWASP curriculum](docs/SECURITY-CURRICULUM.md) | 25 guided Web/API and focused security topics (workflow, verification or review) |
| [Web security exercises](docs/WEB-SECURITY-EXERCISES.md) | Ten Web-category exercises, synthetic fixtures, regression evidence and coverage limits |
| [API security exercises](docs/API-SECURITY-EXERCISES.md) | Ten API-category exercises, local synthetic fixtures, regression references and coverage limits |
| [OAuth and OIDC exercises](docs/OIDC-SECURITY-EXERCISES.md) | Six local identity activities, synthetic fixtures, regression references and coverage limits |
| [Windows acceptance](docs/WINDOWS-ACCEPTANCE.md) | Native Docker Desktop validation checklist |
| [Release notes](docs/RELEASE-NOTES.md) | Version features and acceptance limitations |

## Usage scope

MALOY VCommerce is a functional local defensive training application, not an intentionally vulnerable edition or a production commerce service. Keep the installation on loopback, use disposable accounts and synthetic data, and do not enter real payment credentials.

## License and credit

[MIT License](LICENSE)

**Credit to: Maloy Roy Orko – Web Security Insights**
