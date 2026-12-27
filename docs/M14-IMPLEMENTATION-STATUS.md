# M14 — Combined security scenarios

Credit: Maloy Roy Orko

These fixtures use disposable MySQL data, bounded local PHP processes and fixed loopback destinations only. No external targets, arbitrary destinations or live payment systems are involved.

| Task | Implementation | Acceptance |
|---|---|---|
| M14.1 | Real cross-module fixture accounts and transaction data | Pending CI |
| M14.2 | Authentication and session lifecycle | Pending CI |
| M14.3 | Role and object ownership checks | Pending CI |
| M14.4 | Web and versioned API response contracts | Pending CI |
| M14.5 | Local OIDC consent, PKCE and token boundaries | Pending CI |
| M14.6 | Order reservations and idempotent test settlement | Pending CI |
| M14.7 | Private invoice access and integrity | Pending CI |
| M14.8 | Authenticated fixed-endpoint document worker | Pending CI |
| M14.9 | Request/audit correlation and secret-free logs | Pending CI |
| M14.10 | Complete regression and CI | Pending CI |

Run database migrations before serving requests. HTTP domain audit events inherit the server-generated request ID rather than any incoming header. Historical and non-HTTP events retain null correlation IDs; HTTP logs capture registered route labels and response status without request bodies, credentials or query data. Audit inserts participate in domain transactions. The owner and admin audit APIs expose the additive request_id field.

The combined scenarios exercise real API and database behavior. The document worker is executed in a bounded local process with explicit test-only transport. Existing Docker worker network checks remain separate from combined functional checks. Full interactive browser, host/IPv6 network review and production deployment validation remain outside this acceptance.
