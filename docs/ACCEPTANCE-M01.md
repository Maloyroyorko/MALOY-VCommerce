# M01 Acceptance

- [x] PHP 8.4 and Composer validate/install dependencies.
- [x] Nginx and PHP-FPM serve the application.
- [x] /health/live returns 200; /health/ready returns 200 only with live MySQL, otherwise 503.
- [x] PDO MySQL uses utf8mb4, exceptions and native prepared statements.
- [x] Migrations are ordered, use an advisory lock, record successful execution, and replay without pending migrations (source review and repeated CI execution; arbitrary interrupted DDL recovery is not separately established).
- [x] Router distinguishes methods and unknown paths return 404.
- [x] Production errors do not disclose exception details.
- [x] Logger redacts credentials and tokens.
- [x] PHPUnit unit and MySQL integration suites pass.
- [x] Docker Compose starts; only Nginx is published on loopback; MySQL is private.
- [x] Branding and docs are included.
- [x] Revised defensive M02–M18 roadmap remains documented; M16 was removed as directed. The original intentionally exploitable edition is not implemented.

Run: cp .env.example .env; edit secrets; composer validate --strict; composer install; vendor/bin/phpunit; docker compose up -d --build; docker compose exec app php bin/migrate.php; curl -i http://127.0.0.1:8080/health/live; curl -i http://127.0.0.1:8080/health/ready.

Development foundation acceptance passed under the revised roadmap: CI [52162419530](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52162419530), implementation commit `f83a5c1e6093a6bc9f2c7f446a164d582280e677`. The actual packaged Linux installer, MySQL availability/recovery, original branding and full regression passed. See [M01 status](M01-IMPLEMENTATION-STATUS.md) and [M18 status](M18-IMPLEMENTATION-STATUS.md).
