# Extractable helpers: logistic + translator → BrowsingContextFactory

Primary sources are production PHP under logistic `Crawler/` (HTTP + Chrome), translator `Translator/Infrastructure/GoogleTranslate`, and public types under `sabat24/browsing-bundle` `src/`.

Question: which pieces of a logistic and/or translator rewrite onto `BrowsingContextFactory` are **generic browsing** that the other remaining consumer and/or a future app would call, with no Ceneo or Google Translate knowledge?

Bar: a later cutover would call the **same** method. Ceneo-shaped and Google-shaped code stays in the apps.

Prior helper results are **cache, not a source of truth**: [typy extractable helpers](../../typy-cutover/issues/02-extractable-helpers.md) extracted none; [luxmed extractable helpers](../../luxmed-cutover/issues/02-extractable-helpers.md) extracted none. Language: [GLOSSARY.md](../../../GLOSSARY.md) (**Chrome lifecycle**, **Cookie provider**, **Identity port**, **Browse façade**, **Bot prevention**).

## Gist

**No extra published helper types beyond what sibling tickets already name.** HTTP cookie restore/persist, query merge, header merge, `BrowsingContext::clear`, ephemeral Chrome GET, binary resolve, stealth flags, Bot-prevention delay/cooldown/scroll, and YAML `chrome.headless` already live on the bundle. Logistic’s named profile + flock, translator’s long-lived page + headful launch + SingletonLock hygiene, logistic HTTP↔Chrome cookie sync, and logistic stable-UA identity are **generic browsing** a later app would call — but they are v1 “specified for later” product gaps ([crawler-spec](../../crawler-spec/spec.md) Chrome / identity / cookie-sync / action pauses), not new classes to extract from Ceneo or Google drivers. Placement belongs to [Chrome lifecycle surface](../issues/04-chrome-lifecycle-surface.md), [Chrome cookie sync and identity port](../issues/05-chrome-cookie-sync-and-identity-port.md), and [Browse façade acts](../issues/06-browse-facade-acts.md).

Do **not** publish logistic `ChromeProfileLock`, `CookieSynchronizer`, or `FilesystemSessionIdentityProvider`, nor translator `DriverPausePolicy` / clipboard-origin grants, as bundle helpers. Ceneo remaining-offers regex and XHR headers stay in logistic. Google locators, consent, blocked signals, Translate URL, and chunk orchestration stay in translator.

**Recommendation for [09-bundle-helper-surface](../issues/09-bundle-helper-surface.md):** the extractable-helpers list is empty beyond lifecycle/`open`, cookie-port-on-Chrome, identity port, and any Browse acts those tickets place. Add nothing else from these two apps.

## Bundle baseline (do not duplicate)

