# Logistic cutover playbook

Type: grilling
Status: resolved
Blocked by: 01, 04, 05

## Question

How does logistic adopt Browsing in one cutover: Composer standing path plus Chrome extra, what is deleted or rewritten (`src/Crawler`, Ceneo drivers, identity, CLI, YAML, tests), and what stays in logistic (Ceneo parsers, remaining-offers regex, Messenger, Scrapper orchestration)?

Copy the flights/luxmed/typy standing path (`^0.1` from `/opt/browsing-bundle`, gitignored Compose volume, register `BrowsingBundle` by hand). Require `chrome-php/chrome`. Delete in-tree Crawler with no wrapper. Ceneo drivers rewrite onto `BrowsingContextFactory`. Pin is **0.1.0** ([Semver for Chrome-lifecycle growth](10-semver-for-chrome-lifecycle-growth.md)).

Blocked by [Logistic vs v1 gaps](01-logistic-vs-v1-gaps.md), [Chrome lifecycle surface](04-chrome-lifecycle-surface.md), and [Chrome cookie sync and identity port](05-chrome-cookie-sync-and-identity-port.md). Helpers are [Bundle helper surface](09-bundle-helper-surface.md), not this playbook. The answer is the adoption plan the later spec needs, not the cutover itself.

## Answer

Later implementation wave: grow Browsing first ([Chrome lifecycle surface](04-chrome-lifecycle-surface.md), [Chrome cookie sync and identity port](05-chrome-cookie-sync-and-identity-port.md)), then **one** logistic change. Constraint `^0.1` from standing path; pin **0.1.0** ([Semver for Chrome-lifecycle growth](10-semver-for-chrome-lifecycle-growth.md)). Callers use `BrowsingContextFactory` / `browse()`. No proven v1 hole ([Logistic vs v1 gaps](01-logistic-vs-v1-gaps.md)). Helpers are [Bundle helper surface](09-bundle-helper-surface.md). This map does not perform the cutover. After Crawler is gone, **Browsing is the only request and cookie stack** — no in-tree cookie store, identity JSON, Chrome transport, flock, or cookie sync.

### Composer (committed, until Packagist)

`composer require sabat24/browsing-bundle:^0.1` with a committed path repository at `/opt/browsing-bundle` (`symlink: true`, `options.versions` `0.1.0`). **Keep** the existing direct `chrome-php/chrome` require (bundle suggest). Lock records a path dist. Pin: [Semver for Chrome-lifecycle growth](10-semver-for-chrome-lifecycle-growth.md). If a public contract moves, update flights / luxmed / typy in the same implementation wave.

Gitignored `docker-compose.override.yml` bind-mounts `../../symfony/crawler` at `/opt/browsing-bundle:ro` on the `logistic` service (copy flights `docker-compose.override.yml.dist`; logistic lives in `php/`). Committed compose still mounts only the app. `composer require` / `update` write committed `composer.json` / `composer.lock` only. Chromium and `CHROME_PATH=/usr/bin/chromium` already exist in the image.

Drop the direct `symfony/browser-kit` require (only in-tree Crawler used it). Keep `symfony/http-client` as the framework component. After Packagist (1.0, not this map): drop the path repository.

### Delete (no wrapper)

Delete `src/Crawler/` (including `app:crawler:fetch`, `app:test-scraper`, `TestScraperController` — no replacement), `tests/PhpUnit/Crawler/`, `config/packages/crawler.yaml`, `config/packages/test/crawler.yaml`, `config/routes/crawler.yaml`, the `crawler:` include in `routes.yaml`, and Crawler bindings in `services.yaml`. Delete `CRAWLER_VERIFY_PEER`. No adapter that keeps `CrawlerClientInterface`, `ScrapedPage`, `SessionKey`, or `CrawlerException`.

Register `BrowsingBundle` and add `config/packages/browsing.yaml` by hand in the same change.

### Config

```yaml
browsing:
    http:
        timeout: 30
        max_redirects: 5
        verify_peer: true
        headers:
            User-Agent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36'
            Accept: 'text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8'
            Accept-Language: 'pl-PL,pl;q=0.9,en;q=0.8'
    bot_prevention:
        delay_min_ms: 3000
        delay_max_ms: 8000
        chrome_cooldown_ms: 1000
    chrome:
        timeout_ms: 60000
```

Omit `cookie_dir` (bundle default `var/browsing`). Do not change the bundle default `verify_peer: false`. Keep `CHROME_PATH`. Test env zeroes delays/cooldown (`config/packages/test/browsing.yaml`). Do not migrate `var/crawler` cookies, identity JSON, or Chrome profiles — in-tree stores are not the bundle Cookie provider or Identity provider; Ceneo starts fresh. First Identity-provider create seeds from YAML UA and then sticks.

### Ceneo driver (rewrite onto the factory)

Keep **`WebProductOffersContentProvider`** as the Scrapper façade. It injects `BrowsingContextFactory` and still returns concatenated HTML. Only this class imports `sabat24\Browsing`. No extra Browsing-named type.

Each `getProductOffers`:

- `open(ContextKey::fromString('ceneo'), new OpenOptions(transport: Transport::HttpBrowser, lifecycle: ChromeLifecycle::NamedPersistent, identity: $filesystemIdentity))` — cookies omitted (filesystem default); Identity provider bound on that `open`, not globally. Names: [Bundle helper surface](09-bundle-helper-surface.md).
- Product page: `browse()->get($url, transport: Chrome)`.
- Remaining-offers: `browse()->get` of `https://www.ceneo.pl/` + regex path, with today’s Referer / `X-Requested-With` / Accept. Omit `baseUrl` on `open`.
- Throw Scrapper-owned **`CeneoFetchException`** on transport failure and on `status >= 400`.

Named-persistent Chrome restore/persist is the bundle Cookie provider ([Chrome cookie sync and identity port](05-chrome-cookie-sync-and-identity-port.md)); the driver does not sync cookies.

### Tests

Delete `tests/PhpUnit/Crawler`. Rewrite `ProductOffersTest` onto `BrowsingContextFactory` stubs (regex fixtures stay). Document standing path in a new logistic `AGENTS.md`.

### Stay in logistic

Remaining-offers regex, HTML concatenate, XHR header policy, Ceneo origin, ContextKey string `ceneo`, `CeneoFetchException`. This checkout has no Messenger and no other Scrapper driver; any later scrape orchestration stays in logistic, not Browsing. Do not rename Scrapper on this cutover.
