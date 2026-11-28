# Typy production browsing vs locked v1 HTTP surface

Primary sources: typy `src/Crawler` and DataProvider production callers (`DataProviderCrawlerPageFetcher`, `FlashScoreNinjaFeedClient`, `HttpFlashscoreFeedSource`, harvest/bootstrap), bundle `src/` and `tests/BrowsingContextFactoryHttpCompletenessTest.php` (HttpClient covered via the same data provider), locked [spec.md](../../crawler-spec/spec.md) story 95 and Implementation Decisions. Dev-only `bets:crawler:fetch` is noted but not counted as production DataProvider browsing.

## Gist

Typy **production** HTTP is **two stacks**, not one:

1. **HTML path** — in-tree Crawler `HttpBrowser` GET keyed by `SessionKey` (`data-provider:…`), filesystem cookies, config UA/Accept, `ScrapedPage` success/error with **no HTTP status**, empty-body rejection in `DataProviderCrawlerPageFetcher`. Locked v1 covers this surface (`BrowsingContextFactory::open` + default HttpBrowser + filesystem cookies + `browse()->get`). Charting is rewrite-only.
2. **Ninja path** — Symfony `HttpClientInterface` GET with `x-fsign`, 2xx check, empty-body rejection, **no cookies, no ContextKey**. v1 `Transport::HttpClient` plus per-request headers **is enough** for the HTTP act. A ContextKey is mandatory on `open`; cookie restore/persist and Bot-prevention delay then run on every GET even though the feed is stateless.

**No proven bundle hole** blocks cutover. Gaps are **app rewrites** (`ScrapedPage` → `Response`, throw-based transport failures, map Ninja 2xx at the client, drop in-tree Crawler) plus **site-specific** Flashscore code (URL/feed-key builders, parsers, harvest, `x-fsign`). **Deferred v1** pieces (Chrome, `saveSession`, Bot prevention, POST, scrape) are not required for typy HTTP cutover.

## v1 HTTP surface (locked)

Story 95 and Implementation Decisions require: `BrowsingContextFactory::open` with `ContextKey`, optional `CookieProvider`, context headers, optional Base URL; `browse()->get` / `post` with per-request header merge; restore/persist cookies on HttpClient/HttpBrowser; HTTP 4xx/5xx as `Response` status; transport failure throws ([spec.md](../../crawler-spec/spec.md) stories 12–16, 20, 27–30, 95; Implementation Decisions “Browse v1”, “CookieProvider”, “Errors”). Published shapes: [BrowsingContextFactory.php](../../../src/BrowsingContextFactory.php), [Browse.php](../../../src/Browse.php), [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php), [Response.php](../../../src/Response.php), [CookieProvider.php](../../../src/CookieProvider.php), [Transport.php](../../../src/Transport.php). HttpClient and HttpBrowser are proven on the same completeness tests (`httpTransports` data provider).

## Production browsing scope in typy

### Path 1 — HTML (in-tree Crawler)

| Area | Role |
|------|------|
| [DataProviderCrawlerPageFetcher.php](/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php) | `forSession` + `get`; throw on `!isSuccess()` or empty body; return `DataProviderCrawlerPage` |
| [FlashScoreCompetitionDataProvider.php](/home/sabat/projects/typy/src/DataProvider/Application/Provider/FlashScoreCompetitionDataProvider.php) | Key `data-provider:{code}:league:{id}`; competition HTML |
| [HttpFlashscoreFeedSource.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/HttpFlashscoreFeedSource.php) | Keys `data-provider:flashscore:results:{id}`, `data-provider:discover:{id}` for results / fallback HTML |
| [FlashscoreAssignmentBootstrapService.php](/home/sabat/projects/typy/src/DataProvider/Application/Service/FlashscoreAssignmentBootstrapService.php) | Key `data-provider:flashscore:harvest:{id}`; harvest HTML |
| [DiscoverCompetitionFixturesService.php](/home/sabat/projects/typy/src/DataProvider/Application/Service/DiscoverCompetitionFixturesService.php) | Key `data-provider:discover:{id}` when `fetchHtml` |

