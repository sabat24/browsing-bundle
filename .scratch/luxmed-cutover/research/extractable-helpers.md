# Extractable helpers: luxmed → SessionFactory

Primary sources are production PHP under luxmed `Client/` and `Crawler/`, typy `Crawler/` + DataProvider HTTP fetch path, logistic `Crawler/` HTTP transport (Chrome excluded), and public types under `sabat24/browsing-bundle` `src/`.

Question: which luxmed pieces rewritten onto `SessionFactory` are **generic browsing** that typy and/or logistic HTTP crawlers would call, with no portal/Luxmed/Flashscore/Ceneo knowledge?

Bar: a later typy or logistic cutover would call the **same** method. Portal-shaped code stays in luxmed `PortalSession`.

## Gist

**No candidate clears the bar.** Luxmed’s reusable HTTP mechanics (BrowserKit cookie jar ↔ portable cookies, header → server parameters, per-session headers, cookie-provider override, GET/POST on `HttpBrowser`, cookie restore/persist per request) already live in the bundle as `CookieMapper`, `SessionCookieSynchronizer`, `HttpHeaderServerParameters`, and `SessionFactory::open` + `Browse::get` / `post` / `request`. Typy production HTTP is GET-only via default factory session keys ([`DataProviderCrawlerPageFetcher`](/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php)). Logistic production HTTP is GET with app-level header merge and `CookieSynchronizer` ([`HttpTransport`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php), [`CrawlerClient::request`](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php)); Ceneo passes per-request headers at the client, not via a shared luxmed-shaped helper ([`WebProductOffersContentProvider`](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php)).

Luxmed-only surfaces are **portal app code**: `MobileClientHeaders`, `UserTokenCookieProvider` (DB token cookies + `Cookie::fromString`), `Auth`, `PortalSession` authorization headers and `saveSession` after login ([`PortalSession`](/home/sabat/projects/luxmed/src/Client/PortalSession.php), [`Auth`](/home/sabat/projects/luxmed/src/Client/Model/Auth.php)). The one cookie-string parsing path (`Cookie::fromString`) is Symfony BrowserKit used inside a Luxmed `CookieProvider`; typy and logistic HTTP restore jars from stored structured cookies via `CookieData::fromCookie` / bundle `CookieMapper::fromBrowserKit`, not from stored Set-Cookie strings ([`UserTokenCookieProvider`](/home/sabat/projects/luxmed/src/Client/Infrastructure/Provider/UserTokenCookieProvider.php) vs [`CookieSynchronizer::persistFromBrowser`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Service/CookieSynchronizer.php)).

**Recommendation for [04-bundle-helper-surface](../issues/04-bundle-helper-surface.md):** do not add luxmed-derived helpers beyond what the bundle already ships; luxmed cutover should compose `SessionFactory::open` + custom `CookieProvider` in-app. Optional future work (not luxmed-extractable today): public `CookieMapper` or `fromSetCookieString` only if another consumer stores raw cookie strings like `UserTokenCookieProvider`—neither typy nor logistic production HTTP does.

## Bundle baseline (do not duplicate)

| Concern | Bundle location |
|--------|------------------|
| Portable cookie value | [`Cookie`](/home/sabat/projects/symfony/crawler/src/Cookie.php) |
| Cookie port | [`CookieProvider`](/home/sabat/projects/symfony/crawler/src/CookieProvider.php), default [`FilesystemCookieProvider`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Cookie/FilesystemCookieProvider.php) |
| BrowserKit ↔ `Cookie` + JSON storage | [`CookieMapper`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Cookie/CookieMapper.php) (`fromBrowserKit`, `toBrowserKit`, `fromStorageArray`, `toStorageArray`) |
| Jar restore/persist/map | [`SessionCookieSynchronizer`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Http/SessionCookieSynchronizer.php) |
| Headers → `HttpBrowser` server params (incl. `CONTENT_TYPE`) | [`HttpHeaderServerParameters::fromHeaders`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Http/HttpHeaderServerParameters.php) |
| Session open: key, transport, cookie override, session headers, base URL | [`SessionFactory::open`](/home/sabat/projects/symfony/crawler/src/SessionFactory.php), [`SessionFactoryInterface`](/home/sabat/projects/symfony/crawler/src/SessionFactoryInterface.php) |
| Per-request merge: settings + session headers + request headers; GET/POST; auto cookie sync | [`HttpBrowse`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Session/HttpBrowse.php) |
| HTTP response + status + cookies | [`Response`](/home/sabat/projects/symfony/crawler/src/Response.php) |
| `HttpClient` transport Set-Cookie → jar | `CookieJar::updateFromSetCookie` inside [`HttpBrowse::executeWithHttpClient`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Session/HttpBrowse.php) (luxmed production uses `HttpBrowser` only) |

