# 14: Named persistent Chrome and Cookie provider

**What to build:** A BrowsingContext opened with named-persistent Chrome uses a disk profile identified by ContextKey, takes an exclusive lock for the Chrome request, and closes after that request. The Cookie provider is restored before the request and persisted after, including an HTTP GET on the same BrowsingContext. `captureNetwork` throws. Ephemeral Chrome stays cookieless.

**Blocked by:** 12 OpenOptions on Browsing

**Status:** resolved

- [x] `open` with `ChromeLifecycle::NamedPersistent` then `browse()->get` on Chrome returns page HTML and closes Chrome after the request (story 19)
- [x] YAML `chrome.profiles_dir` defaults to project `var/browsing/chrome`; on disk `{profiles_dir}/{ContextKey}`; no path on `open` / `OpenOptions` (stories 23–24)
- [x] Named-persistent Chrome restores the Cookie provider before the request and persists after; a following HttpBrowser GET on the same BrowsingContext sends those cookies (story 33)
- [x] Named-persistent Chrome GET returns exported cookies on `Response` (story 34)
- [x] `NullCookieProvider` on named persistent does not persist cookies (story 35)
- [x] Ephemeral Chrome `Response` cookies stay `[]` (story 37)
- [x] `scrape()->captureNetwork` throws on named persistent (story 26)
- [x] Per-request `transport: Chrome` does not change lifecycle (story 25)
- [x] `$context->clear()` then the next named-persistent Chrome GET injects from the empty Cookie provider; `clear` does not wipe the Chromium profile (stories 40–42)
- [x] Tests go only through `BrowsingContextFactory` (local fixture, `@group chrome`); no public cookie-synchronizer type (story 53)

## Answer

Named-persistent Chrome is a BrowsingContext lifecycle at `open`. YAML `chrome.profiles_dir` defaults to `%kernel.project_dir%/var/browsing/chrome`; on disk `{profiles_dir}/{ContextKey}` with an exclusive lock for the request. Chrome restores the Cookie provider, GETs, persists, exports cookies on `Response`, then closes. A following HttpBrowser GET on the same BrowsingContext sends those cookies (`127.0.0.1` fixture, no extra hosts). `NullCookieProvider` stays cookieless. `clear()` wipes the Cookie provider (not the profile); the next Chrome GET injects empty. `captureNetwork` throws unless ephemeral. Per-request `transport: Chrome` keeps named-persistent lifecycle. Cookie mapping and flock stay internal. Factory tests: `BrowsingContextFactoryChromeTest`, `BrowsingContextFactoryNullCookieProviderTest`. `make test`: 72 tests OK. Uncommitted (user asked not to commit). Long-lived GET remains ticket 16.
