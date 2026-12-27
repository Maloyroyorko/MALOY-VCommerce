# M01 Acceptance

- [ ] PHP 8.4 and Composer validate/install dependencies.
- [ ] Nginx and PHP-FPM serve the application.
- [ ] /health/live returns 200; /health/ready returns 200 only with live MySQL, otherwise 503.
- [ ] PDO MySQL uses utf8mb4, exceptions and native prepared statements.
- [ ] Migrations are ordered, locked against concurrent runners, retry-safe and recorded only after success.
- [ ] Router distinguishes methods and unknown paths return 404.
- [ ] Production errors do not disclose exception details.
- [ ] Logger redacts credentials and tokens.
- [ ] PHPUnit unit and MySQL integration suites pass.
- [ ] Docker Compose starts; only Nginx is published on loopback; MySQL is private.
- [ ] Branding and docs are included.
- [ ] M02–M18 scope remains preserved.

Run: cp .env.example .env; edit secrets; composer validate --strict; composer install; vendor/bin/phpunit; docker compose up -d --build; docker compose exec app php bin/migrate.php; curl -i http://127.0.0.1:8080/health/live; curl -i http://127.0.0.1:8080/health/ready.

M01 remains open until all checks pass.
