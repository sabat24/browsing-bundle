# Typy cutover onto Browsing

Status: ready-for-agent

Assumes locked v1: [Browsing v1](../crawler-spec/spec.md). This spec states typy deltas and the cutover only. It does not rewrite v1 stories.

## Problem Statement

Typy still fetches Flashscore HTML through an in-tree Crawler (HttpBrowser, filesystem cookies, `ScrapedPage`) and fetches Ninja feeds plus harvest Core JS through a second Symfony `HttpClient` stack with no cookies. Flights and luxmed already run on Browsing. Until typy deletes that Crawler and folds both HTTP paths onto one façade, a cookie or HTTP fix in the bundle never reaches DataProvider, and the five-app 1.0 stamp cannot happen.

Flashscore parsers, feed keys, URL builders, harvest/bootstrap, and Messenger belong in typy. The missing step is a whole-typy adoption of the v1 HTTP façade, plus one published helper (`NullCookieProvider`) so cookieless feed GETs do not invent an anonymous BrowsingContext.

## Solution

Typy requires `sabat24/browsing-bundle` `^0.1` from the same standing path flights and luxmed use, registers Browsing by hand, and deletes in-tree Crawler in one change. HTML fetch stays a DataProvider façade (`DataProviderPageFetcher` over `BrowsingContextFactory`, default HttpBrowser and filesystem cookies). Ninja and harvest Core JS GET use `Transport::HttpClient` with published `NullCookieProvider` and required ContextKeys (`ninja:flashscore`, `core-js:flashscore`). Stay on 0.1.0; update flights and luxmed only if a public contract moves. logistic and translator stay later maps.

## User Stories

