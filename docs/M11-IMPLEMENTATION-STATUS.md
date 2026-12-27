# M11 — API security testing

Status: implementation submitted for CI verification. Do not mark acceptance passed until GitHub Actions succeeds.

See [OWASP coverage matrix](M11-API-SECURITY-COVERAGE.md), [inventory](api-inventory.json) and [OpenAPI](openapi.json).

| Task | Scope | Status |
|---|---|---|
| M11.1 | OWASP API 2023 control matrix | Implemented |
| M11.2 | Object-level authorization | Regression added |
| M11.3 | Function-level authorization | Regression added |
| M11.4 | Property authorization | Explicit allowlists and response checks |
| M11.5 | Token validation | Local lifecycle regression |
| M11.6 | Request schema and limits | Selected DTOs and boundary checks |
| M11.7 | Response schema | Selected closed-model checks |
| M11.8 | API inventory | 79 operations; contract parity |
| M11.9 | Bounded resource and business rules | Regression added |
| M11.10 | Full regression and CI | Pending verification |

Run the existing CI regression suite with a disposable MySQL database. Tests must not point at live installations. M12 remains gated on approval.
