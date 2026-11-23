# 12: Bot prevention and bundle config

**What to build:** A consuming app can space and humanize a Session with numbers on the bundle (delay before each request, cooldown after Chrome close, post-navigation scroll on Chrome), defaulting to no delay. Extension defaults are enough to boot; YAML overrides them when the app wants production pacing, cookie dir, HTTP timeouts, or `CHROME_PATH`.

**Blocked by:** 09 HttpBrowser GET Session, 11 Chrome network-body capture

**Status:** resolved

- [x] Bot prevention delay min/max is configurable; default 0 means a request is not slowed; when min/max are set, a random delay runs before each request
- [x] After Chrome close there is a configurable cooldown; Chrome navigation performs a post-navigation scroll — both are bundle policy, not a strategy port
- [x] Default HTTP UA/Accept, timeout, max redirects, and verify_peer apply as Session behavior; Chrome binary, flags, headless, and stealth flags apply as Chrome transport defaults
- [x] Apps can override those defaults in YAML; apps that do not add YAML still boot (cookie dir, Bot prevention 0, HTTP timeouts, `CHROME_PATH` from the environment)
- [x] Messenger-style daily budget, shuffle, retry backoff, and DelayStamp are not Bot prevention and are not added to the bundle
- [x] Tests stay on `SessionFactory`: default 0 is observable (no forced sleep); configured delay/cooldown/scroll are observable without asserting internal flag lists

## Answer

`BrowsingExtension` now defines `bot_prevention`, `http`, and `chrome` nodes (defaults: delay/cooldown `0`, consumer-shaped HTTP headers, headless Chrome). `BrowsingSettings` + `BotPreventionDelayer` apply random delay before every `browse()` / `captureNetwork` call and cooldown after Chrome `close()`. `EphemeralChromeExecutor` uses settings for binary (`CHROME_PATH` / YAML), headless, timeout, default UA, post-navigation scroll, and hardcoded stealth flags. HTTP defaults flow through `HttpClient` and are merged on HttpBrowser requests.

Integration tests: `SessionFactoryBotPreventionTest` + `ExtensionDefaultsKernel` / `BotPreventionConfigKernel`; fixture routes `/slow`, redirect chain, `/scroll-page`. Unblocks issue 13 (Packagist `0.1.0`).