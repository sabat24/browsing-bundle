# Logistic and translator cutover onto Browsing

Status: ready-for-agent

Assumes locked v1: [Browsing v1](../crawler-spec/spec.md). This spec states later Chrome-lifecycle / identity / Browse-act capabilities, the `OpenOptions` contract move, and the logistic and translator playbooks. It does not rewrite v1 stories.

## Problem Statement

Logistic still fetches Ceneo through an in-tree Crawler (named-persistent Chrome GET, HttpBrowser remaining-offers, filesystem cookies, identity JSON). Translator still drives Google Translate through an in-tree Chrome session (long-lived `var/chrome`, headful captcha CLI, keyboard and page JS). Flights, luxmed, and typy already run on Browsing. Until these two delete that in-tree browsing, a Chrome-lifecycle or cookie fix in the bundle never reaches Ceneo or Translate, `open` cannot grow without a dual signature, and the five-app 1.0 stamp cannot happen.

Ceneo parsers, remaining-offers regex, Google locators, Translate orchestration, Messenger, and captcha CLI belong in the apps. The missing step is growing Browsing by the generic Chrome capabilities those two production paths need, moving `open` onto `OpenOptions`, rewriting the three apps already on Browsing, then cutting logistic and translator over with no second browsing stack.

## Solution

Browsing grows **named persistent** and **long-lived** Chrome lifecycle at `open`, wires the Cookie provider onto named-persistent Chrome, publishes an optional Identity provider (UA only), and adds long-lived Browse **evaluate** / **CDP send** / **keyboard** / **wait-for-navigation** plus BrowsingContext **wait-until-disconnect** and **close**. `open` becomes `open(ContextKey, ?OpenOptions)`. Stay on **0.1.0** / `^0.1`. No dual `open`.

Same implementation wave as the signature: crawler tests plus flights, luxmed, and typy call sites. Then one logistic change (standing path, Chrome extra, delete Crawler, Ceneo driver onto the factory). Then one translator change (standing path, Chrome extra, delete the Chrome session, adapter and headful CLI onto the factory). Site parsers stay in the apps. Packagist / 1.0 stay later.

## User Stories

1. As a consuming-app developer, I want `open(ContextKey, ?OpenOptions)` as the only `open`, so that lifecycle, identity, and headful fit on one value object instead of a growing positional list.
2. As a consuming-app developer, I want omitted `OpenOptions` to mean today’s defaults (ephemeral Chrome, filesystem cookies, YAML transport/headers, no identity, `headful: false`), so that a one-argument `open($key)` still works.
3. As a consuming-app developer, I want no leftover positional `open(ContextKey, ?Transport, ?CookieProvider, …)`, so that I cannot compile against two signatures.
4. As a consuming-app developer, I want `OpenOptions` to carry optional transport, cookies, headers, base URL, Chrome lifecycle, Identity provider, headful, and context `userAgent`, so that every `open` concern is named once.
5. As a consuming-app developer, I want `headful: true` to throw unless lifecycle is long-lived, so that headed Chrome is not an ephemeral or named-persistent accident.
6. As a bundle maintainer, I want existing factory tests rewritten onto `OpenOptions` in the same change as the signature, so that crawler itself has no old `open`.
7. As a bundle maintainer, I want to stay on **0.1.0** with apps on `^0.1`, so that this growth does not invent a 0.2 tag before Packagist.
8. As a bundle maintainer, I want **not** to stamp 1.0 in this cutover, so that 1.0 still waits until all five apps have no in-tree browsing.
9. As a flights maintainer, I want my three `open` sites to pass `new OpenOptions(transport: Transport::Chrome)` with lifecycle omitted, so that Airline capture stays ephemeral.
10. As a luxmed maintainer, I want `PortalSession` to stay the portal wrapper and to pass cookies, headers, and base URL on `OpenOptions`, so that portal identity is not unwrapped onto raw factory calls.
11. As a luxmed maintainer, I want `PortalCredentialsVerifier` to pass headers-only `OpenOptions`, so that verify BrowsingContexts keep omitted cookies.
12. As a typy maintainer, I want `DataProviderPageFetcher` to omit the second `open` argument, so that HTML fetch stays default HttpBrowser and filesystem cookies.
13. As a typy maintainer, I want Ninja and Core JS `open` to put `Transport::HttpClient` and `NullCookieProvider` on `OpenOptions`, so that cookieless feed GET is not positional.
14. As a consuming-app developer, I want no app-owned `*OpenOptions` wrapper types, so that the published object is the only options type.
15. As a flights / luxmed / typy maintainer, I want factory test doubles to rewrite `open` in the same app change, so that stubs match the live interface.
16. As a bundle maintainer, I want no dual `open` during the flights/luxmed/typy rewrite, so that a path-mounted app cannot keep the old signature while another already moved.

17. As a consuming-app developer, I want Chrome lifecycle chosen at `open`, so that it is a BrowsingContext property rather than a Transport or YAML-only switch.
18. As a consuming-app developer, I want omitted lifecycle to be ephemeral, so that flights Chrome and `captureNetwork` stay the v1 shape.
19. As a consuming-app developer, I want named persistent to use a disk profile identified by ContextKey, take an exclusive lock for the Chrome request, and close after that request, so that Ceneo product GET has a stable profile without a long-lived page.
20. As a consuming-app developer, I want long-lived to reuse the page on the same ContextKey profile with SingletonLock hygiene and no flock, so that Translate UI steps share one Chrome.
21. As a consuming-app developer, I want headful to be an option of long-lived at `open` (same profile as the headless worker), so that captcha recovery is not a fourth lifecycle.
22. As a consuming-app developer, I want YAML `chrome.headless` to remain the default only for ephemeral and named persistent, so that long-lived headful is not fighting a global headless flag.
23. As a consuming-app developer, I want no published user-data-dir or profile path on `open` / `OpenOptions`, so that disk layout stays bundle-owned.
24. As a consuming-app developer, I want YAML `chrome.profiles_dir` defaulting to the project `var/browsing/chrome` with on-disk `{profiles_dir}/{ContextKey}`, so that logistic and translator share one profile rule.
25. As a consuming-app developer, I want a per-request `transport: Chrome` override not to change lifecycle, so that a named-persistent or long-lived BrowsingContext stays on that lifecycle for every Chrome call.
26. As a consuming-app developer, I want `scrape()->captureNetwork` to throw on named persistent and long-lived, so that network-body capture stays ephemeral-only.
27. As a flights maintainer, I want `captureNetwork` behaviour unchanged when lifecycle is omitted, so that Airline capture is not a public-contract move.
28. As a consuming-app developer, I want `$context->waitUntilDisconnect()` on long-lived Chrome, so that a headful CLI can block until the operator closes the window.
29. As a consuming-app developer, I want `waitUntilDisconnect` to throw on ephemeral and named persistent, so that those lifecycles cannot pretend to wait on a process already closed.
30. As a consuming-app developer, I want `$context->close()` to tear down long-lived Chrome, so that SIGINT and end-of-CLI have a one-call meaning.
31. As a consuming-app developer, I want `close()` to be a no-op on ephemeral and named persistent, so that callers need not know those requests already closed Chrome.
32. As a consuming-app developer, I want `waitUntilDisconnect` to tear down after disconnect, so that the CLI does not leak a headed process when the window closes.

