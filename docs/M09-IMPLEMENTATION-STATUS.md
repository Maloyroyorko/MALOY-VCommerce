# M09 — Documents and isolated internal rendering

Status: development acceptance passed; interactive browser and Docker deployment review pending. M10 awaits approval.

The document centre implements persistent notes and PDF invoices with real user/order ownership, bounded uploads, audit events, checksums and a private MySQL blob store. No filesystem path or user-supplied service destination is accepted. Documents are not served from the public web root. All downloads use server-generated filenames and attachment disposition. User uploads support only non-empty UTF-8 plain text without binary control characters, capped at 256 KiB and 20 notes per user (5 MiB total). Uploaded PDFs, office files, archives and executables are not supported. Generated invoices are immutable, unique per paid local test order, and limited to 512 KiB and 512 lines. PDF text uses ASCII Courier; unsupported characters are represented as question marks. Invoice totals and line data come from the stored paid order, not client input. Shipping/contact details are not included in the render payload.

## Setup

Apply migrations and re-run role seeding using the application's normal setup. Open /documents.html or use the REST API. Sign in as a verified local user. Only checkout-authorized customers may generate invoices from their own paid orders. Documents are stored in the existing private MySQL volume and included in its backups. No public file URLs or path-based reads are provided.

| Method | API path | Purpose |
|---|---|---|
| GET | /api/v1/documents?page=1 | Own list, 50 per page |
| POST | /api/v1/documents?title=Note | Raw UTF-8 text/plain body |
| GET | /api/v1/documents/download?ref=... | Download own document |
| DELETE | /api/v1/documents | JSON ref; delete own note only |
| POST | /api/v1/documents/invoice | JSON order_ref; generate or retrieve own paid order invoice |

The native mode uses an in-process deterministic PDF renderer by default. To opt into the isolated Docker worker, set DOCUMENT_RENDERER=worker and DOCUMENT_SERVICE_TOKEN to a newly generated 64-character lowercase hex secret in .env. Do not commit the secret. Then run:

```sh
docker compose --profile document-service up -d --build
docker compose exec app php bin/migrate.php
docker compose exec app php bin/seed-roles.php
```

The worker uses a separate minimal PHP image, unprivileged user, read-only filesystem, no database credentials/storage volume, bounded resources and an internal-only network shared with the app, not Nginx or MySQL. It exposes no host port. It provides an authenticated fixed POST /render and GET /health on its private listener. The app selects only the fixed service endpoint, uses a three-second timeout, disables redirects, and caps request and response bytes. If worker mode is configured but unavailable, invoice generation fails closed rather than falling back. This is single-host local development; service authentication uses a shared secret on the isolated network, not TLS/mTLS or production service identity. Access logs and audit records do not store document contents or service credentials.

## Acceptance and remaining work

PHPUnit checks PDF structure/pagination, the actual authenticated loopback worker, private note upload/download and ownership, size limits, paid invoice and idempotency, cross-account restrictions, deletion and audit events. REST OpenAPI is updated to 79 operations. Interactive browser review, full Docker network/runtime verification, storage retention, international font support, malware scanning for future file types and independent production security review remain pending.

## Verified acceptance evidence

- Implementation commit: [83c5a9f2f80bb01a6c363a7481b98aae9a75fc6c](https://github.com/Maloyroyorko/MALOY-VCommerce/commit/83c5a9f2f80bb01a6c363a7481b98aae9a75fc6c).
- [GitHub Actions run 52129384235](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52129384235): success; PHP 8.4.29, MySQL 8.4 service, PHPUnit 11.5.58 and Composer validation passed.
- `OK (52 tests, 4358 assertions)` in 33.590 seconds. New tests cover PDF structure and pagination, actual authenticated loopback renderer, HTTP note upload/download and ownership, paid invoice generation, idempotency, attachment metadata, request limits, and audit records.
- Static checks: all 79 documented method/path operations match the route registry; browser JS syntax passed; Compose YAML parsed and the private worker network, absent ports/volumes and separation from Nginx/MySQL were verified statically. No actual Docker deployment or interactive browser review has been performed.

Credit: Maloy Roy Orko – Web Security Insights.
