# Chrome lifecycle surface

Type: grilling
Status: resolved
Blocked by: 01, 02

## Question

Which **Chrome lifecycles** does Browsing specify for these two cutovers, and how does a consumer select them without changing flights ephemeral `captureNetwork`?

v1 already names three lifecycles in the glossary: ephemeral (ships), named persistent (profile on disk, exclusive lock), long-lived (reused page, optional headful). Logistic production is named persistent + flock + close-after-GET. Translator production is long-lived `var/chrome` + page reuse + a separate headful CLI. Selection might be an `open` argument, YAML, Transport extra, or something else — this ticket decides the product surface, not PHP signatures (those stay in [Not yet specified](../map.md) until this answer exists).

Blocked by [Logistic vs v1 gaps](01-logistic-vs-v1-gaps.md) and [Translator vs v1 gaps](02-translator-vs-v1-gaps.md). Cookie port on Chrome is [Chrome cookie sync and identity port](05-chrome-cookie-sync-and-identity-port.md). Browse acts are [Browse façade acts](06-browse-facade-acts.md). Captcha/consent stays in translator.

This unblocks [Logistic cutover playbook](07-logistic-cutover-playbook.md), [Translator cutover playbook](08-translator-cutover-playbook.md), and [Bundle helper surface](09-bundle-helper-surface.md).

## Answer

This effort specifies **named persistent** and **long-lived** in addition to shipping **ephemeral**. **Chrome lifecycle** is a BrowsingContext property at `open`. Omit = **ephemeral** (today’s flights Chrome). Not a Transport, not YAML-only.

- **Named persistent:** disk profile identified by ContextKey under a configurable chrome profiles directory; **exclusive lock** for the Chrome request; **close after** that request. Logistic Ceneo GET.
- **Long-lived:** same ContextKey → same disk profile; **reuse the page**; **SingletonLock** hygiene; **no flock**. **Headful** is an option of long-lived at `open` (same profile as the headless worker), not a fourth lifecycle. YAML `chrome.headless` stays the default for ephemeral and named persistent only.
- No published `user-data-dir` / path argument on `open`.
- Per-request `transport: Chrome` does **not** change lifecycle. Named/long-lived contexts stay on that lifecycle for every Chrome call.
- `scrape()->captureNetwork` is **ephemeral-only**; named persistent and long-lived **throw**. Flights omit lifecycle, so `captureNetwork` is unchanged (no public-contract move).
- Opening long-lived headful **starts** headed Chrome. **Wait-until-disconnect** and **close** are on `BrowsingContext` (long-lived; other lifecycles throw on wait, no-op on close). The translator CLI owns the operator loop and copy. Captcha/consent stays in translator.

Cookie port on Chrome is [Chrome cookie sync and identity port](05-chrome-cookie-sync-and-identity-port.md). Browse acts are [Browse façade acts](06-browse-facade-acts.md). Exact `open` type names are [Bundle helper surface](09-bundle-helper-surface.md) and the later spec, not this ticket.