Underlying stack: [CrawlerClientFactory.php](/home/sabat/projects/typy/src/Crawler/Application/Factory/CrawlerClientFactory.php), [CrawlerClient.php](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClient.php), [BrowserManager.php](/home/sabat/projects/typy/src/Crawler/Infrastructure/Service/BrowserManager.php), [CookieManager.php](/home/sabat/projects/typy/src/Crawler/Infrastructure/Service/CookieManager.php), [FilesystemCookieProvider.php](/home/sabat/projects/typy/src/Crawler/Infrastructure/Provider/FilesystemCookieProvider.php), [bets_crawler.yaml](/home/sabat/projects/typy/config/packages/bets_crawler.yaml).

### Path 2 — Ninja feed (Symfony HttpClient, outside Crawler)

| Area | Role |
|------|------|
| [FlashScoreNinjaFeedClient.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php) | `GET` + `x-fsign`; 2xx; empty-body unless `allowEmptyBody` |
| [FlashScoreFeedUrlBuilder.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreFeedUrlBuilder.php) | `{liveFeedHost}/{projectId}/x/feed/{feedKey}` |
| [HttpFlashscoreFeedSource.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/HttpFlashscoreFeedSource.php) | tournament / phase / draw / matchDetail / schedule via Ninja |
| [FlashscoreAssignmentBootstrapService.php](/home/sabat/projects/typy/src/DataProvider/Application/Service/FlashscoreAssignmentBootstrapService.php) | Probe Ninja with `allowEmptyBody: true` after harvest |

Related harvest GET (same class as Ninja, not a third stack): [FlashScoreCoreConfigExtractor.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreCoreConfigExtractor.php) `fetchCoreJs` — Symfony `HttpClient` GET, 2xx, no cookies, no ContextKey, no `x-fsign`.

---

## Classification

### 1 — Expressible on v1 with an app rewrite

