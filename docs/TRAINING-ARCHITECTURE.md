# Local training architecture and fixture boundaries

Credit to: Maloy Roy Orko – Web Security Insights.

The training environment reuses the real commerce application with synthetic data and bounded defensive exercises. It does not introduce a deliberately vulnerable mode. The sole supported ingress is http://127.0.0.1:8080/; do not publish or forward it beyond the local workstation.

## Boundary diagram

```text
Local browser
    | 127.0.0.1:8080
    v
Nginx (edge + frontnet) -- frontnet --> PHP app
                                         | appnet --> MySQL (persistent data)
                                         | documentnet --> optional private document worker
                                         |
                                         + private application storage
Optional expiry worker: appnet only; no renderer credential.
```

The application, database and workers have no direct host ports. The three private bridges are internal. Nginx is the only ingress service; application source is not mounted from the host except its read-only public directory on Nginx. The worker uses a read-only filesystem, temporary storage, limited resources and no database/storage access. Compose policy now checks exact service membership, ports, private network attributes, edge bind configuration, absence of externally managed networks, selected host-privilege settings, expected mount targets/types, named-volume identity and existing resource limits on app, Nginx and document worker. This is a configuration guard in CI, not an independent runtime sandbox or a guarantee against host compromise. Docker administrators can alter their own configuration.

## Synthetic fixtures

The catalogue fixture manifest is `app/Core/Training/CatalogueFixtures.php`. It defines a reserved synthetic seller email under example.invalid, three fixed demo SKUs with standard variants and initial stock. The actual seeder `bin/seed-catalogue.php` creates persistent records using the existing catalogue service. The fixture owner's password is randomly generated and never shipped or printed; no automatic administrator account is created. The seeder preserves existing fixtures instead of resetting orders, user records or stock.

Before either fixture command opens a database connection, a scope guard checks the local/testing environment, exact loopback application URL, MySQL driver, documented database host/port and dedicated database name. The only permitted hosts are mysql, localhost and 127.0.0.1; the only permitted names are maloy_vcommerce and maloy_vcommerce_test. This is a configuration guard against accidental use of unrelated databases, not proof of physical network isolation. Run only with the documented trusted local Docker context or native database.

After fresh installation, or to inspect an existing training instance, execute:

```sh
docker compose -p maloy-vcommerce exec -T app php bin/verify-training-fixtures.php
```

The command performs read-only queries to confirm the dedicated seller role and each of the three expected product/variant identities. It does not assert original price or inventory after ordinary use, delete data, reset orders or disclose private records. A missing fixture or invalid configuration fails the command. On documented native PHP setup invoke the same PHP CLI directly.

## Evidence and acceptance

- Unit tests exercise the fixture boundary and manifest.
- Normalized Compose policy acceptance checks five altered configurations are rejected in memory.
- The Linux package CI runs the fixture verification on fresh installation, repeats the seeder, confirms production-mode refusal, and verifies persistence after stop/start/update.
- Existing Docker service isolation, Web/API regression, browser training, package checksum and Windows configuration tests are retained.
- Native Windows Docker Desktop, host/IPv6 behavior and independent security review remain unverified.

Follow [installation](INSTALLATION.md), [walkthrough](WALKTHROUGH.md), and [security curriculum](SECURITY-CURRICULUM.md). This architecture is not a production deployment or offensive exploitation environment.
