# M02 — Authentication & User Management

**Status:** Started. M02.1 source implemented; MySQL acceptance pending. M01 remains open.

| Task | Scope | Status |
|---|---|---|
| M02.1 | User/profile/session/reset/verification schema and role seeding | Implemented; DB verification pending |
| M02.2 | Registration and duplicate-account handling | Pending |
| M02.3 | Login/logout and session rotation | Pending |
| M02.4 | Password hashing and password change | Pending |
| M02.5 | Password-reset token workflow | Pending |
| M02.6 | Email verification with local mail capture | Pending |
| M02.7 | Profile and address management | Pending |
| M02.8 | Role/permission service and middleware | Pending |
| M02.9 | Account/session management and audit events | Pending |
| M02.10 | Functional and security tests | Pending |

M02.1 stores only token digests for session/reset/verification tokens, supports expiry/revocation/used timestamps, and seeds customer, seller, administrator and researcher roles idempotently. Registration must not grant privileged roles.