33. As a consuming-app developer, I want named-persistent Chrome to restore the Cookie provider before the request and persist after, so that a Chrome GET and an HTTP GET on the same BrowsingContext share cookies.
34. As a consuming-app developer, I want named-persistent Chrome GET to return exported cookies on `Response`, so that the HTTP `Response` shape holds for that lifecycle.
35. As a consuming-app developer, I want `NullCookieProvider` on named persistent to stay cookieless, so that cookieless named-persistent is a Cookie provider, not a second switch.
36. As a consuming-app developer, I want long-lived Chrome **not** to wire the Cookie provider, so that Translate cookies live in the Chromium profile for that ContextKey.
37. As a consuming-app developer, I want ephemeral Chrome to stay cookieless with `Response` cookies `[]`, so that v1 Airline capture cannot pick up HTTP cookies.
38. As a consuming-app developer, I want same ContextKey long-lived to mean same profile and same cookies, so that the worker and the headful CLI share Google consent without a cookie port.
39. As a consuming-app developer, I want a different ContextKey to mean a different profile, so that isolation stays the key, not a User.
40. As a consuming-app developer, I want `$context->clear()` / `clear($domain)` to remain the Cookie provider (and HTTP jars), so that I do not learn a second wipe API.
41. As a consuming-app developer, I want `clear()` **not** to wipe the Identity provider or the Chromium profile, so that UA stability and long-lived cookies are not accidental casualties of a cookie clear.
42. As a consuming-app developer, I want the next named-persistent Chrome GET after `clear()` to inject from the now-empty port, so that cookie clear is visible on Chrome too.
43. As a consuming-app developer, I want long-lived `clear()` **not** to drop profile cookies, so that Translate consent survives a Cookie-provider clear that was never wired.
44. As a consuming-app developer, I want a published Identity provider (filesystem stock implementation) that I can bind globally or pass at `open`, so that stable per-ContextKey UA is a port, not an app JSON file.
45. As a consuming-app developer, I want omitted identity to mean none (not filesystem-by-default), so that translator and flights do not persist UA they never asked for.
46. As a consuming-app developer, I want Identity payload to be user agent only, so that the bundle still has no User and no fingerprint.
47. As a consuming-app developer, I want first Identity create to seed the YAML default UA and then stick even if YAML later changes, so that Ceneo looks like the same browser across runs.
48. As a consuming-app developer, I want a bound Identity UA to be the HTTP `User-Agent` and the Chrome launch UA on every lifecycle, so that one store covers both legs.
49. As a consuming-app developer, I want per-request `User-Agent` / `userAgent:` to win that request only and not rewrite the Identity store, so that flights random UA stays a capture option.
50. As a consuming-app developer, I want `OpenOptions.userAgent` (when identity is omitted) to be this BrowsingContext’s HTTP and Chrome UA without persisting, so that translator can keep a hardcoded Linux UA.
51. As a consuming-app developer, I want bound identity to ignore `OpenOptions.userAgent`, so that there is one UA source when the port is in use.
52. As a consuming-app developer, I want to inject `FilesystemIdentityProvider` as a service and never pass a storage path, so that identity files stay bundle-owned like cookie files.
53. As a consuming-app developer, I want no public cookie-synchronizer type, so that ChromeCookie mapping stays internal.

54. As a consuming-app developer, I want `browse()->evaluate($script, $arguments = [])` on long-lived Chrome, so that page JS returns a value without a Page handle.
55. As a consuming-app developer, I want `browse()->cdpSend($method, $params = [])` on long-lived Chrome, so that an app can send a CDP method (including origin grants) without a grant product.
56. As a consuming-app developer, I want `browse()->keyboard($keys)` on long-lived Chrome, so that chords on the focused element need no Keyboard type.
57. As a consuming-app developer, I want `browse()->waitForNavigation()` on long-lived Chrome, so that I can wait after an act that caused navigation.
58. As a consuming-app developer, I want evaluate, CDP send, keyboard, and wait-for-navigation to throw on HTTP, ephemeral, and named persistent, so that those acts are not silently no-ops.
59. As a consuming-app developer, I want a long-lived URL change to be `browse()->get` (page stays), so that I do not invent a second navigate API.
60. As a consuming-app developer, I want ephemeral and named-persistent wait to stay inside get/capture, so that public wait-for-navigation is not required on close-after-request Chrome.
61. As a consuming-app developer, I want long-lived get **not** to post-scroll, so that Translate UI is not shoved around by flights Bot prevention.
62. As a consuming-app developer, I want delay-before-request to still apply to long-lived get when configured, so that spacing remains request policy.
63. As a consuming-app developer, I want evaluate, CDP send, keyboard, and wait-for-navigation **not** to take that delay, so that UI chords are not treated as HTTP requests.
64. As a consuming-app developer, I want close-cooldown **not** to run per long-lived get, so that page reuse is not paused as if Chrome had closed.
65. As a consuming-app developer, I want **no** selector click, type, dedicated clipboard, CSS/XPath, or wait-for-selector in this cutover, so that the Browse façade stays the four acts production translator needs.

