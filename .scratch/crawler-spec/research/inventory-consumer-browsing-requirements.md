# Inventory: consumer browsing requirements

Primary sources are production PHP and config in the local trees listed below. Tests are cited only when they are the only evidence that an API exists but is unused in `src/`.

Trees:

- `/home/sabat/projects/flights/src/Crawler` and `/home/sabat/projects/flights/src/Flights/Airline`
- `/home/sabat/projects/typy/src/Crawler`
- `/home/sabat/projects/luxmed/src/Crawler` and `/home/sabat/projects/luxmed/src/Client`
- `/home/sabat/projects/logistic/php/src/Crawler` and `/home/sabat/projects/logistic/php/src/Scrapper`
- `/home/sabat/projects/translator` Google Translate Chrome session

## Gist

Consumers share a **SessionKey + cookie-port** HTTP model (`HttpBrowser` wrapping Symfony `HttpClient`), except translator, which has no Crawler context. Production HTTP use is **GET of HTML** (flights CLI, typy Flashscore pages, logistic remaining-offers XHR) plus **Luxmed GET/POST of JSON with extra headers**. **Chrome is three different lifecycles**: flights **ephemeral** `/tmp` profile, **headless**, **network JSON capture**, no cookies; logistic **named persistent profile + flock**, cookie sync, **GET HTML only**; translator **one long-lived profile**, in-process page reuse, **headful captcha CLI**. `findElement` exists on three clients and is **not called from production `src/`**. No consumer exposes **wait-for-selector**. No Crawler transport is raw `HttpClient` without BrowserKit.

## Cross-cutting matrix

| Capability | flights HTTP Crawler | flights Airline Chrome | typy | luxmed | logistic | translator |
|---|---|---|---|---|---|---|
| Session key | CLI `--session` default `default` | none | `data-provider:…` strings | `user-{id}`, `verify-{uuid}` | `ceneo`, CLI `--session` | none (single profile dir) |
| Cookie persistence | filesystem cache, TTL 0 | none | filesystem cache, TTL 0 | filesystem default; portal binds DB token cookies | filesystem cache + domain index, TTL 0 | Chrome profile cookies only |
| Identity besides cookies | no | random UA per launch | no | session extra headers (mobile UA) | **stable UA** JSON per session | hardcoded UA |
| Transport in Crawler | HttpBrowser only | n/a (Airline, not Crawler) | HttpBrowser only | HttpBrowser only; chrome **hint reserved, not wired** | Http **or** Chrome, per-request override | Chrome only (no Crawler) |
| HTTP methods | GET (generic `request($method)` unused) | navigate GET | GET | GET + POST body | GET (Chrome rejects non-GET) | navigate GET |
| Extra headers / body | default UA+Accept | UA flag | default UA+Accept | per-session + per-request headers; POST form body | per-request headers; UA locked to identity | none |
| Chrome lifecycle | n/a | ephemeral `/tmp`, close each call, headless default | n/a | n/a in production | named dir + **flock**, close each call, headless | **long-lived** `var/chrome`, reuse Page if headless; headful CLI |
| Chrome locks | n/a | none | n/a | n/a | `ChromeProfileLock` flock | **SingletonLock** stale-release |
| `findElement` | implemented, **tests only** | no | implemented, **tests only** | no | on interface, **tests only** | no (JS locators in app) |
| Network JSON capture | no | **yes** (`captureJsonResponse`) | no | no (response body is JSON via HTTP) | no | no |
| Wait-for-selector | no | poll captured body | no | no | waitForNavigation NETWORK_IDLE | JS poll overlay/copy button |
| Production consumer of Crawler | **CLI only** (`flights:crawler:fetch`) | timetable + network sync | Flashscore HTML fetch | PortalSession / Auth | Ceneo driver | n/a |

## Generic browsing (bundle-shaped)

This section is what a reusable Crawler would have to cover if it absorbed today's production code. Site parsers are listed separately.

