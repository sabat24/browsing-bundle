# Extractable helpers: typy → BrowsingContextFactory

Primary sources are production PHP under typy `Crawler/` + DataProvider HTTP fetch (`DataProviderCrawlerPageFetcher`, `FlashScoreNinjaFeedClient`), logistic `Crawler/` HTTP transport (Chrome excluded), translator Google Chrome driver + own HTTP API client, and public types under `sabat24/browsing-bundle` `src/`.

Question: which typy pieces rewritten onto `BrowsingContextFactory` are **generic browsing** that logistic and/or translator would call, with no Flashscore, Ceneo, or Google Translate knowledge?

Bar: a later cutover would call the **same** method. DataProvider-shaped code stays in typy.

Luxmed result is **cache, not a source of truth**: [luxmed extractable helpers](../../luxmed-cutover/issues/02-extractable-helpers.md) extracted none.

## Gist

**No candidate clears the bar.** Query-string merge, cookie restore/persist, per-request headers, HTTP status on `Response`, and filesystem cookies already live on the bundle as `UrlQueryBuilder` inside `Browse::get`, `ContextCookieSynchronizer`, `HttpBrowse` header merge, `Response::$status`, and `FilesystemCookieProvider`. Typy production HTML fetch is GET-only with a fully built URL and default factory session ([`DataProviderCrawlerPageFetcher`](/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php)). Ninja is a Flashscore `x-fsign` GET on Symfony `HttpClient` ([`FlashScoreNinjaFeedClient`](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php)); if it moves onto Browsing it would call existing `browse()->get($url, [], ['x-fsign' => $feedSign], Transport::HttpClient)`, not a new helper.

`ScrapedPage` success/error and empty-body checks are app exception mapping (`DataProviderFetchException` / `FlashscoreFeedFetchException`). Logistic Ceneo maps `isSuccess` to `CrawlerException` and does **not** reject empty bodies ([`WebProductOffersContentProvider`](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php)). Translator has no in-tree Crawler; production browsing is Chrome against Google Translate ([`ChromiumTranslateChunkAdapter`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php)); its HTTP client talks to the translator app API ([`HttpTranslatorApiClient`](/home/sabat/projects/translator/src/Translator/Infrastructure/Http/HttpTranslatorApiClient.php)). Cookie-file layout differs (Symfony `FilesystemAdapter` vs bundle JSON); a one-shot importer is cutover playbook, not a Browse method — and typy DataProvider session keys contain `:` which PSR-6 reserves, so those cookie files likely never persisted.

**Recommendation for [05-bundle-helper-surface](../issues/05-bundle-helper-surface.md):** add nothing from typy beyond what the bundle already ships. Cutover composes `BrowsingContextFactory::open` + `browse()->get`. Keep `DataProviderCrawlerPageFetcher` (or a thin successor) in typy for empty-body / fetch exceptions. Keep Ninja URL builders, feed-sign, and parsers in typy.

## Bundle baseline (do not duplicate)

| Concern | Bundle location |
|--------|------------------|
| Open by key, transport, cookie override, context headers, base URL | [`BrowsingContextFactory::open`](/home/sabat/projects/symfony/crawler/src/BrowsingContextFactory.php), [`BrowsingContextFactoryInterface`](/home/sabat/projects/symfony/crawler/src/BrowsingContextFactoryInterface.php) |
| GET with query + headers; POST; `Request` | [`Browse`](/home/sabat/projects/symfony/crawler/src/Browse.php), [`Request`](/home/sabat/projects/symfony/crawler/src/Request.php) |
| Query-string merge into URL | [`UrlQueryBuilder::buildUrlWithQueryParams`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Http/UrlQueryBuilder.php) used by [`HttpBrowse`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Context/HttpBrowse.php) |
| HTTP response: status, final URL, content, cookies (no `isSuccess`) | [`Response`](/home/sabat/projects/symfony/crawler/src/Response.php) |
| 4xx/5xx returned, not thrown | [`HttpBrowse::executeWithHttpBrowser`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Context/HttpBrowse.php) (status from internal response); v1 story 27–29 in [crawler-spec](../../crawler-spec/spec.md) |
| Transport failure throws | same `HttpBrowse` (no try/catch around the request); v1 story 29 |
| Per-request headers merge over context + settings | [`HttpBrowse::executeWithHttpBrowser`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Context/HttpBrowse.php) `$mergedHeaders` |
| Raw HttpClient GET (status + `getContent(false)`) | [`HttpBrowse::executeWithHttpClient`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Context/HttpBrowse.php), [`Transport::HttpClient`](/home/sabat/projects/symfony/crawler/src/Transport.php) |
| Portable cookie + filesystem JSON store | [`Cookie`](/home/sabat/projects/symfony/crawler/src/Cookie.php), [`CookieProvider`](/home/sabat/projects/symfony/crawler/src/CookieProvider.php), [`FilesystemCookieProvider`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Cookie/FilesystemCookieProvider.php) |
| BrowserKit ↔ `Cookie` + JSON rows | [`CookieMapper`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Cookie/CookieMapper.php) |
| Jar restore/persist, related domains | [`ContextCookieSynchronizer`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Http/ContextCookieSynchronizer.php), [`DomainNameResolver`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Http/DomainNameResolver.php) |
| Default UA/Accept, timeout, redirects, verify_peer | [`Configuration::defaultHttpHeaders`](/home/sabat/projects/symfony/crawler/src/DependencyInjection/Configuration.php), [`BrowsingSettings`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Config/BrowsingSettings.php) |
| Context clear | [`BrowsingContext::clear`](/home/sabat/projects/symfony/crawler/src/BrowsingContext.php) |

