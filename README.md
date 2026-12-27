# MALOY VCommerce 1.0.0

**A functional, multi-role commerce application and local defensive Web/API security training platform.**

> Credit to: **Maloy Roy Orko – Web Security Insights**

MALOY VCommerce is a multi-role commerce application designed around persistent customer, seller and administrator workflows, a versioned REST API, a local OAuth 2.0 / OIDC provider and isolated security research services. The current implementation provides real application code, persistent records and defensive security regression tests. It is not a fully exploitable vulnerable edition or a separately patched edition.

## Release candidate and quick start

**Version:** 1.0.0 release candidate · **License:** MIT · **Deployment:** local only.

Download the [verified candidate ZIP and checksum](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52162886055/artifacts/17996717950) (GitHub sign-in may be required; Actions artifacts expire). Extract the outer Actions archive, verify the SHA-256 of the inner application ZIP against `SHA256SUMS.txt`, then extract the application. Docker must be installed and running.

Linux/Kali:
```bash
bash install.sh
```

Windows (PowerShell 7, Docker Desktop with Linux containers):
```powershell
pwsh -File .\install.ps1
```

Open `http://127.0.0.1:8080/` for the storefront and `/lab.html` for training. The installers generate local secrets, initialize the database, prepare a synthetic catalogue and preserve existing configuration. See the [detailed installation guide](docs/INSTALLATION.md), [Windows acceptance checklist](docs/WINDOWS-ACCEPTANCE.md), [training guide](docs/TRAINING-GUIDE.md) and [release notes](docs/RELEASE-NOTES.md). Do not expose this local training deployment publicly.

### Release acceptance

| Check | Status |
|---|---|
| Linux/Kali installer and complete package lifecycle | Passed in Ubuntu Linux CI (Docker) |
| Windows PowerShell syntax, configuration creation and preservation | Passed on Windows CI |
| Native Windows Docker Desktop Linux-container lifecycle | Pending on a real Windows machine |
| Package integrity and SHA-256 | Passed in CI |
| Stable publication | Owner approval conditional on Windows acceptance; not published |

[CI run 52162886055](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52162886055) passed both jobs: 76 PHPUnit tests, 5,366 assertions and two JavaScript tests; Linux ZIP installation and local Web/API checks passed.

## Milestone status

| Number | Milestone | Status |
|---|---|---|
| M00 | Architecture and specification | Defined |
| M01 | Project foundation | Development acceptance passed (revised scope) |
| M02 | Authentication and user management | Development acceptance passed |
| M03 | Product catalogue | Development acceptance passed |
| M04 | Cart and wishlist | Development acceptance passed |
| M05 | Checkout and payments | Development acceptance passed |
| M06 | Seller/admin | Development acceptance passed |
| M07 | REST API | Development acceptance passed |
| M08 | OAuth/OIDC | Development acceptance passed |
| M09 | Document and internal services | Development acceptance passed |
| M10 | Web security testing | Development acceptance passed |
| M11 | API security testing | Development acceptance passed |
| M12 | SSRF security assessment | Development acceptance passed |
| M13 | Resource limits and concurrency testing | Development acceptance passed |
| M14 | Combined security scenarios | Development acceptance passed |
| M15 | Security regression | Development acceptance passed |
| M17 | Documentation and lab UX | Development acceptance passed |
| M18 | Docker, Linux/Windows installers and release | Candidate CI passed; conditional owner approval received; native Windows validation pending |

See `docs/M01-IMPLEMENTATION-STATUS.md`, `docs/M02-IMPLEMENTATION-STATUS.md` and `docs/M02-ACCEPTANCE.md`.

## M02 task status

| Task | Scope | Status |
|---|---|---|
| M02.1 | Identity schema and role seeding | Implemented; CI passed |
| M02.2 | Registration and duplicate-account protection | Implemented; CI passed |
| M02.3 | Login/logout and session rotation | Integration and loopback HTTP tests passed |
| M02.4 | Password management | Integration and loopback HTTP tests passed |
| M02.5 | Password reset | Implemented; CI passed |
| M02.6 | Email verification | Implemented; CI passed |
| M02.7 | Profile and address management | Implemented; CI passed |
| M02.8 | RBAC and permission middleware | Implemented; CI passed |
| M02.9 | Session management and audit events | Implemented; CI passed |
| M02.10 | Security and integration regression | 27 tests, 235 assertions passed |

