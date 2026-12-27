# Architecture Roadmap

M01 runtime: Browser → Nginx → PHP-FPM/public/index.php → Request/Router/Controllers → Logger/Error Handler/PDO → MySQL 8.4.

M02 identity: persistent users, profiles, addresses, sessions, password-reset and email-verification tokens; role/permission enforcement; audit events. Token secrets are stored as hashes.

M03 catalogue; M04 cart/wishlist; M05 checkout/payments; M06 seller/admin; M07 REST API; M08 OAuth 2.0/OIDC; M09 documents/internal services; M10 web vulnerabilities; M11 API vulnerabilities; M12 advanced SSRF; M13 bounded DoS/concurrency; M14 exploitation chains; M15 security regression; M16 patched application; M17 lab docs/UX; M18 Docker/Linux/Windows installers and release.

Vulnerable services remain isolated and local-only. Features are not considered implemented until working workflows and tests exist.