| Concern | Bundle location |
|--------|------------------|
| Open by key, transport, cookie override, context headers, base URL | [`BrowsingContextFactory::open`](/home/sabat/projects/symfony/crawler/src/BrowsingContextFactory.php), [`BrowsingContextFactoryInterface`](/home/sabat/projects/symfony/crawler/src/BrowsingContextFactoryInterface.php) |
| GET/POST/`Request`; Chrome GET only | [`Browse`](/home/sabat/projects/symfony/crawler/src/Browse.php), [`HttpBrowse::executeWithChrome`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Context/HttpBrowse.php) |
| Ephemeral Chrome: temp profile, close, delete dir, cookieless GET + `captureNetwork` | [`EphemeralChromeExecutor`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Chrome/EphemeralChromeExecutor.php), [`Scrape::captureNetwork`](/home/sabat/projects/symfony/crawler/src/Scrape.php) |
| Chrome binary candidates (`CHROME_PATH`, `/usr/bin/chromium`, `/opt/chrome/browser-linux`) | [`ChromeBinaryResolver`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Chrome/ChromeBinaryResolver.php) |
| Stealth flags, `headless`, timeout, `--user-agent` | [`EphemeralChromeExecutor::getPage`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Chrome/EphemeralChromeExecutor.php), [`BrowsingSettings`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Config/BrowsingSettings.php), YAML [`chrome.headless`](/home/sabat/projects/symfony/crawler/src/DependencyInjection/Configuration.php) |
| Post-navigation scroll | [`EphemeralChromeExecutor::simulateHumanScroll`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Chrome/EphemeralChromeExecutor.php) |
| Delay before request; cooldown after Chrome close | [`BotPreventionDelayer`](/home/sabat/projects/symfony/crawler/src/Infrastructure/BotPrevention/BotPreventionDelayer.php) |
| HTTP cookie restore/persist (BrowserKit ↔ `Cookie`) | [`ContextCookieSynchronizer`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Http/ContextCookieSynchronizer.php), [`CookieMapper`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Cookie/CookieMapper.php) |
| Cookie port + filesystem JSON + related domains | [`CookieProvider`](/home/sabat/projects/symfony/crawler/src/CookieProvider.php), [`FilesystemCookieProvider`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Cookie/FilesystemCookieProvider.php) |
| Clear whole context or one domain | [`BrowsingContext::clear`](/home/sabat/projects/symfony/crawler/src/BrowsingContext.php) (`?string $domain = null`); [`CookieProvider::clearCookies`](/home/sabat/projects/symfony/crawler/src/CookieProvider.php) |
| Query merge; headers → server params | [`UrlQueryBuilder`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Http/UrlQueryBuilder.php), [`HttpHeaderServerParameters`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Http/HttpHeaderServerParameters.php) |
| Response: status, URL, content, cookies (no `isSuccess`) | [`Response`](/home/sabat/projects/symfony/crawler/src/Response.php) |

v1 Chrome is **ephemeral and cookieless**; named persistent + exclusive lock, long-lived reused page / headful / SingletonLock hygiene, Chrome cookie sync, identity port, `clearAllCookies` as a separate name, keyboard/clipboard, and action-scoped pauses are specified for later, not implemented ([crawler-spec](../../crawler-spec/spec.md) lines 137–147). Glossary already names **Identity port** and the three **Chrome lifecycles** ([GLOSSARY.md](../../../GLOSSARY.md)). There is **no** Identity type under bundle `src/` (grep of `/home/sabat/projects/symfony/crawler/src`). `CookieMapper` maps BrowserKit only — no `HeadlessChromium\Cookies\Cookie`.

## Candidates evaluated

### 1. Named Chrome profile + exclusive flock

| | |
|---|---|
| **Logistic usage** | [`ChromeTransport::request`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php) acquires [`ChromeProfileLock`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeProfileLock.php) (`flock` `LOCK_EX` on `{profilesDir}/{sessionKey}.lock`), creates `{profilesDir}/{sessionKey}` (`userDataDir`), opens Chrome, GET, closes browser, releases lock. Profiles dir: `var/crawler/chrome` ([`crawler.yaml`](/home/sabat/projects/logistic/php/config/packages/crawler.yaml)). |
| **Translator** | One durable dir `var/chrome` ([`ChromeConfiguration::userDataDir`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromeConfiguration.php), [`services.yaml`](/home/sabat/projects/translator/config/services.yaml)). **No flock.** Exclusivity is “one Messenger consumer”. |
| **Bundle** | Temp dir `sys_get_temp_dir()/browsing_chrome_{uniqid}`, deleted after close ([`EphemeralChromeExecutor::createProfileDir`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Chrome/EphemeralChromeExecutor.php)). No lock. |
| **Later cutover would call same extracted API?** | A later app (and logistic) would select **named persistent + exclusive lock** at `open` / Chrome lifecycle — not `new ChromeProfileLock`. Translator would reuse a named dir without per-GET flock. |
| **Verdict** | **Clears the bar as Chrome lifecycle, not as a published helper class.** **Ticket 04.** Do not extract `ChromeProfileLock`. |

### 2. Chrome cookie sync (Cookie provider ↔ Chrome)