## M03 task status

See [M03 implementation and acceptance](docs/M03-IMPLEMENTATION-STATUS.md).

| Task | Scope | Status |
|---|---|---|
| M03.1 | Category, brand and seller identity | Passed |
| M03.2 | Product, variant, inventory schema | Passed |
| M03.3 | Catalogue listing and detail | Passed |
| M03.4 | Search, filters, sorting, pagination | Passed |
| M03.5 | Variant pricing and stock | Passed |
| M03.6 | Product images | Passed |
| M03.7 | Seller and administrator authorization | Passed |
| M03.8 | REST API | Passed |
| M03.9 | Synthetic product seed | Passed |
| M03.10 | Regression and HTTP acceptance | 32 tests, 323 assertions passed |

## M04 task status

See [M04 implementation and acceptance](docs/M04-IMPLEMENTATION-STATUS.md).

| Task | Scope | Status |
|---|---|---|
| M04.1 | Shopping schema and ownership | Passed |
| M04.2 | Cart persistence and operations | Passed |
| M04.3 | Pricing and stock validation | Passed |
| M04.4 | Wishlist and atomic move | Passed |
| M04.5 | Coupon calculation | Passed |
| M04.6 | API and static browser delivery | Passed; interactive browser review pending |
| M04.7 | Regression and HTTP acceptance | 38 tests, 413 assertions passed |

## M05 task status

See [M05 implementation and acceptance](docs/M05-IMPLEMENTATION-STATUS.md).

| Task | Scope | Status |
|---|---|---|
| M05.1 | Order schema | Passed |
| M05.2 | Checkout and idempotency | Passed |
| M05.3 | Shipping address snapshot | Passed |
| M05.4 | Pricing and coupons | Passed |
| M05.5 | Reservation and expiry | Passed |
| M05.6 | Local test payment | Passed |
| M05.7 | Order state and audit | Passed |
| M05.8 | History and test invoices | API passed; interactive browser review pending |
| M05.9 | Cancellation and consistency | Passed |
| M05.10 | Integration and regression | 42 tests, 479 assertions passed |

## M06 task status

See [M06 implementation and acceptance](docs/M06-IMPLEMENTATION-STATUS.md).

| Task | Scope | Status |
|---|---|---|
| M06.1 | Seller store | Passed |
| M06.2 | Seller dashboard | API passed |
| M06.3 | Product and inventory | Passed |
| M06.4 | Order fulfilment | Passed |
| M06.5 | Sales analytics | Passed |
| M06.6 | Admin dashboard | API passed |
| M06.7 | Account administration | Passed |
| M06.8 | Coupon and catalogue admin | Passed |
| M06.9 | RBAC and audit | Passed |
| M06.10 | Full regression | 45 tests, 547 assertions passed |


## M07 task status

See [M07 implementation](docs/M07-IMPLEMENTATION-STATUS.md), [OpenAPI contract](docs/openapi.json) and [local collection](docs/MALOY-VCommerce-local.postman_collection.json).

| Task | Scope | Status |
|---|---|---|
| M07.1 | Versioned route registry | Passed |
| M07.2 | Bearer-session authentication | Passed |
| M07.3 | RBAC and ownership | Passed |
| M07.4 | JSON validation and request limits | Passed |
| M07.5 | Consistent errors and request IDs | Passed |
| M07.6 | Existing commerce endpoints | Passed |
| M07.7 | Pagination and filters | Passed |
| M07.8 | OpenAPI documentation | Passed |
| M07.9 | Local smoke collection | Passed |
| M07.10 | Regression and acceptance | 48 tests, 4033 assertions passed |

M07 CI: [run 52125438932](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52125438932) — PHP 8.4.29, MySQL 8.4, PHPUnit 11.5.58; 48 tests and 4033 assertions passed. The local Postman collection and independent OpenAPI validator were not separately run.

## M08 task status

See [M08 implementation and local setup](docs/M08-IMPLEMENTATION-STATUS.md).

