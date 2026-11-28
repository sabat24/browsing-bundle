# Extractable helpers

Type: research
Status: resolved
Blocked by:

## Question

Which pieces of a luxmed rewrite onto `SessionFactory` are **generic browsing** that typy and/or logistic HTTP crawlers would call, with no portal, Luxmed, Flashscore, or Ceneo knowledge?

The bar: a later cutover would call the same method. Portal-shaped code stays in luxmed `PortalSession`. Candidates might include Cookie construction from Set-Cookie / BrowserKit cookies, header-merge helpers (if not already on the Session), or nothing.

Primary sources:

- `/home/sabat/projects/luxmed/src/Client/PortalSession.php`, `Auth.php`, `UserTokenCookieProvider.php`, `MobileClientHeaders.php`
- `/home/sabat/projects/typy/src/Crawler` production HTTP path (`DataProviderCrawlerPageFetcher` and factory)
- `/home/sabat/projects/logistic/php/src/Crawler` HTTP transport (not Chrome)
- Bundle public types under `/home/sabat/projects/symfony/crawler/src`

Write findings to [research/extractable-helpers.md](../research/extractable-helpers.md) with citations. This unblocks [Bundle helper surface](04-bundle-helper-surface.md).

## Answer

No candidate clears the bar. Cookie mapping, header→server params, session headers, cookie-provider override, and GET/POST already live on Browsing (`CookieMapper`, `SessionCookieSynchronizer`, `HttpHeaderServerParameters`, `SessionFactory::open`, `Browse`). Typy production HTTP is GET-only with default sessions; logistic HTTP uses its own synchronizer and client-level headers. `Cookie::fromString` is portal token storage — stays in luxmed `UserTokenCookieProvider`. Recommendation for [Bundle helper surface](04-bundle-helper-surface.md): add nothing from luxmed.

Findings: [research/extractable-helpers.md](../research/extractable-helpers.md).