| | |
|---|---|
| **Logistic usage** | Each Chrome GET: `Network.enable`, `Network.clearBrowserCookies`, inject from [`CookieSynchronizer::load`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Service/CookieSynchronizer.php) via `ChromeCookie::create` + `Page::setCookies`, then `getAllCookies` → persist ([`ChromeTransport::injectCookies` / `exportCookies`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php)). HTTP uses the same synchronizer ([`HttpTransport`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php)). CookieProvider is the durable cookie store; the profile is wiped of cookies each launch. Production reason: Ceneo Chrome product GET then HTTP remaining-offers XHR with shared cookies ([`WebProductOffersContentProvider`](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php)) — the **sync mechanic** has no Ceneo URLs. |
| **Translator** | No `CookieProvider`. Cookies live in the Chromium profile (`userDataDir`). No inject/export. |
| **Bundle** | HTTP only ([`ContextCookieSynchronizer`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Http/ContextCookieSynchronizer.php)). Chrome GET returns `new Response(..., [])` ([`EphemeralChromeExecutor::getPage`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Chrome/EphemeralChromeExecutor.php) line 75). |
| **Later cutover** | Logistic would call cookie-port restore/persist on Chrome. Translator would **not** (profile-native cookies). A future HTTP+Chrome app would. |
| **Verdict** | **Clears the bar as wiring the existing Cookie provider onto Chrome, not as a new public synchronizer type.** **Ticket 05.** ChromeCookie ↔ `Cookie` mapping stays internal (extend `CookieMapper` or sibling), like today’s BrowserKit mapper. |

### 3. Identity / stable UA

| | |
|---|---|
| **Logistic usage** | [`FilesystemSessionIdentityProvider::getOrCreate`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Provider/FilesystemSessionIdentityProvider.php) persists `{userAgent}` JSON at `{storageDir}/sessions/{sessionKey}.json` (`var/crawler`). [`CrawlerClient::request`](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php) strips caller UA and forces identity UA. [`SessionIdentity`](/home/sabat/projects/logistic/php/src/Crawler/Domain/Model/SessionIdentity.php) is UA + headers. |
| **Translator** | Hardcoded `USER_AGENT` constant on [`GoogleTranslateBrowserSession`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php); passed as BrowserFactory `userAgent`. No per-key file. |
| **Bundle** | Default UA from YAML/settings ([`BrowsingSettings::defaultUserAgent`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Config/BrowsingSettings.php)); Chrome may pass per-request `$userAgent` ([`Browse::get`](/home/sabat/projects/symfony/crawler/src/Browse.php)). No identity port in `src/`. |
| **Later cutover** | Logistic would call a stable-per-`ContextKey` identity. Translator would keep a constant UA (settings or `open` headers). A future multi-context app would call the port. Glossary: **Identity port** — no User, no fingerprint. |
| **Verdict** | **Clears the bar as Identity port (ticket 05), not as extracting `FilesystemSessionIdentityProvider` under that name.** Default filesystem impl is the port’s default, same pattern as `FilesystemCookieProvider`. |

### 4. Long-lived page reuse

| | |
|---|---|
| **Logistic usage** | None. [`ChromeTransport::fetch`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php) `createPage` → navigate → HTML → `browser->close()` every GET. |
| **Translator usage** | [`GoogleTranslateBrowserSession::page`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php): if headless and page not closed, reuse; else `start(true)`. Adapter runs many UI steps on that page ([`ChromiumTranslateChunkAdapter::translate`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php)). |
| **Bundle** | Close before return ([`EphemeralChromeExecutor`](/home/sabat/projects/symfony/crawler/src/Infrastructure/Chrome/EphemeralChromeExecutor.php) `finally`). |
| **Later cutover** | Translator would select **long-lived**. Logistic would not (close-after-GET named persistent). A future multi-step UI app would. |
| **Verdict** | **Clears the bar as Chrome lifecycle (ticket 04), not as a session-wrapper class extracted from Google.** `page()` / Translate URL stay in translator. |

### 5. Headful launch

