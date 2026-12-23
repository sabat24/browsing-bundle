# Browse façade acts

Type: grilling
Status: resolved
Blocked by: 02

## Question

Which translator **page acts** (keyboard, clipboard, JS locators, action-scoped pauses, wait-for-navigation) land on the Browsing **Browse façade** versus stay in translator’s Google driver?

v1 specified click, type, keyboard, public wait-for-navigation, and Chrome-only clipboard as later, and action-scoped pauses as later Bot prevention. This ticket places only what production translator needs **and** a future app would call as generic browsing. Google locators, overlay polling, and Translate chunk orchestration stay in translator. Logistic Chrome is GET HTML only — do not invent acts for Ceneo.

Blocked by [Translator vs v1 gaps](02-translator-vs-v1-gaps.md). Headful launch is [Chrome lifecycle surface](04-chrome-lifecycle-surface.md). Captcha/consent CLI stays in translator.

This unblocks [Translator cutover playbook](08-translator-cutover-playbook.md) and [Bundle helper surface](09-bundle-helper-surface.md).

## Answer

This cutover grows four **Browse façade** acts, all **long-lived Chrome only** (HTTP, ephemeral, and named persistent throw):

- **evaluate** — run page JS, return a value. Google locators, overlay polls, consent/copy clicks, focus, and clipboard JS stay in translator as scripts. No Page handle. Not on Scrape, not on `BrowsingContext`.
- **CDP send** — send a Chrome DevTools Protocol method, return a value. App chooses method and payload. Translator’s clipboard `Browser.grantPermissions` is an app call, not a grant product. Not on Scrape.
- **keyboard** — chords on the focused element.
- **wait-for-navigation** — wait after an act that caused navigation. URL changes are long-lived `browse()->get` (page stays). Ephemeral and named-persistent wait stay inside get/capture.

**Wait-until-disconnect** and **close** are on `BrowsingContext`, not Browse ([Chrome lifecycle surface](04-chrome-lifecycle-surface.md); [Translator cutover playbook](08-translator-cutover-playbook.md)).

**type**, selector **click**, dedicated **clipboard**, CSS/XPath, and wait-for-selector stay later. **DriverPausePolicy** (after-nav / before-paste / after-read) stays in translator. Origin grants stay out of product. Logistic Chrome stays GET HTML; no Ceneo acts.

**Bot prevention:** long-lived get does **not** post-scroll. Delay-before-request still applies to get if configured. evaluate / CDP send / keyboard / wait-for-navigation are not requests and do not take that delay. Close-cooldown still does not run per get.

Published method names stay [Bundle helper surface](09-bundle-helper-surface.md).
