# Web and API security curriculum

Credit to: Maloy Roy Orko – Web Security Insights.

Open `http://127.0.0.1:8080/curriculum.html` on the running local application. Review 25 objectives mapped to [OWASP Web Top 10:2025](https://top10.owasp.org/2025/0x00_2025-Introduction/), [OWASP API Top 10:2023](https://owasp.org/API-Security/editions/2023/en/0x11-t10/) and five focused topics. The list contains learning objectives, not confirmed vulnerabilities, and some categories have review-only coverage. These activities do not reproduce exploits, enable unrestricted SSRF or introduce intentionally vulnerable application modes.

- **Workflow:** complete ordinary application steps with your own synthetic accounts, using [the walkthrough](WALKTHROUGH.md).
- **Live check:** use [the six fixed local HTTP observations](VERIFICATION-EXERCISES.md).
- **Review:** consult source or the existing selected-control matrices and CI evidence.

| ID | Topic | Activity type | Expected observation |
|---|---|---|---|
| W01 | Broken Access Control | Workflow | Each account displays its own records; role grants remain local-operator controlled. |
| W02 | Security Misconfiguration | Live check | Only the documented loopback ingress is published; expected HTTP headers are present. |
| W03 | Software Supply Chain Failures | Review | A dependency inventory and documented provenance gaps; no claim of complete supply-chain assurance. |
| W04 | Cryptographic Failures | Workflow | The demo verifies the signed identity token and claims; independent cryptographic review remains outside this exercise. |
| W05 | Injection | Workflow | Search input remains data; ordinary text renders as text. This is not comprehensive injection testing. |
| W06 | Insecure Design | Workflow | Totals and order state are controlled by the server; no real payments. |
| W07 | Authentication Failures | Workflow | Verification is required; password change revokes previous sessions. |
| W08 | Software or Data Integrity Failures | Workflow | The generated invoice reflects the recorded paid order; build provenance remains a separate review. |
| W09 | Security Logging and Alerting Failures | Workflow | Account activity is recorded. Central alerting and retention require separate operational review. |
| W10 | Mishandling of Exceptional Conditions | Live check | Expected status and generic authentication error are returned; comprehensive fault testing is outside this exercise. |
| A01 | Broken Object Level Authorization | Workflow | Own-record views are scoped to the authenticated account. |
| A02 | Broken Authentication | Live check | The unauthenticated contract requires authentication; normal authorized lifecycle works. |
| A03 | Broken Object Property Level Authorization | Workflow | Only the documented profile fields are editable; broader response review remains necessary. |
| A04 | Unrestricted Resource Consumption | Review | Pagination and upload limits are documented; production capacity is not established. |
| A05 | Broken Function Level Authorization | Workflow | The API and management interfaces distinguish roles and permissions. |
| A06 | Unrestricted Access to Sensitive Business Flows | Workflow | Order states and settlement are bounded; no abuse automation or real transactions. |
| A07 | Server Side Request Forgery | Review | The renderer uses a designated private service boundary with no public port; arbitrary destinations are not supported. |
| A08 | Security Misconfiguration | Live check | Expected version and no-store policy; full deployment review remains separate. |
| A09 | Improper Inventory Management | Review | Versioned inventory is documented; external deployment inventory is outside scope. |
| A10 | Unsafe Consumption of APIs | Review | The integration is limited to a documented local service; dependency review is separate. |
| F01 | OAuth 2.0 and OpenID Connect | Workflow | Scope selection and explicit consent are reflected in the local identity demo. |
| F02 | JWT signature and claims | Workflow | The demo validates signed identity claims; no token tampering or bypass exercise is included. |
| F03 | SSRF trust boundaries | Review | Private renderer access is constrained; there is no arbitrary outbound request facility. |
| F04 | Price integrity | Workflow | The recorded price and quantity determine the server total; no payment manipulation. |
| F05 | Transaction consistency | Review | The documented regression tests cover consistency; the page does not perform concurrent stress or race exploitation. |

## Web exercise evidence

Select Web and expand each card's evidence panel. See the [Web exercise guide](WEB-SECURITY-EXERCISES.md) for fixtures, named regression tests and limitations. CI validates actual JUnit results for all ten mapped categories; the UI does not run those integration tests or report their pass status.

## API exercise evidence

Select API and expand each card's evidence panel. See the [API exercise guide](API-SECURITY-EXERCISES.md) for ten local fixtures, named regression references and coverage limits. CI checks current JUnit results; the curriculum UI does not execute integration tests or show live pass status for them.

## OAuth and OIDC focus exercises

Select Focus and expand F01's six exercise panels. The [identity education guide](OIDC-SECURITY-EXERCISES.md) documents local discovery, authorization, consent, scoped claims, session lifecycle and public-key publication with named regression evidence. The existing 25-topic progress model remains unchanged; the six panels are activities within F01.

## Evidence and outstanding coverage

See the [Web coverage matrix](M10-OWASP-COVERAGE.md), [API coverage matrix](M11-API-SECURITY-COVERAGE.md), [OpenAPI specification](openapi.json), and [GitHub Actions](https://github.com/Maloyroyorko/MALOY-VCommerce/actions). The matrices identify tested controls and remaining gaps. Review-only activities are not runtime tests. The browser tests verify navigation, filter behavior, persistence and reset of the new curriculum page, not completion of every learner workflow. No security certification or full exploit coverage is claimed.
