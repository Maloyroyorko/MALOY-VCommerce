# MALOY VCommerce 1.0.0

**Credit to: Maloy Roy Orko – Web Security Insights**

PHP 8.4 · MySQL 8.4 · HTML/CSS/JavaScript · Nginx · Docker Compose · PHPUnit.

## Milestone ledger M00–M18

| # | Milestone | Status |
|---|---|---|
| M00 | Architecture & specification | Approved |
| M01 | Project foundation | In progress — acceptance pending |
| M02 | Authentication & user management | Started |
| M03 | Product catalogue | Pending |
| M04 | Cart & wishlist | Pending |
| M05 | Checkout & payments | Pending |
| M06 | Seller & administrator | Pending |
| M07 | REST API | Pending |
| M08 | OAuth 2.0 / OIDC | Pending |
| M09 | Documents & internal services | Pending |
| M10 | Web vulnerabilities | Pending |
| M11 | API vulnerabilities | Pending |
| M12 | Advanced SSRF | Pending |
| M13 | DoS & concurrency | Pending |
| M14 | Advanced exploitation & chaining | Pending |
| M15 | Security regression & verification | Pending |
| M16 | Patched application | Pending |
| M17 | Documentation & lab experience | Pending |
| M18 | Docker, installers & release | Pending |

M01 foundation: bootstrap, config, PDO/MySQL, migrations, routing, error handling, logging, health checks, PHPUnit/CI, Docker/Nginx, WSI branding and docs. M01 remains open until all clean-environment acceptance checks pass.

## M02 task register
| Task | Deliverable | Status |
|---|---|---|
| M02.1 | User/profile migrations and role seeding | Implemented; MySQL verification pending |
| M02.2 | Registration and duplicate-account handling | Pending |
| M02.3 | Login/logout and session rotation | Pending |
| M02.4 | Password hashing and password change | Pending |
| M02.5 | Password-reset token workflow | Pending |
| M02.6 | Email verification with local mail capture | Pending |
| M02.7 | Profile and address management | Pending |
| M02.8 | Role/permission service and middleware | Pending |
| M02.9 | Account/session management and audit events | Pending |
| M02.10 | Functional and security tests | Pending |

Future scope M03–M18 preserves genuine commerce, REST API, OAuth/OIDC, isolated SSRF, bounded DoS/concurrency, exploit chains, regression, patched counterparts and Docker/Linux/Windows installers. Vulnerable profiles must remain local-only. A milestone remains open until acceptance evidence passes; start-next appears only after acceptance.

MIT License. Copyright (c) 2026 Maloy Roy Orko – Web Security Insights.
