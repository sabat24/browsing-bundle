# Translator production browsing vs locked v1 Chrome surface

Primary sources: translator `src/Translator/Infrastructure/GoogleTranslate` and `translator:google:browser-headful` (`GoogleBrowserHeadfulConsoleCommand`), `config/services.yaml` Chrome parameters, bundle `src/` and `tests/BrowsingContextFactoryChromeTest.php` (plus Bot-prevention Chrome tests), locked [spec.md](../../crawler-spec/spec.md) story 60 / 98 and Implementation Decisions. HTTP CLI (`translator:submit` / `translate` / `status` / `retry`) is noted but is not browsing.

## Gist

Translator **production** browsing is **one Chrome stack**, not HTTP and not `captureNetwork`:

1. **Worker path** — a process-singleton `GoogleTranslateBrowserSession` launches Chromium against durable `var/chrome`, reuses the in-process `Page` while headless, navigates `translate.google.com` when the language pair is missing, then drives the text UI (consent click, keyboard paste, clipboard copy, JS locators, action-scoped pauses). There is no ContextKey, no Cookie provider, no GET-as-product.
2. **Headful recovery** — `translator:google:browser-headful` starts the **same** profile headed, waits until the operator closes the window. Headful is a Chrome lifecycle. Captcha/consent recovery is **not** a bundle product.

Locked v1 Chrome is the **flights** shape: `BrowsingContextFactory::open` + `Transport::Chrome` + **ephemeral cookieless** GET / `scrape()->captureNetwork`, profile deleted before return, Bot delay/cooldown/scroll. That surface **cannot** express translator’s production act. **No proven bundle hole** versus locked v1 (v1 never promised long-lived Chrome — story 60, 98). Cutover needs **deferred** capabilities: long-lived reused page + headful + SingletonLock hygiene, plus browse acts (keyboard, clipboard, click, public wait-for-navigation) and action-scoped pauses. Google locators, Translate chunk/Messenger, origin clipboard grants, and the captcha CLI stay in translator.

## v1 Chrome surface (locked)

Story 60 leaves CSS/XPath, wait-for-selector, click, type, keyboard, public wait-for-navigation, clipboard, named persistent Chrome, long-lived/headful Chrome, Chrome cookie sync, Chrome POST, identity port, `saveSession`, `clearAllCookies`, and a Bot-prevention override port **unimplemented**. Story 98 requires v1 Chrome types not to assume ephemeral is the only lifecycle forever. Implementation Decisions: Chrome v1 is ephemeral, cookieless, GET body + `captureNetwork`, stealth flags, per-request `userAgent:`; Bot prevention is delay-before-request (default 0), cooldown after Chrome close, post-navigation scroll; action-scoped pauses and captcha/headful recovery are later / not Bot prevention; origin permission grants are out of product ([spec.md](../../crawler-spec/spec.md) stories 36–51, 60–62, 98; Implementation Decisions “Chrome v1”, “Bot prevention v1”, “Out of this product”, “Specified for later”). Capability set matches ([04-v1-capability-set.md](../../crawler-spec/issues/04-v1-capability-set.md)).

Published shapes: [BrowsingContextFactory.php](../../../src/BrowsingContextFactory.php), [Browse.php](../../../src/Browse.php), [Scrape.php](../../../src/Scrape.php), [HttpBrowse.php](../../../src/Infrastructure/Context/HttpBrowse.php) (`executeWithChrome` GET-only), [ChromeScrape.php](../../../src/Infrastructure/Context/ChromeScrape.php), [EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php), [Transport.php](../../../src/Transport.php), [ContextKey.php](../../../src/ContextKey.php). Proven in `BrowsingContextFactoryChromeTest`: `open` with key + `Transport::Chrome`, `browse()->get` returns page HTML and empty cookies, Chrome POST throws, `userAgent:` on GET, `captureNetwork` keep/no-match, cookieless vs HTTP jar, ephemeral `/tmp/browsing_chrome_*` removed after capture. Bot: delay default 0, Chrome GET scrolls, cooldown after close (`BrowsingContextFactoryBotPreventionTest`).

## Production browsing scope in translator

No in-tree Crawler. No `SessionKey`. Cookies live in the Chromium profile, not a Cookie provider.

