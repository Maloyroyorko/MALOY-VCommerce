# M18 — Deployment and release candidate
Credit to: Maloy Roy Orko — Web Security Insights.

| Task | Scope | Status |
|---|---|---|
| M18.1 | Docker packaging from committed source | Passed |
| M18.2 | Linux/Kali installer and lifecycle | Passed |
| M18.3 | Windows PowerShell installer | Configuration/syntax passed; native Docker Desktop manual validation pending |
| M18.4 | Local secrets and safe defaults | Passed |
| M18.5 | Migration, role and catalogue initialization | Passed |
| M18.6 | Start/stop/update/status; backup guidance | Passed |
| M18.7 | Installation and training documentation | Implemented and package verified |
| M18.8 | M01 foundation acceptance review | Passed |
| M18.9 | Full defensive regression and browser acceptance | Passed |
| M18.10 | ZIP archive and SHA-256 | Passed |
| M18.11 | GitHub and milestone tracker | Passed |
| M18.12 | Stable publication | Conditional owner approval received; publication blocked on native Windows acceptance |

Windows native Docker Desktop is not claimed as validated by the Windows configuration-only CI job. Owner approval is conditional; no stable tag or release will be published before native Windows acceptance.

## Acceptance evidence (2026-12-28)

CI [52162419530](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52162419530), implementation commit `f83a5c1e6093a6bc9f2c7f446a164d582280e677`: both jobs passed. PHPUnit 11.5.58, PHP 8.4.29, 76 tests / 5366 assertions in 39.466 s; two Node progress tests passed. Compose boundary validation, Nginx configuration, isolated worker, deployed Web/API, browser acceptance, ZIP integrity, SHA-256 verification and extracted Linux lifecycle passed. MySQL readiness HTTP 503 during outage and recovery, original logo serving, environment preservation, migration replay and persistent three-product catalogue were verified. Windows PowerShell syntax, configuration generation and preservation passed; full native Docker Desktop runtime has not been tested.

[Verified candidate artifact](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52162419530/artifacts/17996054231) (325280 bytes, expires 2027-01-27 Dhaka time). Contains MALOY-VCommerce-1.0.0.zip and SHA256SUMS.txt; CI verified the inner archive checksum. Outer Actions artifact digest: `sha256:1b93b876a93badb430b7e882b5d15f77017d56595d590e750012ef12049a5836`. This archive is tied to the implementation commit above, before this evidence-only tracker update. No stable tag or release has been created. M18 release-candidate acceptance passed on Linux; stable publication is gated by the outstanding Windows native validation.

## Final candidate review

[CI run 52162886055](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52162886055) also passed both jobs on commit `e46d881f279d5ac1650546d46ba25cac98d6d803`. PHPUnit: 76 tests and 5366 assertions, 42.115 seconds; the extracted package installation and checksum passed. [verified candidate ZIP and checksum](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52162886055/artifacts/17996717950) includes the updated historical tracker. The owner subsequently approved publication conditional on native Windows validation and release integrity; an attached Windows Docker Desktop environment is not available. The [Windows acceptance checklist](WINDOWS-ACCEPTANCE.md) records the remaining manual gate. No stable release is published.
