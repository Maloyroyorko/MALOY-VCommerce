# M06 — Seller & Admin Panel
Credit to: Maloy Roy Orko – Web Security Insights

Status: development acceptance passed; interactive browser and deployment acceptance remain pending.

| Task | Scope |
|---|---|
| M06.1 | Persistent seller storefront profile |
| M06.2 | Seller dashboard |
| M06.3 | Product and inventory management |
| M06.4 | Paid order-line fulfilment |
| M06.5 | Gross sales and stock analytics |
| M06.6 | Administrator dashboard |
| M06.7 | Customer directory, session revocation, seller approval/revocation |
| M06.8 | Coupon and catalogue administration |
| M06.9 | Role permissions, ownership and audit events |
| M06.10 | MySQL integration and loopback HTTP regression |

Stores are one per approved seller with unique slugs. Seller analytics are gross paid item values in BDT minor units, not earnings or payouts. Seller order lines are scoped to product ownership and paid orders only. Shipping snapshots are separately authorized and access logged. Fulfilment progresses unfulfilled → processing → shipped → delivered, with idempotent repeated state; administrators can manage paid lines across sellers. No delivery carrier integration or refunds. Administrator accounts remain local-operator-managed; account administration supports seller grants/revocation and session invalidation, not user deletion or suspension. Revoking seller role archives active listings; existing paid or reserved orders remain unchanged and administrators can fulfil paid lines. Archives are not permanent moderation bans. Stock adjustments cannot reduce quantity below reservations. Mutations write audit events; historical audit metadata and secret fields are not exposed.

Run migrations and role seeding. Open /management.html for seller or /management.html?mode=admin for administrator; /seller.html remains the catalogue and taxonomy editor. Account authentication is in memory. Pagination is 50 rows. Browser interaction and Docker deployment verification remain pending.

Initial [CI run 52123990572](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52123990572) revealed a PHP quoting error in the checkout fulfilment query. Corrected in commit `d36ec0bc6b282698240123d25d0f051a8dac4fc4`. [CI run 52124145034](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52124145034), job 161175646554, succeeded: PHP 8.4.29, MySQL 8.4.13, PHPUnit 11.5.58. Exact log: `OK (45 tests, 547 assertions)`, 25.799 seconds, 10 MB. Composer validation passed. Node --check passed for management.js. Tests covered persistent store ownership, duplicate slug isolation, seller scoped stock and paid-order access, invalid transitions, admin role and session management, inventory reservation bounds, audit events, existing checkout regression and actual loopback HTTP. M07 awaits approval. No interactive browser run or Docker/Nginx deployment verification was performed.
