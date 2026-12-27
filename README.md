# MALOY VCommerce 1.0.0

**A real commerce application foundation and web/API security research platform.**

> Credit to: **Maloy Roy Orko – Web Security Insights**

MALOY VCommerce is a multi-role commerce application under active development, designed around persistent customer, seller and administrator workflows, a versioned REST API, a local OAuth 2.0 / OIDC provider and isolated security research services. Future vulnerable and patched profiles must exercise real application code and persistent records, not mock endpoints or hardcoded exploit results.

## Milestone status

| Number | Milestone | Status |
|---|---|---|
| M00 | Architecture and specification | Defined |
| M01 | Project foundation | Acceptance pending |
| M02 | Authentication and user management | In progress |
| M03 | Product catalogue | Not started |
| M04 | Cart and wishlist | Not started |
| M05 | Checkout and payments | Not started |
| M06–M18 | API, seller/admin, identity provider, security labs, regression and release | Planned |

See `docs/M01-IMPLEMENTATION-STATUS.md`, `docs/M02-IMPLEMENTATION-STATUS.md` and `docs/M02-ACCEPTANCE.md`.

## M02 task status

| Task | Scope | Status |
|---|---|---|
| M02.1 | Identity schema and role seeding | Implemented; CI passed |
| M02.2 | Registration and duplicate-account protection | Implemented; CI passed |
| M02.3 | Login/logout and session rotation | API integration tests passed; HTTP acceptance pending |
| M02.4 | Password management | API integration tests passed; HTTP acceptance pending |
| M02.5 | Password reset | Pending |
| M02.6 | Email verification | Pending |
| M02.7 | Profile and address management | Pending |
| M02.8 | RBAC and permission middleware | Pending |
| M02.9 | Session management and audit events | Pending |
| M02.10 | Security and integration regression | Pending |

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

Only Nginx is published to the host, bound to loopback. MySQL remains on the private Docker network.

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

Passwords must be 12–72 bytes. New accounts are pending until the email-verification workflow is implemented in M02.6. The endpoint returns a generic accepted response for both new and already-registered addresses to reduce account enumeration. It does not create a seller or administrator account.

## Session API (M02.3)

- `POST /api/v1/auth/login` — JSON email/password; verified active accounts receive an opaque bearer token.
- `GET /api/v1/auth/session` — returns the authenticated user ID.
- `POST /api/v1/auth/logout` — revokes the presented token and returns HTTP 204.

Send the session token only in the Authorization header as a Bearer token. Tokens expire after eight hours, are stored only as SHA-256 digests, and are replaced on login; a supplied previous token for the same account is revoked. Responses are not cacheable. Use TLS outside loopback development. Public registration is still pending email verification; active account fixtures are used only in integration tests. Browser login UI and login throttling remain future work.

## Password management API (M02.4)

`POST /api/v1/auth/password` requires an active, verified account, a valid Bearer session token, and JSON containing `current_password` and `new_password`. The replacement must differ from the current password and contain 12–72 bytes without NUL characters. On success the endpoint returns HTTP 204 and revokes **all** the account's sessions, including the calling session. Log in again with the replacement password. The password update, revocations and secret-free audit event commit atomically. Failed authentication returns HTTP 401; invalid input returns HTTP 422 (malformed JSON 400, unsupported type 415, oversized body 413). Other accounts' sessions are unaffected.

## Tests

```bash
composer validate --strict
vendor/bin/phpunit
```

For MySQL integration tests, configure a disposable MySQL 8.4 database and set `DB_INTEGRATION_TESTS=1`.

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

The foundation does not expose a vulnerable mode. Future intentionally vulnerable features must run in an isolated local lab with bounded resource consumption and no public exposure of internal services. Do not deploy a vulnerable profile to the public internet.

## License

MIT. See `LICENSE`.
