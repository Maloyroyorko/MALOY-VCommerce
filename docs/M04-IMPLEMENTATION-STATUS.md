# M04 — Cart & Wishlist
Credit to: Maloy Roy Orko – Web Security Insights

Status: development acceptance passed; interactive browser and deployment acceptance remain pending.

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
Tests include account isolation, live catalogue prices, stale stock, rollback, coupon eligibility/cap, protected endpoints, and concurrent writes to the same cart. CI passed on implementation commit `1d2541e33dcdf9bd381a7ad25ec94f86d163be38`: [GitHub Actions run 52116363749](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52116363749), job 161150780140. Composer manifest validation, dependency installation and PHPUnit succeeded. PHP 8.4.29, MySQL 8.4.13, PHPUnit 11.5.58. Exact log: `OK (38 tests, 413 assertions)` in 24.556 seconds, 10 MB PHPUnit memory. Local Node.js syntax check passed for shopping.js. No skipped tests or failures reported. M05 is awaiting approval.
