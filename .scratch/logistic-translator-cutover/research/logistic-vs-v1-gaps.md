# Logistic production browsing vs locked v1 surface

Primary sources: logistic `src/Crawler` and the Ceneo driver that calls it (`WebProductOffersContentProvider`), `config/packages/crawler.yaml`, bundle `src/` and Chrome/HTTP completeness tests, locked [spec.md](../../crawler-spec/spec.md) stories 12–16, 18–30, 36–50, 60, 97 and Implementation Decisions. Inventory is an index only. CLI `app:crawler:fetch` / `app:test-scraper` are noted but not counted as production Ceneo browsing.

## Gist

Logistic **production** browsing is **one Ceneo two-leg fetch** on a single session key `ceneo`, not two independent stacks:

1. **Chrome product GET** — named persistent profile (`var/crawler/chrome/{session}`), exclusive flock, cookie-port inject/export, GET HTML only, browser closed after each GET, cooldown. Locked v1 Chrome is **ephemeral and cookieless**. `browse()->get` on Chrome already returns page HTML, and per-request Transport override on the same BrowsingContext is already v1 (story 97). Production semantics (named profile + flock + cookie sync with the HTTP second leg) are **deferred capabilities logistic needs**.
2. **HTTP remaining-offers XHR** — HttpBrowser GET, filesystem cookies, stable per-session UA, random delay, per-request Referer / `X-Requested-With` / Accept. Locked v1 covers this surface (`BrowsingContextFactory::open` + HttpBrowser + filesystem cookies + `browse()->get` + header merge + persist-after-request). This leg is **rewrite-only**.

**No proven bundle hole.** Gaps that block a behaviour-preserving Chrome cutover are already named for later (named persistent Chrome, exclusive lock, Chrome cookie sync, identity port). `scrape()->captureNetwork` is unused: remaining-offers is a regex’d HTTP GET of a URL from the product HTML, not a network-body capture. Site regex and orchestration stay in logistic.

## v1 surface (locked)

Story 95/97 and Implementation Decisions require: `BrowsingContextFactory::open` with `ContextKey`, optional `CookieProvider`, context headers, optional Base URL; `browse()->get` / `post` with per-request header merge and per-request Transport override; restore/persist cookies on HttpClient/HttpBrowser; HTTP 4xx/5xx as `Response` status; transport failure throws. Chrome v1: ephemeral cookieless GET plus `scrape()->captureNetwork`; cookie port not wired ([spec.md](../../crawler-spec/spec.md) stories 18, 27–30, 36–46, 60, 97; Implementation Decisions “Browse v1”, “Chrome v1”, “CookieProvider”, “Errors”).

Published shapes: [BrowsingContextFactory.php](../../../src/BrowsingContextFactory.php), [Browse.php](../../../src/Browse.php), [Scrape.php](../../../src/Scrape.php), [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php), [EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php), [Response.php](../../../src/Response.php), [CookieProvider.php](../../../src/CookieProvider.php), [Transport.php](../../../src/Transport.php). HTTP completeness: `BrowsingContextFactoryHttpCompletenessTest` (`httpTransports`). Chrome: `BrowsingContextFactoryChromeTest` (`testBrowseGetChromeReturnsPageHtml`, `testChromeIsCookieless`, `testPerRequestChromeOverrideDoesNotStick`).

Specified for later, not implemented: named persistent Chrome + exclusive lock; long-lived/headful; Chrome cookie sync; Chrome POST; identity port; explicit `saveSession`; CSS/XPath; click/type/keyboard ([spec.md](../../crawler-spec/spec.md) story 60; [v1 capability set](../../crawler-spec/issues/04-v1-capability-set.md)).

## Production browsing scope in logistic

The only production Crawler caller under `src/Scrapper` is the Ceneo two-leg driver. Both legs share `SessionKey::fromString('ceneo')` and one `CrawlerClient`.

