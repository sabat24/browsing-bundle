# Browsing v1 (`sabat24/browsing-bundle`)

Status: ready-for-agent

## Problem Statement

Five personal Symfony apps each carry their own site-browsing stack: a BrowsingContext keyed by a string, filesystem cookies, HttpBrowser GETs, and — in three of them — a different Chrome lifecycle. Flights in particular has two stacks (HTTP Crawler plus Airline Chrome capture) that a maintainer must keep in sync by hand. There is no shared package, so a cookie or capture fix in one app never reaches the others, and a whole-flights cutover has nowhere to land.

Site-specific parsers (Wizzair timetable JSON, Flashscore HTML, Luxmed portal DTOs, Ceneo remaining-offers regex, Google Translate UI) belong in those apps. The missing product is the generic browsing tool: isolate a BrowsingContext, drive a site, and read generic structure from that context.

## Solution

Publish **Browsing** as `sabat24/browsing-bundle` (MIT, Packagist.org). One bounded context. The consumer injects `BrowsingContextFactory`, opens a BrowsingContext by key, and acts through the browse façade or reads through the scrape façade. v1 ships three transports (HttpClient, HttpBrowser, Chrome as a Composer extra), cookie persistence with a pluggable provider, GET/POST on HTTP, ephemeral cookieless Chrome with network-body capture, and configurable Bot prevention.

Flights then requires `^0.1` from a committed path repository (Packagist at 1.0), deletes its in-tree Crawler and Airline Chrome capture, and rewrites callers onto `BrowsingContextFactory` / `captureNetwork`. Other apps stay on their in-tree stacks until later cutovers; v1 BrowsingContext/Chrome/request types must not block those later capabilities.

## User Stories