66. As a logistic maintainer, I want to Composer-require `sabat24/browsing-bundle` `^0.1` from a committed path repository at `/opt/browsing-bundle`, so that local Docker resolves the unpublished package the same way flights does.
67. As a local logistic developer, I want a gitignored Compose override on the `logistic` service to bind-mount the Browsing checkout at `/opt/browsing-bundle`, so that committed compose still mounts only the app.
68. As a local logistic developer, I want `composer require` / `update` to write only committed `composer.json` / `composer.lock`, so that there is no second lock or overlay hook.
69. As a logistic maintainer, I want to keep the existing direct `chrome-php/chrome` require, so that Ceneo Chrome GET still has the Composer extra.
70. As a logistic maintainer, I want the direct `symfony/browser-kit` require dropped, so that app code does not keep an HTTP client only Crawler used.
71. As a logistic maintainer, I want `symfony/http-client` kept as the framework component, so that Symfony still has an HTTP client even though Ceneo goes through Browsing.
72. As a logistic maintainer, I want `BrowsingBundle` registered and bundle YAML written by hand in the same change, so that cutover does not wait on a Flex recipe.
73. As a logistic maintainer, I want in-tree Crawler (clients, transports, identity JSON, flock, cookie sync, `ScrapedPage`, `SessionKey`, fetch CLI, test-scraper CLI/controller, crawler YAML, crawler tests, crawler service bindings) deleted with no wrapper, so that Browsing is the only request and cookie stack.
74. As a logistic maintainer, I want `app:crawler:fetch`, `app:test-scraper`, and `TestScraperController` gone with no replacement, so that debug fetch is not confused with Scrapper browsing.
75. As a logistic maintainer, I want `CRAWLER_VERIFY_PEER` deleted, so that crawler-named env does not outlive Crawler.
76. As a logistic maintainer, I want `browsing.yaml` HTTP timeout 30, max redirects 5, `verify_peer: true`, and the current Ceneo UA/Accept/Accept-Language headers, so that TLS stays strict without changing the bundle default `false`.
77. As a logistic maintainer, I want Bot prevention delay 3000–8000 ms and Chrome cooldown 1000 ms, with test env zeroing those, so that production pacing matches today’s Crawler without slowing PHPUnit.
78. As a logistic maintainer, I want Chrome timeout 60000 ms, so that Ceneo GET keeps today’s budget.
79. As a logistic maintainer, I want to omit `cookie_dir`, so that Ceneo uses the bundle default store.
80. As a logistic maintainer, I want **not** to migrate `var/crawler` cookies, identity JSON, or Chrome profiles, so that in-tree stores are not mistaken for the bundle ports and Ceneo starts fresh.
81. As a logistic maintainer, I want `WebProductOffersContentProvider` to inject `BrowsingContextFactory` and still return concatenated HTML, so that Scrapper stays the façade.
82. As a logistic maintainer, I want that provider to be the only logistic type that imports `sabat24\Browsing`, so that the anti-corruption boundary stays one class.
83. As a logistic maintainer, I want each `getProductOffers` to `open` ContextKey `ceneo` with HttpBrowser default, named-persistent lifecycle, and `FilesystemIdentityProvider` on that `open` (cookies omitted, identity not global), so that story 97’s two-leg fetch is the production path.
84. As a logistic maintainer, I want the product page via `browse()->get($url, transport: Chrome)` and remaining-offers via `browse()->get` of the Ceneo origin plus regex path with today’s Referer / `X-Requested-With` / Accept, so that the HTTP second leg stays HttpBrowser on the same BrowsingContext.
85. As a logistic maintainer, I want **not** to set Base URL on `open`, so that remaining-offers URLs stay absolute as they are today.
86. As a logistic maintainer, I want transport failure and `status >= 400` thrown as Scrapper-owned `CeneoFetchException`, so that callers never see a bundle exception or `ScrapedPage`.
87. As a logistic maintainer, I want remaining-offers regex, HTML concatenate, XHR header policy, Ceneo origin, ContextKey string `ceneo`, and `CeneoFetchException` to stay in logistic, so that Browsing does not absorb Ceneo domain.
88. As a logistic maintainer, I want in-tree Crawler tests deleted and `ProductOffersTest` rewritten onto factory stubs, so that regex fixtures and the two-leg fetch stay proven without `ScrapedPage`.
89. As a logistic maintainer, I want standing-path consumption documented in a new logistic `AGENTS.md`, so that the next developer copies flights’ overlay-then-update steps.
90. As a logistic maintainer, I want **not** to rename Scrapper on this cutover, so that the bounded-context name is a later decision.

