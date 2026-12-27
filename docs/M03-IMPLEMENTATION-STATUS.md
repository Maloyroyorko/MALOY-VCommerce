# M03 — Product Catalogue

Status: implemented; CI acceptance pending. Scope follows the master architecture plan (M03, page 15).

| Task | Scope | Status |
|---|---|---|
| M03.1 | Category, brand and seller identity schema | Implemented |
| M03.2 | Product and variant schema, inventory and movements | Implemented |
| M03.3 | Catalogue service, product and category views | Implemented |
| M03.4 | Search, category/brand/price/stock filters, sorting and paging | Implemented |
| M03.5 | Variant selection, decimal prices and available stock | Implemented |
| M03.6 | Image storage, validation, restricted read/delete | Implemented |
| M03.7 | Seller ownership and admin taxonomy maintenance | Implemented |
| M03.8 | Public and authenticated REST API | Implemented |
| M03.9 | Synthetic seed and local operator workflow | Implemented |
| M03.10 | Integration, HTTP and regression tests | Authored |

Design decisions: prices in BDT, decimal strings at API boundary, explicit standard variant even for single-option products; lightweight seller identity references existing users pending M06 seller stores. Image content is stored in MySQL rather than the public filesystem to keep metadata and bytes transactional. Only JPEG/PNG up to 512 KiB and 2048 pixels each side; no URL imports. Lists bounded; archive instead of destructive product deletion. Authentication remains in-memory bearer tokens.

## Acceptance
- [ ] Migration and identity regression pass.
- [ ] Category/brand/product/variant persistence and synthetic seed.
- [ ] Public visibility, search, filters, sorting and pagination.
- [ ] Owner-scoped management, permission denial and administrator taxonomy.
- [ ] Available stock, reservation guard and inventory movement records.
- [ ] Bounded binary images with scoped read/delete.
- [ ] Real loopback HTTP route workflow and storefront asset availability.

Interactive browser rendering and Docker/Nginx/PHP-FPM deployment require later verification. No cart or payment operations are implemented here.
