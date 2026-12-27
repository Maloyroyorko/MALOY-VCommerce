# M02 Acceptance Criteria

M02 is complete only when all tasks M02.1–M02.10 are implemented and verified.

- [x] M02.1 Identity schema migrates cleanly; role seeding is idempotent.
- [x] M02.2 Registration validates and normalizes email, prevents duplicate accounts, hashes passwords, assigns only the customer role, and writes account/profile/audit records transactionally.
- [x] M02.3 Login/logout work; session identifier rotates after authentication; session expiry and revocation are enforced.
- [x] M02.4 Password change verifies the current password, uses PHP password APIs and invalidates other sessions.
- [x] M02.5 Reset tokens are random, hashed at rest, single-use, expiring and do not disclose account existence.
- [x] M02.6 Verification tokens are random, hashed at rest, single-use and expiring; email is captured locally without an external mail dependency.
- [x] M02.7 Profile/address CRUD is ownership-scoped and validated.
- [x] M02.8 Role/permission checks are enforced server-side on protected routes; deny by default.
- [x] M02.9 Users can inspect/revoke their own sessions; sensitive identity events are audited without storing secrets.
- [x] M02.10 Functional, authorization, session, token and regression tests pass.
- [x] M01 regression suite continues to pass.

No M02 task is complete based solely on documentation or a stub. Every task needs working code, persistence and test evidence.

Development acceptance evidence: [CI run 52106451721](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52106451721), commit `f942d60ab196640759afaea1aab1b1a1f8287460`: 27 tests, 235 assertions, no failures; PHPUnit 11.5.58, PHP 8.4.29, MySQL 8.4.13. Registration/audit, verification, reset expiry/replay, owner authorization, session revocation and real loopback HTTP integration are covered. The available M01 regression suite and health endpoints passed in the PHP development environment. This is not a claim that M01 Docker/Nginx acceptance is complete. Interactive browser use, Docker/PHP-FPM, concurrency stress and independent review remain unverified. Local email capture requires trusted operator access and periodic removal of expired messages.