91. As a translator maintainer, I want to Composer-require `sabat24/browsing-bundle` `^0.1` from a committed path repository at `/opt/browsing-bundle`, so that local Docker resolves the unpublished package the same way flights does.
92. As a local translator developer, I want a gitignored Compose override on the `translator` service to bind-mount the Browsing checkout at `/opt/browsing-bundle`, so that committed compose still mounts only the app.
93. As a local translator developer, I want `composer require` / `update` to write only committed `composer.json` / `composer.lock`, so that there is no second lock or overlay hook.
94. As a translator maintainer, I want to keep the existing direct `chrome-php/chrome` require, so that long-lived Chrome still has the Composer extra.
95. As a translator maintainer, I want `symfony/http-client` kept as the framework component, so that HTTP CLI to `translator.lh` is not confused with browsing.
96. As a translator maintainer, I want `BrowsingBundle` registered and bundle YAML written by hand in the same change, so that cutover does not wait on a Flex recipe.
97. As a translator maintainer, I want `GoogleTranslateBrowserSession` and `ChromeConfiguration` deleted with no wrapper, so that Browsing is the only Chrome stack and no chrome-php `Page` / `Browser` remains in translator.
98. As a translator maintainer, I want `translator.chrome.*` parameters dropped, so that binary, timeout, user-data-dir, and SingletonLock are not a second Chrome config.
99. As a translator maintainer, I want `translateUrl` moved to a translator Google helper, so that the Translate URL is not a Browsing type.
100. As a translator maintainer, I want the adapter poll/copy deadline to become a translator constant (60s), so that timeouts stay app policy.
101. As a translator maintainer, I want `browsing.yaml` Bot prevention delay 0 and Chrome cooldown 1000 ms and timeout 60000 ms, with no test-env delay file, so that production stays tight and PHPUnit matches it.
102. As a translator maintainer, I want to omit cookie dir and HTTP headers, so that a Chrome-only app does not override HTTP policy.
103. As a translator maintainer, I want to drop `windowSize` and `excludedSwitches` and ride bundle long-lived stealth, so that we do not invent launch-flag extras.
104. As a translator maintainer, I want a one-time operator copy of `var/chrome` into `var/browsing/chrome/google-translate` **or** a headful CLI re-run, with no migrate command, so that existing consent cookies can survive without a bundle importer.
105. As a translator maintainer, I want `var/chrome` dropped from config and docs after that copy, so that the old profile path does not outlive the session class.
106. As a translator maintainer, I want `ChromiumTranslateChunkAdapter` and `translator:google:browser-headful` to inject `BrowsingContextFactory`, so that worker and CLI share one façade.
107. As a translator maintainer, I want only those two classes to import `sabat24\Browsing`, so that the anti-corruption boundary stays the adapter and the CLI.
108. As a translator maintainer, I want each `translate()` and CLI `execute()` to `open` ContextKey `google-translate` with Chrome + long-lived (CLI adds `headful: true`), identity omitted, cookies omitted, `OpenOptions.userAgent` the Linux UA, so that the bundle reuses long-lived Chrome for the key.
109. As a translator maintainer, I want language-pair URL change and CLI navigation via `browse()->get` of the Google helper URL, so that the page stays without post-scroll.
110. As a translator maintainer, I want locators, overlay polls, consent/copy clicks, focus, and clipboard JS via `browse()->evaluate` with scripts remaining in translator, so that Google knowledge stays out of Browsing.
111. As a translator maintainer, I want Ctrl+A / Backspace / Ctrl+V via `browse()->keyboard`, so that source-box chords are generic browsing.
112. As a translator maintainer, I want consent navigation followed by `browse()->waitForNavigation`, so that the CLI and adapter wait on the public act.
113. As a translator maintainer, I want clipboard origin grant via `browse()->cdpSend` of `Browser.grantPermissions` for `https://translate.google.com` as an app payload, so that grants are not a bundle product.
114. As a translator maintainer, I want the CLI to print the operator message, then `$context->waitUntilDisconnect()`, and `$context->close()` on SIGINT, so that headed recovery still has an operator loop.
115. As a translator maintainer, I want Chrome death / timeout wrapped as `GoogleBlockedException` at the adapter, so that Messenger still sees one domain failure and never a chrome-php exception type.
116. As a translator maintainer, I want the worker **not** to `close()` per chunk, so that page reuse survives across Translate jobs.
117. As a translator maintainer, I want `ChromeConfigurationTest` deleted, so that SingletonLock tests move with the bundle rather than a dead class.
118. As a translator maintainer, I want `GoogleBrowserHeadfulConsoleCommandTest` rewritten so it no longer asserts `translator.chrome.user_data_dir`, so that `--sl` / `--tl` and the fake `TranslateChunkPort` stay proven.
119. As a translator maintainer, I want locator, page-signals, and pause tests to stay, so that Google UI policy is not re-proven through Browsing.
120. As a translator maintainer, I want standing path and the one-time `var/chrome` copy documented in translator `AGENTS.md`, so that the next developer copies flights’ overlay-then-update steps and does not invent a migrate command.
121. As a translator maintainer, I want Google locators, clipboard JS, `DriverPausePolicy`, Translate chunk pipeline, Messenger pacing, `GoogleBlockedException`, captcha/consent CLI copy, ContextKey string `google-translate`, origin grant payload, and the Google URL helper to stay in translator, so that Browsing does not absorb Translate domain.
122. As a translator maintainer, I want **not** to rename the adapter or the headful command on this cutover, so that Messenger and operator docs keep their names.

123. As a bundle maintainer, I want **no** extra published helpers beyond lifecycle, Identity provider, Browse acts, wait-until-disconnect, and close, so that Ceneo URLs, Google locators, captcha CLI, grant API, and `DriverPausePolicy` stay in the apps.
124. As a bundle maintainer, I want Packagist, GitHub send, and 1.0 left for later, so that this cutover does not wait on hosting.
125. As a consuming-app developer after Packagist, I want logistic and translator to drop the path repository and require from Packagist, so that deploy matches flights’ 1.0 plan — not this spec.
126. As a bundle maintainer, I want a one-line pointer from the locked v1 spec to this spec, so that named persistent, long-lived, identity, and Browse acts have a home without rewriting v1 stories.
127. As a cook-it maintainer, I want this spec not to extract cook-it DDD or live-grid, so that packaging stays Browsing.
128. As a consuming-app developer, I want bundle default `verify_peer` left `false`, so that each app still opts into strict TLS in its own YAML.

## Implementation Decisions

- Later capabilities on the locked façade, not a v1 rewrite. Ephemeral Chrome and `captureNetwork` stay the flights shape. No Ceneo or Google knowledge in the bundle.
- Version stays **0.1.0**. Apps require `^0.1`. `OpenOptions` is a public-contract break handled like typy: rewrite every live `open` in the same wave; do not bump to 0.2; do not stamp 1.0. A later publish-time tag is off this spec.
- Wave: grow Browsing (signature, lifecycle, named-persistent Cookie provider, Identity provider, Browse acts) and rewrite crawler tests plus flights (3), luxmed (2), typy (3) together — no dual `open`, not one commit across five repos. Logistic then one change; translator then one change. Each already-on-Browsing app constructs `OpenOptions` inline; no app-owned options type. `PortalSession` stays.
- `open` contract (from the locked helper-surface decision; signatures are the decision):

