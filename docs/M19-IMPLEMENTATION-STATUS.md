# M19 — Training architecture and isolation

Credit to: Maloy Roy Orko – Web Security Insights.

| Task | Scope | Status |
|---|---|---|
| M19.1 | Architecture and boundary documentation | Implemented |
| M19.2 | Local fixture configuration guard | CI pending |
| M19.3 | Stable synthetic catalogue manifest | CI pending |
| M19.4 | Read-only persistent fixture verification | CI pending |
| M19.5 | Extended Compose policy and configuration rejection tests | CI pending |
| M19.6 | Package integration and lifecycle verification | CI pending |
| M19.7 | Documentation, tracker and full regression | CI pending |

No unrestricted exploitation capabilities are implemented. See [training architecture](TRAINING-ARCHITECTURE.md) and [Phase II tracker](PHASE-II-TRACKER.md).

Initial [CI run 52234370892](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52234370892) passed the Compose and deployed browser stages but failed an existing integration test whose child process omitted the newly required loopback APP_URL. The test now explicitly supplies the local fixture URL; the guard remains unchanged. Corrected CI pending.
