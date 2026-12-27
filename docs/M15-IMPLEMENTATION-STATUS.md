# M15 — Security regression

Credit to: Maloy Roy Orko — Web Security Insights.

The regression gate combines existing M02–M14 tests with new tests for migration replay, transaction-scoped audit correlation, feature defaults, production route gates and a disposable Compose deployment. Only fixed loopback CI fixtures are used; no live external systems, live payments or attack automation.

| Task | Regression evidence | Acceptance |
|---|---|---|
| M15.1 | Consolidated route inventory, contracts and full-suite gating | Passed |
| M15.2 | Web response headers and deployed Nginx entry point | Passed |
| M15.3 | API schemas, versions, authentication and method contracts | Passed |
| M15.4 | Identity, session invalidation and role/ownership boundaries | Passed |
| M15.5 | OIDC consent, PKCE, revocation and production disablement | Passed |
| M15.6 | Commerce reservation, settlement, idempotency and production payment gate | Passed |
| M15.7 | Private document integrity and authenticated worker isolation | Passed |
| M15.8 | Migration ledger replay and legacy audit row preservation | Passed |
| M15.9 | Audit atomicity, request correlation, secret-free logging and configuration defaults | Passed |
| M15.10 | Fresh Compose deployment, full PHP/MySQL regression and CI evidence | Passed |

## Test locations

- `tests/Unit/SecurityRegressionTest.php`: feature flags default off, HTTP response policy, scoped audit context, test transport disabled outside testing.
- `tests/Integration/MigrationRegressionTest.php`: real migration ledger no-op replay, existing additive migration replay, audit row preservation, transaction rollback and commit, correlation context cleanup.
- `tests/Integration/CheckoutTest.php`: actual router rejects production/staging local test payments even when explicitly enabled, leaves pending order and stock unchanged; OIDC discovery and JWKS remain disabled. Existing M14 combined scenarios remain intact.
- `tests/fixtures/check-deployed-regression.php`: fixed loopback deployed Nginx/PHP/MySQL smoke check, fresh migrations and second no-op run, security headers, API contracts, unauthenticated denial and private storage edge.
- Prior identity, API inventory/schema, OIDC, checkout/concurrency, document, worker network and Compose configuration checks remain part of the same CI gate.

## Scope

This is development acceptance, not a security certification. The deployed smoke is not a full browser-driven checkout or complete production topology verification. Independent browser testing, host/IPv6 network review, production deployment acceptance and final packaging remain open. M16 requires explicit approval after M15 passes.

## Verified acceptance

[GitHub Actions run 52135960089](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52135960089) on commit `1543526c852c14f55ced1d7fe3e7d6aa1cc142f0`: success on first run. PHP 8.4.29, MySQL 8.4.13 and PHPUnit 11.5.58; **76 tests, 5366 assertions passed** in 36.336 seconds. Composer validation, normalized Compose policy, isolated document worker runtime and Nginx syntax passed. A new isolated Compose deployment of Nginx/PHP/MySQL passed fresh migrations and a no-op second migration run, then readiness, Web security headers, API version and access contracts, production OIDC disablement and private storage edge checks. No production service was contacted.

M15 development acceptance passed. M16 requires approval. Full interactive browser acceptance and final deployment/release gates remain pending.

Roadmap update: M16 was subsequently removed at the project owner's request. M17 is the next active milestone.