### Session model

**Factory keyed by `SessionKey`.** flights, typy, luxmed, and logistic all create a client with `CrawlerClientFactory::forSession(SessionKey)` ([flights factory](/home/sabat/projects/flights/src/Crawler/Application/Factory/CrawlerClientFactory.php), [typy factory](/home/sabat/projects/typy/src/Crawler/Application/Factory/CrawlerClientFactory.php), [luxmed factory](/home/sabat/projects/luxmed/src/Crawler/Application/Factory/CrawlerClientFactory.php), [logistic factory](/home/sabat/projects/logistic/php/src/Crawler/Application/Factory/CrawlerClientFactory.php)). `SessionKey` is a non-empty string value object ([flights](/home/sabat/projects/flights/src/Crawler/Domain/ValueObject/SessionKey.php)). logistic additionally sanitizes it for filesystem names (`toFilesystemName`) ([logistic SessionKey](/home/sabat/projects/logistic/php/src/Crawler/Domain/ValueObject/SessionKey.php)).

**luxmed factory extras.** `forSession` also accepts `array $extraHeaders` and an optional `CookieProviderInterface` override ([luxmed factory interface](/home/sabat/projects/luxmed/src/Crawler/Application/Factory/CrawlerClientFactoryInterface.php)). Production portal uses both: mobile headers plus `UserTokenCookieProvider` ([PortalSession](/home/sabat/projects/luxmed/src/Client/PortalSession.php)).

**translator has no SessionKey.** Identity is one Chrome `userDataDir` ([ChromeConfiguration](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromeConfiguration.php), [services.yaml](/home/sabat/projects/translator/config/services.yaml)).

### Cookie / identity persistence

**Cookie port.** All four Crawler trees define `CookieProviderInterface` with `getCookies` / `saveCookiesByDomain` / `clearCookies` ([flights](/home/sabat/projects/flights/src/Crawler/Domain/Provider/CookieProviderInterface.php)). Cookie records are `CookieData` (name, value, expiresAt, path, domain, secure, httpOnly, sameSite) ([flights CookieData](/home/sabat/projects/flights/src/Crawler/Domain/Model/CookieData.php)).

**Filesystem default.** `FilesystemCookieProvider` stores JSON arrays in Symfony `FilesystemAdapter` under `{project}/var/crawler`, namespace `crawler_cookies`, cache key `cookies_{sessionKey}_{domain}` ([flights provider](/home/sabat/projects/flights/src/Crawler/Infrastructure/Provider/FilesystemCookieProvider.php), [flights_crawler.yaml](/home/sabat/projects/flights/config/packages/flights_crawler.yaml) `cookie_ttl: 0`). TTL 0: `expiresAfter` is applied only when `defaultLifetime > 0` ([same provider](/home/sabat/projects/flights/src/Crawler/Infrastructure/Provider/FilesystemCookieProvider.php)), so cookies do not expire by policy.

**Related-domain load.** Restore loads the host plus parent domains via `DomainNameResolver::getRelatedDomains` (e.g. `sub.example.com` → `sub.example.com`, `.example.com`) ([DomainNameResolver](/home/sabat/projects/flights/src/Crawler/Infrastructure/Http/DomainNameResolver.php)).

**logistic extras.** Cookie provider also `clearAllCookies` and remembers domains so a full session clear works ([CookieProviderInterface](/home/sabat/projects/logistic/php/src/Crawler/Domain/Provider/CookieProviderInterface.php), [FilesystemCookieProvider](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Provider/FilesystemCookieProvider.php)). `CookieSynchronizer` is the shared restore/persist layer used by both HTTP and Chrome ([CookieSynchronizer](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Service/CookieSynchronizer.php)).

