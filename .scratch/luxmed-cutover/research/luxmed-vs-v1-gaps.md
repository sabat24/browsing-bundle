# Luxmed production browsing vs locked v1 HTTP surface

Primary sources: luxmed `src/Crawler` and portal `src/Client` (production callers only), bundle `src/` and `tests/SessionFactoryHttpCompletenessTest.php`, locked [spec.md](../../crawler-spec/spec.md) story 96 and Implementation Decisions. Dev-only luxmed `luxmed:crawler:fetch` is noted but not counted as production portal browsing.

## Gist

Luxmed **production** portal traffic is **HttpBrowser-only** `GET`/`POST` JSON against `portalpacjenta.luxmed.pl`: `CrawlerClientFactory::forSession` with `user-{id}` or `verify-{uuid}`, optional `UserTokenCookieProvider`, mobile session headers, merged per-request `Authorization` / `Content-Type`, cookies restored and persisted around every `fetch`, HTTP status on `ScrapedPage`, and transport errors folded into `ScrapedPage` (`success=false`, `statusCode=0`). Locked v1 covers the same HTTP surface; `SessionFactoryHttpCompletenessTest::testPortalShapedSequence` encodes story 96 (custom cookies, session headers, base URL, token `post`, authorized `get`). **No proven bundle hole** blocks cutover: gaps are **app rewrites** (`ScrapedPage` → `Response`, throw-based transport failures, drop redundant `saveSession`, port adapters) plus **site-specific** portal code (headers policy, auth sequence, token cookie store, `LuxmedApi` / failure mapping). **Deferred v1** pieces (Chrome, `saveSession` API, Bot prevention, unused chrome `hints`) are not required for portal cutover.

## v1 HTTP surface (locked)

Story 96 and Implementation Decisions require: `SessionFactory::open` with key, optional `CookieProvider`, session headers, optional base URL; `browse()->post` / `get` with per-request header merge; restore/persist cookies on HttpClient/HttpBrowser; HTTP 4xx/5xx as `Response` status; transport failure throws ([spec.md](../../crawler-spec/spec.md) stories 12–16, 20, 27–30, 96; Implementation Decisions “Browse v1”, “CookieProvider”, “Errors”). Published shapes: [SessionFactory.php](../../../src/SessionFactory.php), [Browse.php](../../../src/Browse.php), [HttpBrowse.php](../../../src/Infrastructure/Session/HttpBrowse.php), [Response.php](../../../src/Response.php).

## Production browsing scope in luxmed

| Area | Role |
|------|------|
| [PortalSession.php](/home/sabat/projects/luxmed/src/Client/PortalSession.php) | Opens crawler session per user; lazy `authorize()`; `get()` with token headers |
| [PortalSessionFactory.php](/home/sabat/projects/luxmed/src/Client/PortalSessionFactory.php) | Factory for `PortalSession` |
| [Auth.php](/home/sabat/projects/luxmed/src/Client/Model/Auth.php) | Token `POST` + login `GET` on shared `CrawlerClientInterface` |
| [PortalCredentialsVerifier.php](/home/sabat/projects/luxmed/src/Client/Application/PortalCredentialsVerifier.php) | Throwaway `verify-{uuid}` session, default filesystem cookies |
| [UserTokenCookieProvider.php](/home/sabat/projects/luxmed/src/Client/Infrastructure/Provider/UserTokenCookieProvider.php) | DB-backed cookies for portal sessions |
| [MobileClientHeaders.php](/home/sabat/projects/luxmed/src/Client/Application/MobileClientHeaders.php) | Session header set mimicking mobile app |
| [LuxmedApi.php](/home/sabat/projects/luxmed/src/Client/LuxmedApi.php) | JSON parse; maps `ScrapedPage` status/errors to domain exceptions |
| Client models (`User`, `Dictionary`, `Terms`, `Referrals`) | Call `PortalSession::get()` then `LuxmedApi` |

Underlying stack: [CrawlerClientFactory.php](/home/sabat/projects/luxmed/src/Crawler/Application/Factory/CrawlerClientFactory.php), [CrawlerClient.php](/home/sabat/projects/luxmed/src/Crawler/Application/Service/CrawlerClient.php), [HttpBrowserRequestExecutor.php](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/HttpBrowserRequestExecutor.php), [CookieManager.php](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/CookieManager.php).

---

## Classification

### 1 — Expressible on v1 with an app rewrite

