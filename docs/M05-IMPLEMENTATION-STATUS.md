# M05 — Checkout & Payments
Credit to: Maloy Roy Orko – Web Security Insights

Status: implemented; CI acceptance pending.

| Task | Deliverable |
|---|---|
| M05.1 | Orders, order items, test payments and coupon redemption schema |
| M05.2 | Persistent authenticated checkout and request-key replay protection |
| M05.3 | Owned shipping address snapshot |
| M05.4 | Authoritative monetary and coupon calculations |
| M05.5 | Atomic inventory reservations, single pending order per user and expiry |
| M05.6 | Explicitly enabled local test payment ledger |
| M05.7 | Atomic state transitions and audit events |
| M05.8 | Customer-scoped order history and paid test invoice |
| M05.9 | Cancellation, expiry and consistency controls |
| M05.10 | MySQL integration, concurrent reservation, HTTP and regression tests |

## Operational decisions
- All order totals are BDT minor-unit decimal strings; no client-supplied price or status is trusted. No tax, shipping fee, delivery, refund, external gateway or financial settlement is implemented.
- Checkout confirms each current price against its latest cart snapshot, validates the coupon and locks inventory in variant order. The order copies product labels, prices and an owned shipping address. Cart contents are consumed on order placement. Cancelled/expired orders release reservations but do not recreate the cart.
- An order has a 15-minute reservation window; one pending order per user. A client-generated random 32-character hex request key is unique per user and replays the original order. Payment, cancellation and expiry are terminal once applied. Payment consumes reserved stock atomically, logs a stock movement and creates a unique local-test payment and optional coupon redemption.
- Payment is disabled by default and requires APP_ENV=local or test and CHECKOUT_TEST_PAYMENTS=true; it never uses payment credentials or external networking. No financial transaction occurs.
- Run `php bin/expire-orders.php` at least once per minute for local deployments or enable the optional Docker Compose checkout-worker profile after migrations. The CLI processes at most 100 due orders per run. Pay/cancel also releases an expired order. Without an active sweeper, untouched expired reservations stay held.
- Order history is bounded to 100 recent orders. Order details and paid test invoices remain retrievable by owner and reference. Invoices are test receipts, not tax invoices. No paid-order refund/cancellation yet.
- Interactive browser, Docker/Nginx deployment, and independent security acceptance remain pending. Browser login tokens remain in memory.

## Verification
CI pending. Acceptance covers actual persistence, owned addresses, replay, payment uniqueness, coupon recording, stock reservation/consumption/release, two competing checkouts and loopback HTTP.