| Task | Scope | Status |
|---|---|---|
| M08.1 | Provider configuration and migration | Passed |
| M08.2 | Registered local client | Passed |
| M08.3 | Authorization code flow and S256 PKCE | Passed |
| M08.4 | Consent and scope management | Passed |
| M08.5 | Code exchange and scoped access token | Passed |
| M08.6 | RSA ID token and JWKS | Passed |
| M08.7 | Discovery and UserInfo | Passed |
| M08.8 | Local browser demo and claim verification | Implemented; JS syntax and HTTP tests passed; interactive review pending |
| M08.9 | Grant revocation and audit | Passed |
| M08.10 | Integration and regression testing | 49 tests, 4081 assertions passed |

## M09 task status

See [M09 implementation and setup](docs/M09-IMPLEMENTATION-STATUS.md).

| Task | Scope | Status |
|---|---|---|
| M09.1 | Persistent document schema and ownership | Passed |
| M09.2 | Controlled UTF-8 upload and quota | Passed |
| M09.3 | Private storage and checksums | Passed |
| M09.4 | Authorized download and deletion | Passed |
| M09.5 | Paid order PDF and idempotency | Passed |
| M09.6 | Isolated authenticated rendering worker | Passed |
| M09.7 | Docker networking and resource controls | Static checks passed; deployment review pending |
| M09.8 | Document workspace and REST contract | Contract and JS syntax passed; interactive review pending |
| M09.9 | Document lifecycle audit events | Passed |
| M09.10 | Integration and regression | 52 tests, 4358 assertions passed |

## M10 task status

See [M10 implementation](docs/M10-IMPLEMENTATION-STATUS.md) and [OWASP Top 10:2025 coverage matrix](docs/M10-OWASP-COVERAGE.md).

| Task | Scope | Status |
|---|---|---|
| M10.1 | OWASP control coverage matrix | Mapped; gaps documented |
| M10.2 | Authentication and password storage checks | Passed |
| M10.3 | Authorization and ownership regression | Passed |
| M10.4 | Input and error handling checks | Passed |
| M10.5 | Session and revocation checks | Passed |
| M10.6 | File and document handling checks | Passed |
| M10.7 | Security headers and browser configuration | HTTP and syntax checks passed; interactive review pending |
| M10.8 | Logging and credential redaction | Passed |
| M10.9 | Docker and Nginx configuration checks | Compose and nginx syntax passed; deployment review pending |
| M10.10 | Full defensive regression and CI | 56 tests, 4423 assertions passed |

## M11 task status

See [M11 implementation](docs/M11-IMPLEMENTATION-STATUS.md), [OWASP API coverage](docs/M11-API-SECURITY-COVERAGE.md) and [API inventory](docs/api-inventory.json).

| Task | Scope | Status |
|---|---|---|
| M11.1 | OWASP API 2023 control matrix | Mapped; gaps documented |
| M11.2 | Object-level authorization | Passed |
| M11.3 | Function-level authorization | Passed |
| M11.4 | Property authorization | Selected mutation allowlists passed |
| M11.5 | Token validation | Passed |
| M11.6 | Request schema and limits | Selected DTO and boundary checks passed |
| M11.7 | Response schema | Selected closed-model checks passed |
| M11.8 | API inventory | 79 operations; contract parity passed |
| M11.9 | Bounded resource and business rules | Local boundaries passed; operational review pending |
| M11.10 | Full regression and CI | 58 tests, 4674 assertions passed |

CI [run 52131164168](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52131164168), implementation commit `de450212467a8e6927cf4eb307005cd11da5744e`: PHP 8.4.29, MySQL 8.4.13 and PHPUnit 11.5.58; **58 tests, 4674 assertions passed** in 24.119 seconds. Composer validation, Docker Compose configuration and isolated Nginx syntax also passed. Initial run 52130912587 failed two legacy cart expectations; the correction verifies rejection of unexpected properties, unchanged state and valid price calculation.


## M12 task status

See [M12 internal service boundary and acceptance](docs/M12-IMPLEMENTATION-STATUS.md).

