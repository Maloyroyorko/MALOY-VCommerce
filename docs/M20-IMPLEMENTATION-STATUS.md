# M20 — Web Top 10 education acceptance

Credit to: Maloy Roy Orko – Web Security Insights.

Development acceptance passed on 2026-12-28. The selected-control educational exercises are not deliberately exploitable vulnerabilities or comprehensive security certification.

## Verified implementation

- [Initial implementation](https://github.com/Maloyroyorko/MALOY-VCommerce/commit/1822c3ecb61388bae566fe2c249d36a768d555fb) and [JUnit normalization fix](https://github.com/Maloyroyorko/MALOY-VCommerce/commit/ef33a13f9679f650d934dc0face4243a99f39e99).
- [First run](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52236105745): suite passed 83 tests and 5418 assertions, but the Web evidence gate failed on JUnit class-name matching. The subsequent fix normalizes both namespace representations without weakening the acceptance requirements.
- [Verified corrected CI run](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52236285019): both jobs passed; PHPUnit 83 tests and 5418 assertions; 10/10 named Web category evidence groups passed (15 references, including shared tests); six deployed live checks passed; all ten exercise panels rendered; Linux packaged installer, fixture persistence, readiness recovery and lifecycle checks passed; Windows PowerShell configuration passed.
- [Verified release-candidate artifact](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52236285019/artifacts/18026796150), with archive structure and checksum verification. Not a stable release.

## Acceptance scope

The curriculum contains fixture instructions, expected observations and coverage limitations for every Web category. Four new unit tests supplement existing actual service and integration tests. The evidence gate checks current JUnit results, not a static claim of coverage. The complete education guide is [WEB-SECURITY-EXERCISES.md](WEB-SECURITY-EXERCISES.md). Native Windows Docker Desktop, independent security review and stable publication remain pending. Upstream dependency/image provenance and other category-specific limitations are documented, not resolved by M20.

M21 is ready for the next approved development scope.
