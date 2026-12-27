# MALOY VCommerce 1.0.0

**A real commerce application foundation and web/API security research platform.**

> Credit to: **Maloy Roy Orko – Web Security Insights**

MALOY VCommerce is planned as a real multi-role e-commerce application (customer, seller and administrator) with persistent commerce workflows, a versioned REST API, a local OAuth 2.0 / OIDC provider and isolated security research services. The future vulnerable and patched profiles must exercise actual application code and persistent records; they must not use mock endpoints or hardcoded exploit results.

## Current milestone

**M01 — Project Foundation: implementation started; not accepted yet.**

M01 establishes PHP bootstrap, environment configuration, PDO/MySQL access, migrations, routing, error handling, structured logging, health checks, PHPUnit tests, Docker-compatible deployment configuration and WSI branding. It does not yet implement product, cart, checkout, identity-provider or vulnerability functionality.

See:
- `docs/M01-IMPLEMENTATION-STATUS.md`
- `docs/ACCEPTANCE-M01.md`
- `docs/ARCHITECTURE-ROADMAP.md`

## Technology baseline

- PHP 8.4
- MySQL 8.4 / InnoDB
- HTML, CSS and JavaScript
- Nginx + PHP-FPM
- Docker Compose
- PHPUnit 11

## Requirements

- Docker Engine and Docker Compose plugin, or PHP 8.4 + Composer 2 + MySQL 8.4.
- A unique application key and database credentials.
- Do not reuse production credentials in the lab.

## Docker setup

```bash
cp .env.example .env
```

Edit `.env` and set a unique `APP_KEY`, `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD`. Then:

```bash
docker compose up -d --build
docker compose exec app php bin/migrate.php
```

Open `http://127.0.0.1:8080`.

Health checks:

```bash
curl -i http://127.0.0.1:8080/health/live
curl -i http://127.0.0.1:8080/health/ready
```

Only Nginx is published to the host, bound to loopback. MySQL remains on the private Docker network.

## Local PHP setup

```bash
cp .env.example .env
composer install
php -S 127.0.0.1:8080 -t public
```

The built-in PHP server is for development only, not production deployment.

## Tests

```bash
composer validate --strict
vendor/bin/phpunit
```

The MySQL integration test is skipped unless `DB_INTEGRATION_TESTS=1` and a disposable database are configured.

## Repository map

```text
app/                  Application core, controllers, database, HTTP, logging
bootstrap/            Autoload and bootstrap helpers
bin/                  CLI commands
database/migrations/  Versioned schema migrations
docs/                 Milestone and acceptance documentation
nginx/                Nginx virtual host configuration
public/               Web document root and public assets
tests/                PHPUnit unit and integration tests
storage/              Private runtime logs/cache/files
```

## M02 — Authentication & User Management

**Started.** M02.1 source implementation has been prepared locally: identity/profile/address/session/reset/verification schema migration, idempotent role seeder, and MySQL integration tests. M02.1 database acceptance remains pending.

See `docs/M02-IMPLEMENTATION-STATUS.md` and `docs/M02-ACCEPTANCE.md`.

## Future scope preservation

M02–M18 remain planned: authentication/RBAC, catalogue, cart, checkout/payments, seller/admin portals, REST API, OAuth 2.0/OIDC, private documents/internal services, Web and API vulnerability cases, isolated SSRF, bounded DoS/concurrency, exploitation chains, security regression, patched counterpart, lab documentation and Docker/Linux/Windows release installers.

No feature is considered implemented until its real workflow, tests and evidence exist.

## Security and safety

The M01 foundation does not expose a vulnerable mode. Future intentionally vulnerable features must run in an isolated local lab, with bounded resource consumption and no public exposure of internal services. Do not deploy a vulnerable profile to the public internet.

## License

MIT. See `LICENSE`.
