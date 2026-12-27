# M04 — Cart & Wishlist
Credit to: Maloy Roy Orko – Web Security Insights

Status: implemented; awaiting CI verification.

| Task | Deliverable |
|---|---|
| M04.1 | Cart and cart-item migrations; persistent user ownership |
| M04.2 | Add, update, remove and retrieve cart items |
| M04.3 | Server-side variant pricing, quantity and inventory validation |
| M04.4 | Wishlist persistence, unique products and atomic move to cart |
| M04.5 | Coupon calculation foundation and protected management |
| M04.6 | Authenticated REST endpoints and browser pages |
| M04.7 | Unit, MySQL integration, loopback HTTP and bounded concurrency tests |

All quantities are whole units 1–99; each collection allows 100 distinct entries. Product/variant references use foreign keys. Cart writes acquire an owning-account lock before the cart and stock rows. Wishlist moves commit both changes or neither. Stock is not reserved by cart additions. Prices and coupon calculations are authoritative on the server. Unavailable lines remain visible but do not contribute to the total; checkout must reject an invalid cart and independently revalidate inventory, prices and coupons.

Currency is BDT. Fixed discounts are expressed in minor units (100 = BDT 1); percent discounts in basis points (1250 = 12.5%). Eligibility and totals are recalculated on read; coupons may have start/end times, minimum subtotal and maximum discount. This milestone does not redeem coupons, reserve stock, process payment, or place orders.

The browser uses the existing in-memory login approach; navigation or reload requires authentication again. The UI is real HTML/JavaScript invoking the JSON API; interactive browser execution and Docker/Nginx acceptance remain pending. Role seeding is required after migration.

## Verification
Tests include account isolation, live catalogue prices, stale stock, rollback, coupon eligibility/cap, protected endpoints, and concurrent writes to the same cart. CI result pending.
