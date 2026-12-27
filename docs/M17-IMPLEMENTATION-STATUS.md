# M17 — UI/UX, documentation and lab management

Credit to: Maloy Roy Orko — Web Security Insights.

M16 was removed from the active roadmap at the project owner's request; numbering is retained. M17 delivers a functional training dashboard linked to actual application pages and existing local fixtures.

| Task | Implementation | Acceptance |
|---|---|---|
| M17.1 | Responsive storefront landing page with existing branding | Pending CI |
| M17.2 | Shared navigation across application modules | Pending CI |
| M17.3 | Local training dashboard | Pending CI |
| M17.4 | Eight defensive learning objectives mapped to real application features | Pending CI |
| M17.5 | Persistent browser progress and confirmation-protected reset | Pending CI |
| M17.6 | Real local liveness and database readiness | Pending CI |
| M17.7 | Synthetic catalogue preparation and local operator guide | Pending CI |
| M17.8 | Responsive layout and accessible controls | Pending CI |
| M17.9 | JavaScript state tests and headless browser acceptance | Pending CI |
| M17.10 | Complete repository regression, CI and tracker | Pending CI |

## Boundaries

Dashboard progress is self-reported, browser-local and contains only known objective identifiers. It does not reset the database or store credentials; existing Web/API authorization remains unchanged. The browser check uses only the disposable loopback deployment. Final install packaging, destructive database reset, full interactive checkout and independent accessibility/security review remain outside this acceptance.

See [local training guide](TRAINING-GUIDE.md).
