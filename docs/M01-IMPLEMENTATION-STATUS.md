# M01 — Project Foundation

**Project:** MALOY VCommerce 1.0.0  
**Owner credit:** Maloy Roy Orko – Web Security Insights  
**Status:** In progress — acceptance not yet fully verified.

## Task register

| Task | Scope | Evidence in this repository | Status |
|---|---|---|---|
| M01.1 | Repository structure | `app/`, `bootstrap/`, `public/`, `database/`, `tests/`, `docs/`, `docker/`-related files | Implemented locally |
| M01.2 | PHP bootstrap/autoload | `bootstrap/autoload.php`, `public/index.php` | Implemented locally |
| M01.3 | Environment configuration | `.env.example`, `app/Core/Config.php` | Implemented locally |
| M01.4 | MySQL connection | `app/Core/Database/Database.php` using PDO native prepares | Implemented; live DB not verified |
| M01.5 | Migration runner | `app/Core/Database/MigrationRunner.php`, `database/migrations/` | Implemented; live DB not verified |
| M01.6 | HTTP request/response and routing | `app/Core/Http/`, `app/Core/Router.php` | Implemented locally |
| M01.7 | Error handling | `app/Core/ErrorHandler.php` | Implemented locally |
| M01.8 | Structured logging | `app/Core/Logging/Logger.php` | Implemented locally |
| M01.9 | Health checks | `/health/live`, `/health/ready` | Implemented; readiness requires live DB |
| M01.10 | PHPUnit and CI | `phpunit.xml`, `tests/`, `.github/workflows/ci.yml` | Tests authored; PHPUnit not run in this environment |
| M01.11 | WSI branding | `public/assets/images/`, `docs/assets/` | Original supplied logo/portrait included |
| M01.12 | Documentation and acceptance | `README.md`, `docs/ACCEPTANCE-M01.md` | Implemented locally |

## Verification evidence (2026-12-27)

| Check | Result | Evidence |
|---|---|---|
| PHP syntax | PASS | `php -l` on 25 PHP source/test/migration files; 25/25 passed |
| Composer manifest JSON | PASS | Parsed `composer.json`; PHP `^8.4`, PHPUnit `^11.5` constraints present |
| PSR-4 autoload + app controller | PASS | Dependency-free PHP smoke script loaded classes and dispatched home route |
| Configuration defaults | PASS | Runtime smoke test |
| Router behavior | PASS | Home route and liveness route succeeded; unknown path and wrong method returned 404 |
| Logger redaction | PASS | Runtime smoke test confirmed sensitive password context becomes `[REDACTED]` |
| Live HTTP home page | PASS | PHP built-in server returned HTTP 200 |
| Live HTTP liveness | PASS | `/health/live` returned HTTP 200 with `status=alive` |
| Live HTTP readiness | EXPECTED FAIL-CLOSED | `/health/ready` returned HTTP 503 because this environment has no PDO drivers / MySQL |
| Compose YAML syntax | PASS | Parsed successfully with PyYAML |
| PHPUnit suite | NOT RUN | Composer and PHPUnit are not installed |
| MySQL migrations/integration | NOT RUN | No `pdo_mysql` driver or MySQL server available |
| Docker build/Compose runtime | NOT RUN | Docker CLI/daemon unavailable |
| Nginx + PHP-FPM end-to-end | NOT RUN | Docker/Nginx runtime unavailable |

## Verification limitations

This execution environment has PHP 8.4.24 CLI, but Composer, PHPUnit and Docker are not installed, and PHP reports no PDO drivers. Therefore MySQL connection, migration execution, PHPUnit, Docker startup and Nginx/PHP-FPM integration remain unverified. The live readiness endpoint correctly fails closed with HTTP 503 rather than claiming database health.

**M01 is not complete.** The source package is ready for execution in a provisioned PHP 8.4 / MySQL 8.4 / Docker environment. Run the commands in `docs/ACCEPTANCE-M01.md` and update this register only with captured results. M02 has now been started. M01 remains open; no milestone completion is claimed.

## Subsequent CI verification

[CI run 52104397287](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52104397287) passed Composer validation and 16 PHPUnit tests (68 assertions) on PHP 8.4.29 and MySQL 8.4.13. Identity migration and PDO integration are verified within that suite. Docker/Nginx/PHP-FPM and health endpoint end-to-end acceptance remain open, as does verification of the missing repository branding assets and environment example. Earlier environment limitations above describe the original local execution, not this CI run.