**Stable UA (logistic only).** `FilesystemSessionIdentityProvider` persists `{userAgent}` JSON at `var/crawler/sessions/{sessionKey}.json` and reuses it; request code **strips caller User-Agent** and forces the identity UA ([identity provider](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Provider/FilesystemSessionIdentityProvider.php), [CrawlerClient](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php)).

**luxmed portal cookie override.** `UserTokenCookieProvider` reads/writes cookie strings on the portal token store, not the filesystem ([UserTokenCookieProvider](/home/sabat/projects/luxmed/src/Client/Infrastructure/Provider/UserTokenCookieProvider.php)). Credential verification uses a throwaway `verify-{uuid}` session with the **default filesystem** provider ([PortalCredentialsVerifier](/home/sabat/projects/luxmed/src/Client/Application/PortalCredentialsVerifier.php)).

**flights Airline Chrome does not use the cookie port.** Each `captureJsonResponse` creates a fresh `/tmp/chrome_flights_{uniqid}` user-data-dir and closes the browser ([ChromeBrowserSession](/home/sabat/projects/flights/src/Flights/Airline/Infrastructure/Browser/ChromeBrowserSession.php)).

**translator cookies live in the Chrome profile.** There is no `CookieProviderInterface`.

### Transports

**HttpBrowser + HttpClient (all Crawler HTTP paths).** flights/typy `BrowserManager` creates `HttpClient::create([...])` then `new HttpBrowser($client)` and **reuses one browser** on the client ([flights BrowserManager](/home/sabat/projects/flights/src/Crawler/Infrastructure/Service/BrowserManager.php)). luxmed `HttpBrowserRequestExecutor` does the same reuse ([HttpBrowserRequestExecutor](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/HttpBrowserRequestExecutor.php)). logistic `HttpTransport` builds a **new** `HttpBrowser` per request ([HttpTransport](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php)).

Shared HTTP client options: `headers`, `timeout` (30s), `max_redirects` (5), `verify_peer` / `verify_host` from `CRAWLER_VERIFY_PEER` ([flights_crawler.yaml](/home/sabat/projects/flights/config/packages/flights_crawler.yaml), [bets_crawler.yaml](/home/sabat/projects/typy/config/packages/bets_crawler.yaml), [luxmed_crawler.yaml](/home/sabat/projects/luxmed/config/packages/luxmed_crawler.yaml), [logistic crawler.yaml](/home/sabat/projects/logistic/php/config/packages/crawler.yaml)).

**No raw HttpClient Crawler transport.** GLOSSARY names HttpClient vs HttpBrowser vs Chrome; in these trees, Crawler HTTP always goes through BrowserKit `HttpBrowser`. typy’s Ninja feed uses `HttpClientInterface` **outside** Crawler ([FlashScoreNinjaFeedClient](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php)).

**Chrome as a Crawler transport** exists only in logistic: `Transport` enum `http` | `chrome`, factory registers both, `get`/`request` may override per call ([Transport](/home/sabat/projects/logistic/php/src/Crawler/Domain/ValueObject/Transport.php), [factory](/home/sabat/projects/logistic/php/src/Crawler/Application/Factory/CrawlerClientFactory.php), [CrawlerClient](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php)). Default transport is HTTP.

**luxmed chrome hint is unused.** `HttpBrowserRequestExecutor::supports` returns false when `hints['engine'] === 'chrome'` ([HttpBrowserRequestExecutor](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/HttpBrowserRequestExecutor.php)). The factory registers **only** that executor ([luxmed factory](/home/sabat/projects/luxmed/src/Crawler/Application/Factory/CrawlerClientFactory.php)). A chrome-hinted request throws `NoRequestExecutorException` ([RequestExecutorRegistry](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/RequestExecutorRegistry.php); confirmed by [RequestExecutorRegistryTest](/home/sabat/projects/luxmed/tests/Crawler/Infrastructure/Service/RequestExecutorRegistryTest.php)). Production `src/` never sets `engine` => `chrome` (grep of `/home/sabat/projects/luxmed/src`).