Luxmed’s parallel types (`Luxmed\Crawler\Domain\Model\CookieData`, `CookieManager`, `HttpBrowserRequestExecutor::convertHeadersToServerParameters`) mirror the bundle internals; they are migration sources, not new shared helpers.

## Candidates evaluated

### 1. BrowserKit cookie ↔ portable cookie (`CookieData::fromCookie` / `toBrowserKitCookie`)

| | |
|---|---|
| **Luxmed usage** | [`CookieManager::saveCookies`](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/CookieManager.php) maps jar cookies with `CookieData::fromCookie`; restore uses `toBrowserKitCookie`. [`UserTokenCookieProvider`](/home/sabat/projects/luxmed/src/Client/Infrastructure/Provider/UserTokenCookieProvider.php) uses the same after `Cookie::fromString`. |
| **Typy production HTTP** | [`CookieManager`](/home/sabat/projects/typy/src/Crawler/Infrastructure/Service/CookieManager.php) uses identical `CookieData::fromCookie` locally—no call into a luxmed-named helper. Flashscore fetch: [`DataProviderCrawlerPageFetcher::fetch`](/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php) → `forSession` + `get` only. |
| **Logistic production HTTP** | [`CookieSynchronizer::persistFromBrowser`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Service/CookieSynchronizer.php), [`HttpTransport::cookiesFromBrowser`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) use `CookieData::fromCookie`. |
| **Later cutover would call same luxmed-extracted API?** | No—they would call bundle `SessionCookieSynchronizer` + `CookieMapper` already used by [`HttpBrowse`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Session/HttpBrowse.php). |
| **Verdict** | **Does not clear the bar** — already in bundle (internal). **Stay in bundle as-is**; do not extract from luxmed. |

### 2. Set-Cookie / cookie string → `Cookie` (`Cookie::fromString` bridge)

| | |
|---|---|
| **Luxmed usage** | Only [`UserTokenCookieProvider::getCookies`](/home/sabat/projects/luxmed/src/Client/Infrastructure/Provider/UserTokenCookieProvider.php): foreach stored token cookie string → `Cookie::fromString($cookieString, PORTAL_BASE_URL)` → `CookieData::fromCookie`. |
| **Typy** | No `Cookie::fromString` in [`typy/src`](/home/sabat/projects/typy/src). Cookies come from filesystem JSON rows via `CookieData::fromArray` on restore. |
| **Logistic** | No `fromString` in [`logistic/php/src/Crawler`](/home/sabat/projects/logistic/php/src/Crawler). |
| **Later cutover** | Typy/logistic would keep using jar persistence from BrowserKit responses, not re-parsing stored Set-Cookie strings. |
| **Verdict** | **Does not clear the bar** — portal storage shape + Luxmed URL base. **Stay in luxmed** (`UserTokenCookieProvider`). Optional bundle `CookieMapper::fromCookieString` would be new API, not something extracted because typy/logistic would share it today. |

### 3. HTTP headers → BrowserKit server parameters

| | |
|---|---|
| **Luxmed usage** | [`HttpBrowserRequestExecutor::convertHeadersToServerParameters`](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/HttpBrowserRequestExecutor.php) prefixes every key with `HTTP_` (no `CONTENT_TYPE` exception). Used for token POST `Content-Type: application/x-www-form-urlencoded` in [`Auth::obtainTokenForCredentials`](/home/sabat/projects/luxmed/src/Client/Model/Auth.php). |
| **Typy** | Default headers only on `HttpBrowser::request`—no per-request header map ([`CrawlerClient::request`](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClient.php)). |
| **Logistic HTTP** | Private [`HttpTransport::headersToServer`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) with `CONTENT_TYPE` / `CONTENT_LENGTH` exceptions (closer to bundle than luxmed). |
| **Later cutover** | Consumers use bundle [`HttpHeaderServerParameters`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Http/HttpHeaderServerParameters.php) inside `HttpBrowse`, not a luxmed copy. |
| **Verdict** | **Does not clear the bar** — duplicate of bundle; luxmed’s variant is weaker for POST. **Already in bundle.** |

### 4. Session-level header merge + per-request headers