| Area | Role |
|------|------|
| [WebProductOffersContentProvider.php](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php) | Key `ceneo`; Chrome GET product URL; regex remaining-offers path; HTTP GET with XHR headers; concatenate HTML |
| [CrawlerClientFactory.php](/home/sabat/projects/logistic/php/src/Crawler/Application/Factory/CrawlerClientFactory.php) | `forSession`: identity + cookie synchronizer + Http + Chrome transports |
| [CrawlerClient.php](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php) | Delay; merge identity headers; lock UA; per-request transport override |
| [HttpTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) | New `HttpBrowser` per request; restore/persist cookies |
| [ChromeTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php) | Named `userDataDir`, flock, cookie inject/export, GET HTML, close, cooldown |
| [ChromeProfileLock.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeProfileLock.php) | Exclusive `flock` on `{session}.lock` for the request |
| [CookieSynchronizer.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Service/CookieSynchronizer.php) | Shared cookie-port restore/persist for HTTP and Chrome |
| [FilesystemCookieProvider.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Provider/FilesystemCookieProvider.php) | Default cookie store; related-domain load; `clearAllCookies` |
| [FilesystemSessionIdentityProvider.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Provider/FilesystemSessionIdentityProvider.php) | Stable UA JSON at `var/crawler/sessions/{session}.json` |
| [crawler.yaml](/home/sabat/projects/logistic/php/config/packages/crawler.yaml) | UA/Accept/Accept-Language; HTTP options; Chrome profiles; delay 3000–8000; cooldown 1000 |

Two-leg contract, proven in [ProductOffersTest.php](/home/sabat/projects/logistic/php/tests/PhpUnit/Scrapper/Application/Driver/Ceneo/ProductOffersTest.php) `testCombinesChromeProductPageWithHttpRemainingOffers`:

```php
$productPage = $client->get(Url::fromString($url), [], Transport::Chrome);
// … extract remaining-offers path from HTML …
$remaining = $client->request('GET', Url::fromString(self::BASE_URL . $remainingOffersUrl), [
    'transport' => Transport::Http,
    'headers' => [
        'Referer' => $url,
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'text/html, */*; q=0.01',
    ],
]);
```

([WebProductOffersContentProvider.php](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php) L25–52.)

---

## Classification

### 1 — Expressible on v1 with an app rewrite

