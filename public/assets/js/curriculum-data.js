'use strict';
(()=>{
 const topics=[
  {
    "id": "W01",
    "group": "Web",
    "title": "Broken Access Control",
    "kind": "Workflow",
    "path": "/account.html",
    "task": "Use two separately registered synthetic accounts. Review which records each account sees in its own account centre; sign out before changing accounts.",
    "expected": "Each account displays its own records; role grants remain local-operator controlled.",
    "fixture": "Two separate disposable customer accounts and one synthetic order.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Integration\\CheckoutTest::testOrderSnapshotPaymentIdempotencyAndOwnership"
    ],
    "limit": "Selected order ownership; not a complete role/route review."
  },
  {
    "id": "W02",
    "group": "Web",
    "title": "Security Misconfiguration",
    "kind": "Live check",
    "path": "/verification.html",
    "task": "Run the live header and readiness checks in the verification workspace; review Docker publishing configuration in the installation guide.",
    "expected": "Only the documented loopback ingress is published; expected HTTP headers are present.",
    "fixture": "Fresh local Compose instance with default configuration.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Unit\\WebSecurityControlsTest::testDeploymentConfigurationGuardrails",
      "MaloyVCommerce\\Tests\\Unit\\WebSecurityControlsTest::testBrowserHeaderDefaultsAndRoutePolicies"
    ],
    "limit": "Configuration and header evidence; independent host and TLS review remains."
  },
  {
    "id": "W03",
    "group": "Web",
    "title": "Software Supply Chain Failures",
    "kind": "Review",
    "path": "/lab.html",
    "task": "Review the repository Composer manifest, Dockerfiles and CI dependency installation steps. Note which dependencies or images have not been pinned by digest.",
    "expected": "A dependency inventory and documented provenance gaps; no claim of complete supply-chain assurance.",
    "fixture": "Repository Composer manifest; no external target.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Unit\\WebEducationTest::testDependencyManifestPolicy"
    ],
    "limit": "Manifest policy only; dependency lock, image provenance and advisory review remain."
  },
  {
    "id": "W04",
    "group": "Web",
    "title": "Cryptographic Failures",
    "kind": "Workflow",
    "path": "/oidc-callback.html",
    "task": "Enable the optional local identity demo using the walkthrough. Review signature verification status and the consent result using your synthetic account.",
    "expected": "The demo verifies the signed identity token and claims; independent cryptographic review remains outside this exercise.",
    "fixture": "Verified disposable account and local identity demo (optional).",
    "evidence": [
      "MaloyVCommerce\\Tests\\Integration\\IdentityHttpTest::testRealHttpIdentityWorkflow",
      "MaloyVCommerce\\Tests\\Integration\\OidcHttpTest::testRealLocalProvider"
    ],
    "limit": "Password and session digest storage; no independent cryptographic or TLS review."
  },
  {
    "id": "W05",
    "group": "Web",
    "title": "Injection",
    "kind": "Workflow",
    "path": "/catalogue.html",
    "task": "Search the catalogue using ordinary product names, punctuation and Unicode text. Review normal results and how text is displayed.",
    "expected": "Search input remains data; ordinary text renders as text. This is not comprehensive injection testing.",
    "fixture": "Synthetic names: O’Connor & Sons, বাংলা Studio, Café Notebook.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Unit\\WebEducationTest::testOrdinaryUnicodeTextRoundTrips",
      "MaloyVCommerce\\Tests\\Integration\\IdentityHttpTest::testRealHttpIdentityWorkflow"
    ],
    "limit": "Ordinary JSON text round-trip and existing persistent profile check; not exhaustive injection coverage."
  },
  {
    "id": "W06",
    "group": "Web",
    "title": "Insecure Design",
    "kind": "Workflow",
    "path": "/checkout.html",
    "task": "Place a synthetic order after saving an address. Compare the recorded order total and reservation status with the shopping workflow.",
    "expected": "Totals and order state are controlled by the server; no real payments.",
    "fixture": "One ordinary synthetic cart and checkout.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Integration\\CheckoutTest::testOrderSnapshotPaymentIdempotencyAndOwnership"
    ],
    "limit": "Selected order totals and reservations; threat modeling remains."
  },
  {
    "id": "W07",
    "group": "Web",
    "title": "Authentication Failures",
    "kind": "Workflow",
    "path": "/account.html",
    "task": "Register and verify your own disposable account, sign in, change its password and sign in again.",
    "expected": "Verification is required; password change revokes previous sessions.",
    "fixture": "One disposable account with email verification and password rotation.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Integration\\IdentityHttpTest::testRealHttpIdentityWorkflow"
    ],
    "limit": "Verified session lifecycle; independent authentication review remains."
  },
  {
    "id": "W08",
    "group": "Web",
    "title": "Software or Data Integrity Failures",
    "kind": "Workflow",
    "path": "/documents.html",
    "task": "Generate an invoice for your own paid local test order and compare the order amount with the document.",
    "expected": "The generated invoice reflects the recorded paid order; build provenance remains a separate review.",
    "fixture": "One synthetic order and matching local test payment.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Integration\\CheckoutTest::testOrderSnapshotPaymentIdempotencyAndOwnership",
      "MaloyVCommerce\\Tests\\Integration\\CheckoutTest::testPrivateDocumentsAndPaidInvoiceOverHttp"
    ],
    "limit": "Persisted order snapshot and idempotent payment; signed build provenance remains."
  },
  {
    "id": "W09",
    "group": "Web",
    "title": "Security Logging and Alerting Failures",
    "kind": "Workflow",
    "path": "/account.html",
    "task": "Review your account's recent activity after a normal sign-in and logout. Record event types, not identifiers or secrets.",
    "expected": "Account activity is recorded. Central alerting and retention require separate operational review.",
    "fixture": "Two ordinary in-process audit messages with synthetic request identifiers.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Unit\\WebEducationTest::testLogCorrelationAndSecretRedaction",
      "MaloyVCommerce\\Tests\\Unit\\WebSecurityControlsTest::testStructuredLoggingRedactsNestedCredentialsAndBoundsFields"
    ],
    "limit": "Structured logging and correlation; centralized alerting and retention not demonstrated."
  },
  {
    "id": "W10",
    "group": "Web",
    "title": "Mishandling of Exceptional Conditions",
    "kind": "Live check",
    "path": "/verification.html",
    "task": "Review the application's readiness and authentication-boundary observations when the local services are available.",
    "expected": "Expected status and generic authentication error are returned; comprehensive fault testing is outside this exercise.",
    "fixture": "Fixed in-process failure response and local readiness observations.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Unit\\WebEducationTest::testGenericServiceFailureContract"
    ],
    "limit": "Generic 503 response; not comprehensive resilience or fault testing."
  },
  {
    "id": "A01",
    "group": "API",
    "title": "Broken Object Level Authorization",
    "kind": "Workflow",
    "path": "/account.html",
    "task": "Use separately registered disposable accounts to create their own addresses. View each account's own address list after signing in normally.",
    "expected": "Own-record views are scoped to the authenticated account.",
    "fixture": "Two independent disposable customers, their own addresses and a synthetic order.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Integration\\CheckoutTest::testPrivateDocumentsAndPaidInvoiceOverHttp"
    ],
    "limit": "Selected address, order and document ownership; not every resource/action pair."
  },
  {
    "id": "A02",
    "group": "API",
    "title": "Broken Authentication",
    "kind": "Live check",
    "path": "/verification.html",
    "task": "Run the fixed authentication-boundary check, then sign in and sign out through your own account centre.",
    "expected": "The unauthenticated contract requires authentication; normal authorized lifecycle works.",
    "fixture": "One verified synthetic account with ordinary login and logout.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Integration\\IdentityHttpTest::testRealHttpIdentityWorkflow"
    ],
    "limit": "Selected session lifecycle and authentication boundary; deployment TLS and account-level throttling review remain."
  },
  {
    "id": "A03",
    "group": "API",
    "title": "Broken Object Property Level Authorization",
    "kind": "Workflow",
    "path": "/account.html",
    "task": "Save a synthetic profile using the documented editable fields. Review the displayed profile and the documented request schema in OpenAPI.",
    "expected": "Only the documented profile fields are editable; broader response review remains necessary.",
    "fixture": "Synthetic profile with ordinary display name and optional fields.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Integration\\IdentityHttpTest::testRealHttpIdentityWorkflow",
      "MaloyVCommerce\\Tests\\Unit\\ApiEducationTest::testSyntheticProfileContract"
    ],
    "limit": "Selected profile request and response fields; not all seller/admin DTOs."
  },
  {
    "id": "A04",
    "group": "API",
    "title": "Unrestricted Resource Consumption",
    "kind": "Review",
    "path": "/catalogue.html",
    "task": "Browse the catalogue normally and review its documented pagination and document limits. Do not stress the local service.",
    "expected": "Pagination and upload limits are documented; production capacity is not established.",
    "fixture": "One in-process UTF-8 JSON fixture and a fixed rate-limit response.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Unit\\ApiContractTest::testBoundedJsonSizeAndDepth",
      "MaloyVCommerce\\Tests\\Unit\\ApiEducationTest::testUtf8BodyByteBoundary",
      "MaloyVCommerce\\Tests\\Unit\\ApiEducationTest::testRateLimitResponseContract"
    ],
    "limit": "Byte and depth contract and retry metadata; no stress traffic or production capacity claim."
  },
  {
    "id": "A05",
    "group": "API",
    "title": "Broken Function Level Authorization",
    "kind": "Workflow",
    "path": "/management.html",
    "task": "Review the customer, seller and administrator workspaces using distinct operator-approved synthetic accounts and normal sign-in.",
    "expected": "The API and management interfaces distinguish roles and permissions.",
    "fixture": "Separate ordinary synthetic customer, seller and operator-approved administrator roles.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Integration\\CheckoutTest::testPrivateDocumentsAndPaidInvoiceOverHttp",
      "MaloyVCommerce\\Tests\\Integration\\IdentityHttpTest::testRealHttpIdentityWorkflow"
    ],
    "limit": "Selected customer-to-function permission denials; not a complete role/permission matrix."
  },
  {
    "id": "A06",
    "group": "API",
    "title": "Unrestricted Access to Sensitive Business Flows",
    "kind": "Workflow",
    "path": "/checkout.html",
    "task": "Complete one ordinary synthetic order and review its state and order history. Compare recorded reservation and settlement behavior.",
    "expected": "Order states and settlement are bounded; no abuse automation or real transactions.",
    "fixture": "One ordinary synthetic order, inventory reservation and local test settlement.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Integration\\CheckoutTest::testOrderSnapshotPaymentIdempotencyAndOwnership",
      "MaloyVCommerce\\Tests\\Integration\\CheckoutTest::testConcurrentSettlementIsIdempotent"
    ],
    "limit": "Selected transactional consistency, not abuse automation or production fraud prevention."
  },
  {
    "id": "A07",
    "group": "API",
    "title": "Server Side Request Forgery",
    "kind": "Review",
    "path": "/documents.html",
    "task": "Review optional renderer architecture in the installation and document guides; generate your own local test invoice through the normal document workflow.",
    "expected": "The renderer uses a designated private service boundary with no public port; arbitrary destinations are not supported.",
    "fixture": "Optional isolated local renderer and an owned paid synthetic order.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Integration\\CheckoutTest::testPaidOrderThroughActualIsolatedWorkerFixture",
      "MaloyVCommerce\\Tests\\Unit\\WebSecurityControlsTest::testDeploymentConfigurationGuardrails"
    ],
    "limit": "Fixed renderer boundary and configuration; no arbitrary URL feature, independent host/IPv6 review remains."
  },
  {
    "id": "A08",
    "group": "API",
    "title": "Security Misconfiguration",
    "kind": "Live check",
    "path": "/verification.html",
    "task": "Run the local API metadata and cache policy checks and review loopback configuration.",
    "expected": "Expected version and no-store policy; full deployment review remains separate.",
    "fixture": "Fresh loopback deployment and a fixed synthetic metadata response.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Unit\\ApiEducationTest::testMetadataResponseContract",
      "MaloyVCommerce\\Tests\\Unit\\WebSecurityControlsTest::testDeploymentConfigurationGuardrails"
    ],
    "limit": "Selected API response and local deployment defaults; production configuration review remains."
  },
  {
    "id": "A09",
    "group": "API",
    "title": "Improper Inventory Management",
    "kind": "Review",
    "path": "/api/v1/meta",
    "task": "View the API metadata and compare the documented version with the checked-in API inventory and OpenAPI contract.",
    "expected": "Versioned inventory is documented; external deployment inventory is outside scope.",
    "fixture": "Checked-in OpenAPI, REST route registry and inventory.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Unit\\ApiContractTest::testSpecificationMatchesActualRouteRegistry",
      "MaloyVCommerce\\Tests\\Unit\\ApiContractTest::testVersionedInventoryAndPropertyPolicy"
    ],
    "limit": "Commerce REST v1 inventory only; deployed host and separate OIDC inventory review remain."
  },
  {
    "id": "A10",
    "group": "API",
    "title": "Unsafe Consumption of APIs",
    "kind": "Review",
    "path": "/documents.html",
    "task": "Review the designated document renderer's contract, authentication requirements and bounded output in the repository documentation.",
    "expected": "The integration is limited to a documented local service; dependency review is separate.",
    "fixture": "Owned paid synthetic order and the existing authenticated local document worker.",
    "evidence": [
      "MaloyVCommerce\\Tests\\Integration\\CheckoutTest::testPaidOrderThroughActualIsolatedWorkerFixture"
    ],
    "limit": "Selected renderer identity and PDF response contract, not comprehensive upstream dependency assurance."
  },
  {
    "id": "F01",
    "group": "Focus",
    "title": "OAuth 2.0 and OpenID Connect",
    "kind": "Workflow",
    "path": "/oidc-callback.html",
    "task": "Follow the optional local identity setup and complete a consent decision with your own verified account.",
    "expected": "Scope selection and explicit consent are reflected in the local identity demo.",
    "exercises": [
      {
        "id": "O01",
        "title": "Local provider discovery",
        "fixture": "Optional provider enabled in disposable loopback installation.",
        "task": "Review the fixed discovery document and public provider settings; confirm local origin and supported flow.",
        "expected": "Discovery advertises the local issuer, authorization-code flow and S256; no external identity service.",
        "evidence": [
          "MaloyVCommerce\\Tests\\Unit\\OidcEducationTest::testLocalDiscoveryContract",
          "MaloyVCommerce\\Tests\\Unit\\OidcEducationTest::testUnrelatedIssuerConfigurationIsRejected",
          "MaloyVCommerce\\Tests\\Integration\\OidcHttpTest::testRealLocalProvider"
        ],
        "limit": "Selected local metadata and issuer restriction; not independent standards certification."
      },
      {
        "id": "O02",
        "title": "Authorization code and PKCE",
        "fixture": "One verified synthetic customer and the registered local demo client.",
        "task": "Start the normal authorization flow from the identity demo and complete the requested transaction.",
        "expected": "The registered callback and required transaction fields are validated; the normal flow returns a single-use code.",
        "evidence": [
          "MaloyVCommerce\\Tests\\Unit\\OidcEducationTest::testAuthorizationRequestContract",
          "MaloyVCommerce\\Tests\\Unit\\OidcEducationTest::testRequiredTransactionFields",
          "MaloyVCommerce\\Tests\\Integration\\OidcHttpTest::testRealLocalProvider"
        ],
        "limit": "Selected request validation and existing code-exchange regression; no bypass exercise or external client testing."
      },
      {
        "id": "O03",
        "title": "Explicit consent",
        "fixture": "One verified synthetic customer, two ordinary consent decisions.",
        "task": "Run the local demo once with Deny and once with Allow. Review the resulting status messages.",
        "expected": "Deny returns a consent-denied outcome; Allow completes the normal identity flow.",
        "evidence": [
          "MaloyVCommerce\\Tests\\Integration\\OidcHttpTest::testRealLocalProvider"
        ],
        "limit": "Selected consent workflow; no user deception or cross-client testing."
      },
      {
        "id": "O04",
        "title": "Scope and claim minimization",
        "fixture": "One verified synthetic customer with optional synthetic display name and email.",
        "task": "Compare the ordinary account-identifier-only flow with a flow requesting profile and email.",
        "expected": "UserInfo returns the identifier and only the optional claims selected and granted.",
        "evidence": [
          "MaloyVCommerce\\Tests\\Integration\\OidcHttpTest::testRealLocalProvider"
        ],
        "limit": "Selected local scopes; independent privacy and claim-policy review remains."
      },
      {
        "id": "O05",
        "title": "Session separation and revocation",
        "fixture": "One verified synthetic customer and locally granted consent.",
        "task": "Review your own grants in the account centre, revoke consent, then sign out using the ordinary controls.",
        "expected": "Consent revocation and session termination restrict subsequent provider operations; commerce and identity tokens are separate.",
        "evidence": [
          "MaloyVCommerce\\Tests\\Integration\\OidcHttpTest::testRealLocalProvider",
          "MaloyVCommerce\\Tests\\Integration\\IdentityHttpTest::testRealHttpIdentityWorkflow"
        ],
        "limit": "Selected online lifecycle; offline signed ID tokens remain verifiable until expiry."
      },
      {
        "id": "O06",
        "title": "Public signing-key publication",
        "fixture": "One temporary generated RSA key in the in-process test; optional local provider for review.",
        "task": "Review the documented public-key response, without copying keys or tokens to external services.",
        "expected": "JWKS publishes only the public RSA fields for the configured local signing key.",
        "evidence": [
          "MaloyVCommerce\\Tests\\Unit\\OidcEducationTest::testPublicKeyPublication",
          "MaloyVCommerce\\Tests\\Integration\\OidcHttpTest::testRealLocalProvider"
        ],
        "limit": "Public-key publication only; comprehensive JWT claim validation is a separate milestone, rotation and independent review remain."
      }
    ]
  },
  {
    "id": "F02",
    "group": "Focus",
    "title": "JWT signature and claims",
    "kind": "Workflow",
    "path": "/oidc-callback.html",
    "task": "Review the local identity demo's token verification result and the documented issuer, audience, expiry and nonce requirements. Do not copy tokens into external services.",
    "expected": "The demo validates signed identity claims; no token tampering or bypass exercise is included."
  },
  {
    "id": "F03",
    "group": "Focus",
    "title": "SSRF trust boundaries",
    "kind": "Review",
    "path": "/documents.html",
    "task": "Review the fixed private-renderer design and generate a synthetic invoice via the supported workflow. Inspect the documented networking evidence in CI.",
    "expected": "Private renderer access is constrained; there is no arbitrary outbound request facility."
  },
  {
    "id": "F04",
    "group": "Focus",
    "title": "Price integrity",
    "kind": "Workflow",
    "path": "/cart.html",
    "task": "Add a synthetic product variant at its displayed price, update its quantity normally, and compare the server-calculated cart and order totals.",
    "expected": "The recorded price and quantity determine the server total; no payment manipulation."
  },
  {
    "id": "F05",
    "group": "Focus",
    "title": "Transaction consistency",
    "kind": "Review",
    "path": "/checkout.html",
    "task": "Complete a single normal local order and review its final state. Read the existing bounded transaction regression evidence in the repository.",
    "expected": "The documented regression tests cover consistency; the page does not perform concurrent stress or race exploitation."
  }
];
 const ids=new Set(topics.map(t=>t.id));
 const key='vcommerce-security-curriculum-v1';
 const read=raw=>{try{const data=JSON.parse(raw);return Array.isArray(data)?[...new Set(data.filter(id=>ids.has(id)))]:[];}catch{return [];}};
 const api={topics:Object.freeze(topics.map(Object.freeze)),key,read};
 if(typeof module==='object'&&module.exports)module.exports=api;else globalThis.VCommerceCurriculum=api;
})();
