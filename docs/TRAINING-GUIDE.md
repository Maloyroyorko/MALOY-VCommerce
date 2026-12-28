# MALOY VCommerce — local training guide

Credit to: Maloy Roy Orko — Web Security Insights.

This application uses persistent commerce records and real local services. The dashboard is a defensive learning checklist, not a vulnerability scanner or automatic proof of exploitation. Do not expose a training deployment to the public internet or use real credentials, payment data, addresses or documents.

## Prepare a disposable local instance

Follow the [installation guide](INSTALLATION.md) for PHP/MySQL or Docker setup. Use a new local database or disposable Compose project. Configure unique database credentials, keep the ingress bound to loopback, run migrations and seed the roles. Optional demo products are provided by the existing operator-only catalogue seeder. Set APP_ENV=local for the local catalogue fixture and optional demo features. The seeder creates three synthetic listings and no published fixture password. Re-running it does not intentionally overwrite existing fixture products; it is not a database reset.

For a Docker deployment, after configuring the local .env:

```sh
docker compose -p maloy-vcommerce up -d --build
docker compose -p maloy-vcommerce exec app php bin/migrate.php
docker compose -p maloy-vcommerce exec app php bin/seed-roles.php
docker compose -p maloy-vcommerce exec app php bin/seed-catalogue.php
```

Open `http://127.0.0.1:8080/` and navigate to Training dashboard. Register disposable customer accounts via Account centre and follow the private operator mailbox procedure in the [walkthrough](WALKTHROUGH.md). Use a separate approved seller/administrator account only when the local operator has granted the appropriate role. No default administrator credential is distributed.

The [local training architecture](TRAINING-ARCHITECTURE.md) documents the dedicated fixture guard, synthetic catalogue manifest and read-only verification command.

## Learning objectives

| Objective | Application page | Expected defensive behaviour |
|---|---|---|
| Identity and sessions | /account.html | Verified accounts, session revocation, password change and logout |
| Catalogue and input | /catalogue.html | Validated filters and persistent synthetic inventory |
| Commerce integrity | /cart.html, /checkout.html | Server-calculated totals, reservations and local test settlement |
| Roles | /management.html, /management.html?mode=admin | Separate role-authorized workspaces |
| REST contracts | /api/v1/meta | Versioned metadata and documented contracts; see OpenAPI and API inventory |
| Local identity | /oidc-callback.html | Explicit local provider opt-in, consent and scoped information |
| Private documents | /documents.html | Private notes and paid test invoices |
| Audit and service isolation | /account.html, /health/ready | Account-scoped activity and real readiness; worker isolation checked by CI |

Optional local test payments and OIDC remain disabled by default. Follow the [walkthrough](WALKTHROUGH.md) for local feature opt-in and OIDC signing-key generation. The private worker is optional and has no public ingress.

## Live verification exercises

From the training dashboard open **Live verification exercises** and run the six fixed read-only HTTP checks. See [VERIFICATION-EXERCISES.md](VERIFICATION-EXERCISES.md) for the expected responses and limitations. These observations are separate from the self-reported learning checklist.

## Web and API curriculum

Open **OWASP curriculum** from the training dashboard. The 25 topic cards map ten Web categories, ten API categories and five focused topics to real workflows, live observations or documentation review. See [SECURITY-CURRICULUM.md](SECURITY-CURRICULUM.md). Completion is self-reported and separate from the dashboard checklist. The [Web exercise guide](WEB-SECURITY-EXERCISES.md) and [API exercise guide](API-SECURITY-EXERCISES.md) each provide ten fixture-specific activities and CI evidence references. The [OAuth/OIDC exercise guide](OIDC-SECURITY-EXERCISES.md) provides six additional activities within the F01 focus card.

## Progress and reset

The dashboard stores only the completed objective identifiers in browser local storage under a versioned key. No accounts, credentials, tokens or commerce data are stored by the checklist. Completion is self-reported and persists across reloads in the same browser/origin; it is not shared across users or devices. If browser storage is unavailable, it remains in page memory only.

Select Reset my progress and confirm to clear the checklist. This does not reset the database or revoke sessions. To begin with fresh commerce records, prepare a separate disposable database/Compose project and apply migrations and seed data; do not delete an existing or shared environment. Use the documented installer lifecycle; no automated destructive reset is provided.

## Verify the application

Run `composer test` with the repository's disposable MySQL integration configuration for full coverage. The CI workflow also validates Docker network policy, isolated worker runtime, Nginx configuration, a fresh Compose deployment, the JavaScript progress model and a headless browser check against the real local deployment. The browser test uses only the fixed loopback Compose instance, checks synthetic catalogue rendering and module navigation, and performs no external requests.

See [GitHub Actions](https://github.com/Maloyroyorko/MALOY-VCommerce/actions) for test evidence. The browser smoke is not a comprehensive interactive test of every protected commerce screen, accessibility audit, or proof that the application is vulnerable.