1. As a typy maintainer, I want to Composer-require `sabat24/browsing-bundle` `^0.1` from a committed path repository at `/opt/browsing-bundle`, so that local Docker can resolve the unpublished package the same way flights and luxmed do.
2. As a local developer, I want a gitignored Compose override on the `bets` service to bind-mount the Browsing checkout at `/opt/browsing-bundle`, so that committed compose still mounts only typy.
3. As a local developer, I want `composer require` / `update` to write only committed `composer.json` / `composer.lock`, so that there is no second lock or overlay hook.
4. As a typy maintainer, I want **not** to require `chrome-php/chrome`, so that an HTTP-only DataProvider app does not pull Chromium.
5. As a typy maintainer, I want `BrowsingBundle` registered and bundle YAML written by hand in the same change, so that cutover does not wait on a Flex recipe.
6. As a typy maintainer, I want in-tree Crawler (clients, factory, `ScrapedPage`, `CookieData`, `SessionKey`, `findElement`, fetch CLI, crawler YAML, crawler tests, crawler service bindings) deleted with no wrapper, so that no second browsing stack remains.
7. As a typy maintainer, I want `bets:crawler:fetch` gone with no replacement, so that debug fetch is not confused with DataProvider browsing.
8. As a typy maintainer, I want `CRAWLER_VERIFY_PEER` deleted, so that crawler-named env does not outlive Crawler.
9. As a typy maintainer, I want `browsing.yaml` to set HTTP timeout 30, max redirects 5, and `verify_peer: true`, so that Flashscore TLS stays strict without changing the bundle default `false`.
10. As a typy maintainer, I want to omit `cookie_dir`, so that HTML BrowsingContexts use the bundle default store and we do not migrate `var/crawler` files.
11. As a typy maintainer, I want to omit UA/Accept in YAML, so that bundle HTTP header defaults remain the single place for the Chrome/131 desktop policy already used today.
12. As a typy maintainer, I want the direct `symfony/browser-kit` require dropped, so that app code does not keep an HTTP client the Crawler used to own.
13. As a typy maintainer, I want `symfony/http-client` kept as the framework component, so that Symfony still has an HTTP client even though Ninja and Core JS browsing go through Browsing.
14. As a typy maintainer, I want `DataProviderCrawlerPage` renamed to `DataProviderPage` (`html`, `resolvedUrl`), so that DataProvider types do not keep a deleted Crawler in their names.
15. As a typy maintainer, I want that DTO to carry no `isSuccess`, cookies, status, or Browsing types, so that we do not resurrect `ScrapedPage` and do not couple DataProvider to this bundle.
16. As a typy maintainer, I want **not** to name it `DataProviderBrowsingPage`, so that the page model can later sit on a different HTTP stack.
17. As a typy maintainer, I want `DataProviderCrawlerPageFetcher` renamed to `DataProviderPageFetcher` injecting `BrowsingContextFactory`, so that HTML identity stays a DataProvider façade over Browsing.
18. As a typy maintainer, I want `fetch(string $contextKey, string $url)` so callers keep composing `data-provider:…` strings and do not import `sabat24\Browsing`.
19. As a typy maintainer, I want the fetcher to wrap `ContextKey::fromString` and open with omitted cookies (filesystem default) and default HttpBrowser, so that HTML pages keep keyed cookie persistence.
20. As a typy maintainer, I want `browse()->get` mapped onto `DataProviderPage`, so that Flashscore providers keep reading HTML and a resolved URL.
21. As a typy maintainer, I want empty-body responses to throw `DataProviderFetchException`, so that parsers never run on an empty page.
22. As a typy maintainer, I want HTTP 4xx and 5xx to throw `DataProviderFetchException`, so that an error document cannot look like a successful fetch (today `ScrapedPage` has no status).
23. As a typy maintainer, I want Browsing transport failure caught at the fetcher and thrown as `DataProviderFetchException`, so that DataProvider callers never see a bundle exception.
24. As a typy maintainer, I want no explicit `saveSession`, so that persist-after-request is the only cookie flush on the HTML path.
25. As a typy maintainer, I want Flashscore competition, results, discover, and harvest HTML callers unchanged except the fetcher type and string keys, so that `data-provider:{code}:league:{id}` and sibling keys stay app-owned.
26. As a typy maintainer, I want `FlashScoreNinjaFeedClient` to inject `BrowsingContextFactory` and `NullCookieProvider`, so that feed GETs share the browsing stack without a cookie jar.
27. As a typy maintainer, I want Ninja to `open` ContextKey `ninja:flashscore` with `Transport::HttpClient` and `NullCookieProvider`, so that every BrowsingContext still has a key.
28. As a typy maintainer, I want `x-fsign` as a per-request header on `browse()->get`, so that `feedSign` stays per DataProvider and is not a context header.
29. As a typy maintainer, I want Ninja to treat only HTTP 2xx as success and to keep `allowEmptyBody` in the client, so that harvest probes and feed fetches keep their current policy.
30. As a typy maintainer, I want Ninja transport failure wrapped as `FlashscoreFeedFetchException`, so that feed callers keep one exception type.
31. As a typy maintainer, I want `FlashScoreCoreConfigExtractor` harvest GET on the same HttpClient + `NullCookieProvider` stack with ContextKey `core-js:flashscore`, so that typy does not keep a second browsing client.
32. As a typy maintainer, I want Core JS to send no `x-fsign`, so that the header stays a Ninja feed concern.
33. As a typy maintainer, I want Core JS fallback URL and parse failures to stay in the extractor, so that Browsing does not absorb harvest policy.
34. As a typy maintainer, I want only `DataProviderPageFetcher`, `FlashScoreNinjaFeedClient`, and `FlashScoreCoreConfigExtractor` to import `sabat24\Browsing`, so that the anti-corruption boundary stays three façades.
35. As a typy maintainer, I want no `HttpBrowser` in app code, so that every DataProvider HTTP request goes through Browsing.
36. As a typy maintainer, I want Flashscore URL builders, feed-key builders, HTML/feed parsers, harvest/bootstrap, and Messenger to stay in typy, so that Browsing does not absorb DataProvider domain.
37. As a bundle maintainer, I want a published `NullCookieProvider` (`getCookies` returns empty, save and clear no-op), so that cookieless HTTP is a Cookie provider, not a nullable ContextKey.
38. As a bundle maintainer, I want ContextKey to stay required and non-empty, so that I cannot open an anonymous BrowsingContext by accident.
39. As a bundle maintainer, I want no `cookies: false` sentinel and no nullable ContextKey, so that `open`’s `cookies:` argument stays `CookieProvider` or omitted.
40. As a bundle maintainer, I want **no** other typy-era helper (`isSuccess`, empty-body, cookie-file importer, second query-merge type, `DataProviderPage`) on Browsing, so that 0.1.0 grows only by `NullCookieProvider`.
41. As a bundle maintainer, I want to stay on 0.1.0, so that typy-era work does not invent a 0.2 bump.
42. As a flights maintainer, I want my `BrowsingContextFactory` / `captureNetwork` call sites untouched unless a public contract actually moves, so that an additive Cookie provider does not force a flights change.
43. As a luxmed maintainer, I want my `PortalSession` / `Auth` call sites untouched unless a public contract actually moves, so that typy-era work does not force a portal change.
44. As a bundle maintainer, I want BrowsingContextFactory tests that `open` with `NullCookieProvider` and `Transport::HttpClient` GETs a local fixture without persisting cookies, so that cookieless HTTP is visible at the seam.
45. As a bundle maintainer, I want those tests to hit a local fixture through `BrowsingContextFactory`, so that we do not copy typy MockHttpClient Crawler tests.
46. As a typy maintainer, I want in-tree Crawler tests deleted, so that a dead stack is not maintained.
47. As a typy maintainer, I want DataProvider fetcher tests rewritten onto `BrowsingContextFactory` stubs and `DataProviderPage`, so that empty body, 4xx/5xx, and transport failure stay proven.
48. As a typy maintainer, I want Ninja and Core JS tests rewritten onto `BrowsingContextFactory` stubs, so that `x-fsign`, 2xx policy, and fallback GET stay proven without `HttpBrowser`.
49. As a typy maintainer, I want standing-path consumption documented in typy agent notes, so that the next developer copies flights’ overlay-then-update steps.
50. As a bundle maintainer, I want Packagist, GitHub send, and 1.0 left for later, so that this cutover does not wait on hosting.
51. As a consuming-app developer after Packagist, I want typy to drop the path repository and require from Packagist, so that deploy matches flights’ 1.0 plan — not this spec.
52. As a logistic / translator maintainer, I want this spec not to cut my app over, so that each consumer remains its own map.