**flights Chrome is Airline, not Crawler.** Bound as `BrowserSessionInterface` → `ChromeBrowserSession` ([services.yaml](/home/sabat/projects/flights/config/services.yaml)).

### HTTP methods and extras

**GET + query.** All Crawler clients expose `get(Url, queryParams)` that merges query via `UrlQueryBuilder` ([flights CrawlerClient](/home/sabat/projects/flights/src/Crawler/Application/Service/CrawlerClient.php), [UrlQueryBuilder](/home/sabat/projects/flights/src/Crawler/Infrastructure/Http/UrlQueryBuilder.php)).

**Generic `request($method, …)`.** flights/typy implement it but production callers only use `get` ([CrawlerClientInterface](/home/sabat/projects/flights/src/Crawler/Application/Service/CrawlerClientInterface.php) does not even declare `request`). logistic `request` is used in production for a second GET with extra headers ([WebProductOffersContentProvider](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php)). Chrome transport **throws** on non-GET ([ChromeTransport](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php)).

**POST body (luxmed only).** `CrawlerRequest::post($url, $body, $headers)` and `CrawlerClient::fetch` / `post` ([CrawlerRequest](/home/sabat/projects/luxmed/src/Crawler/Domain/Model/CrawlerRequest.php), [CrawlerClient](/home/sabat/projects/luxmed/src/Crawler/Application/Service/CrawlerClient.php)). `HttpBrowser::request` is called with method, URL, empty parameters/files, server-mapped headers, and raw body ([HttpBrowserRequestExecutor](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/HttpBrowserRequestExecutor.php)). Auth POSTs `application/x-www-form-urlencoded` token body ([Auth](/home/sabat/projects/luxmed/src/Client/Model/Auth.php)).

**Per-request headers.** luxmed merges session headers then request headers ([CrawlerClient](/home/sabat/projects/luxmed/src/Crawler/Application/Service/CrawlerClient.php)). logistic merges identity headers then extras, then overwrites UA ([CrawlerClient](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php)). flights/typy HTTP path has **only** configured default headers (no per-request header argument).

**Default UA/Accept.** Chrome/131 desktop UA and HTML/JSON Accept on all four Crawler configs ([flights_crawler.yaml](/home/sabat/projects/flights/config/packages/flights_crawler.yaml)). logistic also sets `Accept-Language: pl-PL,…` ([crawler.yaml](/home/sabat/projects/logistic/php/config/packages/crawler.yaml)).

**luxmed session headers (app-supplied, still generic merge).** `MobileClientHeaders` sets Host, Origin, x-api-client-identifier, Custom-User-Agent, User-Agent (`okhttp/4.12.0` or iOS Patient Portal string), Accept-Language, accept JSON, Content-Type JSON ([MobileClientHeaders](/home/sabat/projects/luxmed/src/Client/Application/MobileClientHeaders.php)). Portal GET adds `Authorization` and `X-Requested-With: XMLHttpRequest` ([PortalSession](/home/sabat/projects/luxmed/src/Client/PortalSession.php)).

**ScrapedPage.** Common: success, url, content, cookies, error. luxmed also stores **HTTP status** and treats `< 400` as success ([luxmed ScrapedPage](/home/sabat/projects/luxmed/src/Crawler/Domain/Model/ScrapedPage.php), [HttpBrowserRequestExecutor](/home/sabat/projects/luxmed/src/Crawler/Infrastructure/Service/HttpBrowserRequestExecutor.php)). flights/typy/logistic omit status; success is “no exception” ([flights CrawlerClient](/home/sabat/projects/flights/src/Crawler/Application/Service/CrawlerClient.php)).

