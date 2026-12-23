# 18: Logistic whole cutover

**What to build:** Logistic adopts Browsing in one change: `^0.1` from the standing path with the Chrome extra, in-tree Crawler gone, Ceneo product GET and remaining-offers HTTP on `WebProductOffersContentProvider` over `BrowsingContextFactory`. Remaining-offers regex, XHR headers, and Scrapper stay in logistic. No wrapper keeps `ScrapedPage` or `CrawlerClient`.

**Blocked by:** 12 OpenOptions on Browsing, 14 Named persistent Chrome and Cookie provider, 15 Identity provider

**Status:** resolved

- [x] `composer require sabat24/browsing-bundle:^0.1` with committed path `/opt/browsing-bundle`; keep `chrome-php/chrome`; gitignored Compose volume on `logistic` bind-mounts the Browsing checkout; lock records path dist (stories 66–69, 71)
- [x] Direct `symfony/browser-kit` require dropped; `BrowsingBundle` registered; `browsing.yaml` sets HTTP timeout 30, max redirects 5, `verify_peer: true`, Ceneo UA/Accept/Accept-Language, delay 3000–8000, cooldown 1000, Chrome timeout 60000; omit cookie dir; test env zeroes delays; `CRAWLER_VERIFY_PEER` gone (stories 70, 72, 75–79)
- [x] In-tree Crawler, crawler tests, fetch CLI, test-scraper CLI/controller, and crawler YAML deleted with no `ScrapedPage` / `SessionKey` adapter; `var/crawler` not migrated (stories 73–74, 80, 88)
- [x] `WebProductOffersContentProvider` injects `BrowsingContextFactory` and still returns concatenated HTML; it is the only logistic type that imports Browsing (stories 81–82)
- [x] Each `getProductOffers` opens ContextKey `ceneo` with HttpBrowser default, named-persistent lifecycle, and `FilesystemIdentityProvider` on that `open` (cookies omitted, identity not global) (story 83)
- [x] Product page is `browse()->get($url, transport: Chrome)`; remaining-offers is `browse()->get` of the Ceneo origin plus regex path with Referer / `X-Requested-With` / Accept; no Base URL on `open` (stories 84–85)
- [x] Transport failure and `status >= 400` throw Scrapper-owned `CeneoFetchException` (story 86)
- [x] Remaining-offers regex, HTML concatenate, XHR header policy, Ceneo origin, ContextKey string `ceneo`, and `CeneoFetchException` stay in logistic; Scrapper is not renamed (stories 87, 90)
- [x] `ProductOffersTest` rewritten onto `BrowsingContextFactory` stubs; standing path documented in a new logistic `AGENTS.md` (stories 88–89)

## Answer

Logistic is on Browsing `^0.1` from `/opt/browsing-bundle` (path dist in lock, Chrome extra kept, BrowserKit dropped). In-tree Crawler, fetch/test-scraper CLI, and crawler YAML are gone. `WebProductOffersContentProvider` is the only Browsing import: each `getProductOffers` opens ContextKey `ceneo` with HttpBrowser + named-persistent + `FilesystemIdentityProvider` on that `open`, Chrome GET for the product page, HttpBrowser remaining-offers, `CeneoFetchException` on transport failure and `status >= 400`. Standing path is in logistic `AGENTS.md`. Work is uncommitted in `logistic/php` on `feature/ceneo-product-parser`.
