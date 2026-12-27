# Live verification exercises

Credit to: Maloy Roy Orko – Web Security Insights.

Open `http://127.0.0.1:8080/verification.html` after installing MALOY VCommerce. This is a real, local, read-only exercise workspace. Its results come from the running application's HTTP responses; it is not a deliberately vulnerable edition or an exploit toolkit.

Click **Run local checks**. It makes six predetermined, credential-free GET requests sequentially to the documented loopback origin, with a three-second timeout per request, no redirects, and bounded JSON bodies. No URL inputs, target selection, account modifications, credential collection or external requests are supported. The page displays only status and selected non-sensitive contract observations; results are not persisted.

| Exercise | Learning objective | Expected result |
|---|---|---|
| Application liveness | Distinguish process availability from database availability | HTTP 200; alive |
| Database readiness | Understand service dependencies | HTTP 200; ready |
| Browser security headers | Recognize a browser response's declared defensive controls | HTTP 200; four expected header values |
| REST API contract | Understand version metadata and caching policy | HTTP 200; version 1 and no-store |
| Persistent catalogue | Interpret real database-backed catalogue metadata | HTTP 200; valid catalogue total |
| Account authentication boundary | Recognize normal authentication requirements and correlation | HTTP 401; generic authentication-required response, Bearer challenge and matching request ID |

A failed check means the observed contract differs from the documented expected result or the service is unavailable. It does not establish an exploitable vulnerability; a pass is not proof that the application is vulnerability-free.

For interactive exercises with real synthetic accounts, use [WALKTHROUGH.md](WALKTHROUGH.md) (customer registration, account lifecycle, commerce, role workspaces, identity consent and documents) and [TRAINING-GUIDE.md](TRAINING-GUIDE.md). Use your own disposable local account only. No real money or user data is needed.

The CI browser test opens the real deployed page, starts the six checks, verifies the expected results and checks the narrow-screen layout. The existing regression tests also exercise application controls separately.