| Behaviour | Evidence | v1 mapping |
|-----------|----------|------------|
| Open session by string key | `SessionKey::fromString('user-' . $userId)` ([PortalSession.php](/home/sabat/projects/luxmed/src/Client/PortalSession.php) L37–38); `verify-` + UUID ([PortalCredentialsVerifier.php](/home/sabat/projects/luxmed/src/Client/Application/PortalCredentialsVerifier.php) L31–34) | `SessionFactory::open(SessionKey::fromString(...))` ([SessionFactory.php](../../../src/SessionFactory.php) L25–31) |
| Custom cookie provider on portal session | `new UserTokenCookieProvider(...)` passed to `forSession` ([PortalSession.php](/home/sabat/projects/luxmed/src/Client/PortalSession.php) L37–41) | `cookies:` argument on `open` (spec story 33; test `testCookiesOptionOnOpenUsesCustomProvider` in [SessionFactoryHttpCompletenessTest.php](../../../tests/SessionFactoryHttpCompletenessTest.php)) |
| Default filesystem cookies on verify | `forSession` without third argument ([PortalCredentialsVerifier.php](/home/sabat/projects/luxmed/src/Client/Application/PortalCredentialsVerifier.php) L31–34) | Omitted `cookies:` uses bundle default ([SessionFactory.php](../../../src/SessionFactory.php) L34) |
| Session headers (mobile client) | `mobileClientHeaders->build(...)` into factory ([PortalSession.php](/home/sabat/projects/luxmed/src/Client/PortalSession.php) L37–39) | `headers:` on `open`; merged under per-request headers in [HttpBrowse.php](../../../src/Infrastructure/Session/HttpBrowse.php) L120 (test `testSessionHeadersMergeUnderPerRequestHeaders`) |
| Per-request headers | `array_merge` session + `Authorization`, `X-Requested-With` ([PortalSession.php](/home/sabat/projects/luxmed/src/Client/PortalSession.php) L65–68); auth POST `Content-Type` ([Auth.php](/home/sabat/projects/luxmed/src/Client/Model/Auth.php) L60–64) | `browse()->get` / `post(..., headers: [...])` (spec stories 12–13; portal sequence test L265–276) |
| GET / POST HTTP | `CrawlerRequest::post` / `::get` via `fetch` ([Auth.php](/home/sabat/projects/luxmed/src/Client/Model/Auth.php) L60–78; [PortalSession.php](/home/sabat/projects/luxmed/src/Client/PortalSession.php) L65) | `browse()->post` / `get` ([Browse.php](../../../src/Browse.php); tests L66–77, L249–278) |
| Restore cookies before request | [CrawlerClient.php](/home/sabat/projects/luxmed/src/Crawler/Application/Service/CrawlerClient.php) L35 | [HttpBrowse.php](../../../src/Infrastructure/Session/HttpBrowse.php) L113–118 via `SessionCookieSynchronizer` |
| Persist cookies after request | [CrawlerClient.php](/home/sabat/projects/luxmed/src/Crawler/Application/Service/CrawlerClient.php) L48 | [HttpBrowse.php](../../../src/Infrastructure/Session/HttpBrowse.php) L131–136 (spec story 30) |
| HTTP 4xx as data (not transport throw) | `ScrapedPage` with `statusCode` and `success = status < 400` ([HttpBrowserRequestExecutor.php](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/HttpBrowserRequestExecutor.php) L56–61) | `Response::$status` unchanged for 4xx (test `testHttp4xxReturnsResponse` L170–177) |
| Transport failure → exception (cutover target) | Exceptions caught → `ScrapedPage` with `statusCode=0`, `error` ([HttpBrowserRequestExecutor.php](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/HttpBrowserRequestExecutor.php) L63–71) | Uncaught transport errors from HttpBrowser/HttpClient (test `testTransportFailureThrows` L181–187); **`LuxmedApi` / `PortalCredentialsVerifier` must catch** instead of reading `statusCode===0` on a page ([LuxmedApi.php](/home/sabat/projects/luxmed/src/Client/LuxmedApi.php) L146–156; [PortalFailureMapper.php](/home/sabat/projects/luxmed/src/Client/Infrastructure/Portal/PortalFailureMapper.php) L29–36) |
| `ScrapedPage` → portal error pipeline | `LuxmedApi::handleErrors` uses `isSuccess()`, `getStatusCode()`, content ([LuxmedApi.php](/home/sabat/projects/luxmed/src/Client/LuxmedApi.php) L146–156) | Thin adapter from `Response` (`status`, `content`, `url`); drop `isSuccess` / `getError()` on transport path |
| HttpBrowser transport only | Single executor registered ([CrawlerClientFactory.php](/home/sabat/projects/luxmed/src/Crawler/Application/Factory/CrawlerClientFactory.php) L31–32) | `open(..., transport: Transport::HttpBrowser)` or default HttpBrowser ([SessionFactory.php](../../../src/SessionFactory.php) L32) |
| HTTP client options | `luxmed_crawler.yaml` timeout 30, max_redirects 5, `verify_peer` ([luxmed_crawler.yaml](/home/sabat/projects/luxmed/config/packages/luxmed_crawler.yaml)); wired in [HttpBrowserRequestExecutor.php](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/HttpBrowserRequestExecutor.php) L78–84 | Bundle `BrowsingSettings::httpClientOptions()` ([BrowsingSettings.php](../../../src/Infrastructure/Config/BrowsingSettings.php) L99–107); override in app YAML (spec story 52) |
| Config default headers + session override | Executor merges `getDefaultHeaders()` then request headers ([HttpBrowserRequestExecutor.php](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/HttpBrowserRequestExecutor.php) L38–42); session headers win via [CrawlerClient.php](/home/sabat/projects/luxmed/src/Crawler/Application/Service/CrawlerClient.php) L41 | `httpHeaders()` + `open` headers + per-request ([HttpBrowse.php](../../../src/Infrastructure/Session/HttpBrowse.php) L120) |
| Absolute URLs (current style) | Full URLs in [Auth.php](/home/sabat/projects/luxmed/src/Client/Model/Auth.php), [Dictionary.php](/home/sabat/projects/luxmed/src/Client/Model/Dictionary.php) `BASE`, [Terms.php](/home/sabat/projects/luxmed/src/Client/Model/Terms.php) | Valid with or without `baseUrl` (spec story 15; test `testAbsoluteUrlIgnoresBaseUrl` L147–158) |
| Optional relative paths (rewrite opportunity) | Could use `PortalSession::PORTAL_BASE_URL` only as prefix today | `baseUrl: 'https://portalpacjenta.luxmed.pl'` + relative paths (spec story 14; test `testBaseUrlResolvesRelativeUrls` L132–144) |
| `UserTokenCookieProvider` port | Implements luxmed `CookieProviderInterface` ([UserTokenCookieProvider.php](/home/sabat/projects/luxmed/src/Client/Infrastructure/Provider/UserTokenCookieProvider.php)) | Implement bundle `CookieProvider` (`getCookies` / `saveCookiesByDomain` / `clearCookies` with nullable domain) ([CookieProvider.php](../../../src/CookieProvider.php)); map `CookieData` ↔ `Cookie` in app |
| Inject browsing into `Auth` | `CrawlerClientInterface $client` parameter ([Auth.php](/home/sabat/projects/luxmed/src/Client/Model/Auth.php) L25, L38) | Pass `Session` or `Browse` from `SessionFactory` after `open` (same call sequence) |
| New browser per `PortalSession` instance | Factory builds new `HttpBrowserRequestExecutor` per `forSession` ([CrawlerClientFactory.php](/home/sabat/projects/luxmed/src/Crawler/Application/Factory/CrawlerClientFactory.php) L31–34) | One `open()` per `PortalSession` lifecycle — same isolation |

