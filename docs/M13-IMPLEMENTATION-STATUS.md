# M13 — Resource limits and concurrency testing

Status: implementation submitted; acceptance pending CI.

Credit: Maloy Roy Orko – Web Security Insights.

## Runtime admission and limits

Run migrations before serving requests. The new InnoDB `rate_limit_windows` table stores only fixed scope, a finite 8-bit peer bucket, window start and admitted count. There are at most 1,024 rows; expired windows are reset in place. The application derives the peer from the server-provided REMOTE_ADDR, not caller-controlled forwarding headers. The admission transaction locks the bucket row before comparing and incrementing its count. A denied request returns HTTP 429 and Retry-After; a database failure fails closed. Health routes remain outside the database limiter.

| Scope | Fixed 60-second window per peer bucket |
|---|---|
| Authentication POST | 40 |
| REST reads | 300 |
| REST writes | 180 |
| Local OIDC | 90 |

These are local development defaults, not production capacity estimates. The fixed bucket space deliberately trades collisions (shared quota) for bounded storage; a NAT or proxy may also share a quota. Fixed windows are not smoothing algorithms or distributed identity-based controls. Nginx separately limits dynamic request admission and concurrent connections, enforces the 512 KiB body cap and sets FastCGI timeouts. At the edge its 429/413 may be non-JSON. PHP's bounded body read and per-endpoint JSON, file, pagination and business quotas remain active. The final read-response cap is 2 MiB after serialization, not a pre-allocation limit. The app and Nginx have Compose memory/CPU/PID limits; the existing document worker retains its own limits. InnoDB session lock wait timeout is five seconds.

## Transaction consistency

- Account login preserves at most ten active commerce sessions, revoking older ones under the account lock. Session validation/touch, logout, explicit revocation and OIDC consent use account-before-session lock order.
- Concurrent cart modifications and checkout reservations retain existing serialized inventory and account transactions. The checkout path locks inventory in consistent variant order and retries only rolled-back, database-local deadlocks/timeouts.
- A new two-process settlement test verifies one local test payment, one coupon redemption, one stock decrement and identical payment references.
- Existing note quota, address quota, cart/wishlist line limit, quantity cap, order expiry and idempotency checks are preserved. Expired/history row retention and per-user cumulative storage across all domains remain future operational work.

## Test boundary

Tests use disposable MySQL, loopback HTTP and at most two child processes for each concurrency case. The rate-limit test seeds a synthetic fixture counter near its boundary rather than generating traffic to exhaust it. One HTTP rejection and a subsequent window reset prove the 429/error/Retry-After contract. The 20-second test budget is a generous local regression guard, not a throughput claim or load test. No external targets, sustained traffic or live payment processors.

| Task | Scope | Status |
|---|---|---|
| M13.1 | Rate policy and finite inventory | Implemented |
| M13.2 | Persistent atomic rate limiting | Implemented |
| M13.3 | Retry-After and API contract | Implemented |
| M13.4 | Request, response and timeout quotas | Implemented |
| M13.5 | Session quota and lock ordering | Implemented |
| M13.6 | Inventory/cart transaction consistency | Existing regressions retained |
| M13.7 | Concurrent settlement and coupon consistency | Regression added |
| M13.8 | Docker and Nginx resource settings | Submitted |
| M13.9 | Bounded concurrency and performance regression | Submitted |
| M13.10 | Full regression and CI | Pending |

## Limitations

No claim of production load capacity, per-account authentication throttling or Internet-scale denial-of-service resistance. Session authentication is serialized through its decision, not throughout every subsequent business operation. Absolute end-to-end execution deadlines, history storage retention, proxy-aware identity, production tuning, full Docker commerce runtime and interactive review remain pending.

References: [MySQL InnoDB locking reads](https://dev.mysql.com/doc/refman/8.4/en/innodb-locking-reads.html), [Nginx request limiting](https://nginx.org/en/docs/http/ngx_http_limit_req_module.html).