## Implementation Decisions

- v1 HTTP surface covers the HTML path. The only new published type is `NullCookieProvider` implementing `CookieProvider`: get returns an empty list; save and clear do nothing. ContextKey stays required and non-empty. No nullable key, no `cookies: false`, no `isSuccess`, no empty-body helper, no cookie-file importer.
- Version stays **0.1.0**. Additive. Internal refactors flights and luxmed never see do not touch those apps. If a public contract changes, update flights and luxmed in the same implementation wave; do not bump to 0.2. Do not stamp 1.0.
- One change before Packagist: require `^0.1` from path `/opt/browsing-bundle` (`symlink: true`, versions alias `0.1.0`). Gitignored Compose volume on the `bets` service bind-mounts the Browsing checkout there. Chrome extra is not added. After Packagist (later): delete the path repository.
- Delete in-tree Crawler and its tests/CLI/YAML/bindings with no wrapper and no `ScrapedPage` adapter. Drop the direct BrowserKit require. Register `BrowsingBundle` and write bundle YAML by hand.
- Bundle YAML in typy: HTTP timeout 30, max redirects 5, `verify_peer: true`. Omit cookie dir and HTTP headers. Do not change bundle default `verify_peer`. Delete `CRAWLER_VERIFY_PEER`. Do not migrate filesystem cookie files.
- HTML façade stays DataProvider, not Browsing:

```
DataProviderPage(string html, string resolvedUrl)
DataProviderPageFetcher::fetch(string contextKey, string url): DataProviderPage
```

  Open with `ContextKey::fromString`, omitted cookies, default HttpBrowser. Map bundle `Response` onto the page. Throw `DataProviderFetchException` on transport failure, empty body, or status ≥ 400. Persist-after-request only. Callers pass strings such as `data-provider:{code}:league:{id}`.
- Ninja: `open` `ninja:flashscore`, `Transport::HttpClient`, `NullCookieProvider`; per-request `x-fsign`; 2xx and `allowEmptyBody` stay in the client.
- Core JS harvest GET: same stack, ContextKey `core-js:flashscore`, no `x-fsign`; fallback URL and parse failures stay in the extractor.
- Only the fetcher, Ninja client, and Core JS extractor import `sabat24\Browsing`. App code must not construct `HttpBrowser`.
- Stay in typy: Flashscore URL builders, feed-key builders, HTML/feed parsers, harvest/bootstrap, Messenger, DataProvider and Flashscore fetch exceptions, `DataProviderPage`.