| | |
|---|---|
| **Luxmed usage** | Factory passes `extraHeaders` into [`CrawlerClient`](/home/sabat/projects/luxmed/src/Crawler/Application/Service/CrawlerClient.php) (`array_merge($this->sessionHeaders, $request->headers)`). [`PortalSession::get`](/home/sabat/projects/luxmed/src/Client/PortalSession.php) merges `Authorization` and `X-Requested-With` into each `CrawlerRequest::get`. [`MobileClientHeaders::build`](/home/sabat/projects/luxmed/src/Client/Application/MobileClientHeaders.php) supplies session headers at factory time. |
| **Typy** | `forSession($sessionKey)` with **no** extra headers ([`CrawlerClientFactory::forSession`](/home/sabat/projects/typy/src/Crawler/Application/Factory/CrawlerClientFactory.php)). |
| **Logistic** | Merge in [`CrawlerClient::request`](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php): `sessionIdentity->headers` + extras + forced UA—not luxmed’s session header bag pattern. |
| **Later cutover** | Bundle: `SessionFactory::open(..., $headers)` + `browse()->get(..., $headers)` ([`HttpBrowse::executeWithHttpBrowser`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Session/HttpBrowse.php) lines 120–127). No separate luxmed merge helper. |
| **Verdict** | **Does not clear the bar** — behavior is on `Browse`/`SessionFactory`. **`MobileClientHeaders` stay in luxmed** (portal host, API client id, okhttp/iOS UA strings). |

### 5. Pluggable `CookieProvider` on session open

| | |
|---|---|
| **Luxmed usage** | [`CrawlerClientFactory::forSession`](/home/sabat/projects/luxmed/src/Crawler/Application/Factory/CrawlerClientFactory.php) optional third argument; [`PortalSession`](/home/sabat/projects/luxmed/src/Client/PortalSession.php) passes `UserTokenCookieProvider`. Verification uses default FS provider ([`PortalCredentialsVerifier`](/home/sabat/projects/luxmed/src/Client/Application/PortalCredentialsVerifier.php)). |
| **Typy** | Single injected filesystem provider ([`CrawlerClientFactory`](/home/sabat/projects/typy/src/Crawler/Application/Factory/CrawlerClientFactory.php)). |
| **Logistic** | Per-session `CookieSynchronizer` bound to one provider ([`CrawlerClientFactory`](/home/sabat/projects/logistic/php/src/Crawler/Application/Factory/CrawlerClientFactory.php)). |
| **Later cutover** | [`SessionFactory::open($key, ..., ?CookieProvider $cookies, ...)`](/home/sabat/projects/symfony/crawler/src/SessionFactory.php). |
| **Verdict** | **Does not clear the bar** — **already on `SessionFactory`**. Portal provider implementation stays in luxmed. |

### 6. POST with body on HTTP session

| | |
|---|---|
| **Luxmed usage** | [`Auth`](/home/sabat/projects/luxmed/src/Client/Model/Auth.php) `CrawlerRequest::post` to token URL; [`CrawlerClient::fetch`](/home/sabat/projects/luxmed/src/Crawler/Application/Service/CrawlerClient.php) supports POST body on `HttpBrowser`. |
| **Typy** | No `post` in [`typy/src`](/home/sabat/projects/typy/src) (grep). |
| **Logistic HTTP** | Production Ceneo second leg is GET with headers ([`WebProductOffersContentProvider`](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php)); `HttpTransport::request` accepts any method but app does not POST via Crawler in production `src/`. |
| **Later cutover** | Bundle [`Browse::post`](/home/sabat/projects/symfony/crawler/src/Browse.php). Luxmed portal would call that from `Auth` in-app, not a shared “luxmed POST helper”. |
| **Verdict** | **Does not clear the bar** — **already on `Browse`**. Not a cross-consumer extractable from luxmed. |

### 7. Explicit `saveSession($domain)` after auth

| | |
|---|---|
| **Luxmed usage** | [`PortalSession::authorize`](/home/sabat/projects/luxmed/src/Client/PortalSession.php) calls `client->saveSession(PORTAL_DOMAIN)` after token flow so `UserTokenCookieProvider` persists jar cookies to DB. [`CrawlerClient::saveSession`](/home/sabat/projects/luxmed/src/Crawler/Application/Service/CrawlerClient.php) delegates to `CookieManager::saveCookies`. Each `fetch` already saves cookies after the request (lines 48–48). |
| **Typy** | No `saveSession` on [`CrawlerClientInterface`](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClientInterface.php)—save runs inside request path only. |
| **Logistic** | Persist inside [`HttpTransport::request`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) after each call. |
| **Bundle** | [`HttpBrowse`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Session/HttpBrowse.php) persists after every request; [`Session`](/home/sabat/projects/symfony/crawler/src/Session.php) exposes `clear` only, not explicit save. |
| **Later cutover** | Typy/logistic do not need a shared `saveSession` API; luxmed may keep an app wrapper if a multi-step flow must flush without an extra HTTP round-trip (redundant if every step is a `fetch`). |
| **Verdict** | **Does not clear the bar** — not used by typy/logistic; bundle model is persist-per-request. **Stay in luxmed client adapter** if still needed after cutover, not bundle. |

