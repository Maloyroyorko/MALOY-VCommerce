# M19 — Training architecture and isolation

Credit to: Maloy Roy Orko – Web Security Insights.

| Task | Scope | Status |
|---|---|---|
| M19.1 | Architecture and boundary documentation | Implemented |
| M19.2 | Local fixture configuration guard | Passed |
| M19.3 | Stable synthetic catalogue manifest | Passed |
| M19.4 | Read-only persistent fixture verification | Passed |
| M19.5 | Extended Compose policy and configuration rejection tests | Passed |
| M19.6 | Package integration and lifecycle verification | Passed |
| M19.7 | Documentation, tracker and full regression | Passed |

No unrestricted exploitation capabilities are implemented. See [training architecture](TRAINING-ARCHITECTURE.md) and [Phase II tracker](PHASE-II-TRACKER.md).

Initial [CI run 52234370892](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52234370892) passed the Compose and deployed browser stages but failed an existing integration test whose child process omitted the newly required loopback APP_URL. The test now explicitly supplies the local fixture URL; the guard remains unchanged. Corrected CI passed.

## Verified acceptance (2026-12-28)

[CI run 52234751541](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52234751541), implementation correction commit `d2ab9e22148e6556af64b80c41b6eaafa27d66c9`: both jobs passed. PHPUnit 79 tests, 5394 assertions; Compose boundary policy passed and all five changed configuration cases were rejected; browser and existing Web/API checks passed. The actual package installed fresh, verified three synthetic product/variant identities and the dedicated seller, repeated the seeder, refused production-mode seeding before a database connection, and verified the same fixture identities after restart/update. ZIP checksum and Windows PowerShell configuration passed. [Verified package](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52234751541/artifacts/18024319244) is tied to the tested implementation commit, before this evidence-only tracker update. Native Windows runtime and independent host/IPv6 validation remain outstanding. No intentionally exploitable mode has been introduced.