| Area | Role |
|------|------|
| [ChromiumTranslateChunkAdapter.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php) | `TranslateChunkPort`: reuse page, consent, paste, wait for result, copy via clipboard |
| [GoogleTranslateBrowserSession.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) | Launch + page reuse (headless) / headful start; `translateUrl`; clipboard origin grant |
| [ChromeConfiguration.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromeConfiguration.php) | Binary, 60s timeout, `var/chrome`, stale `SingletonLock` release |
| [DriverPausePolicy.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/DriverPausePolicy.php) | After-nav / before-paste / after-read random sleeps |
| [GoogleTranslateUiLocator.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateUiLocator.php) | Site JS/DOM locators (copy, source, clear, consent, overlay) |
| [GoogleTranslatePageSignals.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslatePageSignals.php) | Consent URL, blocked/captcha/`/sorry/` |
| [GoogleBrowserHeadfulConsoleCommand.php](/home/sabat/projects/translator/src/Translator/Presentation/Command/GoogleBrowserHeadfulConsoleCommand.php) | Headed Chromium on the worker profile; `waitUntilClosed` |
| [ProcessNextTranslationUnitHandler.php](/home/sabat/projects/translator/src/Translator/Application/MessageHandler/ProcessNextTranslationUnitHandler.php) | Production caller of `TranslateChunkPort`; Messenger gap/retry via [ChunkDelayPolicy.php](/home/sabat/projects/translator/src/Translator/Application/Pacing/ChunkDelayPolicy.php) |

