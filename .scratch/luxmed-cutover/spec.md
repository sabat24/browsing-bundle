# Luxmed cutover onto Browsing

Status: ready-for-agent

Assumes locked v1: [Browsing v1](../crawler-spec/spec.md). This spec states luxmed deltas and the cutover only. It does not rewrite v1 stories.

## Problem Statement

Luxmed still drives the patient portal through an in-tree Crawler (HttpBrowser, filesystem cookies, `ScrapedPage`, a token-backed cookie port). Flights already runs on Browsing. Until luxmed deletes that Crawler, a cookie or HTTP fix in the bundle never reaches portal auth, and the five-app 1.0 stamp cannot happen.

Site-specific portal JSON, token store, watches, and Messenger belong in luxmed. The missing step is a whole-luxmed adoption of the v1 HTTP façade, without inventing bundle APIs or a second browsing stack in the app.

## Solution

Luxmed requires `sabat24/browsing-bundle` `^0.1` from the same standing path flights uses, registers Browsing by hand, and deletes in-tree Crawler in one change. `PortalSession` stays the app façade: it opens a BrowsingContext (`user-{id}`, custom Cookie provider, mobile headers), maps bundle `Response` to a Client `PortalHttpResponse`, and turns transport failure into `PortalFailure` Unreachable. No new Browsing helpers. Stay on 0.1.0; update flights only if a public contract moves. typy, logistic, and translator stay later maps.

## User Stories

