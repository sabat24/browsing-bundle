# Extractable helpers

Type: research
Status: resolved
Blocked by:

## Question

Which pieces of a logistic and/or translator rewrite onto `BrowsingContextFactory` are **generic browsing** that the other remaining consumer and/or a future app would call, with no Ceneo or Google Translate knowledge?

The bar: a later cutover would call the same method. Ceneo-shaped and Google-shaped code stays in the apps. Candidates might include named Chrome profile + flock, Chrome cookie sync, identity/stable UA, long-lived page reuse, headful launch, SingletonLock hygiene, keyboard/clipboard, action-scoped pauses, `clearAllCookies`, or nothing already on the bundle.

Primary sources:

- `/home/sabat/projects/logistic/php/src/Crawler` (HTTP and Chrome transports, `ChromeProfileLock`, `CookieSynchronizer`, `FilesystemSessionIdentityProvider`)
- `/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate`
- Bundle public types under `/home/sabat/projects/symfony/crawler/src`
- Prior helper results as cache, not a source of truth: [typy extractable helpers](../../typy-cutover/issues/02-extractable-helpers.md), [luxmed extractable helpers](../../luxmed-cutover/issues/02-extractable-helpers.md)

Write findings to [research/extractable-helpers.md](../research/extractable-helpers.md) with citations. This unblocks [Bundle helper surface](09-bundle-helper-surface.md).

## Answer

No extra published helpers beyond lifecycle/`open`, cookie-port-on-Chrome, and identity port already on this map. Named profile+flock, long-lived page, headful, and SingletonLock are Chrome lifecycle (ticket 04). HTTP↔Chrome cookie sync and stable UA are ticket 05. Keyboard/clipboard and named paste/read pauses are Google-shaped (ticket 06 or stay in translator). `clearAllCookies` already ships as `BrowsingContext::clear`. Ceneo XHR/parser and Google locators/CLI stay in the apps.

Findings: [research/extractable-helpers.md](../research/extractable-helpers.md).
