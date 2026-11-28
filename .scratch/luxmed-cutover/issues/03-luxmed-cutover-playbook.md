# Luxmed cutover playbook

Type: grilling
Status: resolved
Blocked by: 01

## Question

How does luxmed adopt Browsing in one cutover: Composer standing path, what is deleted or rewritten (`src/Crawler`, `PortalSession`, `Auth`, `UserTokenCookieProvider`, `PortalCredentialsVerifier`, CLI, YAML, tests), and what stays in luxmed (portal JSON, token store, watches, Messenger, `MobileDeviceIdentity`)?

Copy the flights pattern: `^0.1` from `/opt/browsing-bundle`, gitignored Compose volume, register `BrowsingBundle` by hand. Keep `PortalSession` as the app façade injecting `SessionFactory`. Delete `luxmed:crawler:fetch`. `verify-{uuid}` uses default filesystem cookies. `browsing.yaml` for timeout / max redirects / `verify_peer: true` / cookie dir if needed; mobile headers on `open(headers:)`.

Blocked by [Luxmed vs v1 gaps](01-luxmed-vs-v1-gaps.md). Helper extraction is [Bundle helper surface](04-bundle-helper-surface.md), not this playbook. The answer is the adoption plan the spec needs, not the cutover itself.

This unblocks [Spec lock](05-spec-lock.md).

## Answer

One change, before Packagist. Constraint `^0.1` from standing path. Callers use v1 `SessionFactory` / `browse()`. No bundle API hole ([Luxmed vs v1 gaps](01-luxmed-vs-v1-gaps.md)). Helpers are [Bundle helper surface](04-bundle-helper-surface.md). This map does not perform the cutover.

### Composer (committed, until Packagist)

`composer require sabat24/browsing-bundle:^0.1` with a committed path repository at `/opt/browsing-bundle` (`symlink: true`, `options.versions` `0.1.0`). **No** `chrome-php/chrome`. Lock records a path dist. Stay **0.1.0**; if a public contract moves, update flights in the same implementation wave.

Gitignored `docker-compose.override.yml` bind-mounts `../symfony/crawler` at `/opt/browsing-bundle:ro` (copy flights `docker-compose.override.yml.dist`). Committed compose still mounts only the app. `composer require` / `update` write committed `composer.json` / `composer.lock` only.

Keep a **direct** `symfony/browser-kit` require **only** for `Cookie::fromString` / `__toString()` in `UserTokenCookieProvider` (see Cookie port). App code never constructs `HttpBrowser` or uses BrowserKit as an HTTP client. After Packagist (1.0, not this map): drop the path repository.

### Delete (no wrapper)

Delete `src/Crawler/` (including `luxmed:crawler:fetch` — no replacement), `tests/Crawler/`, `config/packages/luxmed_crawler.yaml`, and Crawler bindings in `services.yaml`. Delete `ScrapedPage`, `CookieData`, `CrawlerClient*`, executor registry, chrome hint. Delete `CRAWLER_VERIFY_PEER`. No adapter that keeps `CrawlerClientInterface` or `ScrapedPage`.

Register `BrowsingBundle` and add `config/packages/browsing.yaml` by hand in the same change.

### Config

```yaml
browsing:
    http:
        timeout: 30
        max_redirects: 5
        verify_peer: true
```

Omit `cookie_dir` (bundle default `var/browsing`). Do not change the bundle default `verify_peer: false`. Mobile headers stay on `open(headers:)`, not YAML. Do not migrate `var/crawler` files (verify sessions are throwaway; portal cookies live on the token row).

### Callers (rewrite onto the façade)

Keep **`PortalSession`** as the luxmed façade. It injects `SessionFactoryInterface`, `open`s `user-{id}` with `UserTokenCookieProvider`, `MobileClientHeaders`, optional `baseUrl` `https://portalpacjenta.luxmed.pl`. `Auth` takes the opened `Session` (or `browse()`), not `CrawlerClientInterface`: `browse()->post` token form, `browse()->get` LogInToApp. Drop `saveSession` (persist-after-request).

**`PortalHttpResponse`** (Client, not Browsing): `status`, `url`, `content`. `PortalSession::get` maps bundle `Response` → this DTO. `LuxmedApi` and `PortalErrorSnapshotFactory` take `PortalHttpResponse`. No `isSuccess`, cookies, or `crawlerError` on the DTO. Only `PortalSession` and `Auth` import `sabat24\Browsing`.

HTTP 4xx/5xx stay on the DTO; `LuxmedApi::handleErrors` branches on `status >= 400`. Transport failure: `PortalSession` / `Auth` catch browsing transport exceptions and throw `PortalFailure` `Unreachable`. Do not rebuild a status-`0` page. Snapshot `crawlerError` remains for JSON parse failures only.

`PortalCredentialsVerifier` `open`s `verify-{uuid}` with omitted cookies (filesystem default) and mobile headers.

### Cookie port

`UserTokenCookieProvider` implements bundle `CookieProvider` with bundle `Cookie`. `clearCookies` accepts `?string $domain`. Mapping stays in that class.

**BrowserKit exception (Q11):** stored token cookies are already BrowserKit `Cookie::__toString()` strings. A hand-rolled Set-Cookie parser would risk breaking live portal sessions. Use `Symfony\Component\BrowserKit\Cookie` **only** to parse those strings (`fromString` + portal base URL) and to serialize on save (`__toString()`). That is not a second browsing stack. Do not add `Cookie::fromString` to Browsing ([Extractable helpers](02-extractable-helpers.md)).

### Tests

Delete `tests/Crawler`. On the **bundle**, add SessionFactory coverage for HTTP **5xx as `Response`** (story 28) and **query merge/override** (existing URL query + extra params). Rewrite luxmed Client tests (`Auth`, verifier, `LuxmedApi`, snapshot factory, `UserTokenCookieProvider`) onto `SessionFactory` stubs and `PortalHttpResponse`. Update `docs/portal-failures.md`. Document standing path in luxmed `AGENTS.md`.

### Stay in luxmed

Portal JSON / `LuxmedApi`, token store, `MobileDeviceIdentity` / `MobileClientHeaders`, watches, Messenger, catalog sync, `MobileAppVersionFetcher` (raw HttpClient to app stores — not Browsing), portal URLs and token form fields.