| | |
|---|---|
| **Logistic usage** | Config `crawler.chrome.headless` (default true) passed into `createBrowser(['headless' => ...])` ([`CrawlerConfiguration::isChromeHeadless`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Configuration/CrawlerConfiguration.php)). One global switch, not a recovery CLI. |
| **Translator usage** | [`openHeadfulTranslateUi`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) `start(false)`, navigate `translate.google.com`, [`waitUntilClosed`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php). CLI [`translator:google:browser-headful`](/home/sabat/projects/translator/src/Translator/Presentation/Command/GoogleBrowserHeadfulConsoleCommand.php) is captcha/consent recovery. |
| **Bundle** | YAML `chrome.headless` default true ([`Configuration`](/home/sabat/projects/symfony/crawler/src/DependencyInjection/Configuration.php)) already applied to ephemeral Chrome. No per-launch override, no wait-until-window-closed. |
| **Later cutover** | Generic piece: headed Chrome on the **same** named/long-lived profile. Google URL, sl/tl options, and the recovery command stay in translator. Map: captcha/consent CLI is out of product. |
| **Verdict** | **Clears the bar as long-lived/headful lifecycle (ticket 04).** **Does not** extract `openHeadfulTranslateUi` or the CLI. Global YAML `headless` is not enough for translator’s headless-worker vs headed-recovery split. |

### 6. SingletonLock hygiene

| | |
|---|---|
| **Logistic usage** | None. Crash leftovers would be a named-profile problem; lock file is app `flock`, not Chrome `SingletonLock`. |
| **Translator usage** | [`ChromeConfiguration::releaseStaleSingletonLock`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromeConfiguration.php): if `SingletonLock` target host/pid is dead (`/proc/{pid}`), unlink `SingletonLock` / `SingletonSocket` / `SingletonCookie`. Called from `ensureUserDataDir`. |
| **Bundle** | None (ephemeral dirs are deleted). |
| **Later cutover** | Any named or long-lived profile would need stale-lock cleanup after a crash. Logistic would call it once they keep profiles. No Google knowledge. |
| **Verdict** | **Clears the bar as Chrome lifecycle hygiene (ticket 04, named in v1 spec), not as a standalone public method apps must call.** Internal to named/long-lived open. |

### 7. Keyboard / clipboard

| | |
|---|---|
| **Logistic usage** | None (grep of `logistic/php/src`). Chrome is GET HTML only. |
| **Translator usage** | Ctrl+A / Backspace, Ctrl+V paste, `document.execCommand('copy')`, `navigator.clipboard.writeText` / `readText`, copy-button poll ([`ChromiumTranslateChunkAdapter`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php)). [`grantClipboardPermissions`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) uses `Browser.grantPermissions` with **`origin: https://translate.google.com`**. |
| **Bundle** | No keyboard/clipboard on [`Browse`](/home/sabat/projects/symfony/crawler/src/Browse.php). v1: later. Map: origin permission grants are out of product. |
| **Later cutover** | Logistic would not call keyboard. Origin grant + copy-button JS are Google-shaped. A future form-fill app might want generic press/type; that is [ticket 06](../issues/06-browse-facade-acts.md), not a helper extracted from the Translate adapter. |
| **Verdict** | **Does not clear this ticket’s bar** as an extra helper. Google-shaped production path; any generic subset is ticket 06. **Stay in translator** (`grantClipboardPermissions`, locators, clipboard marker). |

### 8. Action-scoped pauses

| | |
|---|---|
| **Logistic usage** | [`CrawlerClient::waitBeforeRequest`](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php) uses config min/max delay (3000–8000 ms in [`crawler.yaml`](/home/sabat/projects/logistic/php/config/packages/crawler.yaml)); Chrome adds scroll sleep + `session_cooldown_ms` after close ([`ChromeTransport::fetch`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php)). Same shape as bundle Bot prevention. |
| **Translator usage** | [`DriverPausePolicy`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/DriverPausePolicy.php): `sleepAfterNavigation` / `sleepBeforePaste` / `sleepAfterRead` (named Translate actions). Chunk-gap pauses live in application pacing, not this driver. |
| **Bundle** | `delayBeforeRequest` + `delayAfterChromeClose` + scroll ([`BotPreventionDelayer`](/home/sabat/projects/symfony/crawler/src/Infrastructure/BotPrevention/BotPreventionDelayer.php)). v1: action-scoped pauses are later; captcha/headful is lifecycle, not Bot prevention. |
| **Later cutover** | Logistic would use existing Bot-prevention config. Translator’s before-paste / after-read names are Google orchestration. Ticket 06 decides whether a generic in-page pause belongs on Bot prevention. |
| **Verdict** | **Does not clear the bar** as a new helper. Request/cooldown already in bundle. Named paste/read pauses **stay in translator**. |