| Task | Scope | Status |
|---|---|---|
| M12.1 | Trust-boundary and service inventory | Mapped |
| M12.2 | Fixed destination and protocol | Passed |
| M12.3 | Request schema and method restrictions | Passed |
| M12.4 | Internal service authentication | Passed |
| M12.5 | Response and redirect handling | Passed |
| M12.6 | Docker network segmentation | Compose policy passed |
| M12.7 | Egress isolation and least privilege | Private worker IPv4 check passed; host/IPv6 review pending |
| M12.8 | Bounded local regression tests | Passed |
| M12.9 | Docker boundary acceptance | Isolated worker runtime passed |
| M12.10 | Full regression and CI | 63 tests, 4692 assertions passed |

[GitHub Actions run 52132580150](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52132580150) on implementation commit `28fd0358451124e6011e8b979c620951fc077948`: success. PHP 8.4.29, MySQL 8.4.13, PHPUnit 11.5.58. **63 tests, 4692 assertions passed** in 32.338 seconds. Composer validation, normalized Compose policy, actual isolated document worker runtime, authenticated render and unauthorized denial, absence of an IPv4 default route on the private peer, and Nginx syntax all passed.


## M13 task status

See [M13 rate limiting, resource controls and concurrency evidence](docs/M13-IMPLEMENTATION-STATUS.md). Run database migrations before serving requests.

| Task | Scope | Status |
|---|---|---|
| M13.1 | Rate policy and finite inventory | Passed |
| M13.2 | Persistent atomic rate limiting | Passed |
| M13.3 | Retry-After and API contract | Passed |
| M13.4 | Request, response and timeout quotas | Implemented; configuration and existing boundary tests passed |
| M13.5 | Session quota and lock ordering | Passed |
| M13.6 | Inventory/cart transaction consistency | Existing regression passed |
| M13.7 | Concurrent settlement and coupon consistency | Passed |
| M13.8 | Docker and Nginx resource settings | Configuration passed |
| M13.9 | Bounded concurrency and performance regression | Passed |
| M13.10 | Full regression and CI | 67 tests, 5141 assertions passed |

[GitHub Actions run 52133813731](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52133813731) on commit `38c9166f689473e72d8bcab145acf3643c61b53d`: success. PHP 8.4.29, MySQL 8.4.13 and PHPUnit 11.5.58; **67 tests, 5141 assertions passed** in 29.195 seconds. Composer, normalized Compose network policy, isolated document worker runtime and Nginx syntax passed. Initial run 52133559134 had one legacy assertion expecting the old 513 KiB Nginx cap; the correction requires 512 KiB and verifies the additional edge controls.

## M14 task status
See [M14 combined scenarios and acceptance](docs/M14-IMPLEMENTATION-STATUS.md). Run database migrations before serving requests.

| Task | Implementation | Acceptance |
|---|---|---|
| M14.1 | Real cross-module fixture accounts and transaction data | Passed |
| M14.2 | Authentication and session lifecycle | Passed |
| M14.3 | Role and object ownership checks | Passed |
| M14.4 | Web and versioned API response contracts | Passed |
| M14.5 | Local OIDC consent, PKCE and token boundaries | Passed |
| M14.6 | Order reservations and idempotent test settlement | Passed |
| M14.7 | Private invoice access and integrity | Passed |
| M14.8 | Authenticated fixed-endpoint document worker | Passed |
| M14.9 | Request/audit correlation and secret-free logs | Passed |
| M14.10 | Complete regression and CI | Passed |

[GitHub Actions run 52135117675](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52135117675) on commit `6e8beea27637fd2e0e9ee547f0d45a214db862d9`: success. PHP 8.4.29, MySQL 8.4.13, PHPUnit 11.5.58; **69 tests, 5320 assertions passed** in 38.630 seconds. Composer, normalized Compose network policy, isolated worker runtime (including IPv4 default-route absence and authenticated render), and Nginx syntax passed. Initial run [52134869399](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52134869399) found the missing private signing-key fixture directory; the corrective commit initialized it with mode 0700 before creating the ephemeral key.

## M15 task status
See [M15 security regression and acceptance](docs/M15-IMPLEMENTATION-STATUS.md).

