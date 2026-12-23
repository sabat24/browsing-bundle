# 16: Long-lived Chrome

**What to build:** A BrowsingContext opened with long-lived Chrome reuses the page on the ContextKey profile, keeps cookies in that profile (Cookie provider not wired), and exposes `waitUntilDisconnect` and `close`. Headful is an option of long-lived at `open` (same profile as the headless worker). `captureNetwork` throws.

**Blocked by:** 12 OpenOptions on Browsing

**Status:** resolved

- [x] `open` with `ChromeLifecycle::LongLived` then two `browse()->get` calls reuse the page on the same ContextKey profile (story 20)
- [x] Long-lived cookies stay in the Chromium profile: Cookie provider is not restored or persisted; same key shares cookies; `clear()` does not drop profile cookies (stories 36, 38, 43)
- [x] `headful: true` with long-lived is accepted at `open` (do not launch headed Chrome in CI); `headful: true` still throws on ephemeral and named persistent (stories 5, 21)
- [x] YAML `chrome.headless` remains the default only for ephemeral and named persistent (story 22)
- [x] `$context->waitUntilDisconnect()` waits on long-lived Chrome and tears down after disconnect; it throws on ephemeral and named persistent (stories 28–29, 32)
- [x] `$context->close()` tears down long-lived Chrome; it is a no-op on ephemeral and named persistent (stories 30–31)
- [x] `scrape()->captureNetwork` throws on long-lived; per-request `transport: Chrome` does not change lifecycle (stories 25–26)
- [x] Long-lived `browse()->get` does not post-scroll; delay-before-request still applies if configured; close-cooldown does not run per get (stories 61–62, 64)
- [x] Tests go only through `BrowsingContextFactory` (local fixture, `@group chrome`); no headed Chrome in CI

## Answer

Long-lived Chrome is a BrowsingContext lifecycle at `open`. Same ContextKey reuses one page on `{chrome.profiles_dir}/{ContextKey}` (sessionStorage survives two `get`s; HTTP cookies stay in the Chromium profile). Cookie provider is not restored or persisted (`Response` cookies `[]`; HttpBrowser does not see Chrome cookies). `clear()` does not drop profile cookies. Same key after `close()` still has profile cookies. Launch is `'headless' => !$headful` (YAML `chrome.headless` is ignored). `headful: true` is accepted at `open` without launching headed Chrome in CI; it still throws on ephemeral and named persistent. `captureNetwork` throws unless ephemeral. Per-request `transport: Chrome` keeps long-lived page reuse. `waitUntilDisconnect()` polls until the connection drops then tears down; it throws on other lifecycles. `close()` tears down long-lived Chrome (next open is a new page; profile cookies remain) and is a no-op on ephemeral and named persistent. Long-lived `get` does not post-scroll; delay-before-request still applies; close-cooldown does not run per get. SingletonLock stale-lock hygiene is internal; no flock. Factory tests: `BrowsingContextFactoryChromeTest`, `BrowsingContextFactoryHttpCompletenessTest`, `BrowsingContextFactoryBotPreventionTest`. Local fixture `127.0.0.1` only. `make test`: 103 tests OK. Uncommitted (user asked not to commit). Long-lived Browse acts remain ticket 17.
