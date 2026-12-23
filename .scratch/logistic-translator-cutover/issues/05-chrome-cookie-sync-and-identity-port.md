# Chrome cookie sync and identity port

Type: grilling
Status: resolved
Blocked by: 01, 02

## Question

What of logistic’s HTTP↔Chrome **cookie sync**, `clearAllCookies`, and **stable per-session UA**, and translator’s Chrome-profile cookies / hardcoded UA, belongs on Browsing versus the apps?

v1 Chrome is cookieless (cookie port not wired). The glossary already has **Cookie provider** and **Identity port**. Decide whether named-persistent Chrome restores/persists via the Cookie provider, whether long-lived Chrome keeps cookies only in the profile, and whether Identity port is a published bundle port with a filesystem default or stays app-owned. No User. No fingerprint.

Blocked by [Logistic vs v1 gaps](01-logistic-vs-v1-gaps.md) and [Translator vs v1 gaps](02-translator-vs-v1-gaps.md). Lifecycle selection is [Chrome lifecycle surface](04-chrome-lifecycle-surface.md), not this ticket.

This unblocks [Logistic cutover playbook](07-logistic-cutover-playbook.md), [Translator cutover playbook](08-translator-cutover-playbook.md), and [Bundle helper surface](09-bundle-helper-surface.md).

## Answer

**Named persistent** wires the BrowsingContext **Cookie provider**: restore before the Chrome request, persist after. The provider is the cookie source of truth for that lifecycle (clear-and-inject each request; ChromeCookie mapping stays internal). `NullCookieProvider` is cookieless named-persistent too. No new public synchronizer type. Named-persistent Chrome GET returns exported cookies on `Response` (HTTP shape).

**Long-lived** does **not** wire the Cookie provider. Cookies stay in the Chromium profile for that ContextKey. Same key → same profile → same cookies (and one Chrome; translator stays one key, one worker). Different key → different profile. The bundle has no User; an app may use a user id as the ContextKey. HTTP + long-lived cookie-provider share is out of this cutover.

**Ephemeral** stays cookieless (locked v1). `Response` cookies stay `[]`.

**Identity port** is a published bundle port: filesystem stock implementation, bind globally or pass at `open`. **Omit = none** (not filesystem-by-default). Payload is **user agent only**. First create uses bundle/YAML default, then that string sticks if YAML later changes. When bound, stored UA is the HTTP `User-Agent` and Chrome launch UA (every lifecycle, including ephemeral). Per-request `User-Agent` / `userAgent:` wins that request only and does not rewrite the store. No fingerprint. Translator omits identity and keeps its hardcoded UA. Logistic binds the port; it does not keep an in-tree identity JSON as the product answer.

`$context->clear()` / `clear($domain)` stays the Cookie provider (and HTTP jars). No `clearAllCookies`, no `saveSession` — persist is after each request. `clear()` does not wipe the Identity port or the Chromium profile. Named persistent: the next Chrome GET injects from the (now empty) port. Long-lived: `clear()` does not drop profile cookies.

Published type names stay [Bundle helper surface](09-bundle-helper-surface.md). Lifecycle selection is [Chrome lifecycle surface](04-chrome-lifecycle-surface.md).