```php
public function open(ContextKey $key, ?OpenOptions $options = null): BrowsingContext;

final readonly class OpenOptions
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public ?Transport $transport = null,
        public ?CookieProvider $cookies = null,
        public array $headers = [],
        public ?string $baseUrl = null,
        public ?ChromeLifecycle $lifecycle = null,
        public ?IdentityProvider $identity = null,
        public bool $headful = false,
        public ?string $userAgent = null,
    ) {
    }
}

enum ChromeLifecycle: string
{
    case Ephemeral = 'ephemeral';
    case NamedPersistent = 'named_persistent';
    case LongLived = 'long_lived';
}

interface IdentityProvider
{
    public function getUserAgent(string $contextKey): ?string;

    public function saveUserAgent(string $contextKey, string $userAgent): void;
}
```

  Omit options = today’s defaults. `headful: true` throws unless `lifecycle` is `LongLived`. Opening long-lived headful **starts** headed Chrome on the same ContextKey profile as the headless worker. YAML `chrome.headless` applies to ephemeral and named persistent only.

- Chrome lifecycle is a BrowsingContext property at `open`. Omit = ephemeral. Not a Transport, not YAML-only. Per-request `transport: Chrome` does not change lifecycle. No path argument on `open`. YAML `chrome.profiles_dir` defaults to `%kernel.project_dir%/var/browsing/chrome`; on disk `{profiles_dir}/{ContextKey}`. Exclusive lock (named persistent) and SingletonLock (long-lived) stay internal. `captureNetwork` is ephemeral-only; named persistent and long-lived throw.
- BrowsingContext grows `waitUntilDisconnect()` (long-lived; others throw; tears down after disconnect) and `close()` (long-lived teardown; others no-op). `clear` stays the Cookie provider.
- Named persistent wires the existing Cookie provider: restore before the Chrome request, persist after; `Response` cookies exported. `NullCookieProvider` is cookieless named-persistent too. No public synchronizer. Long-lived does not wire the Cookie provider (cookies stay in the profile). Ephemeral stays cookieless (`Response` cookies `[]`). HTTP + long-lived Cookie-provider share is out. `clear()` does not wipe identity or the Chromium profile; named persistent’s next GET injects from the (possibly empty) port; long-lived `clear()` does not drop profile cookies.
- Identity provider is optional; omit = none. Bind globally or pass at `open`. Payload is UA only. Null `getUserAgent` = not yet created; first create saves the YAML default and sticks. Bound identity is HTTP `User-Agent` and Chrome launch UA on every lifecycle. Per-request `User-Agent` / `userAgent:` wins that request and does not rewrite the store. UA precedence: per-request; else bound identity; else `OpenOptions.userAgent` when identity is omitted; else YAML. Bound identity ignores `OpenOptions.userAgent`. `FilesystemIdentityProvider` is published in `sabat24\Browsing`; apps inject the service, never a path. `OpenOptions` is an `open` argument, not a glossary term. Glossary: **Identity provider**.
- Browse acts, long-lived Chrome only (HTTP / ephemeral / named persistent throw):

```php
/**
 * @param list<mixed> $arguments
 */
public function evaluate(string $script, array $arguments = []): mixed;

/**
 * @param array<string, mixed> $params
 */
public function cdpSend(string $method, array $params = []): mixed;

public function keyboard(string $keys): void;

public function waitForNavigation(): void;
```

  `evaluate` runs page JS and returns a value; non-empty `$arguments` are that script’s function parameters. No Page handle. `cdpSend` sends a CDP method and returns a decoded value; the app chooses method and payload. `keyboard` is one key or chord per call (`Ctrl+a`, `Backspace`, `Ctrl+v`); no Keyboard type. `waitForNavigation` waits after an act that caused navigation; timeout is `chrome.timeout_ms`. URL change is long-lived `browse()->get` (page stays). Click, type, dedicated clipboard, CSS/XPath, wait-for-selector stay later.
- Bot prevention: long-lived get does **not** post-scroll. Delay-before-request still applies to get if configured. Evaluate / CDP send / keyboard / wait-for-navigation are not requests and do not take that delay. Close-cooldown does not run per get.
- Logistic standing path: `^0.1` from `/opt/browsing-bundle` (`symlink: true`, versions `0.1.0`). Keep `chrome-php/chrome`. Drop direct BrowserKit. Keep `symfony/http-client`. Gitignored Compose volume on `logistic` bind-mounts `../../symfony/crawler` at `/opt/browsing-bundle:ro`. Delete in-tree Crawler, CLIs, YAML, tests, `CRAWLER_VERIFY_PEER` with no wrapper. Register `BrowsingBundle` by hand. YAML: HTTP timeout 30, max redirects 5, `verify_peer: true`, Ceneo UA/Accept/Accept-Language, delay 3000–8000, cooldown 1000, Chrome timeout 60000. Omit cookie dir. Test env zeroes delays. Do not migrate `var/crawler`. Keep `CHROME_PATH`.
- Logistic driver: `WebProductOffersContentProvider` injects the factory; only that class imports `sabat24\Browsing`. `open('ceneo', OpenOptions(transport: HttpBrowser, lifecycle: NamedPersistent, identity: FilesystemIdentityProvider))`. Product GET Chrome override; remaining-offers HttpBrowser GET with Referer / XHR / Accept; no Base URL. `CeneoFetchException` on transport failure and status ≥ 400. Regex, concatenate, origin, key string stay. Do not rename Scrapper.
- Translator standing path: same `^0.1` / `/opt/browsing-bundle`; Compose volume on `translator` bind-mounts `../symfony/crawler`. Keep `chrome-php/chrome` and `symfony/http-client`. Delete `GoogleTranslateBrowserSession` and `ChromeConfiguration`; drop `translator.chrome.*`. Register `BrowsingBundle` by hand. YAML: delay 0, cooldown 1000, Chrome timeout 60000; omit cookie dir and HTTP headers; no test delay file. Drop windowSize / excludedSwitches. One-time operator copy `var/chrome` → `var/browsing/chrome/google-translate` or re-run headful CLI; no migrate command; then drop `var/chrome` from config/docs. Keep `CHROME_PATH`.
- Translator driver: `ChromiumTranslateChunkAdapter` and the headful CLI inject the factory; only those two import `sabat24\Browsing`. Worker `open('google-translate', OpenOptions(transport: Chrome, lifecycle: LongLived, userAgent: $linuxUa))`; CLI same plus `headful: true`. Get for URL change; evaluate for locators/clicks/clipboard JS; keyboard for chords; wait-for-navigation after consent; `cdpSend` for clipboard grant payload. CLI: operator message, `waitUntilDisconnect`, `close` on SIGINT. Adapter wraps Chrome death/timeout as `GoogleBlockedException`. Worker does not `close()` per chunk. Move `translateUrl` to a translator helper; 60s poll/copy deadline is a translator constant. Do not rename the adapter or command. Locators, `DriverPausePolicy`, Messenger, captcha CLI copy stay.
- After Packagist (later): drop path repositories. Do not change bundle default `verify_peer`.