**Pacing.** logistic sleeps `randomDelayMs` (config 3000–8000 ms) before every request ([CrawlerClient](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php), [crawler.yaml](/home/sabat/projects/logistic/php/config/packages/crawler.yaml)). flights Airline sleeps `sessionCooldownMs` (1000) after closing Chrome ([ChromeBrowserSession](/home/sabat/projects/flights/src/Flights/Airline/Infrastructure/Browser/ChromeBrowserSession.php), [flights_airline.yaml](/home/sabat/projects/flights/config/packages/flights_airline.yaml)). translator has nav/paste/read pauses ([DriverPausePolicy](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/DriverPausePolicy.php)).

### Chrome lifecycle

Three production patterns:

1. **Ephemeral, one-shot (flights Airline).** `user-data-dir=/tmp/chrome_flights_{uniqid}`, `headless` from config (true), `noSandbox`, flags `--disable-gpu`, `--disable-dev-shm-usage`, `--disable-blink-features=AutomationControlled`, `--user-agent=…`. Browser closed in `finally`. Binary from `CHROME_PATH` then `/opt/chrome/browser-linux`, `/usr/bin/chromium`, `/usr/bin/chromium-browser`, vendor path ([ChromeBrowserSession](/home/sabat/projects/flights/src/Flights/Airline/Infrastructure/Browser/ChromeBrowserSession.php), [ChromeConfiguration](/home/sabat/projects/flights/src/Flights/Airline/Infrastructure/Configuration/ChromeConfiguration.php), [flights_airline.yaml](/home/sabat/projects/flights/config/packages/flights_airline.yaml) `headless: true`, `timeout_ms: 60000`). UA chosen from a list (Firefox 140 / Chrome 131) ([ScrapeConfiguration::randomUserAgent](/home/sabat/projects/flights/src/Flights/Airline/Infrastructure/Configuration/ScrapeConfiguration.php)). After navigation: `waitForNavigation(NETWORK_IDLE)`, then a small `window.scrollTo` + sleep (“simulate human”). **No flock.**

2. **Named persistent profile, request-scoped process (logistic).** Profile dir `{chrome.profiles_dir}/{sessionKey}` (`var/crawler/chrome`), exclusive `flock` on `{session}.lock` for the duration of the request ([ChromeProfileLock](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeProfileLock.php), [ChromeTransport](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php)). Headless true, timeout 60s, same flags as flights, `userDataDir` on `createBrowser`. Cookies: `Network.enable`, `Network.clearBrowserCookies`, inject from cookie port, export after load, persist. Browser **closed after each GET**; cooldown 1000 ms. Headful is configurable (`crawler.chrome.headless`) but production config is true ([crawler.yaml](/home/sabat/projects/logistic/php/config/packages/crawler.yaml)).

3. **Long-lived single profile (translator).** `user_data_dir: '%kernel.project_dir%/var/chrome'` ([services.yaml](/home/sabat/projects/translator/config/services.yaml)). `ensureUserDataDir` creates the dir and **unlinks stale Chromium `SingletonLock` / `SingletonSocket` / `SingletonCookie`** when the lock’s hostname/pid is dead ([ChromeConfiguration](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromeConfiguration.php)). `page()` **reuses** the in-process `Browser`/`Page` while headless and not closed; otherwise `start(true)` ([GoogleTranslateBrowserSession](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php)). Headful is a **separate** `start(false)` used by `translator:google:browser-headful`, then `waitUntilClosed` until the connection drops ([GoogleBrowserHeadfulConsoleCommand](/home/sabat/projects/translator/src/Translator/Presentation/Command/GoogleBrowserHeadfulConsoleCommand.php)). Extra Chrome options vs others: `windowSize` 1280×900, `userAgent` factory option, `excludedSwitches: ['enable-automation']`, `sendSyncDefaultTimeout`, `Browser.grantPermissions` clipboard for `https://translate.google.com`. Hardcoded UA Chrome/131 Linux. **No flock around the profile** beyond Chromium’s own singleton lock.

### Generic read / capture APIs

