# M12 — SSRF defensive assessment

Status: **development acceptance passed**. M13 awaits approval.

Credit: Maloy Roy Orko – Web Security Insights.

## Trust boundary

The real paid-order invoice workflow has two modes: native text-only PDF rendering (default) and an opt-in authenticated document worker. Neither mode accepts a URL, remote file, arbitrary method, or destination from a customer. The public API accepts only an owned paid order reference; the application derives the invoice lines from persisted order data. No general-purpose outbound request feature is introduced.

```mermaid
flowchart LR
 Host["Local browser: 127.0.0.1:8080"] --> N["Nginx (edge + frontnet)"]
 N -->|frontnet, FastCGI| A["PHP app"]
 A -->|appnet, database| DB["MySQL"]
 E["Order expirer"] -->|appnet| DB
 A -->|documentnet, authenticated fixed render| W["Text-only PDF worker"]
```

All three application-side bridges (frontnet, appnet, documentnet) are internal. Only Nginx joins the edge bridge and publishes a loopback port. The document worker receives only its service credential; no database credentials, application storage mount, host port or added capabilities. Nginx mounts only public assets rather than the full repository. The expiry worker does not receive the renderer secret.

## Defensive controls

- Fixed HTTP destination and path for a single render action; no runtime URL configuration. The local PHPUnit transport is gated to APP_ENV=testing and accepts only a loopback port.
- Validate the bounded list of plain text invoice lines before opening a connection and at the worker. Refuse unsupported request paths/methods, unexpected JSON fields, unsupported encodings and inconsistent body lengths.
- Constant-time comparison of the configured shared service token; missing/invalid credentials fail closed. The worker disables remote URL wrappers and PHP URL includes.
- Client follows no redirects, has a three-second stream timeout, verifies exact success status, PDF content type, single bounded content length, absence of response encoding and PDF boundary markers; incomplete or unexpected responses fail closed.
- CI validates the normalized Compose topology and runs an actual private Docker worker with a bounded private peer: IPv4 routing table, authentication and rendering, without contacting any external destination. Existing ownership and order regressions remain active.

## Task tracker

| Task | Scope | Status |
|---|---|---|
| M12.1 | Trust-boundary and service inventory | Mapped |
| M12.2 | Fixed destination and protocol | Passed |
| M12.3 | Request schema and method restrictions | Passed |
| M12.4 | Internal service authentication | Passed |
| M12.5 | Response and redirect handling | Passed |
| M12.6 | Docker network segmentation | Compose policy passed |
| M12.7 | Egress isolation and least privilege | Private worker IPv4 check passed; host/IPv6 review pending |
| M12.8 | Bounded local regression tests | Passed |
| M12.9 | Docker boundary acceptance | Isolated worker runtime passed |
| M12.10 | Full regression and CI | 63 tests, 4692 assertions passed |

## Verified acceptance evidence

[GitHub Actions run 52132580150](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52132580150) on implementation commit `28fd0358451124e6011e8b979c620951fc077948`: success. PHP 8.4.29, MySQL 8.4.13, PHPUnit 11.5.58. **63 tests, 4692 assertions passed** in 32.338 seconds. Composer validation, normalized Compose policy, actual isolated document worker runtime, authenticated render and unauthorized denial, absence of an IPv4 default route on the private peer, and Nginx syntax all passed.

## Limits

Single-host local laboratory only: the worker uses a shared secret over a private Docker bridge, not TLS/mTLS. Internal bridge isolation is not a host firewall, DNS policy or proof against a compromised host/daemon; Nginx remains on an edge bridge. Stream timeout is not an absolute request deadline. A PDF marker check is not a general-purpose PDF sanitizer. Full Docker commerce deployment, IPv6 and host firewall review, interactive browser acceptance and independent security assessment remain separate. No external scanning or user-directed remote requests are included.

References: [OWASP SSRF Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Server_Side_Request_Forgery_Prevention_Cheat_Sheet.html), [Docker Compose networks](https://docs.docker.com/reference/compose-file/networks/).
