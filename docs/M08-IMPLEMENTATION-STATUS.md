# M08 — OAuth 2.0 / OpenID Connect

Status: development acceptance passed; interactive browser and deployment review pending. M09 awaits approval.

The provider is a local development subset, not a certified general-purpose OpenID Provider. It uses the authorization code flow with mandatory S256 PKCE, an explicit user consent screen, exact pre-registered loopback callback, a transaction-specific state/nonce and short-lived opaque access tokens. Commerce bearer sessions and OIDC access tokens are separate. Discovery and JWKS are standard endpoints; ID tokens are RS256 signed; the local browser demo verifies signature, issuer, audience, nonce, expiry and UserInfo subject. The provider does not support refresh tokens, implicit grants, dynamic registration, confidential clients, external issuers, arbitrary redirects or third-party scopes.

## Setup (local only)

Set OIDC_ENABLED=true and OIDC_ISSUER=http://127.0.0.1:8080 in .env with APP_ENV=local. Use the actual loopback port (127.0.0.1 only). Apply migrations and seed roles as usual; generate the signing key once:

```sh
docker compose exec app php bin/migrate.php
docker compose exec app php bin/seed-roles.php
docker compose exec app php bin/oidc-keygen.php
```

For native PHP, use the same commands without the Docker prefix. Docker environment changes require recreating the app container. The key is in the private persistent storage volume and must not be committed or copied to public storage. Key replacement invalidates prior signatures; automatic rotation and multi-key rollover are not implemented. Open /oidc-callback.html, select scopes, then sign in using a verified local account and allow or deny access. The demo uses sessionStorage for the transaction only; no token persistence. No client credentials or real customer data should be used.

## Provider contract

| Method | Path | Purpose |
|---|---|---|
| GET | /.well-known/openid-configuration | Discovery |
| GET | /oidc/jwks | Public RSA key only |
| GET | /oidc/authorize | Validated consent UI |
| POST | /oidc/authorize | Same-origin consent decision with commerce bearer session |
| POST | /oidc/token | Form-encoded authorization code exchange |
| GET | /oidc/userinfo | OIDC bearer token scoped claims |
| GET | /oidc/consents | Own last 50 grants, commerce bearer session |
| POST | /oidc/consents/revoke | Same-origin revoke own grants; commerce bearer session |

Client ID: vcommerce-local-demo. Exact redirect: configured issuer plus /oidc-callback.html. Scopes: openid (required), profile, email. Codes expire after 90 seconds; access and ID tokens after 300 seconds. Code and access-token digests are stored in MySQL; code consumption and token issuance are transactional. Grants are bound to active verified users and the consent-time session. Logout, account session revocation and password change prevent further exchange/UserInfo. Consent events are audited without secrets. JWTs already issued remain verifiable until expiry; token revocation immediately affects UserInfo and exchange, not offline JWT signature validity.

The REST v1 OpenAPI contract is unchanged; provider routes are separate from the business API. CI exercises a real loopback HTTP and database workflow; the interactive browser, container deployment, independent standards conformance, key rotation, rate limiting and automated retention/cleanup are separate acceptance work. PHP built-in development server may log authorization query strings; Nginx config excludes authorize/callback access logs. Always use synthetic local accounts and keep the listener on loopback.

## Verified acceptance evidence

- Implementation commit: [dab01c804c3889913796230a83fe1407e803788d](https://github.com/Maloyroyorko/MALOY-VCommerce/commit/dab01c804c3889913796230a83fe1407e803788d).
- [GitHub Actions run 52128241212](https://github.com/Maloyroyorko/MALOY-VCommerce/actions/runs/52128241212): success; PHP 8.4.29, MySQL 8.4 service, PHPUnit 11.5.58, Composer manifest validation passed.
- `OK (49 tests, 4081 assertions)` in 32.251 seconds, adding a real loopback HTTP OIDC workflow to the existing suite. The workflow checks discovery and public JWK, explicit allow/deny, S256 verifier enforcement, single-use exchange, ID-token signature and claims, scope isolation, token namespace separation, consent revocation and logout invalidation.
- Both new browser JavaScript files passed Node.js 24.24.0 syntax checks. Interactive browser validation, deployment, independent conformance and key rotation are not claimed.

References: RFC 6749, RFC 7636, RFC 9700, OpenID Connect Core and Discovery. Credit: Maloy Roy Orko – Web Security Insights.