Typy’s parallel types (`Bets\Crawler\Domain\Model\CookieData`, `UrlQueryBuilder`, `CookieManager`, `FilesystemCookieProvider`) mirror the bundle internals; they are migration sources, not new shared helpers.

## Candidates evaluated

### 1. `ScrapedPage` success / error mapping

| | |
|---|---|
| **Typy usage** | [`ScrapedPage`](/home/sabat/projects/typy/src/Crawler/Domain/Model/ScrapedPage.php) is `$success` + optional `$error`. [`CrawlerClient::request`](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClient.php) catches `\Exception` and returns `success: false`. [`DataProviderCrawlerPageFetcher`](/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php) throws `DataProviderFetchException` when `!$page->isSuccess()`. CLI [`CrawlerFetchCommand`](/home/sabat/projects/typy/src/Crawler/Application/Command/CrawlerFetchCommand.php) prints `$result->getError()`. |
| **Logistic HTTP** | Same `ScrapedPage` shape ([`logistic ScrapedPage`](/home/sabat/projects/logistic/php/src/Crawler/Domain/Model/ScrapedPage.php)). [`HttpTransport`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) maps exceptions to `success: false`. Ceneo throws `CrawlerException` from `isSuccess` ([`WebProductOffersContentProvider`](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php)). |
| **Translator** | No `ScrapedPage`. Chrome adapter throws `GoogleBlockedException` ([`ChromiumTranslateChunkAdapter`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php)). App API uses `TranslatorApiResponseParser::throwIfUnsuccessful` ([`TranslatorApiResponseParser`](/home/sabat/projects/translator/src/Translator/Infrastructure/Http/TranslatorApiResponseParser.php)) — JSON API, not site browsing. |
| **Bundle** | [`Response`](/home/sabat/projects/symfony/crawler/src/Response.php) has `status`, not `success`/`error`. HTTP 4xx/5xx are data ([tests](/home/sabat/projects/symfony/crawler/tests/BrowsingContextFactoryHttpCompletenessTest.php) `/status/401` and `/status/503`). Transport failures throw. |
| **Later cutover would call same typy-extracted API?** | No. Logistic would branch on `Response::$status` or catch transport exceptions in Ceneo; translator would not call an HTTP `isSuccess` helper. Ticket 05 forbids putting `isSuccess` on the bundle. |
| **Verdict** | **Does not clear the bar** — old crawler envelope; bundle already chose status. **Stay in typy** (`DataProviderCrawlerPageFetcher` maps failures to `DataProviderFetchException`). |

### 2. Empty-body checks