1. As a luxmed maintainer, I want to Composer-require `sabat24/browsing-bundle` `^0.1` from a committed path repository at `/opt/browsing-bundle`, so that local Docker can resolve the unpublished package the same way flights does.
2. As a local developer, I want a gitignored Compose override to bind-mount the Browsing checkout at `/opt/browsing-bundle`, so that committed compose still mounts only luxmed.
3. As a local developer, I want `composer require` / `update` to write only committed `composer.json` / `composer.lock`, so that there is no second lock or overlay hook.
4. As a luxmed maintainer, I want **not** to require `chrome-php/chrome`, so that an HTTP-only portal app does not pull Chromium.
5. As a luxmed maintainer, I want `BrowsingBundle` registered and bundle YAML written by hand in the same change, so that cutover does not wait on a Flex recipe.
6. As a luxmed maintainer, I want in-tree Crawler (clients, executors, `ScrapedPage`, `CookieData`, chrome hint, fetch CLI, crawler YAML, crawler tests, crawler service bindings) deleted with no wrapper, so that no second browsing stack remains.
7. As a luxmed maintainer, I want `luxmed:crawler:fetch` gone with no replacement, so that debug fetch is not confused with portal browsing.
8. As a luxmed maintainer, I want `CRAWLER_VERIFY_PEER` deleted, so that crawler-named env does not outlive Crawler.
9. As a luxmed maintainer, I want `browsing.yaml` to set HTTP timeout 30, max redirects 5, and `verify_peer: true`, so that portal TLS stays strict without changing the bundle default `false`.
10. As a luxmed maintainer, I want to omit `cookie_dir`, so that verify BrowsingContexts use the bundle default store and we do not migrate throwaway `var/crawler` files.
11. As a luxmed maintainer, I want mobile headers on `open(headers:)`, so that YAML is not a second place for per-user UA.
12. As a luxmed maintainer, I want `PortalSession` to inject `BrowsingContextFactory`, so that portal identity stays an app façade over Browsing.
13. As a luxmed maintainer, I want `open` with ContextKey `user-{id}`, a custom Cookie provider, mobile headers, and optional portal Base URL, so that story 96 is the production path.
14. As a luxmed maintainer, I want `Auth` to take the opened BrowsingContext (or its browse façade), so that token POST and login GET are not a parallel client type.
15. As a luxmed maintainer, I want token obtain to `browse()->post` the form body with `Content-Type: application/x-www-form-urlencoded`, so that grant_type password works on v1 HTTP.
16. As a luxmed maintainer, I want login to `browse()->get` with `Authorization` and `X-Requested-With`, so that per-request headers merge over context headers.
17. As a luxmed maintainer, I want no explicit `saveSession`, so that persist-after-request is the only cookie flush.
18. As a luxmed maintainer, I want `PortalSession::get` to return Client `PortalHttpResponse` (`status`, `url`, `content`), so that Dictionary, Terms, and `LuxmedApi` do not import Browsing.
19. As a luxmed maintainer, I want `PortalHttpResponse` to carry no `isSuccess`, cookies, or `crawlerError`, so that we do not resurrect `ScrapedPage`.
20. As a luxmed maintainer, I want only `PortalSession` and `Auth` to import `sabat24\Browsing`, so that the anti-corruption boundary stays one façade.
21. As a luxmed maintainer, I want HTTP 4xx and 5xx on the DTO, so that `LuxmedApi` still branches on `status >= 400`.
22. As a luxmed maintainer, I want transport failure (timeout, connection error) thrown by Browsing to become `PortalFailure` Unreachable at `PortalSession` / `Auth`, so that watch polling keeps swallowing unreachable as domain failure instead of a bundle exception.
23. As a luxmed maintainer, I want no status-`0` fake page, so that transport failure is not HTTP data.
24. As a luxmed maintainer, I want snapshot `crawlerError` used for JSON parse failures only, so that HTTP errors and transport errors stay distinct.
25. As a luxmed maintainer, I want `PortalCredentialsVerifier` to `open` `verify-{uuid}` with omitted cookies and mobile headers, so that credential checks use the filesystem Cookie provider.
26. As a luxmed maintainer, I want `UserTokenCookieProvider` to implement bundle `CookieProvider` with bundle `Cookie`, so that portal BrowsingContexts persist cookies on the token row.
27. As a luxmed maintainer, I want `clearCookies` to accept a nullable domain, so that whole-BrowsingContext clear matches the bundle port.
28. As a luxmed maintainer, I want BrowserKit `Cookie` used only to parse and serialize existing token-store cookie strings, so that live portal sessions survive cutover without a hand-rolled Set-Cookie parser.
29. As a luxmed maintainer, I want no `HttpBrowser` or BrowserKit HTTP client in app code, so that every portal request goes through Browsing.
30. As a luxmed maintainer, I want a direct `symfony/browser-kit` require kept only for that cookie-string round-trip, so that the parser is an explicit dependency rather than an accidental transitive.
31. As a luxmed maintainer, I want portal JSON mapping, token store, `MobileDeviceIdentity`, watches, Messenger, catalog sync, and store-app version fetch to stay in luxmed, so that Browsing does not absorb Client domain.
32. As a bundle maintainer, I want **no** new published Browsing helper from this cutover, so that 0.1.0 stays the flights façade unless a later map extracts generic browsing a second consumer would call.
33. As a bundle maintainer, I want to stay on 0.1.0, so that luxmed-era work does not invent a 0.2 bump.
34. As a flights maintainer, I want my `BrowsingContextFactory` / `captureNetwork` call sites untouched unless a public contract actually moves, so that an internal HTTP cleanup does not force a flights change.
35. As a bundle maintainer, I want BrowsingContextFactory tests that HTTP 5xx returns a `Response` with that status, so that story 28 is visible at the seam (4xx is already covered).
36. As a bundle maintainer, I want BrowsingContextFactory tests that extra query params merge with and override an existing URL query, so that query behaviour is visible on `Response` rather than an internal URL helper.
37. As a bundle maintainer, I want those tests to hit a local fixture through `BrowsingContextFactory`, so that we do not copy luxmed MockHttpClient Crawler tests.
38. As a luxmed maintainer, I want in-tree Crawler tests deleted, so that a dead stack is not maintained.
39. As a luxmed maintainer, I want Client tests rewritten onto `BrowsingContextFactory` stubs and `PortalHttpResponse`, so that Auth, verifier, `LuxmedApi`, snapshot factory, and the token Cookie provider stay proven.
40. As a luxmed maintainer, I want portal-failure docs updated, so that `ScrapedPage` is not the documented page type.
41. As a luxmed maintainer, I want standing-path consumption documented in luxmed agent notes, so that the next developer copies flights’ overlay-then-update steps.
42. As a bundle maintainer, I want Packagist, GitHub send, and 1.0 left for later, so that this cutover does not wait on hosting.
43. As a consuming-app developer after Packagist, I want luxmed to drop the path repository and require from Packagist, so that deploy matches flights’ 1.0 plan — not this spec.
44. As a typy / logistic / translator maintainer, I want this spec not to cut my app over, so that each consumer remains its own map.

