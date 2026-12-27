# M02 — Authentication & User Management

**Status:** Development acceptance passed (M02.1–M02.10); final Nginx/Docker and interactive browser deployment review remains open.
**Dependency:** M01 foundation. M01 remains open pending its environment-backed acceptance evidence.

## Task register

| Task | Scope | Status | Evidence |
|---|---|---|---|
| M02.1 | Identity/profile/address/session/reset/verification schema and role seeding | Implemented; CI passed | `202612270004_create_identity_tables.php`, `RoleSeeder.php`, `IdentitySchemaTest.php` |
| M02.2 | Registration and duplicate-account handling | Implemented; CI passed | `RegistrationService.php`, `RegistrationController.php`, `RegistrationServiceTest.php` |
| M02.3 | Login/logout and session rotation | Integration and loopback HTTP tests passed | `SessionService.php`, `SessionController.php`, `SessionServiceTest.php` |
| M02.4 | Password management | Integration and loopback HTTP tests passed | `PasswordService.php`, `PasswordController.php`, `PasswordServiceTest.php` |
| M02.5 | Password-reset token workflow | Implemented; CI passed | `RecoveryService.php` |
| M02.6 | Email verification with local mail capture | Implemented; CI passed | `LocalMailbox.php`, `RecoveryController.php` |
| M02.7 | Profile and address management | Implemented; CI passed | `AccountService.php`, `AccountController.php` |
| M02.8 | Role/permission service and middleware | Implemented; CI passed | `PermissionService.php`, `PermissionMiddleware.php`, `RoleSeeder.php` |
| M02.9 | Account/session management and audit events | Implemented; CI passed | `AccountService.php` |
| M02.10 | Functional and security regression tests | 27 tests, 235 assertions passed | `IdentityWorkflowTest.php`, `IdentityHttpTest.php` |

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
- Email verification and activation are implemented in M02.6.

## M02.3 session behavior

- Real database-backed opaque bearer tokens; SHA-256 digests only in persistent storage.
- Verified and active user status required on login and session authentication.
- Eight-hour absolute expiry; previous token for the same account revoked on re-login when supplied.
- Logout revokes the presented token; login and logout write audit events.
- Browser account centre implemented; additional login throttling remains open.

## M02.4 password management

- Authenticated password change via `POST /api/v1/auth/password`; current credentials and active verified account required.
- Account row locked before session verification to serialize changes with login.
- Password hashed via PHP; every session for that account revoked atomically with the update and audit event.
- No password or token stored in the audit event; failed authentication leaves password and sessions unchanged.
- The caller must reauthenticate. Password reset and email verification remain separate future tasks.

## M02.5–M02.10

- Reset and verification use random expiring single-use tokens, digest-only database storage, account locks, and private operator-local file delivery. Reset revokes sessions; normal password changes invalidate pending reset tokens.
- Verification activates pending accounts, not suspended or deleted accounts. Request messages explicitly through the verification endpoint.
- Profile fields and addresses are owner-scoped; address defaults are updated transactionally; address lists and session/audit lists are capped.
- Permission middleware authenticates before dispatch, uses seeded grants and denies unknown or missing permission; administrator summary is restricted.
- The account centre uses same-origin API calls and an in-memory bearer token. No token is stored in browser persistent storage.
- Regression tests cover service workflows and real loopback HTTP with the PHP development server; Nginx/PHP-FPM and interactive browser verification require separate evidence.

## CI evidence

[Run 52104023252](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52104023252), commit `3c60c6e2fda798ea31d778b8ea46cf2965a77034`: PHP 8.4.29, MySQL 8.4.13, PHPUnit 11.5.58, 12 tests and 35 assertions passed.

[Run 52104397287](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52104397287), commit `92838968e0322b9a3dd5896bbbe6a7ce19b00c7c`: PHP 8.4.29, MySQL 8.4.13, PHPUnit 11.5.58, **16 tests and 68 assertions passed**; Composer validation passed. The new tests call the service and controller against MySQL. No deployed HTTP/Nginx/browser authentication test is claimed.

[Run 52105203574](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52105203574), commit `e0178982f1d79516cf2fe4c44db6b958b7c5611d`: PHP 8.4.29, MySQL 8.4.13, PHPUnit 11.5.58, **20 tests and 115 assertions passed**. Composer validation passed. Password-change integration verifies credential replacement, account-scoped invalidation, audit persistence, rejection of invalid sessions and input. Deployed HTTP, browser UI and concurrent request stress tests not run.

[Run 52106257231](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52106257231), commit `18acc5a983c9f634f3eb616b21f401c3662e0d06`: 26 tests and 214 assertions passed.

[Run 52106451721](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52106451721), commit `f942d60ab196640759afaea1aab1b1a1f8287460`: PHP 8.4.29, MySQL 8.4.13, PHPUnit 11.5.58, **27 tests and 235 assertions passed**. Composer validation passed. Regression includes real local HTTP registration, verification, reset, password change, logout, address/profile CRUD, session revocation and permission denial; previous unit and integration tests continue to pass. Account JavaScript syntax was checked with Node. Interactive browser flows, actual Nginx/PHP-FPM deployment, concurrency stress and independent security review are not claimed.

## Commands

```bash
php bin/migrate.php
php bin/seed-roles.php
DB_INTEGRATION_TESTS=1 vendor/bin/phpunit --testsuite Integration
```

M02 development acceptance is complete. M01 infrastructure deployment acceptance remains open; review deployment and browser behavior before a release.