Wiring: [services.yaml](/home/sabat/projects/translator/config/services.yaml) L22–24 (`CHROME_PATH`, `timeout_ms: 60000`, `user_data_dir: '%kernel.project_dir%/var/chrome'`), L16–21 pause env, L39 `TranslateChunkPort` → adapter. `App\` autowire is shared by default, so `GoogleTranslateBrowserSession` is one instance per worker process.

---

## Classification

### 1 — Expressible on v1 with an app rewrite

Thin slice only. It does **not** make `TranslateChunkPort` work on locked v1.

| Behaviour | Evidence | v1 mapping |
|-----------|----------|------------|
| Mandatory ContextKey (new) | No key today; identity is `userDataDir` ([ChromeConfiguration.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromeConfiguration.php) L16–17, L28–31; [services.yaml](/home/sabat/projects/translator/config/services.yaml) L24) | `open(ContextKey::fromString('…'), transport: Transport::Chrome)` ([BrowsingContextFactory.php](../../../src/BrowsingContextFactory.php) L25–31; [ContextKey.php](../../../src/ContextKey.php) L11–13; story 6, 98). Cutover invents a key (e.g. `google-translate`) for logging; it does not persist Google cookies |
| Chrome binary + `CHROME_PATH` | [ChromeConfiguration.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromeConfiguration.php) L33–51; parameter [services.yaml](/home/sabat/projects/translator/config/services.yaml) L22 | [ChromeBinaryResolver.php](../../../src/Infrastructure/Chrome/ChromeBinaryResolver.php); `chrome.binary` / env ([Configuration.php](../../../src/DependencyInjection/Configuration.php) L78–80; story 53–54). Translator’s extra candidate `vendor/chrome-php/chrome/bin/browser-linux` stays an app `CHROME_PATH` if needed |
| Timeout 60s | [services.yaml](/home/sabat/projects/translator/config/services.yaml) L23 | Override `chrome.timeout_ms` (bundle default 30_000, [Configuration.php](../../../src/DependencyInjection/Configuration.php) L84–87) |
| Stealth / launch flags overlap | `noSandbox`, `--disable-gpu`, `--disable-dev-shm-usage`, `--disable-blink-features=AutomationControlled` ([GoogleTranslateBrowserSession.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) L117–129) | Same customFlags on ephemeral launch ([EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php) L40–49, L95–104; story 53) |
| Fixed Chrome/131 UA | Linux UA constant ([GoogleTranslateBrowserSession.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) L16–17) | `userAgent:` on Chrome GET / capture (test `testUserAgentOnChromeGet`); bundle default is Windows Chrome/131 ([Configuration.php](../../../src/DependencyInjection/Configuration.php) L17–21; test `testChromeDefaultUserAgentMatchesHttpBundleDefault`). Useless on ephemeral GET because the page is then closed |
| Transport failure throws | `OperationTimedOut` / `TargetDestroyed` → `GoogleBlockedException` ([ChromiumTranslateChunkAdapter.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php) L60–62) | Uncaught transport / Chrome crash throws (story 29). Keep the wrap at the adapter |
| Headless worker default | `page()` calls `start(true)` ([GoogleTranslateBrowserSession.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) L32, L42) | Bundle `chrome.headless` default true ([Configuration.php](../../../src/DependencyInjection/Configuration.php) L81–82). Global YAML cannot mix worker headless + CLI headful — that is later lifecycle, not a YAML rewrite |

**Not a rewrite of the production act:** `browse()->get($translateUrl)` returns HTML then **closes and deletes** the profile ([EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php) L31–80; test `testEphemeralProfileRemovedAfterCapture`). `scrape()->captureNetwork` returns an XHR body ([Scrape.php](../../../src/Scrape.php); test `testCaptureNetworkReturnsMatchedBodyAndUrl`). Translator never treats the document or a network body as the translation; it pastes into the live UI and reads the clipboard ([ChromiumTranslateChunkAdapter.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php) L44–59, L183–215, L396–435).

### 2 — Proven bundle hole

_None versus locked v1._ Ephemeral cookieless GET, `captureNetwork`, delay-before-request, Chrome close-cooldown, and post-navigation scroll are implemented and proven (`BrowsingContextFactoryChromeTest`, `BrowsingContextFactoryBotPreventionTest`). Translator’s missing pieces are **named as later** (story 60; Implementation Decisions “Specified for later”; capability set “Chrome lifecycles: … long-lived reused page / headful / SingletonLock hygiene”, browse keyboard/clipboard/click, action-scoped pauses) or **out of product** (site locators, origin grants, Messenger pacing, captcha recovery as a product). Do not invent `evaluate` / Page-handle / `userDataDir` APIs here — those belong to later lifecycle / browse-façade tickets.

A cookieless Chrome GET is **not** a hole for translator: v1 cookie port is intentionally unwired (story 36; test `testChromeIsCookieless`). Translator has no Cookie provider to attach.

### 3 — Deferred v1 capability

#### Translator **needs** for cutover

| Item | Evidence | Spec |
|------|----------|------|
| Long-lived reused page | `page()` returns the existing `Page` while `$this->headless` and not closed ([GoogleTranslateBrowserSession.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) L30–45). Worker is one shared session per process | Story 60 / 98; Implementation Decisions “named persistent + exclusive lock, long-lived reused page / headful / SingletonLock hygiene … later”; glossary **Chrome lifecycle** “long-lived (reused page, optional headful)” |
| Durable disk profile (`var/chrome`) | `userDataDir` on every launch ([GoogleTranslateBrowserSession.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) L115–120); [services.yaml](/home/sabat/projects/translator/config/services.yaml) L24. Google consent/cookies survive process restart | Same later lifecycle (not v1 `/tmp/browsing_chrome_*` + delete, [EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php) L251–258, L76–80) |
| Headful on that profile | `openHeadfulTranslateUi` → `start(false)` ([GoogleTranslateBrowserSession.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) L47–52, L111–114); CLI [GoogleBrowserHeadfulConsoleCommand.php](/home/sabat/projects/translator/src/Translator/Presentation/Command/GoogleBrowserHeadfulConsoleCommand.php) L65–71 | Headful is the lifecycle. Captcha CLI stays in the app (section 4). Spec: “Captcha/headful recovery is the long-lived Chrome lifecycle, not Bot prevention” |
| SingletonLock hygiene | Stale symlink hostname/pid → unlink `SingletonLock` / `SingletonSocket` / `SingletonCookie` ([ChromeConfiguration.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromeConfiguration.php) L60–84) | Capability set: SingletonLock hygiene with long-lived |
| Keyboard | Ctrl+A / Backspace to clear; Ctrl+V to paste ([ChromiumTranslateChunkAdapter.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php) L174–179, L211–214) | Story 60 browse: keyboard |
| Clipboard read/write | `execCommand('copy')` then `navigator.clipboard.writeText` / `readText` after copy-button click ([ChromiumTranslateChunkAdapter.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php) L183–236, L396–435) | Story 60 clipboard (Chrome-only); capability set “Clipboard read/write (Chrome-only)” |
| Click (generic act) | JS `.click()` on consent, clear-source, copy button ([ChromiumTranslateChunkAdapter.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php) L101–113, L161–163, L406) | Story 60 browse: click. Locators stay in translator (section 4) |
| Public wait-for-navigation | `navigate(…).waitForNavigation(Page::LOAD, timeout)` after URL change; `waitForReload` after consent ([ChromiumTranslateChunkAdapter.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php) L80–81, L118–122, L271–272). v1 wait is **inside** GET/capture only ([EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php) L54–61, L209–216) | Story 60 “public wait-for-navigation” |
| Action-scoped pauses | After navigation, before paste, after read ([DriverPausePolicy.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/DriverPausePolicy.php); defaults [services.yaml](/home/sabat/projects/translator/config/services.yaml) L10–21; used [ChromiumTranslateChunkAdapter.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php) L52–57, L253) | Implementation Decisions: “Action-scoped pauses and an override port are later”; capability set “action-scoped pauses (before paste / after read)” |

These are **not** named-persistent+flock (logistic: close after each GET). Translator keeps the page open across chunks and uses Chromium’s own SingletonLock, not an app `flock`.

#### Translator **does not need**

| Item | Evidence | Spec |
|------|----------|------|
| `scrape()->captureNetwork` | No network-body keep; translation is clipboard text | Stories 37–46; flights shape |
| Cookie provider / Chrome cookie sync | No `CookieProvider`; cookies stay in `userDataDir` | Story 36 v1 cookieless; cookie sync later — unneeded if the long-lived profile **is** the identity |
| Identity port | UA is a launch constant, not a persisted per-key identity | Later; `userAgent:` already exists on v1 Chrome GET |
| `browse()->post` / Chrome POST | No POST | Stories 20–21 |
| Explicit `saveSession` / `clearAllCookies` | Profile persists by existing; no save API | Story 60 |
| Named persistent + exclusive flock | Not this app’s lock; no close-after-GET | Later for logistic |
| Bot-prevention override port | Needs action-scoped pauses, not a per-context delay strategy | Story 51 / 60 |
| Delay-before-request as the Translate pause | Pauses are after nav / around paste and read, not before a GET ([DriverPausePolicy.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/DriverPausePolicy.php)) | Story 47; default 0 ([Configuration.php](../../../src/DependencyInjection/Configuration.php) L37–47; test `testBootsWithExtensionDefaultsAndNoForcedDelay`) |
| Cooldown after Chrome close | Worker **must not** close per chunk ([GoogleTranslateBrowserSession.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) L30–45). Cooldown is flights post-close ([EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php) L78, L236; test `testChromeCooldownAfterCloseIsConfigurable`) | Story 49 |
| Post-navigation scroll | No `scrollTo` in translator Chrome | Story 50; v1 GET always scrolls ([EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php) L63–66, L241–248; test `testChromeGetPerformsPostNavigationScroll`) — a **cost** if Translate were forced onto `browse()->get` |
| CSS/XPath, `type`, wait-for-selector as scrape | Locators are injected JS; input is paste not type; overlay/copy wait is Google polling inside `callFunction` ([GoogleTranslateUiLocator.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateUiLocator.php); [ChromiumTranslateChunkAdapter.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php) L280–394) | Story 60 scrape/browse later; keep polling in the app |
| Per-request Transport override | Chrome-only; no HTTP browsing | Stories 9–10 |
| HTTP GET/POST / filesystem cookies / Base URL | No Crawler | v1 HTTP unused |

### 4 — Site-specific; stays in translator

| Item | Evidence |
|------|----------|
| `translate.google.com` URL (`hl`, `op`, `sl`, `tl`) | [GoogleTranslateBrowserSession.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) L89–104 |
| UI locators (copy / source / clear / consent / overlay `div.xsPT1b`) and `pageHelpersJs` | [GoogleTranslateUiLocator.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateUiLocator.php) |
| Consent click loop, overlay/copy polling, paste/copy sequence | [ChromiumTranslateChunkAdapter.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php) |
| Blocked / captcha / `chrome-error://` / `/sorry/` / unusual-traffic | [GoogleTranslatePageSignals.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslatePageSignals.php) |
| `Browser.grantPermissions` clipboard origin grant for `https://translate.google.com` | [GoogleTranslateBrowserSession.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) L135–150. Story 62: origin permission grants **out of product** |
| `TranslateChunkPort`, chunk pack/unpack, bisection, `GoogleBlockedException` | [TranslateChunkPort.php](/home/sabat/projects/translator/src/Translator/Domain/Port/TranslateChunkPort.php); [ProcessNextTranslationUnitHandler.php](/home/sabat/projects/translator/src/Translator/Application/MessageHandler/ProcessNextTranslationUnitHandler.php) L168–206, L161 |
| Messenger gap between chunks, retry backoff, pacer freeze on `GOOGLE_BLOCKED` | [ChunkDelayPolicy.php](/home/sabat/projects/translator/src/Translator/Application/Pacing/ChunkDelayPolicy.php); handler L161–164, L304–348. Story 62: Messenger pacing out of product |
| Captcha/consent **CLI** (`translator:google:browser-headful`, `--sl` / `--tl`, wait-until-closed, copy) | [GoogleBrowserHeadfulConsoleCommand.php](/home/sabat/projects/translator/src/Translator/Presentation/Command/GoogleBrowserHeadfulConsoleCommand.php). Headful lifecycle is bundle; this command is not |
| Launch extras: `windowSize` 1280×900, `excludedSwitches: enable-automation` | [GoogleTranslateBrowserSession.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) L123–129. Not v1 stealth defaults; ride with later lifecycle or stay in the app — do not invent a v1 flag |

