# M10 — Web Security Testing

Status: implementation submitted; CI acceptance pending.

- [OWASP Top 10:2025 coverage matrix](M10-OWASP-COVERAGE.md): ten categories with evidence and remaining review.
- Shared browser response security headers for PHP responses; Nginx header defaults for static responses; exact front-controller entry, disabled powered-by disclosure, bounded input and header/body timeouts. Strict CSP uses self-hosted resources, with existing route-specific policies retained. No HSTS because the local listener is HTTP only.
- Server request logs use registered route labels rather than untrusted paths; error handlers never display exception messages, including when debug is configured; structured log fields are redacted, length/depth bounded and JSON encoded. This is not a guarantee that arbitrary free-text messages contain no personal data.
- Unit regressions exercise header defaults, response-policy preservation, ordinary input validation, structured logging and configuration guardrails.
- Existing local HTTP integration now verifies successful and rejected authentication/authorization, password hashing/session digests, input round-trip, response headers and file handling. Existing order, OIDC, document, catalogue and management tests remain in the suite.
- CI checks Compose configuration and Nginx syntax in addition to PHP/MySQL regressions.

M10 is scoped to defensive verification of selected controls, with no new attack or vulnerability endpoints and no external testing. No independent penetration test, browser execution, full deployment or standards certification is claimed. CSP browser compatibility, TLS, supply-chain provenance, login throttling and centralized alerts require further review. See the matrix for specific gaps.

Credit: Maloy Roy Orko – Web Security Insights.