1. As a consuming-app developer, I want to Composer-require `sabat24/browsing-bundle` from Packagist.org, so that my Dockerized Symfony app needs no private registry and no `COMPOSER_AUTH`.
2. As a consuming-app developer, I want the package typed as `symfony-bundle`, so that Flex registers `sabat24\Browsing\BrowsingBundle` from PSR-4 without a Flex recipe.
3. As a consuming-app developer, I want PHP types under `sabat24\Browsing\`, so that one namespace is the published surface.
4. As a consuming-app developer, I want to inject `BrowsingContextFactory` and call `open` with a ContextKey, so that every browsing identity is isolated by that key.
5. As a consuming-app developer, I want an empty ContextKey to be rejected, so that I cannot open an anonymous BrowsingContext by accident.
6. As a consuming-app developer, I want every BrowsingContext to have a key — including cookieless Chrome — so that logging and cookie-port identity stay one concept.
7. As a consuming-app developer, I want omitted transport and cookie arguments to use bundle defaults, so that the common HTTP path is one line.
8. As a consuming-app developer, I want to set the BrowsingContext’s default Transport at `open`, so that a Chrome-only or HTTP-only BrowsingContext does not repeat the choice on every call.
9. As a consuming-app developer, I want a per-request Transport override, so that one BrowsingContext can GET via HTTP then override to Chrome without opening a second BrowsingContext.
10. As a consuming-app developer, I want a request without an override to use the BrowsingContext default again, so that an override does not stick.
11. As a consuming-app developer, I want the bundle not to guess Transport from the URL, so that transport choice stays explicit.
12. As a consuming-app developer, I want optional context headers at `open`, so that a mobile client or Accept policy applies to every request in that BrowsingContext.
13. As a consuming-app developer, I want per-request headers to merge over context headers, so that Authorization on one GET does not require a new BrowsingContext.
14. As a consuming-app developer, I want an optional Base URL on the BrowsingContext, so that relative paths in a portal API resolve against one origin.
15. As a consuming-app developer, I want an absolute request URL to ignore Base URL, so that I can still hit a third-party host from the same BrowsingContext.
16. As a consuming-app developer, I want a relative URL without a Base URL to throw, so that a misconfigured BrowsingContext fails closed.
17. As a consuming-app developer, I want `$context->browse()` for acts and `$context->scrape()` for generic reads, so that I am not handed a twenty-method god client or two injected services.
18. As a consuming-app developer, I want `browse()->get` on HttpClient, HttpBrowser, and Chrome, so that all three transports can fetch a body.
19. As a consuming-app developer, I want `browse()->get` to accept query parameters, so that I do not hand-build query strings.
20. As a consuming-app developer, I want `browse()->post` on HttpClient and HttpBrowser, so that a token form post works without Chrome.
21. As a consuming-app developer, I want `browse()->post` on Chrome to throw rather than silently use HTTP, so that v1 does not hide a missing Chrome POST.
22. As a consuming-app developer, I want `browse()->request(Request)` for a generic method/URL/query/headers/body, so that callers who already build a Request object are not forced through get/post helpers.
23. As a consuming-app developer, I want `Request::get` and `Request::post` helpers, so that a Request is cheap to construct.
24. As a consuming-app developer, I want HTTP User-Agent to be an ordinary header, so that I do not have two ways to set it on HttpClient/HttpBrowser.
25. As a consuming-app developer, I want `userAgent:` on a Chrome GET or `request` to set the Chrome launch UA, so that flights can pass a random UA per capture.
26. As a consuming-app developer, I want `userAgent:` on HttpClient or HttpBrowser to throw, so that HTTP UA cannot drift into a Chrome-only argument.
27. As a consuming-app developer, I want a `Response` with status, final URL, content, and cookies, so that I can branch on HTTP status without a parallel success/error flag.
28. As a consuming-app developer, I want HTTP 4xx and 5xx to return a `Response` with that status, so that a portal 401 is data, not an exception.
29. As a consuming-app developer, I want transport failure (timeout, Chrome crash, no keep match) to throw, so that I do not inspect a half-filled Response for those cases.
30. As a consuming-app developer, I want HttpClient and HttpBrowser to restore cookies before a request and persist them after, including related-domain load, so that a login cookie on a parent domain is sent to a subdomain.
31. As a consuming-app developer, I want the filesystem Cookie provider as the bundle default, so that I need no cookie wiring for a CLI `--context` key.
32. As a consuming-app developer, I want to bind a CookieProvider globally, so that every `open()` in the app uses my store unless I override.
33. As a consuming-app developer, I want to pass `cookies:` on one `open()`, so that a portal BrowsingContext can use token-backed cookies while a verify BrowsingContext keeps the filesystem default.
34. As a consuming-app developer, I want `$context->clear()` with no domain to wipe the whole BrowsingContext, so that a CLI `--clear` flag has a one-call meaning.
35. As a consuming-app developer, I want `$context->clear($domain)` to wipe one domain, so that I can drop portal cookies without dropping others.
36. As a consuming-app developer, I want v1 Chrome to be cookieless (cookie port not wired), so that ephemeral Airline capture cannot accidentally share HTTP cookies.
37. As a consuming-app developer, I want `scrape()->captureNetwork($url, keep:)` to Chrome-GET the page, wait for navigation, and return the first network body whose URL passes `keep`, so that a timetable XHR is one call.
38. As a consuming-app developer, I want capture `Response` content and URL to be the matched network request, not the search page HTML, so that I parse JSON rather than a shell page.
39. As a consuming-app developer, I want page HTML to come from `browse()->get()->content`, so that scrape is not a second way to read the document.
40. As a consuming-app developer, I want only matching network bodies fetched, so that capture does not download every XHR on the page.
41. As a consuming-app developer, I want `keep` to be a required `callable(string $url): bool`, so that capture cannot run with a missing filter.
42. As a consuming-app developer, I want `NetworkKeep::contains($needle)` as the v1 helper, so that Wizzair `timetableV2` / `asset/map` stay app needles on a generic predicate.
43. As a consuming-app developer, I want to pass a custom Closure as `keep`, so that I am not limited to substring match.
44. As a consuming-app developer, I want capture with no match to throw, so that an empty or wrong needle fails closed.
45. As a consuming-app developer, I want the ephemeral Chrome profile closed before capture returns, so that `/tmp` profiles do not accumulate across Messenger jobs.
46. As a consuming-app developer, I want optional `userAgent:` on `captureNetwork`, so that the same random-UA path as Chrome GET is available on scrape.
47. As a consuming-app developer, I want Bot prevention to insert a random delay before each request when min/max are configured, so that a site sees spaced traffic.
48. As a consuming-app developer, I want Bot prevention delay defaulting to 0, so that tests and tight CLIs are not slowed unless I opt in.
49. As a consuming-app developer, I want a cooldown after Chrome close, so that flights’ post-close pause is bundle policy rather than scraper code.
50. As a consuming-app developer, I want a post-navigation scroll on Chrome, so that the humanizing step flights already does is not reimplemented in the app.
51. As a consuming-app developer, I want Bot prevention to be configurable numbers, not a strategy port, so that v1 stays a small interface.
52. As a consuming-app developer, I want default HTTP UA/Accept, timeout, max redirects, and verify_peer on the bundle, so that I match the options the five apps already use.
53. As a consuming-app developer, I want Chrome binary, flags, and headless as transport defaults, including stealth flags, so that Airline capture works without copying flag lists.
54. As a consuming-app developer, I want `CHROME_PATH` to remain an application env, so that MyDevil and Docker each point at their own Chromium.
55. As a consuming-app developer, I want `chrome-php/chrome` to be a Composer suggest, not a hard require, so that an HTTP-only app does not pull Chromium libraries.
56. As a consuming-app developer, I want the bundle to autoload when `chrome-php/chrome` is absent, so that HttpClient/HttpBrowser work in an app that never required Chrome.
57. As a consuming-app developer, I want Composer to print the Chrome suggest after install, and the README to document the extra, so that I know how to enable capture.
58. As a consuming-app developer, I want no `browsing.yaml` required, so that Extension defaults (cookie dir, Bot prevention 0, HTTP timeouts, `CHROME_PATH`) are enough to boot.
59. As a consuming-app developer, I want to override those defaults in YAML when I need to, so that production pacing and cookie dir are still app-owned.
60. As a consuming-app developer, I want CSS/XPath, wait-for-selector, click, type, keyboard, public wait-for-navigation, clipboard, named persistent Chrome, long-lived/headful Chrome, Chrome cookie sync, Chrome POST, identity port, explicit `saveSession`, `clearAllCookies`, and a Bot-prevention override port **not** implemented in v1, so that the v1 interface stays the locked façade rather than a preview of later methods.
61. As a consuming-app developer, I want v1 BrowsingContext, Transport, Request, and Chrome types shaped so those later capabilities can be added without painting me into a corner, so that typy/luxmed/logistic/translator cutovers remain possible.
62. As a consuming-app developer, I want site parsers, site locators, origin permission grants, Messenger scrape planning, daily budgets, shuffle, retry backoff, and User-as-a-bundle-concept to stay out of this product, so that Browsing does not become an app framework.
63. As a flights maintainer, I want to `composer require sabat24/browsing-bundle` from Packagist with Chrome enabled, so that deploy, CI, and MyDevil never see a path package.
64. As a flights maintainer, I want committed `composer.json` / `composer.lock` to record only the Packagist tag at `^0.1`, so that production pins a real version.
65. As a flights maintainer, I want to delete `src/Crawler` (including `flights:crawler:fetch` with no replacement), `ChromeBrowserSession`, `BrowserSessionInterface`, `tests/Crawler`, and `flights_crawler.yaml` in the same change, so that no in-tree browsing remains.
66. As a flights maintainer, I want no adapter that keeps `captureJsonResponse($url, $urlPattern)`, so that callers move onto `captureNetwork` rather than wrapping the old name.
67. As a flights maintainer, I want to register `BrowsingBundle` and write bundle YAML by hand in that same change, so that cutover does not wait on a Flex recipe.
68. As a flights maintainer, I want `WizzairTimetableScraper`, `SyncAirlineNetworkHandler`, and `ProbeTimetableLimitsConsoleCommand` to inject `BrowsingContextFactory`, open `ContextKey::fromString('wizzair')` with `Transport::Chrome`, and `scrape()->captureNetwork` with `NetworkKeep::contains`, so that Airline capture is the public façade.
69. As a flights maintainer, I want needles `timetableV2` and `asset/map` to stay in flights, so that site-specific URL fragments are not bundle knowledge.
70. As a flights maintainer, I want `WizzairTimetableResponseParser`, `WizzairNetworkMapParser`, `WizzairSearchUrlBuilder`, `WizzairTimetableScraper`, `AirlineScraperRegistry`, Search planner / work items, Messenger, alerts, scrape delay/budget/shuffle/retry, `flights:network:sync`, `flights:scrape:plan`, `flights:wizzair:probe-timetable-limits`, and `CHROME_PATH` to stay in flights, so that Browsing does not absorb airline domain or orchestration.
71. As a flights maintainer, I want Messenger delay / daily budget / shuffle / retry to stay in `ScrapeConfiguration`, so that work-item pacing is not confused with Bot prevention.
72. As a flights maintainer, I want random UA, Chrome close-cooldown, and bundle request delay to become Browsing Bot prevention / Chrome config, so that those humanizing steps are not duplicated in the scraper.
73. As a flights maintainer, I want Messenger `DelayStamp` left alone, so that queue spacing is not treated as Bot prevention.
74. As a consuming-app developer, I want a committed path repository at `/opt/browsing-bundle` with `symlink: true` and `options.versions` `0.1.0`, so that Composer resolves `sabat24/browsing-bundle` from the local checkout until Packagist exists.
75. As a local developer, I want gitignored `docker-compose.override.yml` to bind-mount the host checkout at `/opt/browsing-bundle`, so that committed compose still mounts only the app and Composer can resolve that path.
76. As a local developer, I want `composer require` / `update` to write committed `composer.json` / `composer.lock` only, so that there is no second Composer filename and no PHP hook.
77. As a local developer, I want `composer update sabat24/browsing-bundle` (with the volume present) to symlink `vendor/` at the checkout, so that edits in the bundle repo appear in the app without tagging.
78. As a consuming-app developer after Packagist, I want to delete the path repository, update from Packagist, and optionally bind-mount over `vendor/sabat24/browsing-bundle` when I edit the bundle, so that committed json/lock stay Packagist and local edits do not rewrite the lock.
79. As a local developer, I want this path consumption to be per-app, so that an app without the path repository is unaffected.
80. As a bundle maintainer, I want the first Packagist tag to be `0.1.0` with no BC promise and no deprecations on 0.x, so that the façade can still move while flights is the only consumer.
81. As a bundle maintainer, I want `0.1.z` for bugfix or small enhancement and `0.2.0`, `0.3.0`, … for a significant feature or any break, so that 0.x numbering is predictable.
82. As a consuming-app developer, I want each app to require `^0.y` and bump when it wants the new 0.y, not `>=0.1 <1.0`, so that a 0.x break does not silently land.
83. As a bundle maintainer, I want to stamp `1.0.0` only when flights, typy, luxmed, logistic, and translator have no in-tree browsing left, so that 1.0 freezes the API those five apps already run.
84. As a bundle maintainer, I want 1.x to follow Symfony-like BC (major = break; minor = significant feature with deprecations; patch = bugfix or small enhancement, which may be a small enhancement), so that after the five-app stamp the contract is familiar.
85. As a bundle maintainer, I want which PHP types and config keys are frozen at 1.0 to be catalogued then, not in this spec, so that this v1 effort does not pretend to freeze a 1.0 surface.
86. As a bundle maintainer, I want GitHub Actions running PHPUnit, PHPStan level max, and PHPCS PSR-12 on PHP 8.4 and 8.5 × Symfony 8.1, so that the public repo has a compatibility matrix.
87. As a bundle maintainer, I want `prefer-lowest` on PHP 8.4, so that the lowest declared dependency versions are actually tested.
88. As a bundle maintainer, I want Rector as local `make rector` only, so that CI does not rewrite the tree.
89. As a bundle maintainer, I want `chrome-php/chrome` as package `require-dev`, Chrome tests in `@group chrome`, skipped when the library or binary is missing, so that a laptop without Chromium still runs the HTTP suite.
90. As a bundle maintainer, I want Chrome tests to hit a local fixture, never a live site, so that CI does not depend on Wizzair or any third party.
91. As a bundle maintainer, I want one GHA job that launches Chromium against that fixture, so that capture is proven on CI when Chrome is present.
92. As a bundle maintainer, I want a second GHA job that removes `chrome-php/chrome` and runs the non-Chrome suite, so that HttpClient/HttpBrowser autoload with no Chrome class on the path.
93. As a bundle maintainer, I want PHP ≥ 8.4 and Symfony 8.1, so that the bundle matches flights and does not drag older language or framework.
94. As a bundle maintainer, I want DDD layers to follow cook-it and bundle packaging to follow live-grid (`*Bundle`, DI Extension, `Resources/config`), so that the package is a deep module with a small published interface, not an app-shaped `src/Crawler` copy.
95. As a typy developer, I want to open `ContextKey::fromString('data-provider:flashscore:results:42')` and `browse()->get($url)->content`, so that Flashscore HTML fetch is expressible on v1 without waiting for a typy cutover.
96. As a luxmed developer, I want to open `user-{id}` with a custom CookieProvider, mobile context headers, and a portal Base URL, then `browse()->post` the token form and `browse()->get` with Authorization, so that portal auth is expressible on v1 without Chrome or `saveSession`.
97. As a logistic developer, I want per-request Transport override from HTTP to Chrome (GET) on the same BrowsingContext, so that the Ceneo two-leg fetch is expressible later without a v1 type change — even though named-profile Chrome itself is later.
98. As a translator developer, I want v1 Chrome types not to assume “ephemeral is the only possible lifecycle forever” in a way that blocks a later long-lived profile, so that a translator cutover can add that lifecycle on 0.x.
99. As a consuming-app developer, I want the product named Browsing rather than Crawler or SiteSession, so that it does not collide with Spatie’s link crawler and BrowsingContext stays a feature, not the product.
100. As a Packagist consumer, I want the GitHub repo under `sabat24` so Packagist can crawl public HTTPS, even if the local path stays `symfony/crawler` until implementation.
101. As a consuming-app developer, I want no Flex recipe in v1 (`symfony/recipes`, `recipes-contrib`, and a private endpoint all out), so that defaults live on the Extension and flights’ hand-written bundle registration stays valid.
102. As a bundle maintainer, I want tests to go only through `BrowsingContextFactory` as apps inject it, so that transport internals, cookie-file layout, and Chrome flags are not a second contract.

## Implementation Decisions

- One bounded context: Browsing. BrowsingContext is the aggregate. Browse and scrape are façades over it, not a second business and not a second injected service. (ADR 0001, ADR 0003; product language in the glossary.)
- Product name **Browsing**. Composer **`sabat24/browsing-bundle`**, `type: symfony-bundle`, MIT, Packagist.org. PHP namespace **`sabat24\Browsing\`**. Bundle class `BrowsingBundle` in that namespace. Vendor `sabat24` already exists on Packagist. (ADR 0002.)
- Hosting is public Packagist.org. Satis, Bitbucket VCS-in-each-app, Private Packagist, and GitHub Packages (no Composer registry) are rejected for these apps.
- PHP ≥ 8.4, Symfony 8.1. DDD layers follow cook-it. Bundle packaging follows live-grid: `*Bundle`, DI Extension, `Resources/config`.
- Published entry is `BrowsingContextFactoryInterface` (implemented by `BrowsingContextFactory`). `open` returns a BrowsingContext handle. Omitted transport and cookies use bundle defaults (filesystem CookieProvider). Every BrowsingContext has a key. Consumers inject the interface so tests can stub `open` without stripping `final`.
- BrowsingContext handle: `key()`, `browse()`, `scrape()`, `clear(?string $domain = null)`. Omit domain to clear the whole BrowsingContext.
- Transport enum: HttpClient, HttpBrowser, Chrome. Consumer sets the BrowsingContext default; a request may override. The bundle does not guess from the URL.
- Base URL is optional on `open`. Relative URLs resolve against it; absolute URLs are unchanged; relative without a base throws.
- CookieProvider is an app-implemented port (get / save-by-domain / clear). Filesystem is the default. Bind globally or pass `cookies:` to `open()`. HttpClient and HttpBrowser restore cookies before a request and persist after, including related-domain load. v1 Chrome does not wire the cookie port.
- Browse v1: `get`, `post`, `request(Request)`. `Request` is method, URL, query, headers, body only. Transport and Chrome `userAgent:` are call arguments. `userAgent:` on HttpClient/HttpBrowser throws. HTTP User-Agent is a header. GET on all three transports; POST on HttpClient and HttpBrowser only (Chrome POST throws; it must not silently fall back to HTTP).
- Scrape v1: `captureNetwork(string $url, callable $keep, ?string $userAgent = null): Response` only. Chrome GET of the page URL, wait-for-navigation inside capture, fetch **only** bodies whose URL passes `keep`, return the first non-empty match, throw if none, close the ephemeral profile before return. Page HTML is `browse()->get()->content`, not a Scrape method. CSS/XPath and wait-for-selector are later.
- Keep is a required `callable(string $url): bool`. v1 helper `NetworkKeep::contains(string $needle): Closure`. Custom closures allowed. Site needles stay in the app. Capture is a keep predicate, not a URL-pattern argument (this amends an earlier URL-pattern sketch).
- Errors: transport failure (timeout, Chrome crash, no keep match) throws. HTTP 4xx/5xx is a `Response` with that status. No `success` / `error` fields on `Response`. After capture, `url` / `content` are the matched network request, not the search page.
- Chrome v1: ephemeral lifecycle only; binary/flags/headless; stealth flags as transport defaults; GET returns a body; cookieless; random UA per launch as a per-request Chrome option. Named persistent + exclusive lock, long-lived reused page / headful / SingletonLock hygiene, Chrome cookie sync, and Chrome POST are specified for later, not implemented.
- Bot prevention v1: random delay before each request (config min/max, default 0), cooldown after Chrome close, post-navigation scroll on Chrome. Configurable numbers, not a strategy port. Action-scoped pauses and an override port are later. Captcha/headful recovery is the long-lived Chrome lifecycle, not Bot prevention.
- HTTP client options already used in consumers: default UA/Accept, timeout, max redirects, verify_peer.
- Chrome extra: Composer `suggest` of `chrome-php/chrome`, not a hard `require` and not a second package. Apps that need it `composer require` it. `CHROME_PATH` stays an app env. README documents the extra; Composer prints the suggest after install. Package `require-dev` includes `chrome-php/chrome` for tests.
- No Flex recipe in v1. Flex registers the bundle from `type: symfony-bundle` + PSR-4 (`src/BrowsingBundle.php`). Defaults live on the Extension (cookie dir, Bot prevention 0, HTTP timeouts, `CHROME_PATH`). Apps need no YAML unless they override. Flights still writes bundle + YAML by hand.
- Semver: first Packagist tag **0.1.0**. No BC promise and no deprecations on 0.x. `0.1.z` bugfix or small enhancement; `0.2.0`+ significant feature or a change including a break. Apps require `^0.y`, not `>=0.1 <1.0`. Stamp **1.0.0** when all five consumer apps have no in-tree browsing left; capabilities specified for later need not exist yet. 1.x is Symfony-like BC. Which types/config keys freeze at 1.0 is a later catalog.
- Flights cutover is one change before Packagist: constraint `^0.1` with a committed path repository at `/opt/browsing-bundle` (`symlink: true`, `options.versions` `0.1.0`). Gitignored Compose override bind-mounts the host checkout there. Lock records a path dist until 1.0. Delete in-tree Crawler/Chrome with no wrapper. Callers rewrite onto `BrowsingContextFactory` / `captureNetwork`. Site parsers and Search/Messenger/alerts stay in flights. This spec describes that cutover; other apps’ playbooks are later efforts. Later apps copy the path repository plus Compose volume, not a Composer hook.
- Packagist require (stories 63–64) is 1.0: then delete the path repository, `composer update` from Packagist, commit lock. After that, local bundle edits in one app are an optional gitignored volume over `vendor/sabat24/browsing-bundle`. No PHP overlay, no `COMPOSER=` filename, no second lock.
- CI: GitHub Actions on the public repo. PHPUnit, PHPStan level max, PHPCS PSR-12. Rector local only. Matrix: PHP 8.4 and 8.5 × Symfony 8.1; `prefer-lowest` on 8.4. Chrome tests `@group chrome`, `markTestSkipped` when library or binary missing, never a live site; one GHA job launches Chromium against a local fixture; a second job removes `chrome-php/chrome` and runs the non-Chrome suite.
- Out of this product (do not implement): site parsers and site drivers; Messenger / scrape planning / daily budget / shuffle / retry backoff; User as a bundle concept; origin permission grants.
- Specified for later (do not implement in v1; do not block with frozen types): named/long-lived Chrome lifecycles, Chrome cookie sync, Chrome POST, identity port, explicit `saveSession`, `clearAllCookies`, CSS/XPath, wait-for-selector, click/type/keyboard, public wait-for-navigation, clipboard, Bot-prevention override port, action-scoped pauses.

Public PHP surface, from the throwaway prototype (signatures are the decision; the file is not production):

```php
public function open(
    ContextKey $key,
    ?Transport $transport = null,
    ?CookieProvider $cookies = null,
    array $headers = [],
    ?string $baseUrl = null,
): BrowsingContext;

