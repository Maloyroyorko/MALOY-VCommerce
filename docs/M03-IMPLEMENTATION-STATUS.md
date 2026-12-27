# M03 — Product Catalogue

Status: development acceptance passed. Scope follows the master architecture plan (M03, page 15).

| Task | Scope | Status |
|---|---|---|
| M03.1 | Category, brand and seller identity schema | Implemented; CI passed |
| M03.2 | Product and variant schema, inventory and movements | Implemented; CI passed |
| M03.3 | Catalogue service, product and category views | Implemented; CI passed |
| M03.4 | Search, category/brand/price/stock filters, sorting and paging | Implemented; CI passed |
| M03.5 | Variant selection, decimal prices and available stock | Implemented; CI passed |
| M03.6 | Image storage, validation, restricted read/delete | Implemented; CI passed |
| M03.7 | Seller ownership and admin taxonomy maintenance | Implemented; CI passed |
| M03.8 | Public and authenticated REST API | Implemented; CI passed |
| M03.9 | Synthetic seed and local operator workflow | Implemented; CI passed |
| M03.10 | Integration, HTTP and regression tests | 32 tests, 323 assertions passed |

Design decisions: prices in BDT, decimal strings at API boundary, explicit standard variant even for single-option products; lightweight seller identity references existing users pending M06 seller stores. Image content is stored in MySQL rather than the public filesystem to keep metadata and bytes transactional. Only JPEG/PNG up to 512 KiB and 2048 pixels each side; no URL imports. Lists bounded; archive instead of destructive product deletion. Authentication remains in-memory bearer tokens.

## Acceptance
- [x] Migration and identity regression pass.
- [x] Category/brand/product/variant persistence and synthetic seed.
- [x] Public visibility, search, filters, sorting and pagination.
- [x] Owner-scoped management, permission denial and administrator taxonomy.
- [x] Available stock, reservation guard and inventory movement records.
- [x] Bounded binary images with scoped read/delete.
- [x] Real loopback HTTP route workflow and storefront asset availability.

Interactive browser rendering and Docker/Nginx/PHP-FPM deployment require later verification. No cart or payment operations are implemented here.

## CI evidence

Initial [run 52115081934](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52115081934) reported one fixture error (lowercase SKU). Fixed fixture without relaxing validation. Final [run 52115263388](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52115263388), commit `9f3857de6e894ed7d7c100b9b16e40c5b6fb79a6`: PHP 8.4.29, MySQL 8.4.13, PHPUnit 11.5.58, Composer valid, **32 tests and 323 assertions passed**. Both catalogue JavaScript files passed Node syntax checks. Tests cover seeded catalogue repeatability, availability, ownership, permission denial, filtered listings, decimal variant price, reservation guard, images and real loopback HTTP. Interactive browser operation, deployment, and concurrency stress not independently verified.