| | |
|---|---|
| **Typy usage** | Fetcher: `$html === ''` → `DataProviderFetchException` ([`DataProviderCrawlerPageFetcher`](/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php); test [`DataProviderCrawlerPageFetcherTest`](/home/sabat/projects/typy/tests/DataProvider/Application/Service/DataProviderCrawlerPageFetcherTest.php)). Ninja: `$body === '' && !$allowEmptyBody` → `FlashscoreFeedFetchException` ([`FlashScoreNinjaFeedClient`](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php)). Harvest passes `allowEmptyBody: true` ([`FlashscoreAssignmentBootstrapService`](/home/sabat/projects/typy/src/DataProvider/Application/Service/FlashscoreAssignmentBootstrapService.php)). |
| **Logistic HTTP** | Ceneo concatenates `$remaining->getContent() ?? ''` with no empty-body throw ([`WebProductOffersContentProvider`](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php)). |
| **Translator** | API parser rejects non-object JSON, not empty HTML ([`TranslatorApiResponseParser`](/home/sabat/projects/translator/src/Translator/Infrastructure/Http/TranslatorApiResponseParser.php)). |
| **Bundle** | `Response::$content` may be `''`; no require-non-empty helper. |
| **Later cutover** | Logistic would not call a shared empty-body helper (production HTTP does not). Ninja’s `allowEmptyBody` is Flashscore harvest policy. |
| **Verdict** | **Does not clear the bar** — DataProvider/Ninja policy. **Stay in typy.** |

### 3. Query-string merge (`UrlQueryBuilder`)

| | |
|---|---|
| **Typy usage** | [`UrlQueryBuilder::buildUrlWithQueryParams`](/home/sabat/projects/typy/src/Crawler/Infrastructure/Http/UrlQueryBuilder.php) is called from [`CrawlerClient::request`](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClient.php). Production fetcher calls `$client->get(Url::fromString($url))` with **no** query map ([`DataProviderCrawlerPageFetcher`](/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php)). Flashscore URL builders emit complete URLs. [`CrawlerClientInterface`](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClientInterface.php) exposes `$queryParams` but no `src/` caller besides the client itself passes them. |
| **Logistic HTTP** | Identical builder ([`logistic UrlQueryBuilder`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/UrlQueryBuilder.php)). Ceneo `get(..., [])` and remaining-offers GET pass no query map ([`WebProductOffersContentProvider`](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php)). |
| **Translator** | No `UrlQueryBuilder`. |
| **Bundle** | Same merge algorithm already used on every `browse()->get` / `request` ([`HttpBrowse`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Context/HttpBrowse.php) lines 101, 110, 155). Public API is `Browse::get($url, array $query = [])`. |
| **Later cutover** | Would call `browse()->get($url, $query)`, not a typy-named `UrlQueryBuilder`. |
| **Verdict** | **Does not clear the bar** — **already in bundle** (internal helper behind public `get` query arg). Do not publish a second merge type. |

### 4. Cookie-file migration (Symfony cache → bundle JSON)

| | |
|---|---|
| **Typy usage** | [`FilesystemCookieProvider`](/home/sabat/projects/typy/src/Crawler/Infrastructure/Provider/FilesystemCookieProvider.php) stores via `FilesystemAdapter` namespace `crawler_cookies`, key `cookies_{session}_{domain}` ([`CacheKey::forCookies`](/home/sabat/projects/typy/src/Crawler/Domain/ValueObject/CacheKey.php)), dir `%kernel.project_dir%/var/crawler` ([`bets_crawler.yaml`](/home/sabat/projects/typy/config/packages/bets_crawler.yaml)). Rows are `CookieData::toArray()` (`expiresAt` is BrowserKit `getExpiresTime()` string, not ATOM) ([`CookieData`](/home/sabat/projects/typy/src/Crawler/Domain/Model/CookieData.php)). |
| **Logistic HTTP** | Same adapter + namespace ([`logistic FilesystemCookieProvider`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Provider/FilesystemCookieProvider.php)), plus a `cookie_domains_{session}` index ([`CacheKey::forCookieDomains`](/home/sabat/projects/logistic/php/src/Crawler/Domain/ValueObject/CacheKey.php)). Logistic **sanitizes** `{}()/\@:` in keys; typy **does not**. |
| **Translator** | No filesystem cookie provider. Chrome uses a durable profile (`var/chrome`; `SingletonCookie` cleanup in [`ChromeConfiguration`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromeConfiguration.php)). |
| **Bundle** | `{cookie_dir}/{sanitizedContextKey}/{sanitizedDomain}.json` via `json_encode` ([`FilesystemCookieProvider`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Cookie/FilesystemCookieProvider.php)); `expiresAt` ATOM ([`CookieMapper::toStorageArray`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Cookie/CookieMapper.php)). Default dir `var/browsing`. |
| **Typy DataProvider keys vs PSR-6** | Production keys are `data-provider:…` ([`FlashScoreCompetitionDataProvider`](/home/sabat/projects/typy/src/DataProvider/Application/Provider/FlashScoreCompetitionDataProvider.php), [`HttpFlashscoreFeedSource`](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/HttpFlashscoreFeedSource.php)). Symfony cache rejects `{}()/\@:` ([`ItemInterface::RESERVED_CHARACTERS`](/home/sabat/projects/typy/vendor/symfony/cache-contracts/ItemInterface.php)). `saveCookiesByDomain` throws `CookieProviderException` on `InvalidArgumentException`; [`CrawlerClient`](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClient.php) then returns `success: false`. Empty jar skips save (no throw). So DataProvider cookie files for colon keys are unlikely to exist; CLI `--session default` can persist. |
| **Later cutover would call same method?** | Logistic *could* reuse a one-shot importer (same adapter layout, extra domain index). Translator would not. That importer is not browsing: it knows the old in-tree cache namespace and key pattern, then is never called again. Bundle `CookieMapper::fromStorageArray` already reads JSON rows; it does not read Symfony cache files. |
| **Verdict** | **Does not clear the bar** — one-shot cutover of a deprecated store, not a Browse API. **Stay in app cutover playbook** if files matter (logistic `ceneo`; typy CLI sessions). Do not add a bundle migrator. |