| Task | Regression evidence | Acceptance |
|---|---|---|
| M15.1 | Consolidated route inventory, contracts and full-suite gating | Passed |
| M15.2 | Web response headers and deployed Nginx entry point | Passed |
| M15.3 | API schemas, versions, authentication and method contracts | Passed |
| M15.4 | Identity, session invalidation and role/ownership boundaries | Passed |
| M15.5 | OIDC consent, PKCE, revocation and production disablement | Passed |
| M15.6 | Commerce reservation, settlement, idempotency and production payment gate | Passed |
| M15.7 | Private document integrity and authenticated worker isolation | Passed |
| M15.8 | Migration ledger replay and legacy audit row preservation | Passed |
| M15.9 | Audit atomicity, request correlation, secret-free logging and configuration defaults | Passed |
| M15.10 | Fresh Compose deployment, full PHP/MySQL regression and CI evidence | Passed |

[GitHub Actions run 52135960089](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52135960089) on commit `1543526c852c14f55ced1d7fe3e7d6aa1cc142f0`: success on first run. PHP 8.4.29, MySQL 8.4.13 and PHPUnit 11.5.58; **76 tests, 5366 assertions passed** in 36.336 seconds. Composer validation, normalized Compose policy, isolated document worker runtime and Nginx syntax passed. A new isolated Compose deployment of Nginx/PHP/MySQL passed fresh migrations and a no-op second migration run, then readiness, Web security headers, API version and access contracts, production OIDC disablement and private storage edge checks. No production service was contacted.

M16 was removed from the active roadmap by project-owner decision; milestone numbering is preserved.

## M17 task status
See [M17 UI/UX and training management](docs/M17-IMPLEMENTATION-STATUS.md) and the [local training guide](docs/TRAINING-GUIDE.md). Open `/lab.html` for the training dashboard.

| Task | Implementation | Acceptance |
|---|---|---|
| M17.1 | Responsive storefront landing page with existing branding | Passed |
| M17.2 | Shared navigation across application modules | Passed |
| M17.3 | Local training dashboard | Passed |
| M17.4 | Eight defensive learning objectives mapped to real application features | Passed |
| M17.5 | Persistent browser progress and confirmation-protected reset | Passed |
| M17.6 | Real local liveness and database readiness | Passed |
| M17.7 | Synthetic catalogue preparation and local operator guide | Passed |
| M17.8 | Responsive layout and accessible controls | Passed |
| M17.9 | JavaScript state tests and headless browser acceptance | Passed |
| M17.10 | Complete repository regression, CI and tracker | Passed |

[GitHub Actions run 52137858183](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52137858183) on commit `f0bf8d34999ab445ccbf17a9b29b52ace3d1b72e`: success on first run. PHP 8.4.29, MySQL 8.4.13 and PHPUnit 11.5.58; **76 tests, 5366 assertions passed** in 33.106 seconds. Two Node progress-model tests passed. Composer validation, normalized Compose network policy, isolated document worker runtime, Nginx syntax, fresh migration and no-op replay, and deployed Web/API smoke passed. The local headless browser verified live/ready indicators, completed-objective persistence, cancel and confirmed reset, 390px mobile overflow checks, real synthetic catalogue and product detail, and module navigation.

M18 acceptance: [CI run 52162886055](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52162886055) (commit `e46d881f279d5ac1650546d46ba25cac98d6d803`) passed both jobs, including archive and extracted Linux lifecycle. The [verified candidate ZIP and checksum](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52162886055/artifacts/17996717950) is associated with that tested commit. Windows PowerShell config passed; full native Windows Docker Desktop validation remains outstanding. Conditional stable publication approval has been received; the Windows gate remains open. See [installation manual](docs/INSTALLATION.md) and [M18 acceptance](docs/M18-IMPLEMENTATION-STATUS.md).

## Technology baseline

- PHP 8.4
- MySQL 8.4 / InnoDB
- HTML, CSS and JavaScript
- Nginx + PHP-FPM
- Docker Compose
- PHPUnit 11

## Requirements

Docker Engine and Docker Compose plugin, or PHP 8.4 + Composer 2 + MySQL 8.4. Configure unique application and database secrets; never reuse production credentials in the lab.

## Docker setup

```bash
cp .env.example .env
```

