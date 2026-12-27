# MALOY VCommerce — Application walkthrough

Credit to: Maloy Roy Orko – Web Security Insights.

Use a disposable local installation following [INSTALLATION.md](INSTALLATION.md). All accounts, addresses, documents and payments in this walkthrough are synthetic. This guide covers ordinary application workflows and defensive learning, not exploitation.

## 1. Start at the storefront

Open `http://127.0.0.1:8080/`. Navigate to the catalogue, browse the three sample products, use the category/price/sort filters and open a product's details. Prices are BDT; inventory belongs to product variants. The seeded fixture seller has no distributed password.

## 2. Register and verify a local customer

1. Open `/account.html` and select Create account. Enter a disposable email such as `shopper@example.invalid` and a unique password of 12–72 bytes.
2. Request verification for that same account. The local operator mailbox is under `storage/private/mail`, not an external mail provider or a public URL. On Docker it is inside the app's private storage volume. The authorized local operator may list the mail directory with `docker compose -p maloy-vcommerce exec -T app ls storage/private/mail` and inspect only the verification message for the account just created (e.g. using the Docker Desktop Files view). On native PHP use the local private directory.
3. Enter your verification token in the Verify email section. Sign in with the same account. Tokens expire; request a new message only when needed. Do not share tokens or mailbox contents.
4. Save a synthetic profile and shipping address. Explore the session list, audit activity and password change. A password change revokes sessions; reauthenticate as needed.

The account pages use in-memory bearer sessions. A page reload or navigation can require signing in again. Use unique disposable accounts for the roles below.

## 3. Shopping and checkout

1. Open the catalogue and select an active product variant. Sign in on the product page and add an item to the cart or wishlist.
2. Open `/cart.html`, sign in as the same customer, update quantity, move a wishlist item to the cart or remove a product. Totals are calculated by the server from stored pricing.
3. Open `/checkout.html`, sign in, choose a saved shipping address and place the order. Review the order history. Reservations expire after 15 minutes; unpaid orders can be cancelled.
4. Optional test payments: locally set `CHECKOUT_TEST_PAYMENTS=true` in the private `.env`, keeping `APP_ENV=local`. Recreate the Docker app:
   ```sh
   docker compose -p maloy-vcommerce up -d --force-recreate app
   docker compose -p maloy-vcommerce --profile checkout-worker up -d order-expirer
   ```
   On native PHP restart the local server; the expiry command `php bin/expire-orders.php` can be run periodically by the local operator. Use the checkout page's test payment action for your own order. There is no real money, payment provider, shipping integration or tax processing. Disable test payments when finished and recreate the app again.

## 4. Seller and administrator workspaces

Only an authorized operator of the local database may grant these roles. Register and verify separate synthetic accounts, then use the repository's local CLI as the operator:

```sh
docker compose -p maloy-vcommerce exec -T app php bin/grant-catalogue-role.php seller@example.invalid seller
docker compose -p maloy-vcommerce exec -T app php bin/grant-catalogue-role.php admin@example.invalid administrator
```

For native PHP run the same PHP commands without the Docker prefix. These account names are examples, not pre-created accounts. Public registration grants no seller or administrator role.

Sign in on `/seller.html` for catalogue and stock editing, `/management.html` for seller store and order-line management, and `/management.html?mode=admin` for the administrator view. Compare the distinct workspaces, review inventory, use synthetic orders and inspect the audit records. Sign out before switching accounts.

## 5. REST API exploration

The API uses `/api/v1`. Start with the public metadata and catalogue in a browser or API client:

```sh
curl http://127.0.0.1:8080/api/v1/meta
curl http://127.0.0.1:8080/api/v1/catalogue/products
```

Import [the local Postman collection](MALOY-VCommerce-local.postman_collection.json) and consult [OpenAPI](openapi.json) for documented request/response examples. Authenticate with your own disposable session for protected operations. Observe ordinary expected access responses and do not send credentials or session tokens elsewhere.

## 6. Local OAuth/OIDC demo (optional)

In your private .env, set `OIDC_ENABLED=true` and `OIDC_ISSUER=http://127.0.0.1:8080`, with `APP_ENV=local`. For Docker recreate the app and generate its private signing key once:

```sh
docker compose -p maloy-vcommerce up -d --force-recreate app
docker compose -p maloy-vcommerce exec -T app php bin/oidc-keygen.php
```

For native PHP run the key-generation CLI without the Docker prefix and restart the development server. Open `/oidc-callback.html`, select scopes, start authorization, sign in to your local verified account and review the consent screen. Allow or deny the request. The demo uses a local registered client only; it is not an external sign-in service or certified identity provider. Keep the generated private signing key in private storage. Disable the demo when finished.

## 7. Document centre

On `/documents.html`, sign in and upload a small UTF-8 text file containing synthetic information only. Download your own note and review the library. With a paid local test order you can generate an invoice PDF.

Local rendering is the default. The optional Docker renderer shares a private network with the app and has no published host port. To enable it use `DOCUMENT_RENDERER=worker` and the unique, already generated `DOCUMENT_SERVICE_TOKEN` in your private .env, then run:

```sh
docker compose -p maloy-vcommerce --profile document-service up -d --build
```

If it is not needed, return to local rendering, recreate the app and stop the worker profile. Never expose private storage or service ports.

## 8. Training and shutdown

Open `/lab.html` and follow the [local training guide](TRAINING-GUIDE.md). The checklist records self-reported progress only. Check health using `/health/live` and `/health/ready`. Stop the instance using the installation guide's stop command; existing data and configuration are preserved. The checklist reset does not delete persistent records.

## Further reading

- [Installation and operation](INSTALLATION.md)
- [Local defensive training](TRAINING-GUIDE.md)
- [API contract](openapi.json)
- [Release notes](RELEASE-NOTES.md)
