# M02 Acceptance Criteria

M02 is complete only when all tasks M02.1–M02.10 are implemented and verified.

- [x] M02.1 Identity schema migrates cleanly; role seeding is idempotent.
- [ ] M02.2 Registration validates and normalizes email, prevents duplicate accounts, hashes passwords, assigns only the customer role, and writes account/profile/audit records transactionally.
- [ ] M02.3 Login/logout work; session identifier rotates after authentication; session expiry and revocation are enforced.
- [x] M02.4 Password change verifies the current password, uses PHP password APIs and invalidates other sessions.
- [ ] M02.5 Reset tokens are random, hashed at rest, single-use, expiring and do not disclose account existence.
- [ ] M02.6 Verification tokens are random, hashed at rest, single-use and expiring; email is captured locally without an external mail dependency.
- [ ] M02.7 Profile/address CRUD is ownership-scoped and validated.
- [ ] M02.8 Role/permission checks are enforced server-side on protected routes; deny by default.
- [ ] M02.9 Users can inspect/revoke their own sessions; sensitive identity events are audited without storing secrets.
- [ ] M02.10 Functional, authorization, session, token and regression tests pass.
- [ ] M01 regression suite continues to pass.

No M02 task is complete based solely on documentation or a stub. Every task needs working code, persistence and test evidence.

M02.3 service/controller integration passed in [CI run 52104397287](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52104397287). Deployed HTTP acceptance remains pending. M02.2 tests passed, but complete transactional/audit acceptance remains open.

M02.4 service/controller acceptance passed in [CI run 52105203574](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52105203574). All sessions for the account, including the calling session, are revoked. Deployed HTTP/browser acceptance remains open as part of M02.10.