interface BrowsingContext
{
    public function key(): ContextKey;
    public function browse(): Browse;
    public function scrape(): Scrape;
    public function clear(?string $domain = null): void;
}

public function captureNetwork(
    string $url,
    callable $keep, // callable(string): bool
    ?string $userAgent = null,
): Response;

NetworkKeep::contains(string $needle): Closure

enum Transport: string { HttpClient, HttpBrowser, Chrome }

Response(int $status, string $url, string $content, array $cookies)
Request(string $method, string $url, array $query = [], array $headers = [], ?string $body = null)
```

Consumer shapes the prototype encodes (needles and keys stay in apps):

```php
// typy
$context = $browsingContextFactory->open(ContextKey::fromString('data-provider:flashscore:results:42'));
$html = $context->browse()->get($url)->content;

// luxmed portal
$context = $browsingContextFactory->open(
    ContextKey::fromString('user-'.$id),
    cookies: new UserTokenCookieProvider(...),
    headers: $mobileHeaders,
    baseUrl: 'https://portalpacjenta.luxmed.pl',
);
$context->browse()->post('/token', body: $form, headers: ['Content-Type' => 'application/x-www-form-urlencoded']);
$context->browse()->get($url, headers: ['Authorization' => $token]);

// flights Airline
$context = $browsingContextFactory->open(ContextKey::fromString('wizzair'), transport: Transport::Chrome);
$json = $context->scrape()->captureNetwork(
    $searchUrl,
    keep: NetworkKeep::contains('timetableV2'),
    userAgent: $randomUa,
)->content;
```

## Testing Decisions

A good test exercises **external behavior through `BrowsingContextFactory`**, as a consuming app injects it: boot `BrowsingBundle`, `open()` a BrowsingContext, call `browse()` / `scrape()` / `clear()`, and assert on `Response` (status, url, content, cookies) or on the thrown error. Internals (transport classes, cookie-file layout, Chrome flags, stealth switches, profile paths) are not a contract and are not asserted.

The seam is **one**: `BrowsingContextFactory` → BrowsingContext. CookieProvider is an adapter on `open(cookies:)`, not a second module under test — supply an in-memory implementation when the story is “custom port”, and use the filesystem default when the story is “cookies survive a second GET”. Bundle Extension defaults (cookie dir, Bot prevention 0, `CHROME_PATH`) appear only as BrowsingContext behavior (no sleep when delay is 0; Chrome binary resolution when capture runs).

HTTP and Chrome both hit a **local fixture**, never a live site. Prefer one fixture server for all three transports so a story is “GET this path” rather than “this transport’s mock was programmed”. Chrome tests are `@group chrome`, skip when `chrome-php/chrome` or the binary is missing, and use a fixture page that emits an XHR whose URL the keep predicate can accept or reject. A CI job without `chrome-php/chrome` must still run the HttpClient/HttpBrowser suite.

Stories that must be visible at this seam include: empty ContextKey rejected; Base URL resolve / absolute ignore / relative-without-base throw; header merge; GET on all three transports; POST on HTTP; POST on Chrome throws and does not fall back to HTTP; `userAgent:` illegal on HTTP transports; 4xx is a Response; transport failure throws; cookie restore/persist and related-domain load; `clear` whole BrowsingContext vs one domain; Chrome cookieless; `captureNetwork` returns the matched body and URL; only matching bodies fetched; no match throws; ephemeral profile gone after return; `NetworkKeep::contains` and a custom Closure; Bot prevention default 0; autoload without chrome-php.

Do **not** copy flights `CrawlerClientTest` as a pattern: that suite constructs `CrawlerClient` with `MockHttpClient` and reflection into `BrowserManager`. That is below this seam. DomainNameResolver / UrlQueryBuilder unit tests in flights are also below this seam; related-domain and query merge should show up as cookie/URL behavior on `Response`.


### Coverage

Indexed after issues 09–16. Flights cutover rows 65–73 covered by issue 15 (Packagist rows 63–64 remain 1.0).

| Story | Status | Seam | Test |
|-------|--------|------|------|
| 1 | by-design | packaging | README standing path; Packagist deferred to 1.0 |
| 2 | covered | packaging | ComposerMetadataTest::testPackageMetadata |
| 3 | documented-only | BrowsingContextFactory | none |
| 4 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpBrowserTest::testOpenReturnsBrowsingContextWithBrowseAndClear |
| 5 | covered | BrowsingContextFactory | ContextKeyTest::testEmptyKeyIsRejected |
| 6 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpBrowserTest::testOpenReturnsBrowsingContextWithBrowseAndClear |
| 7 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpBrowserTest |
| 8 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testPerRequestTransportOverrideDoesNotStick |
| 9 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testPerRequestTransportOverrideDoesNotStick |
| 10 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testPerRequestTransportOverrideDoesNotStick |
| 11 | implementation-gap | BrowsingContextFactory | none |
| 12 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testContextHeadersMergeUnderPerRequestHeaders |
| 13 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testContextHeadersMergeUnderPerRequestHeaders |
| 14 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testBaseUrlResolvesRelativeUrls |
| 15 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testAbsoluteUrlIgnoresBaseUrl |
| 16 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testRelativeUrlWithoutBaseUrlThrows |
| 17 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpBrowserTest::testOpenReturnsBrowsingContextWithBrowseAndClear (browse + scrape) |
| 18 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testBrowseGetWorksOnTransport; BrowsingContextFactoryChromeTest::testBrowseGetChromeReturnsPageHtml |
| 19 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpBrowserTest::testBrowseGetAcceptsQueryParameters; BrowsingContextFactoryHttpCompletenessTest::testBrowseGetMergesQueryWithExistingUrlQueryAndOverridesKeys |
| 20 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testBrowsePostEchoesBody |
| 21 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest::testBrowsePostOnChromeThrows |
| 22 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testBrowseRequestObject |
| 23 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testRequestHelpers |
| 24 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testContextHeadersMergeUnderPerRequestHeaders |
| 25 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest::testUserAgentOnChromeGet |
| 26 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testUserAgentArgumentThrowsOnHttpTransports |
| 27 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpBrowserTest::testBrowseGetReturnsHtmlPage |
| 28 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testHttp4xxReturnsResponse; BrowsingContextFactoryHttpCompletenessTest::testHttp5xxReturnsResponse |
| 29 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testTransportFailureThrows |
| 30 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testRelatedDomainCookiesAreSent |
| 31 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpBrowserTest::testFilesystemCookiesSurviveSecondOpen |
| 32 | covered | BrowsingContextFactory | BrowsingContextFactoryGlobalCookieProviderTest::testOpenWithoutCookiesUsesGloballyBoundProvider |
| 33 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testCookiesOptionOnOpenUsesCustomProvider |
| 34 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpBrowserTest::testClearWipesBrowsingContext |
| 35 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testClearDomainWipesOnlyOneHost |
| 36 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest::testChromeIsCookieless |
| 37 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest::testCaptureNetworkReturnsMatchedBodyAndUrl |
| 38 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest::testCaptureNetworkReturnsMatchedBodyAndUrl |
| 39 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest::testPageHtmlComesFromBrowseNotCapture |
| 40 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest::testCaptureNetworkAcceptsCustomKeepClosure (decoy vs primary) |
| 41 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest::testCaptureNetworkThrowsWhenNoMatch |
| 42 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest::testCaptureNetworkReturnsMatchedBodyAndUrl |
| 43 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest::testCaptureNetworkAcceptsCustomKeepClosure |
| 44 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest::testCaptureNetworkThrowsWhenNoMatch |
| 45 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest::testEphemeralProfileRemovedAfterCapture |
| 46 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest::testUserAgentOnChromeGet (capture passes same launch option) |
| 47 | covered | BrowsingContextFactory | BrowsingContextFactoryBotPreventionTest::testConfiguredDelaySlowsHttpGet |
| 48 | covered | BrowsingContextFactory | BrowsingContextFactoryBotPreventionTest::testBootsWithExtensionDefaultsAndNoForcedDelay |
| 49 | covered | BrowsingContextFactory | BrowsingContextFactoryBotPreventionTest::testChromeCooldownAfterCloseIsConfigurable |
| 50 | covered | BrowsingContextFactory | BrowsingContextFactoryBotPreventionTest::testChromeGetPerformsPostNavigationScroll |
| 51 | covered | BrowsingContextFactory | BrowsingContextFactoryBotPreventionTest (no override port; numbers-only YAML) |
| 52 | covered | BrowsingContextFactory | BrowsingContextFactoryBotPreventionTest::testHttpDefaultHeadersFromExtension; timeout; max_redirects |
| 53 | covered | BrowsingContextFactory | BrowsingContextFactoryBotPreventionTest::testChromeGetPerformsPostNavigationScroll (stealth flags not asserted) |
| 54 | covered | BrowsingContextFactory | BrowsingContextFactoryBotPreventionTest::testChromeDefaultUserAgentMatchesHttpBundleDefault; README + CHROME_PATH |
| 55 | covered | packaging | ComposerMetadataTest::testPackageMetadata; CI http-only-suite job |
| 56 | covered | BrowsingContextFactory | CI http-only-suite job (`composer remove` + `--exclude-group chrome`) |
| 57 | covered | packaging | README Chrome suggest + ComposerMetadataTest |
| 58 | covered | BrowsingContextFactory | BrowsingContextFactoryBotPreventionTest::testBootsWithExtensionDefaultsAndNoForcedDelay + ExtensionDefaultsKernel |
| 59 | covered | BrowsingContextFactory | BrowsingContextFactoryBotPreventionTest::testHttpHeadersOverrideViaYaml; testConfiguredDelaySlowsHttpGet |
| 60 | implementation-gap | BrowsingContextFactory | none |
| 61 | implementation-gap | BrowsingContextFactory | none |
| 62 | implementation-gap | BrowsingContextFactory | none |
| 63 | by-design | packaging | Packagist require deferred to 1.0; standing path until then |
| 64 | by-design | packaging | Packagist pin deferred to 1.0 |
| 65 | covered | BrowsingContextFactory | flights: deleted `src/Crawler`, `tests/Crawler`, `flights_crawler.yaml` |
| 66 | covered | BrowsingContextFactory | flights: no `captureJsonResponse` adapter |
| 67 | covered | BrowsingContextFactory | flights: `config/bundles.php` + `config/packages/browsing.yaml` |
| 68 | covered | BrowsingContextFactory | flights: `WizzairTimetableScraper`, `SyncAirlineNetworkHandler`, `ProbeTimetableLimitsConsoleCommand` |
| 69 | covered | BrowsingContextFactory | flights: needles `timetableV2`, `asset/map` in callers |
| 70 | covered | BrowsingContextFactory | flights: parsers, Search, Messenger unchanged |
| 71 | covered | BrowsingContextFactory | flights: `ScrapeConfiguration` delay/budget/shuffle/retry only |
| 72 | covered | BrowsingContextFactory | flights: `browsing.yaml` cooldown + Chrome timeout; delay 0 |
| 73 | covered | BrowsingContextFactory | flights: `WizzairTimetableScraperTest`, `SyncAirlineNetworkHandlerTest` |
| 74 | documented-only | packaging | README + issue 15 adds require and path together |
| 75 | documented-only | packaging | flights docker-compose.override.yml.dist + AGENTS.md |
| 76 | documented-only | packaging | flights AGENTS.md (committed json/lock only) |
| 77 | documented-only | packaging | flights AGENTS.md composer update symlink |
| 78 | documented-only | packaging | README post-Packagist vendor bind-mount |
| 79 | documented-only | packaging | README per-app path repository |
| 80 | documented-only | packaging | README Versioning |
| 81 | documented-only | packaging | README Versioning |
| 82 | documented-only | packaging | README Versioning |
| 83 | implementation-gap | BrowsingContextFactory | none |
| 84 | implementation-gap | BrowsingContextFactory | none |
| 85 | implementation-gap | BrowsingContextFactory | none |
| 86 | covered | packaging | .github/workflows/ci.yml qa + chrome-suite jobs |
| 87 | covered | packaging | .github/workflows/ci.yml prefer-lowest on PHP 8.4 |
| 88 | covered | packaging | Rector local only (Makefile; not in ci.yml) |
| 89 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest + ChromeTestRequirements |
| 90 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest (local xhr fixture) |
| 91 | covered | BrowsingContextFactory | .github/workflows/ci.yml chrome-suite job |
| 92 | covered | BrowsingContextFactory | .github/workflows/ci.yml http-only-suite job |
| 93 | implementation-gap | BrowsingContextFactory | none |
| 94 | implementation-gap | BrowsingContextFactory | none |
| 95 | implementation-gap | BrowsingContextFactory | none |
| 96 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest::testPortalShapedSequence |
| 97 | covered | BrowsingContextFactory | BrowsingContextFactoryChromeTest::testPerRequestChromeOverrideDoesNotStick |
| 98 | covered | BrowsingContextFactory | EphemeralChromeExecutor (no public lifecycle enum; named/long-lived later) |
| 99 | documented-only | packaging | README product name Browsing |
| 100 | by-design | packaging | Public GitHub deferred to 1.0 |
| 101 | covered | packaging | ComposerMetadataTest + README no Flex recipe |
| 102 | covered | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest |

## Out of Scope

- Implementing CSS/XPath, wait-for-selector, click, type, keyboard, clipboard, named persistent Chrome, long-lived/headful Chrome, Chrome cookie sync, Chrome POST, identity port, `saveSession`, `clearAllCookies`, or a Bot-prevention strategy port.
- Site parsers and site drivers (Wizzair timetable mapping, Ceneo remaining-offers regex, Luxmed portal JSON, Google Translate job pipeline, Flashscore HTML/feeds).
- Messenger, scrape planning, alert orchestration, daily budget, shuffle, retry backoff.
- Cutover playbooks for logistic and translator (later effort: [logistic-translator-cutover/spec.md](../logistic-translator-cutover/spec.md)). Luxmed: [luxmed-cutover/spec.md](../luxmed-cutover/spec.md). Typy: [typy-cutover/spec.md](../typy-cutover/spec.md).
- Extracting cook-it DDD or live-grid as packages.
- A Flex recipe (`symfony/recipes`, `recipes-contrib`, or a private endpoint).
- Cataloguing which PHP types and bundle config keys freeze at 1.0.
- User as a bundle concept.
- Hitting live airline or portal sites from tests.

## Further Notes

- Language: `GLOSSARY.md`. Architecture: ADR 0001 (one context, browse/scrape façades), ADR 0002 (package identity), and ADR 0003 (BrowsingContext is the aggregate, not Session). Use those terms in code and docs; do not resurrect Crawler as the product name, Scrapper as a second bounded context, or User as a BrowsingContext.
- Consumers that constrained v1: flights, typy, luxmed, logistic/php, translator. First cutover is whole flights (HTTP Crawler plus Airline Chrome capture). Luxmed cutover: [luxmed-cutover/spec.md](../luxmed-cutover/spec.md). Typy cutover: [typy-cutover/spec.md](../typy-cutover/spec.md). Later Chrome lifecycle, Identity provider, Browse acts, and `OpenOptions`: [logistic-translator-cutover/spec.md](../logistic-translator-cutover/spec.md).
- The prototype under `.scratch/crawler-spec/prototype/` is throwaway. Signatures above are the locked v1 surface; the HTML clickable model lags and is not a source of truth.
- This repo is the package home. PHP is written from this spec; the wayfinder map’s job was to lock these decisions.