### 5. Ninja `x-fsign` header GET

| | |
|---|---|
| **Typy usage** | [`FlashScoreNinjaFeedClient::fetch`](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php): requires `$provider->getFeedSign()`, builds URL via `FlashScoreFeedUrlBuilder`, `HttpClientInterface::request('GET', $url, ['headers' => ['x-fsign' => $feedSign]])`, maps non-2xx / empty body / transport errors to `FlashscoreFeedFetchException`. Tests assert the header ([`HttpFlashscoreFeedSourceTest`](/home/sabat/projects/typy/tests/DataProvider/Infrastructure/Flashscore/HttpFlashscoreFeedSourceTest.php)). |
| **Logistic / translator** | No `x-fsign`, no ninja host, no feed sign. |
| **Bundle** | `browse()->get($url, [], $headers, Transport::HttpClient)` already merges per-request headers ([`Browse::get`](/home/sabat/projects/symfony/crawler/src/Browse.php), [`HttpBrowse::executeWithHttpClient`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Context/HttpBrowse.php)). |
| **Later cutover** | Would not send Flashscore feed-sign. If Ninja rewrites onto Browsing, typy keeps URL builder, `feedSign`, 2xx/empty mapping, and exception type; it only swaps the HTTP verb onto existing `Browse`. |
| **Verdict** | **Does not clear the bar** — Flashscore knowledge. **Stay in typy** (`FlashScoreNinjaFeedClient`). Use existing header GET; no new bundle method. |

### 6. Related (not ticket-listed, checked anyway)

| Piece | Why it does not extract |
|-------|-------------------------|
| `CookieData` / `CookieManager` | Duplicate of bundle `Cookie` + `ContextCookieSynchronizer` (same as luxmed research candidate 1). |
| `DomainNameResolver` | Already in bundle ([`DomainNameResolver`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Http/DomainNameResolver.php)); typy copy is identical in behavior. |
| Default headers / timeout / verify_peer | Already on [`BrowsingSettings`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Config/BrowsingSettings.php); typy [`CrawlerConfiguration`](/home/sabat/projects/typy/src/Crawler/Infrastructure/Configuration/CrawlerConfiguration.php) + [`bets_crawler.yaml`](/home/sabat/projects/typy/config/packages/bets_crawler.yaml) match the bundle defaults (UA/Accept). |
| `findElement` | On typy `CrawlerClient` only; not on [`CrawlerClientInterface`](/home/sabat/projects/typy/src/Crawler/Application/Service/CrawlerClientInterface.php); v1 scrape CSS is out of v1 ([crawler-spec](../../crawler-spec/spec.md) story 60). |
| `FlashScoreCoreConfigExtractor::fetchCoreJs` | Second Symfony `HttpClient` GET for Flashscore `core_*.js` ([`FlashScoreCoreConfigExtractor`](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreCoreConfigExtractor.php)). Site JS discovery. Stays in typy. |

## DataProvider-shaped code (stay in typy)