Set a unique `APP_KEY`, `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD`, then:

```bash
docker compose up -d --build
docker compose exec app php bin/migrate.php
docker compose exec app php bin/seed-roles.php
```

Open `http://127.0.0.1:8080`.

```bash
curl -i http://127.0.0.1:8080/health/live
curl -i http://127.0.0.1:8080/health/ready
```

Only Nginx is published to the host, bound to loopback. PHP, MySQL and the optional document worker communicate over separate internal Docker bridges without a public network attachment.

## Local PHP setup

```bash
cp .env.example .env
composer install
php bin/migrate.php
php bin/seed-roles.php
php -S 127.0.0.1:8080 -t public
```

The built-in PHP server is for development only, not production deployment.

## Registration API (M02.2)

`POST /api/v1/auth/register`

Content type: `application/json`

```json
{
  "email": "customer@example.com",
  "password": "a-long-unique-password"
}
```

Passwords must be 12–72 bytes. New accounts are pending until email verification. The endpoint returns a generic accepted response for both new and already-registered addresses to reduce account enumeration. It does not create a seller or administrator account.

## Session API (M02.3)

- `POST /api/v1/auth/login` — JSON email/password; verified active accounts receive an opaque bearer token.
- `GET /api/v1/auth/session` — returns the authenticated user ID.
- `POST /api/v1/auth/logout` — revokes the presented token and returns HTTP 204.

Send the session token only in the Authorization header as a Bearer token. Tokens expire after eight hours, are stored only as SHA-256 digests, and are replaced on login; a supplied previous token for the same account is revoked. Responses are not cacheable. Use TLS outside loopback development. The account centre at /account.html uses in-memory bearer tokens. Email verification is required before login. M13 adds bounded peer-based authentication request admission and a ten-active-session quota; per-account authentication throttling remains future work.

## Password management API (M02.4)

`POST /api/v1/auth/password` requires an active, verified account, a valid Bearer session token, and JSON containing `current_password` and `new_password`. The replacement must differ from the current password and contain 12–72 bytes without NUL characters. On success the endpoint returns HTTP 204 and revokes **all** the account's sessions, including the calling session. Log in again with the replacement password. The password update, revocations and secret-free audit event commit atomically. Failed authentication returns HTTP 401; invalid input returns HTTP 422 (malformed JSON 400, unsupported type 415, oversized body 413). Other accounts' sessions are unaffected.

## Recovery and account API (M02.5–M02.9)

All token requests return a generic accepted response. Request verification after registration and obtain the message through the local operator mailbox. The raw message is delivered only to `storage/private/mail` (not served over HTTP); the database stores token digests. Verification expires after 60 minutes, password reset after 30 minutes. A per-account 60-second issuance cooldown applies. Remove old local mail files as part of routine administration. The local mailbox is not external SMTP or a production delivery service.

| Method | Path | JSON input |
|---|---|---|
| POST | /api/v1/auth/verify/request | email |
| POST | /api/v1/auth/verify/confirm | token |
| POST | /api/v1/auth/reset/request | email |
| POST | /api/v1/auth/reset/confirm | token, new_password |
| GET, PUT, DELETE | /api/v1/profile | display_name, phone, date_of_birth (PUT) |
| GET, POST, PUT, DELETE | /api/v1/addresses | address fields; integer id for update/delete |
| GET | /api/v1/sessions | — |
| POST | /api/v1/sessions/revoke | integer id |
| GET | /api/v1/audit | — |
| GET | /api/v1/admin/summary | administrator permission required |

Profile and address operations use the authenticated user's identity, never a user ID from the request body. PUT replaces the editable fields. Run the role seeder after updating existing installations. Open /account.html for the browser account centre. Tokens remain in memory, so a page reload requires login again. Set DB_HOST=127.0.0.1 for non-Docker local setup.

## Product catalogue (M03)

The original architecture plan specifies categories, brands, products, variants, images, inventory and stock movements. M03 includes these persistent tables plus a minimal seller identity mapping to verified users. Full seller stores and membership remain M06.

After updating, run migrations and the role seeder again. For optional synthetic products in a local/test environment:

```bash
php bin/migrate.php
php bin/seed-roles.php
php bin/seed-catalogue.php
```