## Implementation Decisions

- v1 HTTP surface is sufficient. No bundle API, no `saveSession`, no success flag on `Response`, no identity port, no Chrome for luxmed. Helper bar: extract only generic browsing a later cutover would call; this cutover extracts none.
- Version stays **0.1.0**. Internal refactors flights never sees do not touch flights. If a public contract changes, update flights in the same implementation wave; do not bump to 0.2. Do not stamp 1.0.
- One change before Packagist: require `^0.1` from path `/opt/browsing-bundle` (`symlink: true`, versions alias `0.1.0`). Gitignored Compose volume bind-mounts the Browsing checkout there. Chrome extra is not added. After Packagist (later): delete the path repository.
- Delete in-tree Crawler and its tests/CLI/YAML/bindings with no wrapper and no `ScrapedPage` adapter. Register `BrowsingBundle` and write bundle YAML by hand.
- Bundle YAML in luxmed: HTTP timeout 30, max redirects 5, `verify_peer: true`. Omit cookie dir. Mobile headers on `open`, not YAML. Do not change bundle default `verify_peer`. Delete `CRAWLER_VERIFY_PEER`. Do not migrate filesystem cookie files.
- `PortalSession` remains the luxmed façade. It opens `user-{id}` with custom Cookie provider, mobile headers, optional portal Base URL (default HttpBrowser). `Auth` uses that BrowsingContext’s browse façade for token POST and authorized GET. Persist-after-request only.
- Anti-corruption type in Client (not Browsing):

```
PortalHttpResponse(int status, string url, string content)
```

  `PortalSession::get` maps bundle `Response` onto this. `LuxmedApi` and portal error snapshots take `PortalHttpResponse`. Cookies stay on the BrowsingContext, not the DTO.

- HTTP 4xx/5xx stay on the DTO; `LuxmedApi` treats `status >= 400` as portal error. Transport exceptions are caught at `PortalSession` / `Auth` and thrown as `PortalFailure` Unreachable. No status-`0` page. Snapshot `crawlerError` is parse-failure text only.
- `PortalCredentialsVerifier` opens `verify-{uuid}` with omitted cookies (filesystem default) and mobile headers.
- `UserTokenCookieProvider` implements bundle `CookieProvider` with bundle `Cookie`; `clearCookies` domain is nullable. BrowserKit `Cookie` is allowed **only** to round-trip existing token-store strings (`fromString` / `__toString()`). App code must not construct `HttpBrowser` or use BrowserKit as an HTTP client. Keep a direct `symfony/browser-kit` require for that parser. Do not add `Cookie::fromString` to Browsing.
- Stay in luxmed: portal JSON, token store, mobile device identity and headers, watches, Messenger, catalog sync, store-app version HTTP (not Browsing), portal URLs and token form fields.

## Testing Decisions

A good test exercises **external behaviour at the highest existing seam**, never transport internals or deleted Crawler types.

**Seam 1 — Browsing:** boot the bundle, `BrowsingContextFactory::open`, `browse()->get` / `post`, assert on `Response` (status, url, content). Local fixture, never a live portal. Add coverage that HTTP **5xx** is a `Response` with that status, and that query params **merge with and override** an existing URL query (visible on the fixture echo or final URL). Prefer extending the existing HTTP completeness / HttpBrowser BrowsingContextFactory tests. Do not import luxmed MockHttpClient Crawler tests.

