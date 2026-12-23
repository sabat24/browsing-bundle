# Translator cutover playbook

Type: grilling
Status: resolved
Blocked by: 02, 04, 05, 06

## Question

How does translator adopt Browsing in one cutover: Composer standing path plus Chrome extra, what ContextKey the single Google profile uses, what is deleted or rewritten (Chrome session, headful CLI, pauses), and what stays in translator (Google locators, Translate chunk pipeline, Messenger, captcha/consent CLI)?

v1 requires a non-empty ContextKey even for cookieless Chrome. Copy the standing path; require `chrome-php/chrome`. There is no in-tree Crawler to delete — the Google Chrome driver is the browsing stack. Headful is a lifecycle option; captcha recovery stays the translator CLI. Pin is **0.1.0** ([Semver for Chrome-lifecycle growth](10-semver-for-chrome-lifecycle-growth.md)).

Blocked by [Translator vs v1 gaps](02-translator-vs-v1-gaps.md), [Chrome lifecycle surface](04-chrome-lifecycle-surface.md), [Chrome cookie sync and identity port](05-chrome-cookie-sync-and-identity-port.md), and [Browse façade acts](06-browse-facade-acts.md). Helpers are [Bundle helper surface](09-bundle-helper-surface.md), not this playbook. The answer is the adoption plan the later spec needs, not the cutover itself.

## Answer

Later implementation wave: grow Browsing first ([Chrome lifecycle surface](04-chrome-lifecycle-surface.md), [Chrome cookie sync and identity port](05-chrome-cookie-sync-and-identity-port.md), [Browse façade acts](06-browse-facade-acts.md)), then **one** translator change. Constraint `^0.1` from standing path; pin **0.1.0** ([Semver for Chrome-lifecycle growth](10-semver-for-chrome-lifecycle-growth.md)). Callers use `BrowsingContextFactory` / `browse()`. No proven v1 hole ([Translator vs v1 gaps](02-translator-vs-v1-gaps.md)). Helpers are [Bundle helper surface](09-bundle-helper-surface.md). This map does not perform the cutover. After the in-tree Chrome session is gone, **Browsing is the only Chrome stack** — no `GoogleTranslateBrowserSession`, no `ChromeConfiguration`, no chrome-php `Page` / `Browser` in translator.

### Composer (committed, until Packagist)

`composer require sabat24/browsing-bundle:^0.1` with a committed path repository at `/opt/browsing-bundle` (`symlink: true`, `options.versions` `0.1.0`). **Keep** the existing direct `chrome-php/chrome` require (bundle suggest). Lock records a path dist. Pin: [Semver for Chrome-lifecycle growth](10-semver-for-chrome-lifecycle-growth.md). If a public contract moves, update flights / luxmed / typy in the same implementation wave.

Gitignored `docker-compose.override.yml` bind-mounts `../symfony/crawler` at `/opt/browsing-bundle:ro` on the `translator` service (copy flights `docker-compose.override.yml.dist`). Committed compose still mounts only the app. `composer require` / `update` write committed `composer.json` / `composer.lock` only. Chromium and `CHROME_PATH=/usr/bin/chromium` already exist in the image.

Keep `symfony/http-client` as the framework component (HTTP CLI to `translator.lh`, not browsing). After Packagist (1.0, not this map): drop the path repository.

### Delete (no wrapper)

Delete `GoogleTranslateBrowserSession` and `ChromeConfiguration` (binary / timeout / `user_data_dir` / SingletonLock — those move to Browsing). Drop `translator.chrome.*` parameters. No adapter that keeps a chrome-php `Page` or `Browser`. Move `translateUrl` to a translator Google helper (not a Browsing type). Adapter poll/copy deadline becomes a translator constant (60s).

Register `BrowsingBundle` and add `config/packages/browsing.yaml` by hand in the same change.

### Config

```yaml
browsing:
    bot_prevention:
        delay_min_ms: 0
        delay_max_ms: 0
        chrome_cooldown_ms: 1000
    chrome:
        timeout_ms: 60000
```

Omit `cookie_dir` (bundle default `var/browsing`). Do not override HTTP headers (Chrome-only). Do not change the bundle default `verify_peer`. Keep `CHROME_PATH`. No `config/packages/test/browsing.yaml` delay zeroing (prod is already 0). Drop `windowSize` and `excludedSwitches`; ride bundle long-lived stealth (same as flights ephemeral). Do not invent launch-flag extras.

Existing `var/chrome` is not a Cookie provider. One-time operator copy into `var/browsing/chrome/google-translate` ([Bundle helper surface](09-bundle-helper-surface.md)) **or** re-run the headful CLI. No migrate command. Then drop `var/chrome` from config and docs.

### Google driver (rewrite onto the factory)

Keep **`ChromiumTranslateChunkAdapter`** as `TranslateChunkPort`. Keep **`translator:google:browser-headful`**. Both inject `BrowsingContextFactory`. Only these two classes import `sabat24\Browsing`. No extra Browsing-named type.

Each `translate()` and the CLI `execute()` call `open` (bundle reuses long-lived Chrome for the key; no process-singleton class):

- Worker: `open(ContextKey::fromString('google-translate'), new OpenOptions(transport: Transport::Chrome, lifecycle: ChromeLifecycle::LongLived, userAgent: $linuxUa))` — Identity provider omitted, cookies omitted, `headful` omitted. CLI same plus `headful: true` (same profile). Names: [Bundle helper surface](09-bundle-helper-surface.md).
- Language-pair URL change and CLI navigation: `browse()->get` of the translator Google helper URL (page stays; no post-scroll).
- Locators, overlay polls, consent/copy clicks, focus, clipboard JS: `browse()->evaluate` (scripts stay in translator).
- Ctrl+A / Backspace / Ctrl+V: `browse()->keyboard`.
- After consent navigation: `browse()->waitForNavigation`.
- Clipboard origin grant: `browse()->cdpSend` of `Browser.grantPermissions` for `https://translate.google.com` (app payload; not a grant product).
- CLI: print the operator message, `$context->waitUntilDisconnect()`, `$context->close()` on SIGINT. `waitUntilDisconnect` also tears down after the window closes.

Wrap Chrome death / timeout as **`GoogleBlockedException`** at the adapter. Do not catch chrome-php exception types after the rewrite.

Long-lived cookies stay in the Chromium profile ([Chrome cookie sync and identity port](05-chrome-cookie-sync-and-identity-port.md)); the driver does not sync cookies. Worker does **not** `close()` per chunk.

### Tests

Delete `ChromeConfigurationTest` (SingletonLock tests move with the bundle later). Rewrite `GoogleBrowserHeadfulConsoleCommandTest` so it no longer asserts `translator.chrome.user_data_dir` (`--sl` / `--tl` and the fake `TranslateChunkPort` stay). Locator / page-signals / pause tests stay. Document standing path and the one-time `var/chrome` copy in translator `AGENTS.md`.

### Stay in translator

Google locators, clipboard JS, `DriverPausePolicy`, Translate chunk pipeline, Messenger pacing, `GoogleBlockedException`, captcha/consent **CLI** (command + operator copy), ContextKey string `google-translate`, origin grant payload, Google URL helper. Do not rename the adapter or the headful command on this cutover.