## Testing Decisions

A good test exercises **external behaviour at the highest existing seam**, never transport internals (flock, SingletonLock, ChromeCookie mapping, profile-path layout, chrome-php `Page` / `Browser` / `Message`).

**Seam 1 — BrowsingContextFactory:** boot the bundle, `open(ContextKey, ?OpenOptions)`, act through `browse` / `scrape` / `clear` / `waitUntilDisconnect` / `close`, assert on `Response` (status, url, content, cookies) or the thrown error. Local fixture, never Ceneo or Google. Chrome tests stay `@group chrome` and skip when the library or binary is missing. Prefer extending existing factory tests. Identity provider is an adapter on `open`, like Cookie provider: in-memory when the story is “custom port”; filesystem when the story is “UA survives a second open”. Cookie provider on named persistent: Chrome GET that sets cookies, then HttpBrowser GET on the same BrowsingContext sends them (visible on the fixture echo). Do not launch headed Chrome in CI; `headful: true` on non-long-lived throws at `open`; long-lived headed start is the translator CLI stub.

**Seam 2 — logistic Scrapper:** `WebProductOffersContentProvider`. Stub `BrowsingContextFactory` (as flights stubs it). Assert ContextKey `ceneo`, `OpenOptions` (HttpBrowser, named persistent, Identity provider), Chrome product GET then remaining-offers HTTP GET with XHR headers, concatenated HTML, `CeneoFetchException` on transport failure and status ≥ 400. Regex fixtures stay. Delete the in-tree Crawler test suite.

**Seam 3 — translator Google driver:** `ChromiumTranslateChunkAdapter` and `translator:google:browser-headful`. Stub the factory. Assert ContextKey `google-translate`, `OpenOptions` (Chrome, long-lived, optional `headful`, Linux `userAgent`, identity omitted), `evaluate` / `keyboard` / `cdpSend` / `waitForNavigation` / `waitUntilDisconnect` / `close`, and `GoogleBlockedException` on thrown Chrome death. Locator, page-signals, and pause tests stay. Delete `ChromeConfigurationTest`. Rewrite `GoogleBrowserHeadfulConsoleCommandTest` off `translator.chrome.user_data_dir`.

Flights, luxmed, and typy are not a fourth seam: rewrite existing factory stubs onto `OpenOptions` at the seams those cutover specs already locked.

Do not assert cookie-file layout, identity-file layout, profile directories, flock, stealth flags, or bundle transport class names from the apps.

Prior art: bundle `BrowsingContextFactoryChromeTest`, `BrowsingContextFactoryHttpCompletenessTest`, `BrowsingContextFactoryNullCookieProviderTest`; flights Airline callers stub the factory; logistic `ProductOffersTest` is rewritten onto stubs; translator `GoogleBrowserHeadfulConsoleCommandTest` is rewritten onto the factory.

### Coverage

Implementation tickets: 12–19. Rows marked `by-design` are policy. `covered` names are the intended seam tests, not existing methods.