---

## Can locked v1 Chrome GET / `captureNetwork` express Translate?

**No.** The production call is not a fetch:

```php
$page = $this->session->page();
$this->ensureTranslateUi($page, $sourceLanguage, $targetLanguage);
$this->pausePolicy->sleepAfterNavigation();
// … paste via clipboard + keyboard, wait, copy button, clipboard read …
```

([ChromiumTranslateChunkAdapter.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php) L50–57.)

That does not map onto:

```php
$context = $factory->open(ContextKey::fromString('google-translate'), transport: Transport::Chrome);
$context->browse()->get($url);           // HTML, then profile gone
$context->scrape()->captureNetwork($url, $keep); // XHR body, then profile gone
```

Both v1 Chrome acts create `/tmp/browsing_chrome_*`, GET, optional scroll, **close, cooldown, delete profile** ([EphemeralChromeExecutor.php](../../../src/Infrastructure/Chrome/EphemeralChromeExecutor.php) L31–80, L86–238). Cookies on the Response are always `[]` (test `testBrowseGetChromeReturnsPageHtml`, `testCaptureNetworkReturnsMatchedBodyAndUrl`). Translator’s Google session **is** that profile plus an open page.

### Costs of forcing Translate onto v1 ephemeral Chrome

| Cost | Why |
|------|-----|
| Lose consent / Google cookies every chunk | Profile deleted before return; cookieless by design (story 36) |
| Lose in-process page reuse | `page()` reuse ([GoogleTranslateBrowserSession.php](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) L32–36) vs new Browser every GET |
| No paste / copy / click / clipboard | Browse v1 is get/post/request only ([Browse.php](../../../src/Browse.php)); scrape v1 is `captureNetwork` only ([Scrape.php](../../../src/Scrape.php)) |
| Unwanted scroll + optional close-cooldown | Stories 49–50; translator does neither on the worker path |
| Global `chrome.headless` | Cannot be false for CLI and true for the worker in one process ([Configuration.php](../../../src/DependencyInjection/Configuration.php) L81–82 vs `start(bool $headless)`) |
| Bot delay-before-request | Wrong seam for before-paste / after-read (story 47 vs later action-scoped pauses) |
| Mandatory ContextKey | Story 5–6; useful for logs, not a substitute for `userDataDir` |

