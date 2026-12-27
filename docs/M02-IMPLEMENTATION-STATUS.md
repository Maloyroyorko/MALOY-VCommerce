# M02 — Authentication & User Management

**Status:** In progress — M02.1 source implementation and M02.2 registration implementation committed; MySQL acceptance is pending.  
**Dependency:** M01 foundation. M01 remains open pending its environment-backed acceptance evidence.

## Task register

| Task | Scope | Status | Evidence |
|---|---|---|---|
| M02.1 | Identity/profile/address/session/reset/verification schema and role seeding | Implemented; DB verification pending | `202612270004_create_identity_tables.php`, `RoleSeeder.php`, `IdentitySchemaTest.php` |
| M02.2 | Registration and duplicate-account handling | Implemented; DB verification pending | `RegistrationService.php`, `RegistrationController.php`, `RegistrationServiceTest.php` |
| M02.3 | Login/logout and session rotation | Pending | — |
| M02.4 | Password management | Pending | — |
| M02.5 | Password-reset token workflow | Pending | — |
| M02.6 | Email verification with local mail capture | Pending | — |
| M02.7 | Profile and address management | Pending | — |
| M02.8 | Role/permission service and middleware | Pending | — |
| M02.9 | Account/session management and audit events | Pending | — |
| M02.10 | Functional and security regression tests | Pending | — |

## M02.1 schema decisions

- Profiles are one-to-one extensions of users; addresses and identity records are user-owned.
- Session, reset and verification records store token digests, never raw bearer tokens.
- Reset and verification tokens have expiry and single-use fields.
- Role seeding is idempotent. Registration must never grant seller, administrator or researcher privileges.

## M02.2 registration behavior

- JSON endpoint: `POST /api/v1/auth/register`.
- Email is trimmed, lowercased and validated before persistence.
- Password length is bounded to 12–72 bytes and stored using `password_hash(PASSWORD_DEFAULT)`.
- New accounts are created with `pending` status and the `customer` role only.
- User, profile, role assignment and audit event are written in one transaction.
- A pre-check and unique-constraint race handling prevent duplicate accounts.
- Existing and new email addresses receive the same HTTP response to reduce account enumeration.
- Email verification and activation are deliberately not claimed; they are M02.6.

## Commands

```bash
php bin/migrate.php
php bin/seed-roles.php
DB_INTEGRATION_TESTS=1 vendor/bin/phpunit --testsuite Integration
```

M02.1 and M02.2 remain unaccepted until MySQL 8.4 integration tests pass in CI or a disposable test database. Do not mark M02 complete until all M02.1–M02.10 acceptance criteria pass.