| Story | Rule (one line) | Seam | Test | Status |
|-------|-----------------|------|------|--------|
| 1 | `open(ContextKey, ?OpenOptions)` only | BrowsingContextFactory | existing factory tests rewritten | covered |
| 2 | Omit options = v1 defaults | BrowsingContextFactory | BrowsingContextFactoryHttpCompletenessTest | covered |
| 3 | No positional leftover | bundle policy | none | by-design |
| 4 | OpenOptions fields | BrowsingContextFactory | existing factory tests rewritten | covered |
| 5 | `headful: true` unless long-lived throws | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 6 | Crawler tests move with signature | BrowsingContextFactory | existing factory tests rewritten | covered |
| 7 | Stay 0.1.0 / `^0.1` | bundle policy | none | by-design |
| 8 | No 1.0 stamp | bundle policy | none | by-design |
| 9 | Flights `OpenOptions(transport: Chrome)` | flights Airline | WizzairTimetableScraperTest | covered |
| 10 | luxmed PortalSession cookies/headers/baseUrl | luxmed Client | PortalSessionTest | covered |
| 11 | luxmed verifier headers-only OpenOptions | luxmed Client | PortalCredentialsVerifierTest | covered |
| 12 | typy fetcher omits second argument | typy DataProvider | DataProviderPageFetcherTest | covered |
| 13 | Ninja/Core JS HttpClient + NullCookieProvider on OpenOptions | typy DataProvider | FlashScoreNinjaFeedClientTest, FlashScoreCoreConfigExtractorTest | covered |
| 14 | No app-owned OpenOptions wrappers | app policy | none | by-design |
| 15 | Factory stubs rewrite `open` | flights / luxmed / typy | existing stub tests | covered |
| 16 | No dual `open` across path-mounted apps | bundle policy | none | by-design |
| 17 | Lifecycle at `open` | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 18 | Omit lifecycle = ephemeral | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 19 | Named persistent close-after-request | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 20 | Long-lived reuses the page | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 21 | Headful is long-lived only | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 22 | YAML `chrome.headless` ephemeral/named only | bundle policy | none | by-design |
| 23 | No path on `open` | bundle policy | none | by-design |
| 24 | `chrome.profiles_dir` / `{ContextKey}` | bundle config | none | documented-only |
| 25 | Per-request Chrome does not change lifecycle | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 26 | `captureNetwork` throws unless ephemeral | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 27 | Flights capture unchanged when lifecycle omitted | flights Airline | WizzairTimetableScraperTest | covered |
| 28 | `waitUntilDisconnect` long-lived | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 29 | `waitUntilDisconnect` throws on other lifecycles | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 30 | `close()` tears down long-lived | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 31 | `close()` no-op on ephemeral/named | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 32 | `waitUntilDisconnect` tears down after disconnect | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 33 | Named persistent Cookie provider restore/persist | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 34 | Named persistent `Response` cookies | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 35 | NullCookieProvider cookieless named-persistent | BrowsingContextFactory | BrowsingContextFactoryNullCookieProviderTest | covered |
| 36 | Long-lived does not wire Cookie provider | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 37 | Ephemeral `Response` cookies `[]` | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 38 | Same long-lived key → same profile cookies | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 39 | Different key → different profile | bundle policy | none | by-design |
| 40 | `clear` stays Cookie provider | BrowsingContextFactory | existing clear tests | covered |
| 41 | `clear` does not wipe identity or profile | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 42 | Named persistent after `clear` injects empty port | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 43 | Long-lived `clear` does not drop profile cookies | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 44 | Published Identity provider | BrowsingContextFactory | BrowsingContextFactoryIdentityProviderTest | covered |
| 45 | Omit identity = none | BrowsingContextFactory | BrowsingContextFactoryIdentityProviderTest | covered |
| 46 | Identity payload is UA only | bundle policy | none | by-design |
| 47 | First create seeds YAML UA and sticks | BrowsingContextFactory | BrowsingContextFactoryIdentityProviderTest | covered |
| 48 | Bound UA is HTTP and Chrome launch | BrowsingContextFactory | BrowsingContextFactoryIdentityProviderTest | covered |
| 49 | Per-request UA wins, does not rewrite store | BrowsingContextFactory | BrowsingContextFactoryIdentityProviderTest | covered |
| 50 | OpenOptions.userAgent when identity omitted | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 51 | Bound identity ignores OpenOptions.userAgent | BrowsingContextFactory | BrowsingContextFactoryIdentityProviderTest | covered |
| 52 | Inject FilesystemIdentityProvider, never a path | bundle policy | none | by-design |
| 53 | No public synchronizer | bundle policy | none | by-design |
| 54 | `evaluate` long-lived, returns a value | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 55 | `cdpSend` long-lived | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 56 | `keyboard` chords, no Keyboard type | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 57 | `waitForNavigation` long-lived | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 58 | Browse acts throw off long-lived | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 59 | Long-lived URL change is `get` | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 60 | Ephemeral/named wait stays inside get/capture | bundle policy | none | by-design |
| 61 | Long-lived get does not post-scroll | BrowsingContextFactory | BrowsingContextFactoryChromeTest | covered |
| 62 | Delay still applies to long-lived get | BrowsingContextFactory | BrowsingContextFactoryBotPreventionTest | covered |
| 63 | Acts are not delayed as requests | BrowsingContextFactory | BrowsingContextFactoryBotPreventionTest | covered |
| 64 | Close-cooldown not per long-lived get | BrowsingContextFactory | BrowsingContextFactoryBotPreventionTest | covered |
| 65 | No click/type/clipboard/CSS this cutover | bundle policy | none | by-design |
| 66 | Logistic path require `^0.1` | logistic Composer | none | documented-only |
| 67 | Gitignored Compose bind-mount on `logistic` | logistic Docker | none | documented-only |
| 68 | Lock/json only committed files | logistic Composer | none | documented-only |
| 69 | Keep `chrome-php/chrome` in logistic | logistic Composer | none | documented-only |
| 70 | Drop direct BrowserKit in logistic | logistic Composer | none | documented-only |
| 71 | Keep `symfony/http-client` in logistic | logistic Composer | none | documented-only |
| 72 | Hand-register BrowsingBundle + YAML | logistic app | none | documented-only |
| 73 | Delete in-tree Crawler, no wrapper | logistic app | none | documented-only |
| 74 | No fetch/test-scraper CLI | logistic app | none | documented-only |
| 75 | Delete `CRAWLER_VERIFY_PEER` | logistic env | none | documented-only |
| 76 | Logistic `browsing.yaml` HTTP + headers | logistic config | none | documented-only |
| 77 | Logistic delays + test zeroing | logistic config | none | documented-only |
| 78 | Logistic Chrome timeout 60000 | logistic config | none | documented-only |
| 79 | Omit `cookie_dir` | logistic config | none | documented-only |
| 80 | Do not migrate `var/crawler` | logistic app | none | documented-only |
| 81 | Provider injects factory, returns HTML | logistic Scrapper | ProductOffersTest | covered |
| 82 | Only provider imports Browsing | logistic Scrapper | none | by-design |
| 83 | Open `ceneo` named-persistent + identity | logistic Scrapper | ProductOffersTest | covered |
| 84 | Chrome product GET then remaining-offers HTTP | logistic Scrapper | ProductOffersTest | covered |
| 85 | No Base URL on logistic `open` | logistic Scrapper | ProductOffersTest | covered |
| 86 | Transport / ≥400 → `CeneoFetchException` | logistic Scrapper | ProductOffersTest | covered |
| 87 | Ceneo domain stays in logistic | logistic app | none | by-design |
| 88 | Delete Crawler tests; rewrite ProductOffersTest | logistic tests | ProductOffersTest | covered |
| 89 | Standing path in logistic AGENTS.md | logistic docs | none | documented-only |
| 90 | Do not rename Scrapper | logistic app | none | by-design |
| 91 | Translator path require `^0.1` | translator Composer | none | documented-only |
| 92 | Gitignored Compose bind-mount on `translator` | translator Docker | none | documented-only |
| 93 | Lock/json only committed files | translator Composer | none | documented-only |
| 94 | Keep `chrome-php/chrome` in translator | translator Composer | none | documented-only |
| 95 | Keep `symfony/http-client` in translator | translator Composer | none | documented-only |
| 96 | Hand-register BrowsingBundle + YAML | translator app | none | documented-only |
| 97 | Delete Chrome session/config, no Page | translator app | none | documented-only |
| 98 | Drop `translator.chrome.*` | translator config | none | documented-only |
| 99 | Translate URL stays a translator helper | translator Google | none | by-design |
| 100 | 60s poll/copy deadline stays translator | translator Google | none | by-design |
| 101 | Translator browsing.yaml delay 0 / timeout 60000 | translator config | none | documented-only |
| 102 | Omit cookie dir and HTTP headers | translator config | none | documented-only |
| 103 | No windowSize / excludedSwitches extras | bundle policy | none | by-design |
| 104 | One-time `var/chrome` copy, no migrate command | translator ops | none | documented-only |
| 105 | Drop `var/chrome` from config/docs | translator docs | none | documented-only |
| 106 | Adapter + CLI inject factory | translator Google | GoogleBrowserHeadfulConsoleCommandTest | covered |
| 107 | Only adapter and CLI import Browsing | translator Google | none | by-design |
| 108 | Open `google-translate` long-lived (+ headful CLI) | translator Google | ChromiumTranslateChunkAdapterTest, GoogleBrowserHeadfulConsoleCommandTest | covered |
| 109 | Language-pair change via `browse()->get` | translator Google | ChromiumTranslateChunkAdapterTest | covered |
| 110 | Locators via `evaluate`, scripts in translator | translator Google | ChromiumTranslateChunkAdapterTest | covered |
| 111 | Chords via `keyboard` | translator Google | ChromiumTranslateChunkAdapterTest | covered |
| 112 | Consent then `waitForNavigation` | translator Google | ChromiumTranslateChunkAdapterTest | covered |
| 113 | Grant via `cdpSend` app payload | translator Google | ChromiumTranslateChunkAdapterTest | covered |
| 114 | CLI waitUntilDisconnect + close on SIGINT | translator Google | GoogleBrowserHeadfulConsoleCommandTest | covered |
| 115 | Chrome death → `GoogleBlockedException` | translator Google | ChromiumTranslateChunkAdapterTest | covered |
| 116 | Worker does not `close()` per chunk | translator Google | ChromiumTranslateChunkAdapterTest | covered |
| 117 | Delete ChromeConfigurationTest | translator tests | none | documented-only |
| 118 | Rewrite headful CLI test off user_data_dir | translator Google | GoogleBrowserHeadfulConsoleCommandTest | covered |
| 119 | Locator / pause tests stay | translator Google | existing locator tests | covered |
| 120 | Standing path + profile copy in translator AGENTS.md | translator docs | none | documented-only |
| 121 | Translate domain stays in translator | translator app | none | by-design |
| 122 | Do not rename adapter or headful command | translator app | none | by-design |
| 123 | No extra published helpers | bundle policy | none | by-design |
| 124 | Packagist / 1.0 deferred | bundle policy | none | by-design |
| 125 | Drop path repo after Packagist | logistic / translator Composer | none | documented-only |
| 126 | Pointer from v1 spec to this spec | v1 docs | none | documented-only |
| 127 | Cook-it not extracted | scope | none | by-design |
| 128 | Bundle default `verify_peer` unchanged | bundle policy | none | by-design |

