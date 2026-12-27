# M07 — REST API Architecture

Status: implementation submitted; acceptance pending CI.

- API prefix `/api/v1`; existing successful representations, URLs and bearer session lifecycle retained.
- Public metadata at `GET /api/v1/meta`; request IDs are server-generated, and API responses include version and no-store headers.
- Error fields: `error`, `code`, `request_id`; order conflicts retain `status`. Known API paths with unsupported methods return 405 and Allow. Unknown routes return 404. Authentication errors return a Bearer challenge.
- API input is capped at 512 KiB; common JSON parsing requires an object, defaults to 8 KiB and depth 8, and identity operations retain their existing specific limits. Domain field validation and authorization remain in services and middleware.
- OpenAPI 3.1 describes 74 method/path operations including bodyless, JSON and binary responses. Domain detail response schemas are extensible; the contract test verifies route coverage and local references, not every field of every response.
- Import `docs/MALOY-VCommerce-local.postman_collection.json` in Postman and run against the application's loopback listener at 127.0.0.1:8080. The collection is read-only and stores no credentials. Existing PHPUnit loopback integration tests cover authenticated commerce workflows.
- No schema migration, new authentication protocol, cross-origin policy, external network integration or real payment processing is introduced. OAuth/OIDC is reserved for M08. Deployment/browser acceptance remains separate. No independent Postman runner or OpenAPI conformance validator has been executed.

Credit: Maloy Roy Orko – Web Security Insights.