## Testing Decisions

A good test exercises **external behaviour at the highest existing seam**, never transport internals or deleted Crawler types.

**Seam 1 — Browsing:** boot the bundle, `BrowsingContextFactory::open`, `browse()->get`, assert on `Response` (status, url, content). Local fixture, never a live Flashscore host. Add coverage that `NullCookieProvider` plus `Transport::HttpClient` returns a body and does not persist cookies (no cookie files for that ContextKey; a second `open` with the filesystem provider must not see Ninja cookies). Prefer extending existing `BrowsingContextFactory` HTTP tests. Do not import typy MockHttpClient Crawler tests.

**Seam 2 — typy DataProvider:** `DataProviderPageFetcher`, `FlashScoreNinjaFeedClient`, `FlashScoreCoreConfigExtractor`. Stub `BrowsingContextFactory` (as flights stubs it). Assert `DataProviderPage` fields, `DataProviderFetchException` on empty body / 4xx / thrown transport error, Ninja `x-fsign` and 2xx policy, Core JS fallback. Delete the in-tree Crawler test suite.

Do not assert cookie-file layout, BrowserKit jar internals, or bundle transport class names from typy.

Prior art: bundle `BrowsingContextFactoryHttpCompletenessTest`; flights Airline callers stub the factory; typy `DataProviderCrawlerPageFetcherTest` is rewritten onto stubs.

### Coverage

Bundle `NullCookieProvider` and typy app rewrites are `to-ticket` after this spec. Rows marked `by-design` are policy. `planned` names are the intended seam tests, not existing methods.

