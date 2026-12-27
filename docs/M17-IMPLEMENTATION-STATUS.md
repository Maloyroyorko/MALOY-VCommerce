# M17 — UI/UX, documentation and lab management

Credit to: Maloy Roy Orko — Web Security Insights.

M16 was removed from the active roadmap at the project owner's request; numbering is retained. M17 delivers a functional training dashboard linked to actual application pages and existing local fixtures.

| Task | Implementation | Acceptance |
|---|---|---|
| M17.1 | Responsive storefront landing page with existing branding | Passed |
| M17.2 | Shared navigation across application modules | Passed |
| M17.3 | Local training dashboard | Passed |
| M17.4 | Eight defensive learning objectives mapped to real application features | Passed |
| M17.5 | Persistent browser progress and confirmation-protected reset | Passed |
| M17.6 | Real local liveness and database readiness | Passed |
| M17.7 | Synthetic catalogue preparation and local operator guide | Passed |
| M17.8 | Responsive layout and accessible controls | Passed |
| M17.9 | JavaScript state tests and headless browser acceptance | Passed |
| M17.10 | Complete repository regression, CI and tracker | Passed |

## Boundaries

Dashboard progress is self-reported, browser-local and contains only known objective identifiers. It does not reset the database or store credentials; existing Web/API authorization remains unchanged. The browser check uses only the disposable loopback deployment. Final install packaging, destructive database reset, full interactive checkout and independent accessibility/security review remain outside this acceptance.

See [local training guide](TRAINING-GUIDE.md).

## Verified acceptance

[GitHub Actions run 52137858183](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52137858183) on commit `f0bf8d34999ab445ccbf17a9b29b52ace3d1b72e`: success on first run. PHP 8.4.29, MySQL 8.4.13 and PHPUnit 11.5.58; **76 tests, 5366 assertions passed** in 33.106 seconds. Two Node progress-model tests passed. Composer validation, normalized Compose network policy, isolated document worker runtime, Nginx syntax, fresh migration and no-op replay, and deployed Web/API smoke passed. The local headless browser verified live/ready indicators, completed-objective persistence, cancel and confirmed reset, 390px mobile overflow checks, real synthetic catalogue and product detail, and module navigation.

M17 development acceptance passed. M18 requires approval. No separate M16 implementation is part of the active roadmap.