**`findElement(string $selector)`.** CSS filter via DomCrawler. flights/typy: `getBrowser()->getCrawler()->filter($selector)` ([flights CrawlerClient](/home/sabat/projects/flights/src/Crawler/Application/Service/CrawlerClient.php)). logistic: `new Crawler($this->lastHtml)->filter($selector)`, throws if no prior request ([logistic CrawlerClient](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php)). **Production `src/` never calls it** (only unit tests). luxmed and translator have no equivalent on the client.

**HTML body.** HTTP transports return `Crawler::html()` or internal response content as `ScrapedPage` content. logistic Chrome evaluates `document.documentElement.outerHTML` ([ChromeTransport](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php)).

**Network JSON capture (flights Airline only).** `captureJsonResponse($url, $urlPattern, ?$userAgent)`: `Network.enable`, collect `requestId`s whose response URL **contains** `$urlPattern`, on `Network.loadingFinished` call `Network.getResponseBody`, poll until timeout ([ChromeBrowserSession](/home/sabat/projects/flights/src/Flights/Airline/Infrastructure/Browser/ChromeBrowserSession.php)). Callers pass `'timetableV2'` ([WizzairTimetableScraper](/home/sabat/projects/flights/src/Flights/Airline/Infrastructure/Wizzair/WizzairTimetableScraper.php), probe command) and `'asset/map'` ([SyncAirlineNetworkHandler](/home/sabat/projects/flights/src/Flights/Network/Application/Command/SyncAirlineNetworkHandler.php)).

**Wait-for-navigation, not wait-for-selector.** Chrome callers use `waitForNavigation(NETWORK_IDLE|LOAD, timeoutMs)` (flights, logistic, translator). **No `waitForSelector` in any of these five trees.** Translator waits by polling JS helpers (`findCopyButton`, overlay hidden) inside `callFunction` ([ChromiumTranslateChunkAdapter](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php)). flights waits by polling the captured network body.

**Clear session.** `clearSession(?$domain)` on all Crawler clients; CLI `--clear` ([flights CrawlerFetchCommand](/home/sabat/projects/flights/src/Crawler/Application/Command/CrawlerFetchCommand.php)). luxmed also `saveSession($domain)` after login ([PortalSession::authorize](/home/sabat/projects/luxmed/src/Client/PortalSession.php)).

**Click / type / keyboard.** Not on any Crawler client. translator drives the page with `Page::keyboard()`, `callFunction` clicks, and clipboard APIs ([ChromiumTranslateChunkAdapter](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php)) — application driver, not a Crawler façade.

---

## Per consumer

### flights

**HTTP Crawler** is the typy-shaped SessionKey/cookies/HttpBrowser stack. Production `src/` usage of `forSession` is **only** `flights:crawler:fetch` ([CrawlerFetchCommand](/home/sabat/projects/flights/src/Crawler/Application/Command/CrawlerFetchCommand.php)). Airline scraping does **not** go through Crawler.

**Airline Chrome** is the production browse path: `BrowserSessionInterface::captureJsonResponse` ([interface](/home/sabat/projects/flights/src/Flights/Airline/Domain/Browser/BrowserSessionInterface.php)). Timetable scrape: build Wizzair search URL, capture body matching `timetableV2` ([WizzairTimetableScraper](/home/sabat/projects/flights/src/Flights/Airline/Infrastructure/Wizzair/WizzairTimetableScraper.php)). Network sync: GET locale homepage, capture `asset/map` ([SyncAirlineNetworkHandler](/home/sabat/projects/flights/src/Flights/Network/Application/Command/SyncAirlineNetworkHandler.php)).

**Site-specific (stay in app):** `WizzairSearchUrlBuilder` path/slugs/flexible months ([WizzairSearchUrlBuilder](/home/sabat/projects/flights/src/Flights/Airline/Infrastructure/Wizzair/WizzairSearchUrlBuilder.php)); `WizzairTimetableResponseParser` JSON → `FlightPriceQuote` ([WizzairTimetableResponseParser](/home/sabat/projects/flights/src/Flights/Airline/Infrastructure/Wizzair/WizzairTimetableResponseParser.php)); `WizzairNetworkSyncService` map JSON (called from the handler). URL patterns `timetableV2` / `asset/map` are Wizzair-specific arguments to a generic capture API.

