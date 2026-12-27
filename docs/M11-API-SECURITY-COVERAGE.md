# M11 — OWASP API Security Top 10 (2023)

Reference: [OWASP API Security Top 10 2023](https://owasp.org/API-Security/editions/2023/en/0x11-t10/).

This is a defensive coverage matrix for the real commerce application, not a claim that all risks are eliminated. Tests use disposable database fixtures and loopback HTTP only. No external targets, live payment systems, stress traffic or exploit automation.

| Risk | Relevant controls and regression evidence | Remaining review |
|---|---|---|
| API1 — Object-level authorization | Order, address and document ownership; two synthetic customers, owner access and non-owner denial; existing seller/checkout management checks | Expand object/action coverage across all resources |
| API2 — Authentication | Missing, invalid, unknown, expired and revoked bearer credentials; password rotation, verification and OIDC tests | Deployment TLS and comprehensive authentication throttling |
| API3 — Property-level authorization | Explicit request allowlists on customer profile/address/session, shopping, order and document mutations; closed profile/token/document response contracts and no-state-change assertions | Seller/admin and other response DTOs need broader coverage |
| API4 — Resource consumption | JSON byte/depth bounds, pagination bounds, document maximum size, existing stock and quota tests | [M13](M13-IMPLEMENTATION-STATUS.md) adds bounded peer-based rate limits and concurrency checks; production capacity remains unverified. |
| API5 — Function-level authorization | Customer denied seller/admin operations; middleware and role regression from M02/M06 | Complete permission/action matrix and human review |
| API6 — Sensitive business flows | Order idempotency, inventory reservations, verified accounts, recovery cooldown and local test payments | Abuse controls and operational review |
| API7 — Server-side request forgery | Existing fixed authenticated document worker boundary; no arbitrary remote fetch feature added | Dedicated service-boundary and egress review in [M12](M12-IMPLEMENTATION-STATUS.md) |
| API8 — Misconfiguration | API error/response headers, no-store, Docker Compose and Nginx configuration checks | Running Docker deployment review and production config |
| API9 — Inventory | 79 versioned REST operations, checked-in machine-readable inventory, exact route/OpenAPI parity and documented authentication policy | Review runtime deployments, hosts and OIDC inventory separately |
| API10 — API consumption | Local document worker authentication, output size and PDF validation; local OIDC integration checks | Independent dependency and integration review |

## Contract and inventory

- `docs/openapi.json`: selected request models reject unknown properties; profile, session, token, ID, metadata and document models are closed.
- `docs/api-inventory.json`: version 1 method, path and access policy; checked against OpenAPI, which is checked against actual route registration.
- `tests/Support/ApiResponseAssertions.php`: deliberately restricted checker for closed scalar response models; not a general OpenAPI validator.
- No live API probing or load test is included. M11 acceptance is based on bounded developer regression tests; separate deployment and independent security review remain pending.