| Behaviour | Evidence | v1 mapping |
|-----------|----------|------------|
| Open by string key | `SessionKey::fromString('ceneo')` ([WebProductOffersContentProvider.php](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php) L16, L25). Empty key rejected ([SessionKey.php](/home/sabat/projects/logistic/php/src/Crawler/Domain/ValueObject/SessionKey.php) L16–17) | `BrowsingContextFactory::open(ContextKey::fromString('ceneo'))` ([BrowsingContextFactory.php](../../../src/BrowsingContextFactory.php) L25–31; [ContextKey.php](../../../src/ContextKey.php) L11–13). Story 97’s two-leg shape |
| Default filesystem cookies | Factory always injects filesystem provider ([CrawlerClientFactory.php](/home/sabat/projects/logistic/php/src/Crawler/Application/Factory/CrawlerClientFactory.php) L20–30; [services.yaml](/home/sabat/projects/logistic/php/config/services.yaml) L28–37) | Omitted `cookies:` uses bundle default ([BrowsingContextFactory.php](../../../src/BrowsingContextFactory.php) L34; spec story 31) |
| Config default headers (UA/Accept/Accept-Language) | [crawler.yaml](/home/sabat/projects/logistic/php/config/packages/crawler.yaml) L2–5 → identity headers ([FilesystemSessionIdentityProvider.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Provider/FilesystemSessionIdentityProvider.php) L43–46) | Bundle `http.headers` plus `open(..., headers:)` / YAML override ([Configuration.php](../../../src/DependencyInjection/Configuration.php) L17–21, L69–72). Merge under per-request in [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L120. Test `testContextHeadersMergeUnderPerRequestHeaders` L107–129. **Accept-Language is logistic YAML**, not a bundle default |
| HTTP client options | timeout 30, max_redirects 5, `verify_peer` from `CRAWLER_VERIFY_PEER` default **true** ([crawler.yaml](/home/sabat/projects/logistic/php/config/packages/crawler.yaml) L6–9; [HttpTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) L31–36) | `BrowsingSettings::httpClientOptions()` ([BrowsingSettings.php](../../../src/Infrastructure/Config/BrowsingSettings.php) L99–107). Bundle default `verify_peer` is false ([Configuration.php](../../../src/DependencyInjection/Configuration.php) L66–67) — logistic keeps its env override; this map does not change the bundle default |
| Bot prevention delay | `randomDelayMs` 3000–8000 before every request ([CrawlerClient.php](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php) L73, L105–111; [crawler.yaml](/home/sabat/projects/logistic/php/config/packages/crawler.yaml) L17–18) | YAML `bot_prevention.delay_min_ms` / `delay_max_ms` ([Configuration.php](../../../src/DependencyInjection/Configuration.php) L37–43; [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L85). Test `testConfiguredDelaySlowsHttpGet` |
| Chrome close cooldown | 1000 ms after `browser->close()` ([ChromeTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php) L101–105; [crawler.yaml](/home/sabat/projects/logistic/php/config/packages/crawler.yaml) L19) | YAML `bot_prevention.chrome_cooldown_ms` ([Configuration.php](../../../src/DependencyInjection/Configuration.php) L45–47; [EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php) L77–78). Test `testChromeCooldownAfterCloseIsConfigurable` |
| Post-navigation scroll | `window.scrollTo` + 200–800 ms pause ([ChromeTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php) L177–185) | v1 Chrome GET already scrolls ([EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php) L63, L241–248). Test `testChromeGetPerformsPostNavigationScroll` |
| Chrome GET page HTML | `$client->get($url, [], Transport::Chrome)` then `document.documentElement.outerHTML` ([WebProductOffersContentProvider.php](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php) L26; [ChromeTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php) L94–99) | `browse()->get($url, transport: Transport::Chrome)` ([HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L94–103; [EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php) L31–75). Test `testBrowseGetChromeReturnsPageHtml` L47–61. Story 39: page HTML is browse, not scrape |
| Per-request Transport override (same client) | Chrome then HTTP on one `CrawlerClient` ([WebProductOffersContentProvider.php](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php) L26, L39–40; [CrawlerClient.php](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php) L43–45, L63–65). Default transport is HTTP ([CrawlerClient.php](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php) L31) | `browse()->get(..., transport: Transport::Chrome)` then `browse()->get(..., transport: Transport::HttpBrowser)` (or omit). Override does not stick (story 9–10, 97; test `testPerRequestChromeOverrideDoesNotStick` L104–118). **Type-wise the two-leg is v1; cookie sharing is not** (section 3) |
| HTTP remaining-offers GET + per-request headers | `request('GET', …, ['transport' => Transport::Http, 'headers' => Referer / X-Requested-With / Accept])` ([WebProductOffersContentProvider.php](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php) L39–46) | `browse()->get($url, headers: […])` on HttpBrowser. Header merge proven (test L107–129; [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L120) |
| Restore cookies before HTTP request | [HttpTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) L40; related-domain load ([FilesystemCookieProvider.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Provider/FilesystemCookieProvider.php) L32–34) | [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L113–118; test `testRelatedDomainCookiesAreSent` |
| Persist cookies after HTTP request | [HttpTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) L45 | [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L131–136 (spec story 30). Empty jar is a no-op persist ([ContextCookieSynchronizer.php](../../../src/Infrastructure/Http/ContextCookieSynchronizer.php) L33–35) |
| HTTP 4xx as data (cutover target) | `ScrapedPage` has **no status**. `success=true` unless `HttpBrowser` throws ([HttpTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) L43–61). Driver branches on `isSuccess()` ([WebProductOffersContentProvider.php](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php) L28–30, L48–50). 500 with MockHttpClient `error` key is treated as failure ([CrawlerClientTest.php](/home/sabat/projects/logistic/php/tests/PhpUnit/Crawler/Application/Service/CrawlerClientTest.php) L81–99) | `Response::$status` unchanged for 4xx (test `testHttp4xxReturnsResponse` L181–192). **Driver must branch on `$response->status`** if 4xx should fail closed; today it cannot |
| Transport failure → exception (cutover target) | HTTP and Chrome catch into `ScrapedPage(false, …, error)` ([HttpTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) L53–60; [ChromeTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php) L47–54); driver maps `!isSuccess()` to `CrawlerException` | Uncaught transport errors (test `testTransportFailureThrows` L227–235). **Catch at `WebProductOffersContentProvider`** instead of reading `getError()` |
| `ScrapedPage` / DomCrawler HTML → string | HTTP uses `$crawler->html()` ([HttpTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) L50); driver concatenates two bodies | Thin adapter from `Response` (`status`, `content`, `url`). Drop `isSuccess` / `getError()`. Use raw `content` (v1 [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L140) |
| Absolute URLs | Product URL from caller; remaining-offers is `https://www.ceneo.pl/` + path ([WebProductOffersContentProvider.php](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php) L15, L39). `Url` requires a host ([Url.php](/home/sabat/projects/logistic/php/src/Crawler/Domain/ValueObject/Url.php) L15–20) | Valid with or without `baseUrl` (spec story 15; test `testAbsoluteUrlIgnoresBaseUrl`) |
| Optional Base URL | Could pass Ceneo origin once | `baseUrl:` on `open` + relative remaining-offers path (spec story 14) — not required |
| Cookie storage dir / TTL | `var/crawler`, TTL 0 ([crawler.yaml](/home/sabat/projects/logistic/php/config/packages/crawler.yaml) L10–11). TTL 0 means no `expiresAfter` ([FilesystemCookieProvider.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Provider/FilesystemCookieProvider.php) L87–89) | Bundle default `var/browsing`, no TTL ([FilesystemCookieProvider.php](../../../src/Infrastructure/Cookie/FilesystemCookieProvider.php); [Configuration.php](../../../src/DependencyInjection/Configuration.php) L31–32). Override `cookie_dir` in YAML |
| Chrome timeout / headless / binary | timeout 60s, headless true, `CHROME_PATH` ([crawler.yaml](/home/sabat/projects/logistic/php/config/packages/crawler.yaml) L12–16). Bundle default timeout is 30s ([Configuration.php](../../../src/DependencyInjection/Configuration.php) L84–86) | YAML `chrome.timeout_ms` / `headless` / `binary`. Logistic keeps 60000 |
| Stable UA as a **passed** header / Chrome launch option | Identity UA is forced on every request; extra `User-Agent` stripped ([CrawlerClient.php](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php) L67–71). Chrome launch flag uses that UA ([ChromeTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php) L41, L76) | HTTP: context or per-request `User-Agent` header (story 24). Chrome: `userAgent:` on `get` (story 25; test `testUserAgentOnChromeGet` L88–102). **Persisting** that UA across config changes is the identity port (section 3); until then the app can keep the JSON file and pass the string |
| Chrome GET-only | Non-GET throws ([ChromeTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php) L37–39) | Same: `browse()->post` on Chrome throws (story 21; test `testBrowsePostOnChromeThrows` L63–71) |
| New HttpBrowser per request vs reused | Logistic builds a new `HttpBrowser` per HTTP call ([HttpTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) L39) | Bundle reuses the browser on the BrowsingContext ([HttpBrowsingContext.php](../../../src/Infrastructure/Context/HttpBrowsingContext.php) L91–98). Isolation is still one `open()` per fetch. Not a hole |
| Whole-context cookie clear (CLI) | `clearSession()` → `clearAllCookies` ([CookieSynchronizer.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Service/CookieSynchronizer.php) L74–82). Production Ceneo never calls it | `$context->clear()` (story 34; [BrowsingContext.php](../../../src/BrowsingContext.php) L15; [CookieProvider.php](../../../src/CookieProvider.php) L19). CLI rewrite only |

### 2 — Proven bundle hole

_None._ Every production browsing **act** that v1 claims to support is demonstrated on the published façade:

| v1 requirement | Proven |
|----------------|--------|
| `open` + filesystem cookies + HTTP GET + header merge + persist | `BrowsingContextFactoryHttpCompletenessTest` (`testBrowseGetWorksOnTransport`, `testContextHeadersMergeUnderPerRequestHeaders`, `testRelatedDomainCookiesAreSent`, `testFilesystemCookiesSurviveSecondOpen`) |
| 4xx as `Response`; transport throw | `testHttp4xxReturnsResponse` L181–192; `testTransportFailureThrows` L227–235 |
| Chrome GET page HTML; post-nav scroll; cooldown; ephemeral profile gone | `testBrowseGetChromeReturnsPageHtml`; Bot prevention Chrome tests; `testEphemeralProfileRemovedAfterCapture` |
| Per-request Chrome override on an HTTP BrowsingContext | `testPerRequestChromeOverrideDoesNotStick` L104–118 (story 97) |
| Chrome cookieless (cookie port not wired) | `testChromeIsCookieless` L167–182 — Chrome GET does **not** send HTTP cookies and does **not** persist Chrome cookies back. That is locked v1, not a missing method |
| `captureNetwork` | Proven; **logistic production does not call an equivalent** |

There is no missing public method that the HTTP remaining-offers leg needs. Named-profile Chrome, flock, Chrome cookie sync, and identity port are **specified for later** (story 60), not absent-by-accident APIs. Do not invent `captureNetwork` as a stand-in for remaining-offers: production extracts a URL from HTML and HttpBrowser-GETs it ([WebProductOffersContentProvider.php](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php) L32–52, L58–66).

### 3 — Deferred v1 capability

#### Logistic **needs** for a behaviour-preserving cutover

These are the production Chrome semantics that v1 explicitly does **not** implement. Ticket [04-chrome-lifecycle-surface.md](../issues/04-chrome-lifecycle-surface.md) and [05-chrome-cookie-sync-and-identity-port.md](../issues/05-chrome-cookie-sync-and-identity-port.md) exist to specify them — this research only records that they are used.

| Item | Evidence | Spec |
|------|----------|------|
| Named persistent Chrome profile | `userDataDir` = `{chrome.profiles_dir}/{sessionKey}` (`var/crawler/chrome`), created if missing, **not** deleted after close ([ChromeTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php) L62–71, L100–106; [crawler.yaml](/home/sabat/projects/logistic/php/config/packages/crawler.yaml) L15). v1 uses `/tmp/browsing_chrome_*` and removes it ([EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php) L35, L79, L251–257) | Story 60 / Chrome v1: ephemeral only. Glossary **named persistent** |
| Exclusive flock | `ChromeProfileLock` `LOCK_EX` on `{session}.lock` for the whole GET ([ChromeProfileLock.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeProfileLock.php) L21–42; acquired in [ChromeTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php) L42–56). One production key `ceneo` — concurrent jobs would share the profile | Story 60: named persistent **+ exclusive lock** |
| Chrome cookie sync with the cookie port | Before navigate: `Network.enable`, `Network.clearBrowserCookies`, inject from cookie port; after load: export `getAllCookies`, `persist` ([ChromeTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php) L82–97, L109–138). Same `CookieSynchronizer` as HTTP ([CrawlerClientFactory.php](/home/sabat/projects/logistic/php/src/Crawler/Application/Factory/CrawlerClientFactory.php) L30–42). v1 Chrome GET returns `cookies: []` and never calls the provider ([EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php) L75; [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L94–103). `testChromeIsCookieless` proves HTTP cookies do not ride onto Chrome and Chrome does not write back | Story 36 (v1 cookieless); story 60 (Chrome cookie sync later). **This is why the two-leg shares a session:** Chrome persist then HTTP restore |
| Identity port (stable per-session UA) | `FilesystemSessionIdentityProvider` writes `{userAgent}` JSON and reuses it even if YAML UA later changes ([FilesystemSessionIdentityProvider.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Provider/FilesystemSessionIdentityProvider.php) L20–47; [FilesystemSessionIdentityProviderTest.php](/home/sabat/projects/logistic/php/tests/PhpUnit/Crawler/Infrastructure/Provider/FilesystemSessionIdentityProviderTest.php) L26–64). Request code strips caller UA ([CrawlerClient.php](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php) L67–71) | Story 60 / glossary **Identity port**. Passing a UA string is expressible (section 1); **bundle-owned persist/restore per ContextKey** is later. App may keep the JSON file until the port exists |

Without Chrome cookie sync, a v1 rewrite `browse()->get($productUrl, transport: Chrome)` then `browse()->get($remainingUrl, headers: …)` on the same BrowsingContext **does not** copy cookies from the Chrome GET into the HTTP XHR. That is the production gap, not a missing `get` method.

#### Logistic **does not need** for Ceneo production

| Item | Evidence | Spec |
|------|----------|------|
| `browse()->post` | Production driver is GET-only ([WebProductOffersContentProvider.php](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php); interface allows `request` but Ceneo uses GET) | Available on v1 HTTP (story 20); unused |
| Chrome POST | Chrome already throws on non-GET | Later; unused |
| `scrape()->captureNetwork` | No network-body capture in logistic Crawler or Ceneo driver. Remaining-offers is a second HTTP GET of a regex’d URL | Stories 37–46; **do not invent** this as the remaining-offers path |
| Long-lived / headful / reused page | Production `crawler.chrome.headless: true` ([crawler.yaml](/home/sabat/projects/logistic/php/config/packages/crawler.yaml) L13). Browser **closed after each GET** ([ChromeTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php) L100–101) | Later (translator shape, not Ceneo) |
| Explicit `saveSession` | Persist is already after each HTTP/Chrome GET | Story 60: later; redundant with persist-after-request |
| CSS/XPath / `findElement` | Implemented ([CrawlerClient.php](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php) L81–88); **no production `src/` caller** (only [CrawlerClientTest.php](/home/sabat/projects/logistic/php/tests/PhpUnit/Crawler/Application/Service/CrawlerClientTest.php) L102–118) | Story 60; drop with in-tree Crawler |
| Click / type / keyboard / wait-for-selector / clipboard | None in logistic Crawler | Story 60 |
| Bot-prevention override port / action-scoped pauses | Config numbers only ([crawler.yaml](/home/sabat/projects/logistic/php/config/packages/crawler.yaml) L17–19) | v1 is numbers-only (story 51); override port later; unused |
| `clearAllCookies` as a distinct CookieProvider method | Used only from `clearSession()` with no domain ([CookieSynchronizer.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Service/CookieSynchronizer.php) L82); Ceneo never clears. Bundle `clearCookies($key, null)` already wipes the context ([FilesystemCookieProvider.php](../../../src/Infrastructure/Cookie/FilesystemCookieProvider.php) L78–88) | Named later; CLI can use `$context->clear()` |
| Query via `browse()->get($url, query: […])` | Callers pass complete URLs | Story 19; current style stays valid |
| `Transport::HttpClient` | Logistic HTTP is HttpBrowser wrapping HttpClient ([HttpTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) L31–39). Enum is only `http` \| `chrome` ([Transport.php](/home/sabat/projects/logistic/php/src/Crawler/Domain/ValueObject/Transport.php) L9–10) | Map `http` → `Transport::HttpBrowser` |
| Cookie TTL | `cookie_ttl: 0` is “never expire” | Bundle filesystem has no TTL; same effective policy |

### 4 — Site-specific; stays in logistic

| Item | Evidence |
|------|----------|
| Ceneo product URL (caller-supplied) | [WebProductOffersContentProvider.php](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php) `getProductOffers(string $url)` |
| Ceneo origin `https://www.ceneo.pl/` | L15 |
| Remaining-offers regex `(\d+)clr?async=OffersGroupRemaining…` and `urlcs=` rebuild | L58–66; fixtures in [ProductOffersTest.php](/home/sabat/projects/logistic/php/tests/PhpUnit/Scrapper/Application/Driver/Ceneo/ProductOffersTest.php) |
| Concatenate product HTML + remaining-offers body | L52 |
| XHR header policy (Referer = product URL, `X-Requested-With`, Accept) | L41–45 |
| ContextKey string `ceneo` | L16 |
| `CrawlerException` mapping from `!isSuccess()` | L28–30, L48–50 |
| Messenger / scrape orchestration, parsers beyond this fetch | Out of Crawler; ticket and spec story 62. This checkout’s `src/Scrapper` contains only the Ceneo content provider |

---

## Two-leg fetch: is v1 `browse()->get` plus Transport override enough?

**For the HTTP acts and the Chrome HTML read: yes. For production cookie/profile semantics: no — those are later capabilities, not a hole in `get`.**

The production call is two GETs on one session:

```php
$client = $this->crawlerClientFactory->forSession(SessionKey::fromString('ceneo'));
$productPage = $client->get(Url::fromString($url), [], Transport::Chrome);
$remaining = $client->request('GET', Url::fromString('https://www.ceneo.pl/' . $path), [
    'transport' => Transport::Http,
    'headers' => [/* Referer, X-Requested-With, Accept */],
]);
```

That maps onto:

```php
$context = $factory->open(ContextKey::fromString('ceneo'));
$html = $context->browse()->get($url, transport: Transport::Chrome, userAgent: $stableUa);
$remaining = $context->browse()->get(
    'https://www.ceneo.pl/' . $path,
    headers: [
        'Referer' => $url,
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'text/html, */*; q=0.01',
    ],
);
```

GET, header merge, 4xx as `Response`, transport throw, and per-request Chrome override are proven. No new bundle method is required for those acts.

### What that rewrite loses versus production Chrome

| Cost | Why |
|------|-----|
| Named profile discarded | v1 Chrome is ephemeral `/tmp` and deleted after return ([EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php) L251–286). Logistic keeps `var/crawler/chrome/{session}` |
| No flock | Ephemeral unique dirs do not need a lock. Named `ceneo` profile does ([ChromeProfileLock.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeProfileLock.php)) |
| Chrome ↔ HTTP cookies do not sync | v1 Chrome never touches the cookie port (story 36; `testChromeIsCookieless`). Logistic clears Chrome cookies, injects from the port, exports, persists; the HTTP remaining-offers GET then restores that jar ([CookieSynchronizer.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Service/CookieSynchronizer.php); [ChromeTransport.php](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php) L82–97) |
| Identity UA not auto-persisted | Bundle has no identity port. App must pass `userAgent:` / `User-Agent` each `open`, or keep the in-tree JSON until the port exists |

None of these are missing `browse()` methods. They are the later Chrome lifecycle + cookie/identity ports this cutover map is for. Rewriting remaining-offers onto `captureNetwork` would be a **different** production path (network keep during a product-page navigation) and is not evidenced here.

---

## Ticket checklist (v1 surface)

| Requirement | HTTP remaining-offers (path 1) | Chrome product GET (path 2) | vs v1 |
|-------------|-------------------------------|-----------------------------|-------|
| `BrowsingContextFactory::open` | `forSession('ceneo')` | same client | **Rewrite** both legs to one `open` |
| Filesystem `CookieProvider` | restore/persist every GET | inject/export via same port | **Match** on HTTP; Chrome sync is **later** |
| Context + per-request headers | identity UA/Accept + XHR headers | identity UA as launch flag | **Rewrite** headers; Chrome `userAgent:` |
| Base URL | absolute `https://www.ceneo.pl/…` | absolute product URL | **Optional**; not required |
| `browse()->get` / `post` | `request('GET', …)` | `get(…, Transport::Chrome)` | **Rewrite** GET; POST unused |
| Persist after request | every HTTP GET | persist exported Chrome cookies | **Match** on HTTP; Chrome persist **later** |
| 4xx as `Response` | no status; success unless throw | no status; success unless throw | **Rewrite** driver to read `status` |
| Transport failure throws | caught into `ScrapedPage` | caught into `ScrapedPage` | **Rewrite** catch to the driver |
| Chrome ephemeral cookieless GET | n/a | production is **named + cookied** | HTML `get` **expressible**; lifecycle/cookies **later** |
| `scrape()->captureNetwork` | unused | unused | **Not required** |

---

## Hole list (bundle blockers)

None identified from primary sources. HTTP remaining-offers cutover consumes the existing v1 HTTP surface. Chrome product GET HTML is on v1 `browse()->get`; a behaviour-preserving cutover waits on already-named later capabilities (named persistent + exclusive lock, Chrome cookie sync, identity port) rather than a new invented API.

---

## Non-production note

`app:crawler:fetch` ([CrawlerFetchCommand.php](/home/sabat/projects/logistic/php/src/Crawler/Application/Command/CrawlerFetchCommand.php)) uses `--session` (default `default`), `--transport=http|chrome`, and optional `--clear`. `app:test-scraper` ([TestScraperCommand.php](/home/sabat/projects/logistic/php/src/Crawler/Application/Command/TestScraperCommand.php)) plus [TestScraperController.php](/home/sabat/projects/logistic/php/src/Crawler/Application/Controller/TestScraperController.php) is a local HTTP cookie round-trip. Neither is the Ceneo driver. Cutover can drop or re-point them separately, as luxmed did with `luxmed:crawler:fetch`.