| Piece | Role | Source |
|-------|------|--------|
| `DataProviderCrawlerPageFetcher` | `forSession` + GET; map `isSuccess` / empty body → `DataProviderFetchException`; return HTML + resolved URL | [`DataProviderCrawlerPageFetcher.php`](/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php) |
| `DataProviderCrawlerPage` | HTML + resolved URL for parsers | [`DataProviderCrawlerPage.php`](/home/sabat/projects/typy/src/DataProvider/Domain/Model/DataProviderCrawlerPage.php) |
| `FlashScoreNinjaFeedClient` | feedSign gate, ninja URL, `x-fsign`, 2xx/empty, `allowEmptyBody` | [`FlashScoreNinjaFeedClient.php`](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php) |
| Feed URL / key builders, parsers, harvest | Flashscore site | `src/DataProvider/Infrastructure/Flashscore/` |
| Session key strings `data-provider:…` | ContextKey values, not bundle knowledge | e.g. [`FlashScoreCompetitionDataProvider`](/home/sabat/projects/typy/src/DataProvider/Application/Provider/FlashScoreCompetitionDataProvider.php) |

After cutover, the fetcher (or equivalent) would `BrowsingContextFactory::open(ContextKey::fromString($sessionKey), Transport::HttpBrowser)` and `browse()->get($url)`, then keep typy exception / empty-body rules. Ninja, if moved, would `open(..., Transport::HttpClient)` and `get($url, [], ['x-fsign' => $feedSign])`.

## Typy production HTTP callers

| Caller | Session key pattern | Crawler API |
|--------|---------------------|-------------|
| [`DataProviderCrawlerPageFetcher`](/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php) | passed in | `forSession` + `get` (no query, no headers) |
| [`FlashScoreCompetitionDataProvider`](/home/sabat/projects/typy/src/DataProvider/Application/Provider/FlashScoreCompetitionDataProvider.php) | `data-provider:{code}:league:{id}` | via fetcher |
| [`HttpFlashscoreFeedSource`](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/HttpFlashscoreFeedSource.php) | `data-provider:flashscore:results:{id}`, `data-provider:discover:{id}` | fetcher + Ninja |
| [`FlashscoreAssignmentBootstrapService`](/home/sabat/projects/typy/src/DataProvider/Application/Service/FlashscoreAssignmentBootstrapService.php) | `data-provider:flashscore:harvest:{id}` | fetcher + Ninja `allowEmptyBody` |
| [`DiscoverCompetitionFixturesService`](/home/sabat/projects/typy/src/DataProvider/Application/Service/DiscoverCompetitionFixturesService.php) | `data-provider:discover:{id}` | via fetcher |
| [`FlashScoreNinjaFeedClient`](/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php) | none (stateless HttpClient) | GET + `x-fsign` |
| [`CrawlerFetchCommand`](/home/sabat/projects/typy/src/Crawler/Application/Command/CrawlerFetchCommand.php) | CLI `--session` (default `default`) | `get` + optional `clearSession` |

## Logistic production HTTP (non-Chrome)

| Caller | Notes |
|--------|--------|
| [`WebProductOffersContentProvider`](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php) | Chrome first GET; HTTP GET with Referer / X-Requested-With / Accept for remaining offers. `isSuccess` → `CrawlerException`. No empty-body check. No query map. |
| [`HttpTransport`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) | Per-request `HttpBrowser`, `CookieSynchronizer`, local `headersToServer` |

Ceneo headers and remaining-offers regex stay in logistic. Query merge and cookie sync are already on `Browse`.

## Translator (later Chrome map)

Translator has **no** `src/Crawler`. Site driving is long-lived Chrome against Google Translate ([`GoogleTranslateBrowserSession`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php)). [`HttpTranslatorApiClient`](/home/sabat/projects/translator/src/Translator/Infrastructure/Http/HttpTranslatorApiClient.php) is the app’s own JSON API, not Browsing. A later translator cutover would not call typy HTTP helpers (empty-body, `isSuccess`, query merge, Symfony-cache cookies, `x-fsign`).

## Conclusion

| Candidates clearing the bar | Count |
|------------------------------|-------|
| Shared helpers logistic/translator would call beyond existing bundle API | **0** |

Typy cutover should **use** existing `BrowsingContextFactory::open` + `browse()->get` (headers + `Transport::HttpClient` if Ninja moves). **Do not** add typy-extracted helpers for success mapping, empty body, query merge, cookie-file import, or `x-fsign`.