### 2 — Proven bundle hole

_None._ For each v1 requirement in the ticket question, bundle code or `SessionFactoryHttpCompletenessTest` demonstrates equivalent behaviour, including the portal-shaped token POST + authorized GET (`testPortalShapedSequence` L249–278).

### 3 — Deferred v1 capability; luxmed does not need for cutover

| Item | Evidence | Spec |
|------|----------|------|
| Explicit `saveSession($domain)` after login | [PortalSession.php](/home/sabat/projects/luxmed/src/Client/PortalSession.php) L75 after `authorize()` | Not in v1 Session API ([spec.md](../../crawler-spec/spec.md) story 60: explicit `saveSession` later); redundant because [CrawlerClient.php](/home/sabat/projects/luxmed/src/Crawler/Application/Service/CrawlerClient.php) already persists after each `fetch` (auth flow ends with login GET persist) |
| Chrome / `hints['engine'] === 'chrome'` | Executor rejects chrome hint ([HttpBrowserRequestExecutor.php](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/HttpBrowserRequestExecutor.php) L30–33); unused in `src/` | Chrome POST/cookies deferred; production never sets hint |
| `scrape()->captureNetwork` | Not used in luxmed production | v1 scrape is Chrome-only capture (stories 37–44) |
| Bot prevention delay / Chrome cooldown | No sleep in luxmed Crawler production path | Stories 47–49; default delay 0 |
| `Transport::HttpClient` | Luxmed never uses raw HttpClient path | v1 offers both; portal sequence test proves either transport (L249–278) — HttpBrowser alone is sufficient |
| `browse()->request(Request)` / generic method | Luxmed uses `CrawlerRequest` + `fetch` only | Available on v1 but not required for current call shapes |
| `session->clear()` | Production portal never calls `clearSession` (only [CrawlerFetchCommand.php](/home/sabat/projects/luxmed/src/Crawler/Application/Command/CrawlerFetchCommand.php) CLI) | v1 `clear` exists if needed later |
| Query via `browse()->get($url, query: [...])` | [Terms.php](/home/sabat/projects/luxmed/src/Client/Model/Terms.php) builds query into URL string (L53–55) | v1 supports query param (story 19); current style stays valid with absolute URL |