The synthetic seeder creates three sample listings with variants and stock, using an internally generated fixture password (not published). Seeded listings have no image until an operator adds one. To approve an existing verified account, a local database operator may run `php bin/grant-catalogue-role.php EMAIL seller` or use `administrator` for taxonomy management. Public registration never grants those roles. The CLI is not exposed over HTTP.

Open `/catalogue.html` for the storefront, `/product.html?id=ID` for product details and `/seller.html` for the protected catalogue workspace. The browser reauthenticates after reload; tokens remain in memory.

| Method | Path | Purpose |
|---|---|---|
| GET | /api/v1/catalogue/taxonomy | Active categories and brands |
| GET | /api/v1/catalogue/products | Search, category/brand, min/max base price, in_stock, sort, page, limit |
| GET | /api/v1/catalogue/product?id=ID | Active product, variants and available stock |
| GET | /api/v1/catalogue/image?id=ID | Public product image |
| GET | /api/v1/seller/products | Own listings including drafts |
| GET | /api/v1/seller/product?id=ID | Own product details |
| POST, DELETE | /api/v1/seller/product | Create/update or archive own product |
| POST | /api/v1/seller/variant | Create/update variant for own product |
| POST | /api/v1/seller/stock | Set own variant stock; append movement |
| GET, POST, DELETE | /api/v1/seller/image | Own image read, raw image upload, deletion |
| GET | /api/v1/admin/catalogue/taxonomy | All taxonomy |
| POST | /api/v1/admin/catalogue/category | Category create/update |
| POST | /api/v1/admin/catalogue/brand | Brand create/update |

Prices are decimal strings in BDT. Every product needs at least one active variant to appear in the public catalogue; price filters apply to base product prices. Inventory is variant-specific, reserved units are excluded from public availability, and stock cannot be set below reservations. Images are size-limited JPEG/PNG database blobs, served only through scoped routes with declared MIME and no sniffing; no arbitrary file paths or external URL fetches are accepted. Limit: 512 KiB, 2048×2048, six images per product. Full seller stores are later work.

## Cart and wishlist (M04)

Run migrations and role seeding after updating. Open `/catalogue.html`, choose a product and sign in from its product page to add to cart or wishlist. Open `/cart.html` to edit quantities, remove products, apply/remove a coupon and move a saved product into the cart. Reauthenticate on navigation.

All routes below require a bearer token. Customer identity is taken from the session; prices and totals come from the database.

| Method | Path | JSON input |
|---|---|---|
| GET | /api/v1/cart | — |
| POST, PUT | /api/v1/cart/items | variant_id, quantity (increment / replace) |
| DELETE | /api/v1/cart/items | variant_id |
| POST, DELETE | /api/v1/cart/coupon | code (POST) |
| GET | /api/v1/wishlist | — |
| POST, DELETE | /api/v1/wishlist/items | product_id |
| POST | /api/v1/wishlist/move | product_id, variant_id, quantity |
| GET, POST | /api/v1/admin/coupons | Administrator only; code, kind, amount_minor, optional minimum_minor, maximum_discount_minor, active, starts_at, ends_at (POST) |

Prices are exact decimal BDT strings; quantities 1–99. Fixed coupon amounts are minor units; percent amounts are basis points. Coupon validity and live pricing are recalculated server-side. Cart stock is not reserved; checkout must revalidate the cart. M05 handles order placement, reservations, coupon redemption and local test payments.

## Checkout and payments (M05)

Run migrations and role seeding. Open `/checkout.html`, sign in, choose an existing shipping address and place an order. Only local test payments are supported. Set `APP_ENV=local` and `CHECKOUT_TEST_PAYMENTS=true` in your local .env to enable them (recreate the app container after environment changes). Keep the application on loopback.

Run `php bin/expire-orders.php` every minute on a local installation, or after Docker migrations run:

```bash
docker compose --profile checkout-worker up -d order-expirer
```

Without a running expiry job, untouched expired reservations remain held. The optional worker is limited to 100 orders per minute. No real money, payment credentials, external gateway, tax or delivery fees are processed.

