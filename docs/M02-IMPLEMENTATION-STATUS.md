# M02 — Authentication & User Management

**Status:** Started — M02.1 implementation prepared; database acceptance not yet verified.  
**Dependency:** M01 foundation. M01 remains open pending its own acceptance evidence.

## Task register

| Task | Scope | Status | Evidence |
|---|---|---|---|
| M02.1 | User/profile/session/reset/verification schema and role seeding | Implemented locally; MySQL verification pending | `202612270004_create_identity_tables.php`, `app/Database/Seeders/RoleSeeder.php`, `bin/seed-roles.php`, `IdentitySchemaTest.php` |
| M02.2 | Registration and duplicate-account handling | Pending | — |
| M02.3 | Login/logout and session rotation | Pending | — |
| M02.4 | Password hashing and password change | Pending | — |
| M02.5 | Password-reset token workflow | Pending | — |
| M02.6 | Email verification with local mail capture | Pending | — |
| M02.7 | Profile and address management | Pending | — |
| M02.8 | Role/permission service and middleware | Pending | — |
| M02.9 | Account/session management and audit events | Pending | — |
| M02.10 | Functional and security tests | Pending | — |

## M02.1 schema decisions

- User profile is a one-to-one extension of `users`.
- Addresses are owned by a user and deleted with that account.
- Session, password-reset and email-verification records store SHA-256 token digests, never raw bearer tokens.
- Session rows include expiry, revocation and activity timestamps.
- Reset and verification tokens are single-use through `used_at` and bounded by `expires_at`.
- Role seed is idempotent and creates `customer`, `seller`, `administrator`, and `researcher`.
- No account is automatically granted seller, administrator or researcher privileges by registration.

## Commands

```bash
php bin/migrate.php
php bin/seed-roles.php
vendor/bin/phpunit --testsuite Integration
```

M02.1 is not accepted until MySQL 8.4 executes the migration and the integration tests pass.