### 9. `clearAllCookies`

| | |
|---|---|
| **Logistic usage** | [`CookieProviderInterface::clearAllCookies`](/home/sabat/projects/logistic/php/src/Crawler/Domain/Provider/CookieProviderInterface.php) + domain index ([`FilesystemCookieProvider`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Provider/FilesystemCookieProvider.php)). [`CrawlerClient::clearSession`](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php) → synchronizer `clear(null)`. CLI `--clear` ([`CrawlerFetchCommand`](/home/sabat/projects/logistic/php/src/Crawler/Application/Command/CrawlerFetchCommand.php)). Not called from Ceneo production driver. |
| **Translator** | No cookie provider to clear. |
| **Bundle** | [`BrowsingContext::clear(?string $domain = null)`](/home/sabat/projects/symfony/crawler/src/BrowsingContext.php) omit domain = whole context; [`CookieProvider::clearCookies($key, null)`](/home/sabat/projects/symfony/crawler/src/CookieProvider.php) deletes the context dir. v1 listed `clearAllCookies` as later **by name**; HTTP completeness already shipped the behavior as `clear`. |
| **Later cutover** | Would call `context->clear()`, not a second `clearAllCookies` method. |
| **Verdict** | **Does not clear the bar — already on the bundle.** Do not add a second clear API. |

### 10. HTTP cookie sync / query merge / headers (already researched)

| | |
|---|---|
| **Logistic HTTP** | [`HttpTransport`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/HttpTransport.php) `restoreToBrowser` / `persistFromBrowser`, local `headersToServer` with `CONTENT_TYPE` exception, [`UrlQueryBuilder`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Http/UrlQueryBuilder.php). Ceneo remaining-offers GET passes Referer / `X-Requested-With` / Accept at the client ([`WebProductOffersContentProvider`](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php)). |
| **Translator** | No in-tree HTTP crawler. |
| **Bundle** | Same mechanics on `HttpBrowse` (luxmed/typy cache). |
| **Verdict** | **Does not clear the bar — already in bundle.** Ceneo XHR header bag stays in the Ceneo driver. |

### 11. Chrome binary resolve / stealth / scroll / cooldown

| | |
|---|---|
| **Both apps** | Candidate binary lists and `--disable-gpu` / `--disable-dev-shm-usage` / `--disable-blink-features=AutomationControlled` ([`ChromeTransport::resolveBinaryPath`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Browser/ChromeTransport.php), [`ChromeConfiguration::resolveBinaryPath`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromeConfiguration.php), [`GoogleTranslateBrowserSession::start`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php)). Logistic scroll matches bundle `simulateHumanScroll`. Translator extra: `windowSize` `[1280, 900]`, `excludedSwitches: enable-automation`. Translator also tries `vendor/chrome-php/chrome/bin/browser-linux` (not in bundle resolver). |
| **Verdict** | **Does not clear the bar — already in bundle** (binary, flags, scroll, cooldown). `windowSize` / `excludedSwitches` are launch defaults for long-lived Chrome (ticket 04 internals), not published helpers. Vendor-path candidate stays app env/`CHROME_PATH`. |

### 12. `findElement` / CSS on last HTML

| | |
|---|---|
| **Logistic** | [`CrawlerClient::findElement`](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php) filters `$this->lastHtml`. **No production `src/` caller** besides the client. |
| **Translator** | Page reads go through Google locator JS ([`GoogleTranslateUiLocator`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateUiLocator.php)). |
| **Bundle** | CSS/XPath / wait-for-selector are later Scrape. |
| **Verdict** | **Does not clear the bar.** Unused logistic API; Google locators stay in translator. |

## App-shaped code (stay in the apps)