| Story | Rule (one line) | Seam | Test | Status |
|-------|-----------------|------|------|--------|
| 1 | Path require `^0.1` from `/opt/browsing-bundle` | typy Composer | none | documented-only |
| 2 | Gitignored Compose bind-mount checkout on `bets` | typy Docker | none | documented-only |
| 3 | Lock/json only committed files | typy Composer | none | documented-only |
| 4 | No `chrome-php/chrome` in typy | typy Composer | none | documented-only |
| 5 | Hand-register `BrowsingBundle` + YAML | typy app | none | documented-only |
| 6 | Delete in-tree Crawler, no wrapper | typy app | none | documented-only |
| 7 | No `bets:crawler:fetch` | typy app | none | documented-only |
| 8 | Delete `CRAWLER_VERIFY_PEER` | typy env | none | documented-only |
| 9 | `browsing.yaml` timeout/redirects/`verify_peer: true` | typy config | none | documented-only |
| 10 | Omit `cookie_dir` | typy config | none | documented-only |
| 11 | Omit UA/Accept in YAML | typy config | none | documented-only |
| 12 | Drop direct `symfony/browser-kit` | typy Composer | none | documented-only |
| 13 | Keep `symfony/http-client` | typy Composer | none | documented-only |
| 14 | `DataProviderPage` rename | typy DataProvider | DataProviderPageFetcherTest (rewritten) | covered |
| 15 | DTO has no `isSuccess`/cookies/status | typy DataProvider | DataProviderPageFetcherTest | covered |
| 16 | Not `DataProviderBrowsingPage` | typy DataProvider | none | by-design |
| 17 | Fetcher injects `BrowsingContextFactory` | typy DataProvider | DataProviderPageFetcherTest | covered |
| 18 | `fetch(string, string)` | typy DataProvider | DataProviderPageFetcherTest | covered |
| 19 | Open string key, filesystem cookies, HttpBrowser | typy DataProvider | DataProviderPageFetcherTest | covered |
| 20 | Map `Response` → `DataProviderPage` | typy DataProvider | DataProviderPageFetcherTest | covered |
| 21 | Empty body → `DataProviderFetchException` | typy DataProvider | DataProviderPageFetcherTest | covered |
| 22 | Status ≥ 400 → `DataProviderFetchException` | typy DataProvider | DataProviderPageFetcherTest | covered |
| 23 | Transport → `DataProviderFetchException` | typy DataProvider | DataProviderPageFetcherTest | covered |
| 24 | No explicit `saveSession` | typy DataProvider | none | by-design |
| 25 | Callers keep `data-provider:…` strings | typy DataProvider | FlashScoreCompetitionDataProviderTest | covered |
| 26 | Ninja injects factory + `NullCookieProvider` | typy DataProvider | FlashScoreNinjaFeedClientTest | covered |
| 27 | Ninja opens `ninja:flashscore` HttpClient | typy DataProvider | FlashScoreNinjaFeedClientTest | covered |
| 28 | `x-fsign` per request | typy DataProvider | FlashScoreNinjaFeedClientTest | covered |
| 29 | Ninja 2xx / `allowEmptyBody` in client | typy DataProvider | FlashScoreNinjaFeedClientTest | covered |
| 30 | Ninja transport → `FlashscoreFeedFetchException` | typy DataProvider | FlashScoreNinjaFeedClientTest | covered |
| 31 | Core JS opens `core-js:flashscore` | typy DataProvider | FlashScoreCoreConfigExtractorTest | covered |
| 32 | Core JS has no `x-fsign` | typy DataProvider | FlashScoreCoreConfigExtractorTest | covered |
| 33 | Core JS fallback stays in extractor | typy DataProvider | FlashScoreCoreConfigExtractorTest | covered |
| 34 | Only three types import Browsing | typy DataProvider | none | by-design |
| 35 | No `HttpBrowser` in app code | typy app | none | documented-only |
| 36 | Flashscore domain stays in typy | typy app | none | by-design |
| 37 | Published `NullCookieProvider` | BrowsingContextFactory | BrowsingContextFactoryNullCookieProviderTest | covered |
| 38 | ContextKey still required / non-empty | BrowsingContextFactory | existing empty-key test | covered |
| 39 | No `cookies: false` / nullable key | bundle policy | none | by-design |
| 40 | No other typy-era helper | bundle policy | none | by-design |
| 41 | Stay on 0.1.0 | bundle policy | none | by-design |
| 42 | Flights call sites untouched | flights | none | by-design |
| 43 | Luxmed call sites untouched | luxmed | none | by-design |
| 44 | Null cookies + HttpClient GET, no persist | BrowsingContextFactory | BrowsingContextFactoryNullCookieProviderTest | covered |
| 45 | Those tests via factory + local fixture | BrowsingContextFactory | same as 44 | covered |
| 46 | Delete in-tree Crawler tests | typy tests | none | documented-only |
| 47 | Fetcher tests on stubs + `DataProviderPage` | typy DataProvider | DataProviderPageFetcherTest | covered |
| 48 | Ninja / Core JS tests on stubs | typy DataProvider | FlashScoreNinjaFeedClientTest, FlashscoreCoreConfigExtractorTest | covered |
| 49 | Standing path in typy AGENTS.md | typy docs | none | covered |
| 50 | Packagist / 1.0 deferred | bundle policy | none | by-design |
| 51 | Drop path repo after Packagist | typy Composer | none | documented-only |
| 52 | logistic/translator not this spec | scope | none | by-design |

## Out of Scope

- Nullable ContextKey, `cookies: false`, `isSuccess`, empty-body helper, cookie-file importer, `Cookie::fromString`, `saveSession`.
- Chrome, network-body capture, Bot prevention changes, identity port.
- Changing bundle default `verify_peer`.
- Packagist / GitHub send / 1.0 stamp.
- Cutover of logistic or translator.
- Flashscore site parsers, feed-key builders, URL builders, harvest/bootstrap orchestration, Messenger.
- Rewriting locked v1 stories (pointer only).
- Migrating leftover filesystem cookie files.
- Performing the PHP cutover or creating implementation tickets on this map (`to-ticket` later).

## Further Notes

- Language: [GLOSSARY.md](../../GLOSSARY.md). ContextKey `data-provider:…` / `ninja:flashscore` / `core-js:flashscore` is not a User. `DataProviderPage` is DataProvider, not Browsing. `DataProviderPageFetcher` is the typy HTML façade over a BrowsingContext.
- Architecture: ADR 0001, ADR 0002, ADR 0003. v1 contract: [crawler-spec/spec.md](../crawler-spec/spec.md). Playbook: [Typy cutover playbook](issues/04-typy-cutover-playbook.md). Ninja: [Ninja feed on Browsing](issues/03-ninja-feed-on-browsing.md). Helpers: [Bundle helper surface](issues/05-bundle-helper-surface.md) (`NullCookieProvider` only).
- Implementation is `to-ticket` after this lock. This spec does not perform the cutover.