None of these are v1 bugs. They are **product costs** for tickets [04-chrome-lifecycle-surface.md](../issues/04-chrome-lifecycle-surface.md) and [06-browse-facade-acts.md](../issues/06-browse-facade-acts.md): grow later lifecycle + a production-needed browse subset, then rewrite the adapter onto `BrowsingContextFactory`. Do not wrap ephemeral GET.

---

## Ticket checklist (v1 Chrome surface)

| Requirement | Translator production | vs v1 |
|-------------|----------------------|-------|
| `BrowsingContextFactory::open` + ContextKey | none (durable `userDataDir` only) | **Later lifecycle** + invent a key; not a rewrite onto ephemeral `open` |
| Chrome ephemeral cookieless GET | `Page::navigate` on a long-lived profile; no `Response` as the product | **Not equivalent**; GET would close the session |
| `scrape()->captureNetwork` | unused | **Unused**; not a hole |
| Cookie provider | none | **Match** v1 Chrome (unwired). Cookie sync **not required** if the profile is the identity ([05](../issues/05-chrome-cookie-sync-and-identity-port.md)) |
| Bot delay before request | after-nav / before-paste / after-read | **Deferred** action-scoped pauses; delay-before-request is the wrong hook |
| Cooldown after Chrome close | no per-chunk close | **Does not need**; harmful to reuse |
| Post-navigation scroll | none | **Does not need**; imposed by v1 GET |
| Headful | CLI `start(false)` + `waitUntilClosed` | **Deferred** lifecycle; CLI/captcha stay in translator |

---

## Hole list (bundle blockers)

None identified against **locked v1**. Charting may grow Chrome lifecycle and browse acts for this **proven production gap versus later-specified capabilities**, not because GET/`captureNetwork`/Bot delay/cooldown/scroll are missing or broken. Captcha is not a bundle product.

---

## Non-browsing note

`translator:submit`, `translator:translate`, `translator:status`, `translator:retry` talk to the HTTP API ([SubmitJobConsoleCommand.php](/home/sabat/projects/translator/src/Translator/Presentation/Command/SubmitJobConsoleCommand.php) injects `TranslatorApiClientInterface`). They are not Chrome. `translator:jobs:purge-expired` is TTL only. Production browsing is the GoogleTranslate adapter plus `translator:google:browser-headful`.
