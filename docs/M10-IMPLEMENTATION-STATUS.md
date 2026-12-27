# M10 — Web Security Testing

Status: development acceptance passed; interactive browser and full deployment review pending. M11 awaits approval.

- [OWASP Top 10:2025 coverage matrix](M10-OWASP-COVERAGE.md): ten categories with evidence and remaining review.
- Shared browser response security headers for PHP responses; Nginx header defaults for static responses; exact front-controller entry, disabled powered-by disclosure, bounded input and header/body timeouts. Strict CSP uses self-hosted resources, with existing route-specific policies retained. No HSTS because the local listener is HTTP only.
- Server request logs use registered route labels rather than untrusted paths; error handlers never display exception messages, including when debug is configured; structured log fields are redacted, length/depth bounded and JSON encoded. This is not a guarantee that arbitrary free-text messages contain no personal data.
- Unit regressions exercise header defaults, response-policy preservation, ordinary input validation, structured logging and configuration guardrails.
- Existing local HTTP integration now verifies successful and rejected authentication/authorization, password hashing/session digests, input round-trip, response headers and file handling. Existing order, OIDC, document, catalogue and management tests remain in the suite.
- CI checks Compose configuration and Nginx syntax in addition to PHP/MySQL regressions.

M10 is scoped to defensive verification of selected controls, with no new attack or vulnerability endpoints and no external testing. No independent penetration test, browser execution, full deployment or standards certification is claimed. CSP browser compatibility, TLS, supply-chain provenance, login throttling and centralized alerts require further review. See the matrix for specific gaps.

## Verified acceptance evidence

- Implementation commit: [b25878649ed4837139d84b0186469ac750f735ce](https://github.com/Maloyroyorko/MALOY-VCommerce/commit/b25878649ed4837139d84b0186469ac750f735ce).
- [GitHub Actions run 52130131673](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52130131673): success; PHP 8.4.29, MySQL 8.4 service, PHPUnit 11.5.58 and Composer validation passed.
- `OK (56 tests, 4423 assertions)` in 33.783 seconds. Includes new header, validation, structured log and configuration assertions plus existing local identity, documents and commerce integration tests.
- Docker Compose configuration validation (both optional profiles) and isolated Nginx configuration syntax check passed. Nginx reported syntax OK and configuration test successful.
- Ten existing browser HTML templates were checked for inline script, style and event handler attributes; none were found. Interactive CSP compatibility and complete container deployment remain unverified.

Credit: Maloy Roy Orko – Web Security Insights.