| Behaviour | Evidence | v1 mapping |
|-----------|----------|------------|
| Open by string key | `SessionKey::fromString('data-provider:…')` (e.g. [FlashScoreCompetitionDataProvider.php](/home/sabat/projects/typy/src/DataProvider/Application/Provider/FlashScoreCompetitionDataProvider.php) L48–52; [HttpFlashscoreFeedSource.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/HttpFlashscoreFeedSource.php) L147–150, L172–175; [FlashscoreAssignmentBootstrapService.php](/home/sabat/projects/typy/src/DataProvider/Application/Service/FlashscoreAssignmentBootstrapService.php) L56–59). Empty key rejected ([SessionKey.php](/home/sabat/projects/typy/src/Crawler/Domain/ValueObject/SessionKey.php) L16–17) | `BrowsingContextFactory::open(ContextKey::fromString(...))` ([BrowsingContextFactory.php](../../../src/BrowsingContextFactory.php) L25–31; [ContextKey.php](../../../src/ContextKey.php) L11–13). Story 95 encodes `data-provider:flashscore:results:42` |
| Default filesystem cookies | Factory always injects filesystem provider ([CrawlerClientFactory.php](/home/sabat/projects/typy/src/Crawler/Application/Factory/CrawlerClientFactory.php) L23–26; [services.yaml](/home/sabat/projects/typy/config/services.yaml) L78–83). No custom provider in production | Omitted `cookies:` uses bundle default ([BrowsingContextFactory.php](../../../src/BrowsingContextFactory.php) L34; spec story 31; test `testFilesystemCookiesSurviveSecondOpen`) |
| Config default headers (UA/Accept) | [bets_crawler.yaml](/home/sabat/projects/typy/config/packages/bets_crawler.yaml) L2–4 wired into [BrowserManager.php](/home/sabat/projects/typy/src/Crawler/Infrastructure/Service/BrowserManager.php) L25–27. HTML `get` has **no** per-request header argument ([CrawlerClientInterface.php](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClientInterface.php) L15) | Bundle `http.headers` defaults match the same UA/Accept ([Configuration.php](../../../src/DependencyInjection/Configuration.php) L17–21); merge under per-request in [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L120. Test `testHttpDefaultHeadersFromExtension` |
| HTTP client options | timeout 30, max_redirects 5, `verify_peer` from `CRAWLER_VERIFY_PEER` ([bets_crawler.yaml](/home/sabat/projects/typy/config/packages/bets_crawler.yaml) L5–7; [BrowserManager.php](/home/sabat/projects/typy/src/Crawler/Infrastructure/Service/BrowserManager.php) L28–30) | `BrowsingSettings::httpClientOptions()` ([BrowsingSettings.php](../../../src/Infrastructure/Config/BrowsingSettings.php) L99–107). Override `verify_peer` in app YAML (spec story 52). Bundle default `verify_peer` is false ([Configuration.php](../../../src/DependencyInjection/Configuration.php) L66–67) — typy keeps its env override; this map does not change the bundle default |
| GET HTML | `client->get(Url::fromString($url))` ([DataProviderCrawlerPageFetcher.php](/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php) L22–23) | `browse()->get($url)` ([Browse.php](../../../src/Browse.php) L13–19; tests L41–51). Story 95: `$context->browse()->get($url)->content` |
| Restore cookies before request | [CrawlerClient.php](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClient.php) L41; [CookieManager.php](/home/sabat/projects/typy/src/Crawler/Infrastructure/Service/CookieManager.php) L22–39 including related-domain load via [FilesystemCookieProvider.php](/home/sabat/projects/typy/src/Crawler/Infrastructure/Provider/FilesystemCookieProvider.php) L32–34 | [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L113–118; test `testRelatedDomainCookiesAreSent` L262–276 |
| Persist cookies after request | [CrawlerClient.php](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClient.php) L43 | [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L131–136 (spec story 30). Empty jar is a no-op persist ([ContextCookieSynchronizer.php](../../../src/Infrastructure/Http/ContextCookieSynchronizer.php) L33–35) |
| HTTP 4xx as data (cutover target) | Typy `ScrapedPage` has **no status**. `success=true` unless `HttpBrowser` throws ([CrawlerClient.php](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClient.php) L40–50, L51–58). A 4xx HTML body would pass `isSuccess()` | `Response::$status` unchanged for 4xx (test `testHttp4xxReturnsResponse` L181–192). **Fetcher must branch on `$response->status`** if 4xx should fail closed; today it cannot |
| Transport failure → exception (cutover target) | Exceptions caught into `ScrapedPage(false, …, error)` ([CrawlerClient.php](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClient.php) L51–58); fetcher maps `!isSuccess()` to `DataProviderFetchException` ([DataProviderCrawlerPageFetcher.php](/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php) L25–27). 500 with MockHttpClient `error` key is treated as failure ([CrawlerClientTest.php](/home/sabat/projects/typy/tests/Crawler/Application/Service/CrawlerClientTest.php) L110–128) | Uncaught transport errors (test `testTransportFailureThrows` L227–235). **Catch at `DataProviderCrawlerPageFetcher`** (or callers) instead of reading `getError()` on a page |
| Empty-body rejection | Fetcher throws when content is `''` ([DataProviderCrawlerPageFetcher.php](/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php) L29–32; test `testFetchThrowsWhenResponseBodyIsEmpty`) | Keep in the app after `browse()->get`; v1 `Response::$content` may be empty with status 200 |
| `ScrapedPage` / DomCrawler HTML → page model | Success path uses `$crawler->html()` ([CrawlerClient.php](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClient.php) L48), not raw HTTP body; wrapped as [DataProviderCrawlerPage.php](/home/sabat/projects/typy/src/DataProvider/Domain/Model/DataProviderCrawlerPage.php) | Thin adapter from `Response` (`status`, `content`, `url`). Drop `isSuccess` / `getError()`. Use raw `content` (v1 [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L140) |
| Absolute URLs (current style) | Builders return full URLs; `Url` requires a host ([Url.php](/home/sabat/projects/typy/src/Crawler/Domain/ValueObject/Url.php) L15–20) | Valid with or without `baseUrl` (spec story 15; test `testAbsoluteUrlIgnoresBaseUrl` L157–169) |
| Optional Base URL | Could pass Flashscore origin once | `baseUrl:` on `open` + relative paths (spec story 14; test `testBaseUrlResolvesRelativeUrls` L143–155) — not required |
| New browser per `forSession` | Factory builds `BrowserManager` + `CrawlerClient` per key ([CrawlerClientFactory.php](/home/sabat/projects/typy/src/Crawler/Application/Factory/CrawlerClientFactory.php) L23–28); fetcher opens once per `fetch` | One `open()` per fetch lifecycle — same isolation. Bundle reuses the browser on the BrowsingContext ([HttpBrowsingContext.php](../../../src/Infrastructure/Context/HttpBrowsingContext.php) L91–98) |
| Cookie storage dir | `var/crawler`, TTL 0 ([bets_crawler.yaml](/home/sabat/projects/typy/config/packages/bets_crawler.yaml) L8–9). TTL 0 means no `expiresAfter` ([FilesystemCookieProvider.php](/home/sabat/projects/typy/src/Crawler/Infrastructure/Provider/FilesystemCookieProvider.php) L87–89) | Bundle default `var/browsing`, no TTL ([FilesystemCookieProvider.php](../../../src/Infrastructure/Cookie/FilesystemCookieProvider.php); [Configuration.php](../../../src/DependencyInjection/Configuration.php) L31–32). Override `cookie_dir` in YAML |
| Ninja GET + `x-fsign` | [FlashScoreNinjaFeedClient.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php) L28–33; header proven in [HttpFlashscoreFeedSourceTest.php](/home/sabat/projects/typy/tests/DataProvider/Infrastructure/Flashscore/HttpFlashscoreFeedSourceTest.php) L63–75 | `open(..., transport: Transport::HttpClient)` then `browse()->get($url, headers: ['x-fsign' => $feedSign])`. Header merge proven ([HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L160–173; test `testContextHeadersMergeUnderPerRequestHeaders` L107–129, including HttpClient) |
| Ninja 2xx as success, non-2xx as app exception | Status checked after `getContent(false)` ([FlashScoreNinjaFeedClient.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php) L34–48) | v1 returns 4xx/5xx as `Response` (tests L181–205). **Client maps `$response->status` to `FlashscoreFeedFetchException`** — same policy, different type |
| Ninja transport failure wrap | `catch (\Throwable)` → `FlashscoreFeedFetchException` ([FlashScoreNinjaFeedClient.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php) L36–42) | Transport throws (test L227–235); keep the same wrap at the client |
| Ninja empty-body policy | Throw unless `allowEmptyBody` ([FlashScoreNinjaFeedClient.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php) L50–52); harvest uses `allowEmptyBody: true` ([FlashscoreAssignmentBootstrapService.php](/home/sabat/projects/typy/src/DataProvider/Application/Service/FlashscoreAssignmentBootstrapService.php) L104) | Stay in the app after `Response::$content` |
| Core JS GET (harvest sibling) | [FlashScoreCoreConfigExtractor.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreCoreConfigExtractor.php) L138–164: HttpClient GET, 2xx, fallback URL | Same rewrite shape as Ninja without `x-fsign`: `Transport::HttpClient` + `browse()->get($url)` |

### 2 — Proven bundle hole

_None._ For each v1 requirement in the ticket question, bundle code or `BrowsingContextFactoryHttpCompletenessTest` demonstrates equivalent behaviour on **both** HttpBrowser and HttpClient (`httpTransports` L34–38), including GET, header merge, Base URL, 4xx as `Response`, transport failure throws, cookie restore/persist, and custom `cookies:` on `open`. Story 95’s typy HTML shape (`open` + `browse()->get` → `content`) is the documented consumer example ([spec.md](../../crawler-spec/spec.md) L185–187). There is no missing public method that typy production HTTP needs.

A cookieless / skip-persist flag is **not** a hole: persist is already a no-op on an empty jar ([ContextCookieSynchronizer.php](../../../src/Infrastructure/Http/ContextCookieSynchronizer.php) L33–35). An app-owned no-op `CookieProvider` is expressible via `cookies:` on `open` (story 33; test `testCookiesOptionOnOpenUsesCustomProvider`).

### 3 — Deferred v1 capability; typy does not need for cutover

| Item | Evidence | Spec |
|------|----------|------|
| `browse()->post` | Production Crawler interface is GET-only ([CrawlerClientInterface.php](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClientInterface.php)). Ninja is GET-only | Available on v1 HTTP (story 20); unused |
| Chrome / `scrape()->captureNetwork` | No Chrome in `src/Crawler` or DataProvider HTTP | Stories 37–46; typy cutover is HTTP |
| Bot prevention delay / Chrome cooldown | No sleep on typy Crawler or Ninja | Stories 47–49; default 0 ([Configuration.php](../../../src/DependencyInjection/Configuration.php) L37–47; test `testBootsWithExtensionDefaultsAndNoForcedDelay`) |
| Explicit `saveSession` | Production never calls a save-session API; persist is already after each `get` | Story 60: later; redundant with persist-after-request |
| `browse()->request(Request)` / generic method | `CrawlerClient::request` exists but is not on the production interface; callers use `get` | Available, not required |
| `$context->clear()` | Production DataProvider never clears; only CLI `--clear` ([CrawlerFetchCommand.php](/home/sabat/projects/typy/src/Crawler/Application/Command/CrawlerFetchCommand.php) L52–54) | v1 `clear` exists if CLI is re-pointed |
| Query via `browse()->get($url, query: […])` | Callers pass complete URLs from builders | Story 19; current style stays valid |
| `findElement` | Implemented ([CrawlerClient.php](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClient.php) L62–65); **no production `src/` caller** (only [CrawlerClientTest.php](/home/sabat/projects/typy/tests/Crawler/Application/Service/CrawlerClientTest.php) L130–146) | CSS/XPath is later (story 60); drop with in-tree Crawler |
| Per-request Transport override | Typy never mixes transports on one key | Stories 9–10; not needed |
| Cookie TTL | Typy `cookie_ttl: 0` is “never expire” | Bundle filesystem has no TTL; same effective policy |
| Identity port / named Chrome | Unused | Later |

### 4 — Site-specific; stays in typy

| Item | Evidence |
|------|----------|
| Flashscore competition / results / match URL builders | e.g. [FlashScoreCompetitionUrlBuilder](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/), [FlashScoreResultsPageUrlBuilder](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/HttpFlashscoreFeedSource.php) L146 |
| Ninja feed URL and `{liveFeedHost}/{projectId}/x/feed/{feedKey}` | [FlashScoreFeedUrlBuilder.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreFeedUrlBuilder.php) |
| `x-fsign` / `feedSign` policy, `allowEmptyBody` harvest probe | [FlashScoreNinjaFeedClient.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php); [FlashscoreAssignmentBootstrapService.php](/home/sabat/projects/typy/src/DataProvider/Application/Service/FlashscoreAssignmentBootstrapService.php) L104 |
| Feed-key builders (tournament, fixtures, draw, match detail, schedule) | Used from [HttpFlashscoreFeedSource.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/HttpFlashscoreFeedSource.php) and harvest |
| HTML/feed parsers, initial-feed extractor, draw/schedule/match-detail parsers | Injected into [HttpFlashscoreFeedSource.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/HttpFlashscoreFeedSource.php) |
| Core JS path discovery, `feed_sign` regex, live-feed host resolver | [FlashScoreCoreConfigExtractor.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreCoreConfigExtractor.php) |
| `DataProviderFetchException` / `FlashscoreFeedFetchException` mapping | Fetcher and Ninja client |
| Harvest / discover / Messenger orchestration | [FlashscoreAssignmentBootstrapService.php](/home/sabat/projects/typy/src/DataProvider/Application/Service/FlashscoreAssignmentBootstrapService.php), [DiscoverCompetitionFixturesService.php](/home/sabat/projects/typy/src/DataProvider/Application/Service/DiscoverCompetitionFixturesService.php) |
| ContextKey string shapes (`data-provider:flashscore:results:{id}` etc.) | Call sites listed above; story 95 example stays an app key |

---

## Ninja: is `Transport::HttpClient` plus headers enough?

**Yes**, for the HTTP act. The production call is one GET of an absolute URL with a single extra header and a body/status policy in the client:

```php
$this->httpClient->request('GET', $url, ['headers' => ['x-fsign' => $feedSign]]);
```

([FlashScoreNinjaFeedClient.php](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php) L28–33.)

That maps onto:

```php
$context = $factory->open(ContextKey::fromString('…'), transport: Transport::HttpClient);
$response = $context->browse()->get($url, headers: ['x-fsign' => $feedSign]);
```

HttpClient GET, per-request headers overlay, 4xx as `Response`, and transport throw are proven (`testBrowseGetWorksOnTransport` HttpClient, `testContextHeadersMergeUnderPerRequestHeaders`, `testHttp4xxReturnsResponse`, `testTransportFailureThrows`). No new bundle API is required. 2xx vs 4xx and empty-body stay in typy (section 1). `FlashScoreFeedUrlBuilder` and `feedSign` stay in typy (section 4).

### Costs of ContextKey + cookie persist + Bot prevention on a stateless feed GET

Ninja today has **no** ContextKey, **no** cookie I/O, **no** crawler headers, **no** Bot delay. Putting it on `BrowsingContextFactory` imposes:

| Cost | Why |
|------|-----|
| Mandatory `ContextKey` | Every `open` needs a non-empty key (story 5–6; [ContextKey.php](../../../src/ContextKey.php) L11–13). There is no anonymous / cookieless `open`. The HTML path already has keys like `data-provider:flashscore:results:42`; Ninja would need its **own** key (or a dedicated no-op-cookie key) so HTML cookies are not loaded onto `flashscore.ninja` |
| Restore + persist around every GET | [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L158 and L184 always run, including HttpClient. Empty jar → persist skipped ([ContextCookieSynchronizer.php](../../../src/Infrastructure/Http/ContextCookieSynchronizer.php) L33–35), but `getCookies` still hits the filesystem. If the ninja host ever sends `Set-Cookie`, cookies are stored and replayed — behaviour Ninja does not have today |
| Cookie header injection | HttpClient path adds `Cookie` from the jar ([HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L161, L199–216). Shared or related-domain cookies from an HTML ContextKey would ride along |
| Bot prevention delay | `delayBeforeRequest()` runs before **every** transport, including HttpClient ([HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L85). Default is 0 (no sleep). Delay is **global bundle numbers**, not per-context (story 51; no override port in v1, story 60). If typy later sets delay for HTML pacing, Ninja GETs on Browsing would sleep too |
| Default UA/Accept merged in | Bundle `http.headers` merge under the request ([HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) L160; test `testHttpDefaultHeadersFromExtension` L74–95). Current Ninja sends **only** `x-fsign`. Rewrite would add Chrome/131 UA + HTML Accept unless those keys are overridden on `open` / the request. Also picks up bundle timeout / `verify_peer` instead of FrameworkBundle `HttpClient` defaults |
| Extra object per fetch | `open` + `browse()->get` vs one `HttpClientInterface::request` |

None of these are bundle holes. They are **product costs** for ticket [03-ninja-feed-on-browsing.md](../issues/03-ninja-feed-on-browsing.md): stay on Symfony `HttpClient` (zero browsing overhead, no key) **or** rewrite onto HttpClient transport and accept a ContextKey plus the default cookie/Bot/header pipeline (mitigate with a distinct key and/or a no-op `CookieProvider`; Bot stays 0 unless YAML says otherwise).

---

## Ticket checklist (v1 HTTP surface)

| Requirement | Typy HTML (path 1) | Typy Ninja (path 2) | vs v1 |
|-------------|--------------------|---------------------|-------|
| `BrowsingContextFactory::open` | `CrawlerClientFactory::forSession` | none (raw `HttpClientInterface`) | **Rewrite** HTML to `open`; Ninja only if that path moves |
| Filesystem `CookieProvider` | Default, always | none | **Match** on HTML; Ninja would **gain** persist if moved |
| Context + per-request headers | Config UA/Accept only | per-request `x-fsign` only | **Match** (merge proven); Ninja header is the rewrite |
| Base URL | Absolute URLs from builders | Absolute feed URL | **Optional**; not required |
| `browse()->get` / `post` | `get` only | `GET` only | **Rewrite** GET call sites; POST unused |
| Persist after request | Every Crawler `get` | none | **Match** on HTML; **imposed** on Ninja if moved |
| 4xx as `Response` | No status; success unless throw | non-2xx → `FlashscoreFeedFetchException` | **Rewrite** HTML to read `status`; Ninja maps status → exception |
| Transport failure throws | Caught into `ScrapedPage` | caught into `FlashscoreFeedFetchException` | **Rewrite** HTML catch to fetcher; Ninja already wraps |

---

## Hole list (bundle blockers)

None identified from primary sources. Cutover does not require a new bundle API or behaviour change beyond consuming the existing v1 HTTP surface. Whether Ninja **should** consume it is a product choice (costs above), not a missing method.

---

## Non-production note

`bets:crawler:fetch` ([CrawlerFetchCommand.php](/home/sabat/projects/typy/src/Crawler/Application/Command/CrawlerFetchCommand.php)) uses `--session` (default `default`) and optional `--clear`. It is CLI tooling, not DataProvider production browsing. Cutover can drop or re-point it separately, as luxmed did with `luxmed:crawler:fetch`.