| Piece | Role | Source |
|-------|------|--------|
| Ceneo remaining-offers regex + XHR headers | Site parser / second-leg GET | [`WebProductOffersContentProvider`](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php) |
| Ceneo session key `'ceneo'` | App ContextKey | same |
| `Accept-Language: pl-PL` | App default headers | [`crawler.yaml`](/home/sabat/projects/logistic/php/config/packages/crawler.yaml) |
| `ScrapedPage` success/error envelope | Old crawler type; bundle uses `Response::$status` | [`CrawlerClient`](/home/sabat/projects/logistic/php/src/Crawler/Application/Service/CrawlerClient.php) |
| Symfony `FilesystemAdapter` cookie files | Cutover migration, not a Browse method (same as typy research) | [`FilesystemCookieProvider`](/home/sabat/projects/logistic/php/src/Crawler/Infrastructure/Provider/FilesystemCookieProvider.php) |
| `translateUrl` / `hl=en&op=translate` | Google Translate URL | [`GoogleTranslateBrowserSession::translateUrl`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) |
| Consent clicks, blocked href/body, overlay/copy polling | Google UI | [`ChromiumTranslateChunkAdapter`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php), [`GoogleTranslatePageSignals`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslatePageSignals.php), [`GoogleTranslateUiLocator`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateUiLocator.php) |
| Clipboard origin grant + copy-button read | Google + out-of-product origin grants | [`GoogleTranslateBrowserSession::grantClipboardPermissions`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/GoogleTranslateBrowserSession.php) |
| Headful recovery CLI | Captcha/consent | [`GoogleBrowserHeadfulConsoleCommand`](/home/sabat/projects/translator/src/Translator/Presentation/Command/GoogleBrowserHeadfulConsoleCommand.php) |
| `DriverPausePolicy` paste/read | Translate action names | [`DriverPausePolicy`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/DriverPausePolicy.php) |

After cutover, logistic Ceneo composes `open(ContextKey 'ceneo', Transport::Chrome)` then `browse()->get` (Chrome) + `browse()->get(..., Transport::HttpBrowser, headers)` (remaining offers). Translator Google driver composes long-lived/headful `open` and keeps locators, consent, and chunk flow in-app.

## Production callers

### Logistic

| Caller | Session / transport | Crawler API |
|--------|---------------------|-------------|
| [`WebProductOffersContentProvider`](/home/sabat/projects/logistic/php/src/Scrapper/Application/Driver/Ceneo/WebProductOffersContentProvider.php) | key `ceneo`; Chrome GET product; HTTP GET remaining | `forSession` + `get` / `request` |
| [`CrawlerFetchCommand`](/home/sabat/projects/logistic/php/src/Crawler/Application/Command/CrawlerFetchCommand.php) | CLI `--session` / `--transport` / `--clear` | `get`, optional `clearSession` |
| [`CrawlerClientFactory::forSession`](/home/sabat/projects/logistic/php/src/Crawler/Application/Factory/CrawlerClientFactory.php) | identity + both transports | factory |

### Translator

| Caller | Profile | API |
|--------|---------|-----|
| [`ChromiumTranslateChunkAdapter`](/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate/ChromiumTranslateChunkAdapter.php) | long-lived `var/chrome` via `page()` | TranslateChunkPort |
| [`GoogleBrowserHeadfulConsoleCommand`](/home/sabat/projects/translator/src/Translator/Presentation/Command/GoogleBrowserHeadfulConsoleCommand.php) | same profile, headed | `openHeadfulTranslateUi` + `waitUntilClosed` |

## Conclusion

| Bucket | Count |
|--------|-------|
| Extra published helpers a later cutover would call **beyond** tickets 04 / 05 / 06 and existing bundle API | **0** |
| Generic product capabilities (same method at `open` / cookie port / identity port; no Ceneo/Google knowledge) | named persistent + exclusive lock; Chrome cookie-port sync; Identity port; long-lived page; headful lifecycle; SingletonLock hygiene |
| Already on the bundle | HTTP cookies, `clear`, query/headers, ephemeral Chrome, binary, stealth, Bot-prevention delay/cooldown/scroll, YAML `headless` |
| Stay in apps | Ceneo parser/XHR; Google locators/consent/clipboard-origin/CLI; action-named paste/read pauses |

Logistic + translator cutover should **use** existing `BrowsingContextFactory::open` + `browse()` / `clear()`, and **grow** Chrome lifecycle + cookie/identity through the sibling grilling tickets. **Do not** add logistic- or translator-named helper classes for ticket 09.
