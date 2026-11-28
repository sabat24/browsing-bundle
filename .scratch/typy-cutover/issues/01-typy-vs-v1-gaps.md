# Typy vs v1 gaps

Type: research
Status: resolved
Blocked by:

## Question

What remaining holes does typy **production** browsing have versus the locked v1 HTTP surface (`BrowsingContextFactory::open`, filesystem Cookie provider, context and per-request headers, Base URL, `browse()->get` / `post`, persist-after-request, 4xx as `Response`, transport failure throws)?

Treat **two** production HTTP paths:

1. In-tree Crawler / `DataProviderCrawlerPageFetcher`: keyed HttpBrowser GET, filesystem cookies, `ScrapedPage` success/error, empty-body rejection, `bets:crawler:fetch`.
2. `FlashScoreNinjaFeedClient`: Symfony `HttpClient` GET with `x-fsign`, 2xx check, no cookies, no ContextKey.

Charting already leans rewrite-only for the HTML path. Record evidence so we do not invent APIs. Separate: (1) expressible on v1 with an app rewrite, (2) a proven bundle hole, (3) deferred v1 capabilities typy does not need, (4) site-specific pieces that stay in typy. For Ninja, say whether v1 `Transport::HttpClient` plus headers is enough, and what costs a ContextKey + cookie persist + Bot prevention would impose on a stateless feed GET.

Primary sources:

- `/home/sabat/projects/typy/src/Crawler`
- `/home/sabat/projects/typy/src/DataProvider/Application/Service/DataProviderCrawlerPageFetcher.php`
- `/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/FlashScoreNinjaFeedClient.php`
- `/home/sabat/projects/typy/src/DataProvider/Infrastructure/Flashscore/HttpFlashscoreFeedSource.php`
- `/home/sabat/projects/typy/config/packages/bets_crawler.yaml`
- `/home/sabat/projects/symfony/crawler` published types and `BrowsingContextFactoryHttpCompletenessTest` (and HttpClient coverage)
- Locked v1: [crawler-spec/spec.md](../../crawler-spec/spec.md)

Write findings to [research/typy-vs-v1-gaps.md](../research/typy-vs-v1-gaps.md) with citations. This unblocks [Ninja feed on Browsing](03-ninja-feed-on-browsing.md) and [Typy cutover playbook](04-typy-cutover-playbook.md).

## Answer

No proven bundle hole. HTML fetch is rewrite-only onto `BrowsingContextFactory::open` + HttpBrowser + filesystem cookies + `browse()->get`; map `ScrapedPage` / empty-body / transport catch in typy. Ninja is already a one-header HttpClient GET: v1 `Transport::HttpClient` plus per-request `x-fsign` is enough; a ContextKey would add cookie restore/persist, default UA/Accept, and global Bot delay (0 unless configured) to a currently stateless feed. Site parsers, URL/feed-key builders, and harvest stay in typy.

Findings: [research/typy-vs-v1-gaps.md](../research/typy-vs-v1-gaps.md).
