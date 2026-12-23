# Translator vs v1 gaps

Type: research
Status: resolved
Blocked by:

## Question

What remaining holes does translator **production** browsing have versus the locked v1 surface (`BrowsingContextFactory::open` with a required ContextKey, Chrome ephemeral cookieless GET, `scrape()->captureNetwork`, Bot prevention delay/cooldown/scroll)?

Translator has no in-tree Crawler. Production is one Google Translate Chrome session: long-lived `var/chrome` profile, in-process page reuse while headless, headful captcha CLI, SingletonLock hygiene, keyboard / clipboard / JS locators, action-scoped pauses. There is no Cookie provider and no SessionKey today.

Charting already allows bundle growth for proven gaps. Record evidence so we do not invent APIs. Separate: (1) expressible on v1 with an app rewrite, (2) a proven bundle hole, (3) deferred v1 capabilities translator needs vs does not need, (4) site-specific pieces that stay in translator (Google locators, Translate chunk pipeline, Messenger, captcha/consent CLI). Headful is a Chrome lifecycle; captcha is not a bundle product.

Primary sources:

- `/home/sabat/projects/translator/src/Translator/Infrastructure/GoogleTranslate`
- `/home/sabat/projects/translator/src/Translator/Presentation/Command`
- `/home/sabat/projects/translator/config/services.yaml` (Chrome `user_data_dir` and related)
- `/home/sabat/projects/symfony/crawler` published types and Chrome tests (`BrowsingContextFactoryChromeTest`)
- Locked v1: [crawler-spec/spec.md](../../crawler-spec/spec.md) story 60 (later capabilities) and [v1 capability set](../../crawler-spec/issues/04-v1-capability-set.md)
- Inventory as an index only, not a source of truth: [inventory-consumer-browsing-requirements.md](../../crawler-spec/research/inventory-consumer-browsing-requirements.md)

Write findings to [research/translator-vs-v1-gaps.md](../research/translator-vs-v1-gaps.md) with citations. This unblocks [Chrome lifecycle surface](04-chrome-lifecycle-surface.md), [Chrome cookie sync and identity port](05-chrome-cookie-sync-and-identity-port.md), [Browse façade acts](06-browse-facade-acts.md), and [Translator cutover playbook](08-translator-cutover-playbook.md).

## Answer

No proven v1 hole. Translator production is one long-lived `var/chrome` session (page reuse, SingletonLock, headful CLI) plus keyboard/clipboard/click and action-scoped pauses — not ephemeral cookieless GET or `captureNetwork`. Cutover needs those deferred capabilities; Google locators, captcha CLI, origin grants, and Messenger stay in translator. Cookie sync / identity port / scroll / close-cooldown are not required.

Findings: [translator-vs-v1-gaps.md](../research/translator-vs-v1-gaps.md).
