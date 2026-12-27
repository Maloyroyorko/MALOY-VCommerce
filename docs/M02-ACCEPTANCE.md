# M02 Acceptance Criteria

- [ ] M02.1 Identity schema migrates cleanly; role seeding is idempotent.
- [ ] M02.2 Registration validates and normalizes email, rejects duplicates and persists password hashes.
- [ ] M02.3 Login/logout work; session identifier rotates after authentication; expiry/revocation enforced.
- [ ] M02.4 Password change verifies current password and invalidates other sessions.
- [ ] M02.5 Reset tokens are random, hashed at rest, single-use, expiring and do not disclose account existence.
- [ ] M02.6 Verification tokens are random, hashed at rest, single-use and expiring; mail captured locally.
- [ ] M02.7 Profile/address CRUD is ownership-scoped and validated.
- [ ] M02.8 Server-side role/permission checks deny by default.
- [ ] M02.9 Users can inspect/revoke own sessions; audit events contain no secrets.
- [ ] M02.10 Functional, authorization, session, token and regression tests pass.
- [ ] M01 regression suite passes.

No task is accepted from documentation or stubs alone; working persistence and evidence are required.
