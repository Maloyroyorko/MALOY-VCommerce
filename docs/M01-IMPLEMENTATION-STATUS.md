# M01 — Project Foundation

**Status: In progress — acceptance pending.**

| Task | Scope | Status |
|---|---|---|
| M01.1 | Repository structure | Implemented |
| M01.2 | PHP bootstrap/autoload | Implemented |
| M01.3 | Environment configuration | Implemented |
| M01.4 | MySQL PDO connection | Implemented; live DB check pending |
| M01.5 | Migration runner | Implemented; live DB check pending |
| M01.6 | HTTP abstractions and routing | Implemented |
| M01.7 | Error handling | Implemented |
| M01.8 | Structured logging/redaction | Implemented |
| M01.9 | Liveness and readiness | Implemented; live DB check pending |
| M01.10 | PHPUnit and CI | Authored; CI not yet run |
| M01.11 | WSI branding | Original logo/portrait included in local archive; repository upload pending |
| M01.12 | Documentation and acceptance | In progress |

Evidence from local package: PHP syntax 29/29 passed; manual smoke checks 6/6 passed; HTTP home and liveness 200; readiness 503 without a PDO driver. Composer/PHPUnit, MySQL 8.4, Docker and Nginx runtime were unavailable, so M01 remains open.
