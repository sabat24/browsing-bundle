# 19: Translator whole cutover

**What to build:** Translator adopts Browsing in one change: `^0.1` from the standing path with the Chrome extra, in-tree Chrome session gone, Translate chunks and the headful CLI on `BrowsingContextFactory`. Google locators, `DriverPausePolicy`, Messenger, and captcha CLI copy stay in translator. No chrome-php `Page` / `Browser` remains in translator.

**Blocked by:** 12 OpenOptions on Browsing, 16 Long-lived Chrome, 17 Long-lived Browse acts

**Status:** resolved

- [x] `composer require sabat24/browsing-bundle:^0.1` with committed path `/opt/browsing-bundle`; keep `chrome-php/chrome` and `symfony/http-client`; gitignored Compose volume on `translator` bind-mounts the Browsing checkout; lock records path dist (stories 91–95)
- [x] `BrowsingBundle` registered; `browsing.yaml` sets delay 0, cooldown 1000, Chrome timeout 60000; omit cookie dir and HTTP headers; no test-env delay file; `translator.chrome.*` gone (stories 96, 98, 101–102)
- [x] `GoogleTranslateBrowserSession` and `ChromeConfiguration` deleted with no Page/Browser adapter; `translateUrl` moved to a translator Google helper; poll/copy deadline is a translator 60s constant; `windowSize` / `excludedSwitches` not reintroduced (stories 97, 99–100, 103)
- [x] One-time operator copy of `var/chrome` into `var/browsing/chrome/google-translate` (or re-run headful CLI) documented; no migrate command; `var/chrome` dropped from config and docs (stories 104–105, 120)
- [x] `ChromiumTranslateChunkAdapter` and `translator:google:browser-headful` inject `BrowsingContextFactory`; only those two classes import Browsing (stories 106–107)
- [x] Worker `open` is ContextKey `google-translate`, Chrome, long-lived, identity omitted, Linux `userAgent`; CLI same plus `headful: true` (story 108)
- [x] Language-pair URL change and CLI navigation use `browse()->get`; locators/clicks/clipboard JS use `evaluate`; chords use `keyboard`; consent uses `waitForNavigation`; clipboard grant is `cdpSend` of `Browser.grantPermissions` as an app payload (stories 109–113)
- [x] CLI prints the operator message, `$context->waitUntilDisconnect()`, and `$context->close()` on SIGINT; worker does not `close()` per chunk (stories 114, 116)
- [x] Chrome death / timeout become `GoogleBlockedException` at the adapter; no chrome-php exception types leak (story 115)
- [x] `ChromeConfigurationTest` deleted; `GoogleBrowserHeadfulConsoleCommandTest` rewritten off `translator.chrome.user_data_dir`; locator / page-signals / pause tests stay (stories 117–119)
- [x] Google locators, clipboard JS, `DriverPausePolicy`, Translate pipeline, Messenger, captcha CLI copy, ContextKey string `google-translate`, origin grant payload, and the URL helper stay in translator; adapter and headful command are not renamed (stories 121–122)
- [x] Standing path and the profile copy documented in translator `AGENTS.md` (story 120)

## Answer

Translator is on Browsing `^0.1` from `/opt/browsing-bundle` (path dist in lock, Chrome extra and `symfony/http-client` kept). In-tree `GoogleTranslateBrowserSession` / `ChromeConfiguration` / `translator.chrome.*` are gone. `ChromiumTranslateChunkAdapter` and `translator:google:browser-headful` are the only Browsing imports: each `translate()` / CLI `execute()` opens ContextKey `google-translate` with Chrome + long-lived (CLI adds `headful: true`), Linux UA, identity omitted; get / evaluate / keyboard / waitForNavigation / cdpSend stay on `browse()`; worker does not `close()` per chunk; CLI `waitUntilDisconnect` and `close()` on SIGINT. Chrome death wraps as `GoogleBlockedException`. Standing path and the one-time `var/chrome` → `var/browsing/chrome/google-translate` copy are in translator `AGENTS.md`. Work is uncommitted in `translator`.