### typy

Crawler is **the same HTTP SessionKey/HttpBrowser design as flights** ([CrawlerClient](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClient.php), [bets_crawler.yaml](/home/sabat/projects/typy/config/packages/bets_crawler.yaml)). No Chrome in `src/Crawler`.

**Production use:** `DataProviderCrawlerPageFetcher::fetch` → `forSession` + `get` + require non-empty HTML ([DataProviderCrawlerPageFetcher](/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php)). Session keys are app-composed strings, e.g. `data-provider:{code}:league:{id}` ([FlashScoreCompetitionDataProvider](/home/sabat/projects/typy/src/DataProvider/Application/Provider/FlashScoreCompetitionDataProvider.php)), `data-provider:flashscore:results:{id}` / `data-provider:discover:{id}` ([HttpFlashscoreFeedSource](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/HttpFlashscoreFeedSource.php)), `data-provider:flashscore:harvest:{id}` ([FlashscoreAssignmentBootstrapService](/home/sabat/projects/typy/src/DataProvider/Application/Service/FlashscoreAssignmentBootstrapService.php)). CLI: `bets:crawler:fetch` ([CrawlerFetchCommand](/home/sabat/projects/typy/src/Crawler/Application/Command/CrawlerFetchCommand.php)).

**Site-specific (stay in app):** Flashscore URL builders, `FlashScoreInitialFeedExtractor`, schedule/results parsers, harvest metadata, and the **non-Crawler** `FlashScoreNinjaFeedClient` GET with `x-fsign` ([FlashScoreNinjaFeedClient](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php)).

### luxmed

Crawler adds **`CrawlerRequest` + executor registry + POST + status code + extra headers + cookie-provider override**. Production engine is always HttpBrowser.

**Portal session.** `PortalSessionFactory::create($userId)` builds `SessionKey::fromString('user-' . $userId)`, mobile headers, and `UserTokenCookieProvider` ([PortalSession](/home/sabat/projects/luxmed/src/Client/PortalSession.php), [PortalSessionFactory](/home/sabat/projects/luxmed/src/Client/PortalSessionFactory.php)). `get($url)` ensures a stored token, then `fetch(CrawlerRequest::get(…, Authorization + X-Requested-With))`. After token POST + login GET, `saveSession('portalpacjenta.luxmed.pl')`.

**Auth (generic POST/GET, site-specific URLs/body).** POST token endpoint with form body; GET `LogInToApp` with bearer ([Auth](/home/sabat/projects/luxmed/src/Client/Model/Auth.php)).

**Reads.** `Terms`, `Dictionary`, `User`, `Referrals` call `PortalSession::get` then `LuxmedApi` JSON deserialize ([Terms](/home/sabat/projects/luxmed/src/Client/Model/Terms.php), [LuxmedApi](/home/sabat/projects/luxmed/src/Client/LuxmedApi.php)).

**Site-specific (stay in app):** portal URLs, OAuth-like token form fields, `MobileClientHeaders` / device identity, `LuxmedApi` serializer mapping, catalog/terms DTOs, token store. Chrome is **not** used in production despite the executor hint.

### logistic/php

Crawler is the only tree with **Http | Chrome transport switch**, **stable SessionIdentity UA**, **Chrome profile flock**, and **`clearAllCookies`**.

**Production Ceneo driver:** session key `'ceneo'`; first GET **Chrome**; regex remaining-offers URL; second GET **HTTP** with Referer, `X-Requested-With`, Accept ([WebProductOffersContentProvider](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php)).

