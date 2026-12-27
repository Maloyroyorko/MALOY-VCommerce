# M14 — Combined security scenarios

Credit: Maloy Roy Orko

These fixtures use disposable MySQL data, bounded local PHP processes and fixed loopback destinations only. No external targets, arbitrary destinations or live payment systems are involved.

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

Run database migrations before serving requests. HTTP domain audit events inherit the server-generated request ID rather than any incoming header. Historical and non-HTTP events retain null correlation IDs; HTTP logs capture registered route labels and response status without request bodies, credentials or query data. Audit inserts participate in domain transactions. The owner and admin audit APIs expose the additive request_id field.

The combined scenarios exercise real API and database behavior. The document worker is executed in a bounded local process with explicit test-only transport. Existing Docker worker network checks remain separate from combined functional checks. Full interactive browser, host/IPv6 network review and production deployment validation remain outside this acceptance.

## Verified acceptance

[GitHub Actions run 52135117675](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52135117675) on commit `6e8beea27637fd2e0e9ee547f0d45a214db862d9`: success. PHP 8.4.29, MySQL 8.4.13, PHPUnit 11.5.58; **69 tests, 5320 assertions passed** in 38.630 seconds. Composer, normalized Compose network policy, isolated worker runtime (including IPv4 default-route absence and authenticated render), and Nginx syntax passed. Initial run [52134869399](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52134869399) found the missing private signing-key fixture directory; the corrective commit initialized it with mode 0700 before creating the ephemeral key.

M14 development acceptance passed. M15 requires approval; M01 and release deployment acceptance remain pending.
