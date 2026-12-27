# M10 — OWASP web control coverage

Reference: [OWASP Top 10:2025](https://top10.owasp.org/2025/0x00_2025-Introduction/). This matrix is a development control/evidence register, not a penetration test, vulnerability catalog, proof of exploitability, or certification. Tests run only against disposable application fixtures, an ephemeral local HTTP listener, or in-process components. No third-party destinations, active scanning, destructive loads or exploit chains are part of M10.

| Category (2025) | Implemented control and evidence | Coverage status / outstanding verification |
|---|---|---|
| A01 — Broken Access Control | Session/permission middleware, resource ownership, own document access, scoped OIDC claims; IdentityHttpTest, CheckoutTest, OidcHttpTest, catalogue/management tests | Selected controls exercised; full endpoint/role matrix and service trust review remain |
| A02 — Security Misconfiguration | Loopback publishing, private document network, default disabled OIDC/test payment, Nginx front controller and security headers, static config tests | Selected controls exercised; interactive browser and production TLS/config review pending |
| A03 — Software Supply Chain Failures | Composer manifest validation, restricted Composer plugins, CI dependency install | Partial; reproducible committed dependency lock, dependency advisory inventory, image digest pinning and signed provenance pending |
| A04 — Cryptographic Failures | Password hashing, SHA-256 session digests, RSA ID-token signature, SHA-256 document integrity | Selected storage/signature checks; TLS, key rotation, secret management and independent cryptographic review pending |
| A05 — Injection | Schema/type/size checks, parameterized persistent account fields, safe frontend text rendering, bounded PDF text | Selected safe data handling checked, interactive browser rendering and independent code review pending |
| A06 — Insecure Design | Server-authoritative pricing and paid invoices, order transition rules, quota and size caps, explicit OIDC consent, fixed private rendering service | Selected workflow controls tested; threat model, concurrency and resource-limit review pending |
| A07 — Authentication Failures | Verified accounts, bearer sessions, password reset and rotation, PKCE, logout and revocation | Selected controls exercised; login throttling, MFA and session policy review remain |
| A08 — Software or Data Integrity Failures | Persisted order snapshots, document checksum, signed ID token, transactional code consumption and checkout | Selected checks; signed build provenance, tamper-resilient audit storage and backup verification pending |
| A09 — Security Logging & Alerting Failures | Structured redacted logs, request IDs, grant/order/document lifecycle events; WebSecurityControlsTest and existing HTTP tests | Logging exercised; centralized monitoring, alerts, retention and response drills pending |
| A10 — Mishandling of Exceptional Conditions | Generic external exceptions, class-only internal exceptions, bounded request parsing and response codes; WebSecurityControlsTest and API contract tests | Selected checks; fault-injection, independent resilience and deployment verification pending |

SSRF is included in A01 in the 2025 edition; dedicated internal-service boundary review remains planned for M12. This matrix does not imply that the wider OWASP categories are fully tested or that the application is vulnerability-free. Earlier milestones retain their existing deployment acceptance caveats.

## CI evidence

[Verified run 52130131673](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52130131673): 56 tests, 4423 assertions, Compose configuration and isolated Nginx syntax checks passed. This supports the named selected controls, not comprehensive OWASP certification.

## Test commands

```sh
composer validate --strict
vendor/bin/phpunit
```

Full integration requires disposable MySQL 8.4 and DB_INTEGRATION_TESTS=1. Only run the integration suite in a test database; fixtures may be created and removed. CI uses its own database service. Local development mode is not production security assurance.

Credit: Maloy Roy Orko – Web Security Insights.