**CLI:** `app:crawler:fetch --transport=http|chrome` ([CrawlerFetchCommand](/home/sabat/projects/logistic/php/src/Crawler/Application/Command/CrawlerFetchCommand.php)); `app:test-scraper` HTTP session round-trip against local routes ([TestScraperCommand](/home/sabat/projects/logistic/php/src/Crawler/Application/Command/TestScraperCommand.php)).

**Site-specific (stay in app):** Ceneo base URL and `extractRemainingOffersUrl` regex (`(\d+)clr?async=OffersGroupRemaining…`) ([WebProductOffersContentProvider](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php)). The rest of `src/Scrapper` is the site driver; Crawler only supplies fetch.

### translator

No `src/Crawler`. Browsing is `GoogleTranslateBrowserSession` + `ChromiumTranslateChunkAdapter` implementing `TranslateChunkPort` ([adapter](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php), wiring in [services.yaml](/home/sabat/projects/translator/config/services.yaml)).

**Generic Chrome bits used:** named `userDataDir`, headless reuse vs headful, binary resolution, timeout 60s, navigation wait, JS `evaluate`/`callFunction`, keyboard, clipboard permission grant, stale SingletonLock cleanup.

**Site-specific (stay in app):** `translate.google.com` URL query (`hl`, `op`, `sl`, `tl`) ([GoogleTranslateBrowserSession::translateUrl](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php)); `GoogleTranslateUiLocator` (copy/source/clear/consent/overlay) ([GoogleTranslateUiLocator](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateUiLocator.php)); paste/copy/consent/blocked-captcha loop ([ChromiumTranslateChunkAdapter](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php)); `/sorry/`, recaptcha, unusual-traffic detection ([GoogleTranslatePageSignals](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslatePageSignals.php)); job/chunk Messenger pipeline ([ProcessNextTranslationUnitHandler](/home/sabat/projects/translator/src/Translator/Application/MessageHandler/ProcessNextTranslationUnitHandler.php)).

Headful captcha/consent recovery is **in production code today** as `translator:google:browser-headful` on the **same** worker profile ([GoogleBrowserHeadfulConsoleCommand](/home/sabat/projects/translator/src/Translator/Presentation/Command/GoogleBrowserHeadfulConsoleCommand.php)).

---

## What is not used (but exists)

- **`findElement` in production** — implemented in flights, typy, logistic; only tests call it.
- **flights/typy `CrawlerClient::request` from app code** — only `get` is used; Airline does not use Crawler.
- **luxmed Chrome executor** — hint fails closed; no Chrome class under `src/Crawler`.
- **wait-for-selector** — absent.
- **Raw HttpClient Crawler transport** — absent (typy Ninja feed is a separate HttpClient).
- **POST on logistic Chrome** — rejected.
- **Cookie sharing between flights HTTP Crawler and Airline Chrome** — they are separate stacks.

## Implications for the v1 capability set (facts only)

These are observed production requirements, not product decisions:

1. **SessionKey + cookie provider + HttpBrowser GET** is the shared HTTP core (flights CLI, typy, logistic HTTP leg, luxmed).
2. **POST + extra headers + pluggable cookie provider** is required by luxmed portal, not by the others.
3. **HTTP status on ScrapedPage** is luxmed-only today.
4. **Per-request transport override (HTTP vs Chrome)** is logistic-only.
5. **Named Chrome profile + flock + cookie sync + GET HTML** is logistic-only.
6. **Ephemeral Chrome + network body capture by URL substring** is flights Airline-only (first cutover target).
7. **Long-lived single Chrome profile, page reuse, headful captcha CLI, SingletonLock hygiene, clipboard/keyboard** are translator-only.
8. **Stable per-session UA** is logistic-only.
9. **`findElement` / wait-for-selector** are not production requirements today.
10. Site parsers (Wizzair JSON, Flashscore HTML/feeds, Luxmed DTOs, Ceneo remaining-offers regex, Google Translate UI) stay in apps.
