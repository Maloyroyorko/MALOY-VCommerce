# M22 — OAuth 2.0 and OpenID Connect security education acceptance

Credit to: Maloy Roy Orko – Web Security Insights.

Development acceptance passed on 2026-12-28. The six exercises concern the existing bounded local identity provider, not intentionally vulnerable implementation or certified standards conformance.

## Verified evidence

- [Implementation commit](https://github.com/Maloyroyorko/MALOY-VCommerce/commit/d51631939e513e9999c7224fae4d9fea89332903).
- [GitHub Actions run 52239764286](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52239764286): both jobs passed, **92 PHPUnit tests and 5490 assertions**, up from 87 tests and 5455 assertions in M21.
- All ten Web categories, ten API categories and six OIDC education items passed their named selected-control evidence checks; the six OIDC items have 12 category-to-test references (shared tests counted in each mapping).
- Browser regression rendered the existing Web/API panels and expanded the new six identity exercise panels; all six fixed local live observations passed. The browser did not complete all interactive identity flows, which remain separate acceptance work.
- Composer, normalized Compose isolation, actual private document worker, Nginx, local deployment, packaged Linux installation and lifecycle, persistent synthetic fixtures and Windows PowerShell configuration passed.
- [Release candidate artifact and checksums](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52239764286/artifacts/18027862042), archive integrity verified. No stable release published.

Five in-process tests use temporary private keys and a stubbed database to validate the existing provider's local metadata, issuer configuration, authorization request normalization, required transaction parameters and public-only JWKS. The existing real loopback HTTP/MySQL integration supplies normal consent, exchange, scope and session lifecycle evidence. Local JavaScript tests passed (4/4); synthetic evidence-report checks rejected missing, skipped and zero-assertion references across all three groups. PHP was not available in the working shell; runtime acceptance was performed in CI.

See [OAuth/OIDC security exercise guide](OIDC-SECURITY-EXERCISES.md) for the six activities and limitations. The 25 top-level curriculum topics and existing saved review state remain unchanged. Independent standards conformance, rotation, native Windows Docker Desktop runtime and stable publication remain pending. M23 is ready for the next approved scope.
