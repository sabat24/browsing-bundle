# Typy cutover playbook

Type: grilling
Status: resolved
Blocked by: 01, 03

## Question

How does typy adopt Browsing in one cutover: Composer standing path, what is deleted or rewritten (`src/Crawler`, `DataProviderCrawlerPageFetcher`, `DataProviderCrawlerPage`, `bets:crawler:fetch`, YAML, tests), and what stays in typy (Flashscore parsers, feed keys, URL builders, harvest/bootstrap, Messenger)?

Copy the flights/luxmed pattern: `^0.1` from `/opt/browsing-bundle`, gitignored Compose volume, register `BrowsingBundle` by hand. HTML pages today go through `DataProviderCrawlerPageFetcher` (`forSession` + `get` + require non-empty HTML) with ContextKeys like `data-provider:{code}:league:{id}`. Decide whether that fetcher stays as the DataProvider façade (like luxmed `PortalSession`) or callers inject `BrowsingContextFactory`. Ninja and Core JS GET follow [Ninja feed on Browsing](03-ninja-feed-on-browsing.md) (`Transport::HttpClient`, `NullCookieProvider`, ContextKey `ninja:flashscore`, `x-fsign` per request). Pick the Core JS ContextKey here if not already named. `browsing.yaml` for timeout / max redirects / `verify_peer: true` / cookie dir if needed; default UA/Accept from today’s `bets_crawler.yaml` as context headers or YAML. `CRAWLER_VERIFY_PEER` and `bets:crawler:fetch` keep, delete, or replace.

Blocked by [Typy vs v1 gaps](01-typy-vs-v1-gaps.md) and [Ninja feed on Browsing](03-ninja-feed-on-browsing.md). Helper extraction is [Bundle helper surface](05-bundle-helper-surface.md), not this playbook. The answer is the adoption plan the spec needs, not the cutover itself.

This unblocks [Spec lock](06-spec-lock.md).

## Answer

One change, before Packagist. Constraint `^0.1` from standing path. HTML callers use `DataProviderPageFetcher`; Ninja and Core JS GET use `BrowsingContextFactory` + `NullCookieProvider` ([Ninja feed on Browsing](03-ninja-feed-on-browsing.md)). No bundle API hole ([Typy vs v1 gaps](01-typy-vs-v1-gaps.md)). Other helpers are [Bundle helper surface](05-bundle-helper-surface.md). This map does not perform the cutover.

### Composer (committed, until Packagist)

`composer require sabat24/browsing-bundle:^0.1` with a committed path repository at `/opt/browsing-bundle` (`symlink: true`, `options.versions` `0.1.0`). **No** `chrome-php/chrome`. Lock records a path dist. Stay **0.1.0**; if a public contract moves, update flights and luxmed in the same implementation wave.

Gitignored `docker-compose.override.yml` bind-mounts `../symfony/crawler` at `/opt/browsing-bundle:ro` on the `bets` service (copy flights `docker-compose.override.yml.dist`). Committed compose still mounts only typy. `composer require` / `update` write committed `composer.json` / `composer.lock` only.

Drop the direct `symfony/browser-kit` require (only in-tree Crawler and its tests constructed `HttpBrowser`). Keep `symfony/http-client` as the framework component; Ninja/Core JS browsing goes through Browsing, not a second client. After Packagist (1.0, not this map): drop the path repository.

### Delete (no wrapper)

Delete `src/Crawler/` (including `bets:crawler:fetch` — no replacement), `tests/Crawler/`, `config/packages/bets_crawler.yaml`, and Crawler bindings in `services.yaml`. Delete `ScrapedPage`, `CookieData`, `CrawlerClient*`, `SessionKey`, `findElement`. Delete `CRAWLER_VERIFY_PEER`. No adapter that keeps `CrawlerClientInterface` or `ScrapedPage`.

Register `BrowsingBundle` and add `config/packages/browsing.yaml` by hand in the same change.

### Config

```yaml
browsing:
    http:
        timeout: 30
        max_redirects: 5
        verify_peer: true
```

Omit `cookie_dir` (bundle default `var/browsing`). Omit UA/Accept (bundle HTTP header defaults already match today’s `bets_crawler.yaml`). Do not change the bundle default `verify_peer: false`. Do not migrate `var/crawler` files (DataProvider keys with `:` likely never persisted on the old PSR-6 store).

### HTML façade (DataProvider, not Browsing)

Keep a DataProvider façade over Browsing, named for DataProvider so the page type can later sit on a different HTTP stack:

- `DataProviderCrawlerPage` → **`DataProviderPage`** (`html`, `resolvedUrl`). No `isSuccess`, cookies, status, or Browsing types.
- `DataProviderCrawlerPageFetcher` → **`DataProviderPageFetcher`**. Injects `BrowsingContextFactory`. `fetch(string $contextKey, string $url)`: `ContextKey::fromString`, default filesystem cookies, default HttpBrowser, `browse()->get`. Map `Response` → `DataProviderPage`. Throw `DataProviderFetchException` on transport failure, empty body, or `status >= 400`.

Callers keep composing `data-provider:…` strings and do not import `sabat24\Browsing`. Not `DataProviderBrowsingPage`: that would couple the DataProvider model to this bundle.

### Ninja and Core JS

Follow [Ninja feed on Browsing](03-ninja-feed-on-browsing.md):

- Ninja: `open(ContextKey::fromString('ninja:flashscore'), Transport::HttpClient, cookies: $nullCookies)`, `browse()->get` with per-request `x-fsign`. 2xx / empty-body policy stays in `FlashScoreNinjaFeedClient`.
- Core JS: same stack, ContextKey **`core-js:flashscore`**, no `x-fsign`. Fallback GET and parse failures stay in `FlashScoreCoreConfigExtractor`.

### Who imports Browsing

Only `DataProviderPageFetcher`, `FlashScoreNinjaFeedClient`, and `FlashScoreCoreConfigExtractor`.

### Tests

Delete `tests/Crawler`. Rewrite DataProvider fetcher tests onto `BrowsingContextFactory` stubs and `DataProviderPage`. Rewrite Ninja / Core JS / Flashscore provider tests off `HttpBrowser` / `CrawlerClientFactory`. Document standing path in typy `AGENTS.md`. Bundle `NullCookieProvider` coverage waits for spec / `to-ticket`.

### Stay in typy

Flashscore URL builders, feed-key builders, HTML/feed parsers, harvest/bootstrap, Messenger, `DataProviderFetchException` / `FlashscoreFeedFetchException`, `DataProviderPage`.