**Seam 2 — luxmed Client:** `PortalSession` / `Auth` / verifier / `LuxmedApi` / snapshot factory / token Cookie provider. Stub `BrowsingContextFactory` (as flights stubs it). Assert `PortalHttpResponse` fields, `PortalFailure` Unreachable on a thrown transport error, HTTP 4xx/5xx still mapped by `LuxmedApi`, cookie strings round-tripped on the token provider. Delete the in-tree Crawler test suite.

Do not assert cookie-file layout, BrowserKit jar internals, or bundle transport class names from luxmed.

### Coverage

Bundle seam (issue 06). Luxmed app seam (issue 07). Rows marked `by-design` are policy, not missing implementation.

| Story | Rule (one line) | Seam | Test | Status |
|-------|-----------------|------|------|--------|
| 1 | Path require `^0.1` from `/opt/browsing-bundle` | luxmed Composer | none | documented-only |
| 2 | Gitignored Compose bind-mount checkout | luxmed Docker | none | documented-only |
| 3 | Lock/json only committed files | luxmed Composer | none | documented-only |
| 4 | No `chrome-php/chrome` in luxmed | luxmed Composer | none | documented-only |
| 5 | Hand-register `BrowsingBundle` + YAML | luxmed app | none | documented-only |
| 6 | Delete in-tree Crawler, no wrapper | luxmed app | none | documented-only |
| 7 | No `luxmed:crawler:fetch` | luxmed app | none | documented-only |
| 8 | Delete `CRAWLER_VERIFY_PEER` | luxmed env | none | documented-only |
| 9 | `browsing.yaml` timeout/redirects/`verify_peer: true` | luxmed config | none | documented-only |
| 10 | Omit `cookie_dir` | luxmed config | none | documented-only |
| 11 | Mobile headers on `open(headers:)` | luxmed PortalSession | PortalSessionTest::testOpenUsesUserContextKeyCustomCookiesMobileHeadersAndBaseUrl | covered |
| 12 | `PortalSession` injects `BrowsingContextFactory` | luxmed Client | PortalSessionTest::testOpenUsesUserContextKeyCustomCookiesMobileHeadersAndBaseUrl | covered |
| 13 | Open `user-{id}` with custom cookies, headers, base URL | luxmed Client | PortalSessionTest::testOpenUsesUserContextKeyCustomCookiesMobileHeadersAndBaseUrl | covered |
| 14 | `Auth` uses opened BrowsingContext browse façade | luxmed Client | AuthTest::testTokenPostAndLoginGetUseBrowseFacade | covered |
| 15 | Token via `browse()->post` form-urlencoded | luxmed Client | AuthTest::testTokenPostAndLoginGetUseBrowseFacade | covered |
| 16 | Login GET with Authorization + X-Requested-With | luxmed Client | AuthTest::testTokenPostAndLoginGetUseBrowseFacade | covered |
| 17 | No explicit `saveSession` | luxmed Client | PortalSessionTest::testAuthorizeSavesTokenWithoutSaveSessionThenFlushesPendingCookies | covered |
| 18 | `PortalHttpResponse` DTO shape | luxmed Client | PortalSessionTest::testGetMapsBrowseResponseToPortalHttpResponse | covered |
| 19 | DTO has no `isSuccess`/cookies/`crawlerError` | luxmed Client | PortalSessionTest::testGetMapsBrowseResponseToPortalHttpResponse | covered |
| 20 | Only PortalSession and Auth import Browsing | luxmed Client | none | by-design |
| 21 | HTTP 4xx/5xx on DTO for LuxmedApi | luxmed Client | LuxmedApiTest::testUnauthorizedResponseThrowsWithMessageAndDoesNotLog | covered |
| 22 | Transport → `PortalFailure` Unreachable | luxmed Client | PortalSessionTest::testGetTransportFailureBecomesPortalFailureUnreachable | covered |
| 23 | No status-0 fake page | luxmed Client | PortalSessionTest::testGetTransportFailureBecomesPortalFailureUnreachable | covered |
| 24 | Snapshot `crawlerError` parse-only | luxmed Client | PortalErrorSnapshotFactoryTest::testFromParseFailurePreservesPageContext | covered |
| 25 | Verifier opens `verify-{uuid}` default cookies | luxmed Client | PortalCredentialsVerifierTest::testVerifyOpensThrowawayBrowsingContextWithOmittedCookiesAndMobileHeaders | covered |
| 26 | `UserTokenCookieProvider` implements bundle port | luxmed Client | UserTokenCookieProviderTest::testRestoresCookiesFromUserToken | covered |
| 27 | `clearCookies` nullable domain | luxmed Client | UserTokenCookieProviderTest::testClearCookiesAcceptsNullableDomain | covered |
| 28 | BrowserKit Cookie only for token-store strings | luxmed Client | UserTokenCookieProviderTest::testSaveCookiesRoundTripsBrowserKitStrings | covered |
| 29 | No HttpBrowser in app code | luxmed app | none | documented-only |
| 30 | Direct `symfony/browser-kit` for parser only | luxmed Composer | none | documented-only |
| 31 | Portal domain stays in luxmed | luxmed app | none | by-design |
| 32 | No new published Browsing helper | bundle policy | none | by-design |
| 33 | Stay on 0.1.0 | bundle policy | none | by-design |
| 34 | Flights call sites untouched | flights | none | by-design |
| 35 | HTTP 5xx is `Response` with that status | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testHttp5xxReturnsResponse | covered |
| 36 | Query params merge and override URL query | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testBrowseGetMergesQueryWithExistingUrlQueryAndOverridesKeys | covered |
| 37 | Those tests via BrowsingContextFactory + local fixture | BrowsingContextFactory | same as 35–36 | covered |
| 38 | Delete in-tree Crawler tests | luxmed tests | none | documented-only |
| 39 | Client tests on stubs + `PortalHttpResponse` | luxmed Client | AuthTest::testTokenPostAndLoginGetUseBrowseFacade | covered |
| 40 | Portal-failure docs updated | luxmed docs | none | documented-only |
| 41 | Standing path in luxmed AGENTS.md | luxmed docs | none | documented-only |
| 42 | Packagist / 1.0 deferred | bundle policy | none | by-design |
| 43 | Drop path repo after Packagist | luxmed Composer | none | documented-only |
| 44 | typy/logistic/translator not this spec | scope | none | by-design |

## Out of Scope

- New Browsing published helpers (`Cookie::fromString`, `isSuccess`, `saveSession`).
- Chrome, network-body capture, Bot prevention changes, identity port.
- Changing bundle default `verify_peer`.
- Packagist / GitHub send / 1.0 stamp.
- Cutover of typy, logistic, or translator.
- Site parsers, token store schema, watches, Messenger, store-app version fetch.
- Rewriting locked v1 stories (pointer only).
- Migrating leftover filesystem cookie files.

## Further Notes

- Language: [GLOSSARY.md](../../GLOSSARY.md). ContextKey `user-{id}` is not a User. `PortalHttpResponse` is Client, not Browsing. `PortalSession` is the luxmed façade over a BrowsingContext.
- Architecture: ADR 0001, ADR 0002, ADR 0003. v1 contract: [crawler-spec/spec.md](../crawler-spec/spec.md). Playbook detail: [Luxmed cutover playbook](issues/03-luxmed-cutover-playbook.md). Helpers: [Bundle helper surface](issues/04-bundle-helper-surface.md) (none).
- Implementation tickets on this map: bundle HTTP test gaps, then luxmed whole cutover. This spec does not perform them.