| Method | Path | Input |
|---|---|---|
| POST | /api/v1/checkout | address_id, request_key (32 lowercase hex) |
| GET | /api/v1/orders | — |
| GET | /api/v1/orders/detail?ref=REFERENCE | Own order |
| POST | /api/v1/orders/pay-test | ref; explicitly enabled local/test only |
| POST | /api/v1/orders/cancel | ref |
| GET | /api/v1/orders/invoice?ref=REFERENCE | Own paid test receipt |

Orders have a 15-minute reservation and server-authoritative BDT amounts (minor-unit strings). The cart is consumed when an order is created. Cancelled/expired orders release stock but do not recreate the cart; paid orders cannot be cancelled. Payment and checkout retries are idempotent. Price changes must be confirmed by updating the cart item first.

## Seller and administrator panels (M06)

Run migrations and role seeding. Open `/management.html` for seller, `/management.html?mode=admin` for administrator, and `/seller.html` for catalogue and taxonomy editing. Existing local operator role grants remain supported. Seller management permissions are separate from administrator permissions; paid fulfilment is scoped per seller and line.

| Scope | Method | API path suffix (under /api/v1) |
|---|---|---|
| Seller | GET, PUT | /seller/store |
| Seller | GET | /seller/dashboard, /seller/inventory, /seller/order-lines |
| Seller | GET, POST | /seller/shipping (GET line), /seller/fulfilment (POST line_id,status) |
| Admin | GET | /admin/dashboard, /admin/users, /admin/stores, /admin/inventory, /admin/orders, /admin/order-lines, /admin/audit |
| Admin | GET, POST | /admin/shipping (GET line), /admin/fulfilment (POST line_id,status) |
| Admin | POST | /admin/users/action (user_id,action), /admin/inventory/adjust (variant_id,quantity), /admin/products/archive (product_id) |

Admin account actions: approve_seller, revoke_seller, revoke_sessions. No administrator grants or account deletion through the web API. Role changes revoke existing sessions. Seller revocation archives active listings. Monetary analytics are minor BDT units; gross seller totals are before discounts, not payouts. No carrier/refund integration.

## Local OAuth/OIDC (M08)

Opt in with `OIDC_ENABLED=true` in `.env`, with `APP_ENV=local` and the loopback `OIDC_ISSUER`. After migrations and role seeding run `php bin/oidc-keygen.php` once (inside the app container for Docker). Keep signing keys private. Open `/oidc-callback.html` for the local client and consent workflow. See the M08 documentation for supported endpoints and limitations.

## Documents and internal rendering (M09)

Run migrations and role seeding. Open `/documents.html` for private notes and paid local test invoice PDFs. Only UTF-8 text uploads are accepted. Documents are persisted in the private database; no user-controlled paths or external service destinations exist. The renderer defaults to local; the authenticated Docker worker is optional using the `document-service` profile. See the [M09 setup guide](docs/M09-IMPLEMENTATION-STATUS.md) for configuration, data limits and deployment caveats.

## Tests

```bash
composer validate --strict
vendor/bin/phpunit
```

For MySQL integration tests, configure a disposable MySQL 8.4 database and set `DB_INTEGRATION_TESTS=1`.

Verified development acceptance: [CI run 52162886055](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52162886055), PHP 8.4.29, MySQL 8.4.13, PHPUnit 11.5.58. All 76 tests and 5366 assertions passed; two JavaScript tests, deployed browser smoke, Composer, Compose network policy, isolated worker runtime, Nginx syntax and deployed Web/API regression passed. Full interactive protected commerce workflows, host/IPv6 review, independent accessibility review and final distribution acceptance remain pending.

## Repository map

```text
app/                  Application core, controllers, services, database, HTTP
bootstrap/            Autoload and bootstrap helpers
bin/                  CLI commands
database/migrations/  Versioned schema migrations
docs/                 Milestone and acceptance documentation
nginx/                Nginx virtual host configuration
public/               Web document root and public assets
tests/                PHPUnit unit and integration tests
storage/              Private runtime logs/cache/files
```

## Security and safety

This application does not expose an intentionally vulnerable mode. Use the defensive training workflows on loopback with synthetic data only; it is not a security certification or a production deployment guide.

## License

MIT. See `LICENSE`.
