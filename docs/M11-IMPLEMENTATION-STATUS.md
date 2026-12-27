# M11 — API security testing

Status: **development acceptance passed**. M12 remains gated on approval.

See [OWASP coverage matrix](M11-API-SECURITY-COVERAGE.md), [inventory](api-inventory.json) and [OpenAPI](openapi.json).

| Task | Scope | Status |
|---|---|---|
| M11.1 | OWASP API 2023 control matrix | Mapped; gaps documented |
| M11.2 | Object-level authorization | Passed |
| M11.3 | Function-level authorization | Passed |
| M11.4 | Property authorization | Selected mutation allowlists passed |
| M11.5 | Token validation | Passed |
| M11.6 | Request schema and limits | Selected DTO and boundary checks passed |
| M11.7 | Response schema | Selected closed-model checks passed |
| M11.8 | API inventory | 79 operations; contract parity passed |
| M11.9 | Bounded resource and business rules | Local boundaries passed; operational review pending |
| M11.10 | Full regression and CI | 58 tests, 4674 assertions passed |

## Acceptance evidence

CI [run 52131164168](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52131164168), implementation commit `de450212467a8e6927cf4eb307005cd11da5744e`: PHP 8.4.29, MySQL 8.4.13 and PHPUnit 11.5.58; **58 tests, 4674 assertions passed** in 24.119 seconds. Composer validation, Docker Compose configuration and isolated Nginx syntax also passed. Initial run 52130912587 failed two legacy cart expectations; the correction verifies rejection of unexpected properties, unchanged state and valid price calculation.

## Limitations

Selected request and response contracts are verified rather than every schema keyword for every endpoint. Unknown fields in selected mutation DTOs now return HTTP 422 instead of being ignored. Full OpenAPI validation, operational resource limits, interactive browser review and isolated Docker deployment acceptance remain outstanding. Tests must not point at live installations.
