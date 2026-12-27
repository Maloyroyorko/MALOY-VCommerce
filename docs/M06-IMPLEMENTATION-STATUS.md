# M06 — Seller & Admin Panel
Credit to: Maloy Roy Orko – Web Security Insights

Status: implementation complete; CI acceptance pending.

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

CI acceptance pending.
