# Extractable helpers

Type: research
Status: resolved
Blocked by:

## Question

Which pieces of a typy rewrite onto `BrowsingContextFactory` are **generic browsing** that logistic and/or translator would call, with no Flashscore, Ceneo, or Google Translate knowledge?

The bar: a later cutover would call the same method. DataProvider-shaped code stays in typy. Candidates might include `ScrapedPage` success/error mapping, empty-body checks, query-string merge, cookie-file migration, Ninja `x-fsign` header GET, or nothing already on the bundle.

Primary sources:

- `/home/sabat/projects/typy/src/Crawler` and `DataProviderCrawlerPageFetcher`
- `/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php`
- `/home/sabat/projects/logistic/php/src/Crawler` HTTP transport (not Chrome)
- Bundle public types under `/home/sabat/projects/symfony/crawler/src`
- Luxmed result (cache, not a source of truth): [luxmed extractable helpers](../../luxmed-cutover/issues/02-extractable-helpers.md) extracted none

Write findings to [research/extractable-helpers.md](../research/extractable-helpers.md) with citations. This unblocks [Bundle helper surface](05-bundle-helper-surface.md).

## Answer

No candidate clears the bar. Query merge, cookie sync, per-request headers, HTTP status, and filesystem cookies already live on Browsing (`UrlQueryBuilder` behind `Browse::get`, `ContextCookieSynchronizer`, `HttpBrowse`, `Response::$status`, `FilesystemCookieProvider`). `ScrapedPage` success/error and empty-body checks stay in typy (`DataProviderCrawlerPageFetcher` / Ninja exceptions). Ninja `x-fsign` is Flashscore — call existing `browse()->get` with headers if it moves. Cookie-file import is a one-shot of the old Symfony cache store, not a Browse method (translator has no such store; typy DataProvider `:` keys likely never persisted).

Findings: [research/extractable-helpers.md](../research/extractable-helpers.md).
