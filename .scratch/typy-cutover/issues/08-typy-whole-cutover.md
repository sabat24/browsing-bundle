# 08: Typy whole cutover

**What to build:** Typy adopts Browsing in one change: `^0.1` from the standing path, in-tree Crawler gone, HTML fetch on `DataProviderPageFetcher`, Ninja and Core JS GET on `Transport::HttpClient` with `NullCookieProvider`. Flashscore parsers, harvest/bootstrap, and Messenger stay in typy. No wrapper keeps `ScrapedPage` or `CrawlerClient`.

**Blocked by:** 07 Bundle NullCookieProvider

**Status:** resolved

- [x] `composer require sabat24/browsing-bundle:^0.1` with committed path `/opt/browsing-bundle`; no Chrome extra; gitignored Compose volume on `bets` bind-mounts the Browsing checkout; lock records path dist (stories 1–4)
- [x] `BrowsingBundle` registered; `browsing.yaml` sets HTTP timeout 30, max redirects 5, `verify_peer: true`; omit cookie dir and UA/Accept; crawler YAML, `CRAWLER_VERIFY_PEER`, fetch CLI, and crawler service bindings gone (stories 5, 7–11)
- [x] In-tree Crawler and Crawler tests deleted with no `ScrapedPage` / `CrawlerClient` adapter; direct `symfony/browser-kit` require dropped (`require-dev` for KernelBrowser); `symfony/http-client` kept (stories 6, 12–13, 35, 46)
- [x] `DataProviderPage` is `html` + `resolvedUrl` with no `isSuccess`/cookies/status; `DataProviderPageFetcher::fetch(string $contextKey, string $url)` injects `BrowsingContextFactory`, opens filesystem cookies + HttpBrowser, maps `Response`, throws `DataProviderFetchException` on empty body, status ≥ 400, or transport failure (stories 14–24)
- [x] HTML callers keep composing `data-provider:…` strings and do not import Browsing (story 25)
- [x] Ninja opens `ninja:flashscore` with HttpClient + `NullCookieProvider`; `x-fsign` per request; 2xx / `allowEmptyBody` / transport wrap stay in the client (stories 26–30)
- [x] Core JS harvest GET opens `core-js:flashscore` on the same stack, no `x-fsign`; fallback and parse failures stay in the extractor (stories 31–33)
- [x] Only `DataProviderPageFetcher`, `FlashScoreNinjaFeedClient`, and `FlashScoreCoreConfigExtractor` import Browsing (story 34)
- [x] DataProvider tests rewritten onto `BrowsingContextFactory` stubs and `DataProviderPage`; standing path documented in typy agent notes (stories 47–49)

## Answer

Typy cutover landed in [`typy`](../../../../typy): path repo `^0.1`, `BrowsingBundle` + [`config/packages/browsing.yaml`](../../../../typy/config/packages/browsing.yaml), in-tree `src/Crawler/` removed. HTML via [`DataProviderPageFetcher`](../../../../typy/src/DataProvider/Application/Service/DataProviderPageFetcher.php); Ninja and Core JS via [`FlashScoreNinjaFeedClient`](../../../../typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php) / [`FlashScoreCoreConfigExtractor`](../../../../typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreCoreConfigExtractor.php) with `NullCookieProvider`. Standing path in [`typy/AGENTS.md`](../../../../typy/AGENTS.md). PHPUnit: 1079 tests OK in `bets` container.