## Out of Scope

- Packagist / GitHub send / 1.0 stamp (1.0 becomes eligible after both apps have no in-tree browsing; hosting is a later effort).
- Cook-it; extracting cook-it DDD or live-grid as packages.
- Rewriting locked v1 stories (pointer only).
- Changing bundle default `verify_peer`.
- Site parsers and site drivers (Ceneo remaining-offers regex, Google locators, Translate job pipeline, Messenger).
- Captcha / consent recovery as a bundle product (translator CLI). Origin permission grants as a product.
- CSS/XPath, wait-for-selector, selector click, type, dedicated clipboard. Action-scoped paste/read/nav pauses as Bot prevention (translator `DriverPausePolicy`).
- HTTP + long-lived Cookie-provider sync.
- Chrome POST, explicit `saveSession`, a second clear API, Bot-prevention override port.
- Migrating leftover `var/crawler` or inventing a `var/chrome` migrate command.
- Performing the PHP cutover (implementation tickets 12–19).

## Further Notes

- Language: [GLOSSARY.md](../../GLOSSARY.md). ContextKey `ceneo` / `google-translate` is not a User. `WebProductOffersContentProvider` is the logistic façade over a BrowsingContext. `ChromiumTranslateChunkAdapter` is the translator façade. **Chrome lifecycle**, **Cookie provider**, **Identity provider**, **Browse façade**, **Evaluate**, **CDP send**, **Close**, **Wait-until-disconnect**. `OpenOptions` is not a glossary term.
- Architecture: ADR 0001, ADR 0002, ADR 0003. v1 contract: [crawler-spec/spec.md](../crawler-spec/spec.md). Playbooks: [Logistic cutover playbook](issues/07-logistic-cutover-playbook.md), [Translator cutover playbook](issues/08-translator-cutover-playbook.md). Helpers: [Bundle helper surface](issues/09-bundle-helper-surface.md). Contract move: [OpenOptions contract move](issues/11-openoptions-contract-move.md). Semver: [Semver for Chrome-lifecycle growth](issues/10-semver-for-chrome-lifecycle-growth.md).
- Implementation tickets: [12 OpenOptions on Browsing](issues/12-openoptions-on-browsing.md), [13 OpenOptions in flights, luxmed, and typy](issues/13-openoptions-in-flights-luxmed-typy.md), [14 Named persistent Chrome and Cookie provider](issues/14-named-persistent-chrome-and-cookie-provider.md), [15 Identity provider](issues/15-identity-provider.md), [16 Long-lived Chrome](issues/16-long-lived-chrome.md), [17 Long-lived Browse acts](issues/17-long-lived-browse-acts.md), [18 Logistic whole cutover](issues/18-logistic-whole-cutover.md), [19 Translator whole cutover](issues/19-translator-whole-cutover.md). Frontier is 12. This spec does not perform them.
