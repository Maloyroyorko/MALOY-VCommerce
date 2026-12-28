# M21 — OWASP API Top 10 education acceptance

Credit to: Maloy Roy Orko – Web Security Insights.

Development acceptance passed on 2026-12-28. The curriculum maps all ten OWASP API Security Top 10:2023 categories to bounded local activities and selected-control regression evidence, without introducing intentionally vulnerable behavior or implying comprehensive OWASP coverage.

## Verified evidence

- [Implementation commit](https://github.com/Maloyroyorko/MALOY-VCommerce/commit/0ea989ecc811619b314b9698a70a5eecb9500d60).
- [GitHub Actions run 52238706075](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52238706075): both jobs passed. PHPUnit: **87 tests, 5455 assertions**, up from 83 tests and 5418 assertions in M20.
- All ten Web and ten API category evidence groups passed, including 18 API category-to-test references (some shared tests). Browser smoke rendered and expanded all ten API and ten Web fixture panels; all six fixed live observations passed.
- Normalized Compose boundaries, isolated worker runtime, versioned API contracts, Linux packaged installer, readiness recovery, persistence and lifecycle checks passed. Windows PowerShell configuration passed.
- [Release candidate archive and checksums](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52238706075/artifacts/18027342290): package structure and checksum checks passed. No stable release published.

Four new in-process tests cover ordinary synthetic profile shape, UTF-8 JSON byte bounds, the fixed rate-limit response contract and metadata/correlation policy. Local JavaScript tests passed and sample evidence checker reports with missing, skipped or zero-assertion tests correctly failed; full PHP testing was carried out in CI because PHP was not available in the working shell.

See [API exercise guide](API-SECURITY-EXERCISES.md) for category-specific fixtures, activities, references and review limits. Native Windows Docker Desktop runtime, broader independent assessment and stable publication remain pending. M22 is ready for the next approved scope.