### 8. HTTP status on page/response

| | |
|---|---|
| **Luxmed usage** | [`ScrapedPage`](/home/sabat/projects/luxmed/src/Crawler/Domain/Model/ScrapedPage.php) stores status; [`HttpBrowserRequestExecutor`](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/HttpBrowserRequestExecutor.php) sets success from `status < 400`. |
| **Typy / logistic** | Success = no exception; no status field on their `ScrapedPage` models. |
| **Bundle** | [`Response::$status`](/home/sabat/projects/symfony/crawler/src/Response.php). |
| **Verdict** | **Does not clear the bar** — bundle type already covers luxmed need; typy/logistic may ignore status. **Already in bundle.** |

## Portal-shaped code (stay in luxmed app)

| Piece | Role | Source |
|-------|------|--------|
| `PortalSession` | Token gate, portal GET headers, `saveSession` after auth | [`PortalSession.php`](/home/sabat/projects/luxmed/src/Client/PortalSession.php) |
| `Auth` | Portal token POST, login GET URLs, form body, `LuxmedApi` deserialize | [`Auth.php`](/home/sabat/projects/luxmed/src/Client/Model/Auth.php) |
| `MobileClientHeaders` | Luxmed mobile API fingerprints (Host, Origin, client id, UA) | [`MobileClientHeaders.php`](/home/sabat/projects/luxmed/src/Client/Application/MobileClientHeaders.php) |
| `UserTokenCookieProvider` | Cookies backed by `PortalTokenStore`, string round-trip | [`UserTokenCookieProvider.php`](/home/sabat/projects/luxmed/src/Client/Infrastructure/Provider/UserTokenCookieProvider.php) |
| `PortalCredentialsVerifier` | Throwaway `verify-{uuid}` session + auth probe | [`PortalCredentialsVerifier.php`](/home/sabat/projects/luxmed/src/Client/Application/PortalCredentialsVerifier.php) |

After cutover, these compose `SessionFactory::open(SessionKey, ..., UserTokenCookieProvider, MobileClientHeaders::build(...))` and `session->browse()->get/post` from the app layer—no new bundle helpers required for typy/logistic parity.

## Typy production HTTP callers (session keys)

| Caller | Session key pattern | Crawler API |
|--------|---------------------|-------------|
| [`DataProviderCrawlerPageFetcher`](/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php) | passed in | `forSession` + `get` |
| [`FlashScoreCompetitionDataProvider`](/home/sabat/projects/typy/src/DataProvider/Application/Provider/FlashScoreCompetitionDataProvider.php) | `data-provider:{code}:league:{id}` | via fetcher |
| [`HttpFlashscoreFeedSource`](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/HttpFlashscoreFeedSource.php) | `data-provider:flashscore:results:{id}`, `data-provider:discover:{id}` | via fetcher |
| [`FlashscoreAssignmentBootstrapService`](/home/sabat/projects/typy/src/DataProvider/Application/Service/FlashscoreAssignmentBootstrapService.php) | `data-provider:flashscore:harvest:{id}` | via fetcher |
| [`DiscoverCompetitionFixturesService`](/home/sabat/projects/typy/src/DataProvider/Application/Service/DiscoverCompetitionFixturesService.php) | `data-provider:…` composite | via fetcher |

None pass custom headers, cookie providers, or POST.

## Logistic production HTTP (non-Chrome)

| Caller | Notes |
|--------|--------|
| [`WebProductOffersContentProvider`](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php) | Chrome first GET; HTTP `request('GET', …, ['headers' => …])` for remaining offers XHR |
| [`HttpTransport`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) | Per-request `HttpBrowser`, `CookieSynchronizer`, local `headersToServer` |

Logistic-specific: stable UA via `SessionIdentity`, random delay before request ([`CrawlerClient::waitBeforeRequest`](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php)), `clearAllCookies` on provider—orthogonal to luxmed portal helpers.

## Conclusion

| Candidates clearing the bar | Count |
|------------------------------|-------|
| Shared helpers typy/logistic would call beyond existing bundle API | **0** |

Luxmed cutover should **use** existing bundle session/cookie/browse surface; **do not** add luxmed-extracted helper classes for typy/logistic unless a future consumer needs stored Set-Cookie string parsing (not evidenced in typy/logistic production HTTP today).