### 4 — Site-specific; stays in luxmed

| Item | Evidence |
|------|----------|
| Mobile app header values (Host, Origin, `x-api-client-identifier`, okhttp / iOS UA) | [MobileClientHeaders.php](/home/sabat/projects/luxmed/src/Client/Application/MobileClientHeaders.php) |
| Token endpoint URL, form body, login URL query | [Auth.php](/home/sabat/projects/luxmed/src/Client/Model/Auth.php) L52–78 |
| Portal token store, lazy authorize, `Authorization` header policy | [PortalSession.php](/home/sabat/projects/luxmed/src/Client/PortalSession.php) |
| DB-backed cookie strings on portal token | [UserTokenCookieProvider.php](/home/sabat/projects/luxmed/src/Client/Infrastructure/Provider/UserTokenCookieProvider.php) |
| JSON DTOs, serializers, portal error codes | [LuxmedApi.php](/home/sabat/projects/luxmed/src/Client/LuxmedApi.php); models under `src/Client/Model/` |
| HTTP failure → `UnauthorizedException` / `PortalFailure` | [PortalFailureMapper.php](/home/sabat/projects/luxmed/src/Client/Infrastructure/Portal/PortalFailureMapper.php); [PortalErrorSnapshotFactory.php](/home/sabat/projects/luxmed/src/Client/Infrastructure/Portal/PortalErrorSnapshotFactory.php) |
| Credential verify result mapping | [PortalCredentialsVerifier.php](/home/sabat/projects/luxmed/src/Client/Application/PortalCredentialsVerifier.php) |
| API path strings (`PatientPortal/NewPortal/...`) | e.g. [Dictionary.php](/home/sabat/projects/luxmed/src/Client/Model/Dictionary.php), [User.php](/home/sabat/projects/luxmed/src/Client/Model/User.php) |

---

## Ticket checklist (v1 HTTP surface)

| Requirement | Luxmed production | vs v1 |
|-------------|-------------------|-------|
| `SessionFactory::open` | `CrawlerClientFactory::forSession` | **Rewrite** to `SessionFactory` + same parameters (key, headers, cookies) |
| Custom `CookieProvider` | `UserTokenCookieProvider` | **Rewrite** interface + types; behaviour unchanged |
| Session + per-request headers | Mobile headers + merge | **Match** ([HttpBrowse.php](../../../src/Infrastructure/Session/HttpBrowse.php) L120) |
| Base URL | Constants; absolute URLs in calls | **Optional rewrite**; not required ([Auth.php](/home/sabat/projects/luxmed/src/Client/Model/Auth.php) uses absolutes) |
| `browse()->post` / `get` | `fetch(CrawlerRequest::...)` | **Rewrite** call sites |
| Persist after request | Every `fetch` | **Match** |
| 4xx as `Response` | `ScrapedPage` status | **Rewrite** `LuxmedApi` to read `Response::$status` |
| Transport failure throws | Caught into `ScrapedPage` | **Rewrite** catch at verifier / API boundary; align with spec Errors |

---

## Hole list (bundle blockers)

None identified from primary sources. Cutover does not require a new bundle API or behaviour change beyond consuming existing v1 HTTP surface.

---

## Non-production note

`luxmed:crawler:fetch` ([CrawlerFetchCommand.php](/home/sabat/projects/luxmed/src/Crawler/Application/Command/CrawlerFetchCommand.php)) uses default session headers and `Url` value object; it is dev/CLI tooling, not portal production browsing. Cutover can drop or re-point it separately.
