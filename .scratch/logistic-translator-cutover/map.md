# Logistic and translator cutover

## Destination

Locked: [spec.md](spec.md) (`Status: ready-for-agent`). **Logistic and translator cutover onto Browsing**: named persistent and long-lived Chrome lifecycle, Cookie provider on named-persistent Chrome, optional Identity provider, long-lived Browse acts, `OpenOptions` contract move (flights / luxmed / typy in the same wave); plus whole-logistic and whole-translator adoption (standing path, delete in-tree browsing, rewrite drivers onto `BrowsingContextFactory`). Implementation tickets can grow the bundle and cut the apps without further product decisions. Site parsers stay in the apps. Packagist / 1.0 stay later.

## Notes

- Domain: site browsing as `sabat24/browsing-bundle`. Skills: grilling, domain-modeling, research. Spec is locked. Implementation tickets: [OpenOptions on Browsing](issues/12-openoptions-on-browsing.md), then [OpenOptions in flights, luxmed, and typy](issues/13-openoptions-in-flights-luxmed-typy.md) in parallel with [Named persistent Chrome and Cookie provider](issues/14-named-persistent-chrome-and-cookie-provider.md), [Identity provider](issues/15-identity-provider.md), and [Long-lived Chrome](issues/16-long-lived-chrome.md); then [Long-lived Browse acts](issues/17-long-lived-browse-acts.md); then [Logistic whole cutover](issues/18-logistic-whole-cutover.md) and [Translator whole cutover](issues/19-translator-whole-cutover.md).
- Language: [GLOSSARY.md](../../GLOSSARY.md). Product **Browsing**, **BrowsingContext**, **Chrome lifecycle**, **Cookie provider**, **Identity provider**, **Browse façade**. Architecture: [0001-one-crawler-context](../../docs/adr/0001-one-crawler-context.md), [0002-package-identity](../../docs/adr/0002-package-identity.md), [0003-browsing-context-not-session](../../docs/adr/0003-browsing-context-not-session.md). v1 contract: [crawler-spec/spec.md](../crawler-spec/spec.md). This spec states later-capabilities + two playbooks + `OpenOptions`; it does not rewrite v1 except a pointer.
- Rewrite-first: bundle work only for a **proven production gap** versus v1, or a **reusable helper** (generic browsing, no Ceneo/Google knowledge, a future app would call it). Ephemeral Chrome and `captureNetwork` stay the flights shape. Headful is an option of **long-lived**; Google consent, captcha CLI, origin grants, and Translate orchestration stay in translator.
- `open` moves to `OpenOptions` ([Bundle helper surface](issues/09-bundle-helper-surface.md)); flights / luxmed / typy / logistic / translator rewrite in the later wave per [OpenOptions contract move](issues/11-openoptions-contract-move.md). Stay **0.1.0** / `^0.1` ([Semver for Chrome-lifecycle growth](issues/10-semver-for-chrome-lifecycle-growth.md)); publish-time bump is off this map.
- Both apps copy the standing path (`^0.1`, `/opt/browsing-bundle`, gitignored Compose volume, `options.versions` `0.1.0`) and take the Chrome Composer extra. Register `BrowsingBundle` by hand.
- Tracker: [docs/agents/issue-tracker.md](../../docs/agents/issue-tracker.md).

## Decisions so far

<!-- the index: one line per closed ticket, enough to judge relevance, then zoom the link for the detail the ticket holds -->

- [Logistic vs v1 gaps](issues/01-logistic-vs-v1-gaps.md): HTTP remaining-offers is rewrite-only; Chrome product GET needs later named-persistent + cookie sync (no proven hole) — findings: [research file](research/logistic-vs-v1-gaps.md)

- [Translator vs v1 gaps](issues/02-translator-vs-v1-gaps.md): No proven v1 hole; translator cutover needs deferred long-lived/headful Chrome plus keyboard/clipboard/click and action-scoped pauses — not ephemeral GET/`captureNetwork`. Captcha CLI and Google locators stay in the app. — findings: [research file](research/translator-vs-v1-gaps.md)

- [Extractable helpers](issues/03-extractable-helpers.md): no extra helpers beyond lifecycle/cookie-identity already on this map; `clear` already ships; Ceneo/Google stay in-app — findings: [research file](research/extractable-helpers.md)
- [Chrome lifecycle surface](issues/04-chrome-lifecycle-surface.md): named persistent + long-lived at `open` (omit = ephemeral); headful is long-lived only; `captureNetwork` ephemeral-only — no flights contract change; wait-until-disconnect and close on `BrowsingContext`
- [Chrome cookie sync and identity port](issues/05-chrome-cookie-sync-and-identity-port.md): named-persistent wires Cookie provider (`Response` cookies too); long-lived cookies stay in the profile; Identity port is optional UA-only (omit = none); `clear()` stays the cookie jar
- [Browse façade acts](issues/06-browse-facade-acts.md): long-lived Chrome only — evaluate, CDP send, keyboard, wait-for-navigation; URL change is long-lived get (no scroll); locators/clipboard JS/pauses stay in translator; no click/type/clipboard/CSS this cutover
- [Logistic cutover playbook](issues/07-logistic-cutover-playbook.md): bundle first, then one app change; standing path + Chrome extra; delete Crawler/CLI; Ceneo provider opens named-persistent `ceneo` + Identity port; regex/XHR stay in Scrapper
- [Translator cutover playbook](issues/08-translator-cutover-playbook.md): bundle first, then one app change; standing path + Chrome extra; ContextKey `google-translate` long-lived; delete session/`ChromeConfiguration`; rewrite adapter + headful CLI onto the factory; locators/pauses/Messenger/captcha CLI stay
- [Bundle helper surface](issues/09-bundle-helper-surface.md): no extras; `open(ContextKey, ?OpenOptions)` with `ChromeLifecycle` / `IdentityProvider` / `FilesystemIdentityProvider`; Browse `evaluate` `cdpSend` `keyboard` `waitForNavigation`; context `waitUntilDisconnect` `close`; profiles `{chrome.profiles_dir}/{ContextKey}`
- [Semver for Chrome-lifecycle growth](issues/10-semver-for-chrome-lifecycle-growth.md): stay **0.1.0** / apps `^0.1`; OpenOptions break is same-wave rewrite, not a 0.2 tag; publish-time bump off this map
- [OpenOptions contract move](issues/11-openoptions-contract-move.md): crawler + flights/luxmed/typy together, no dual `open`; logistic/translator on their playbook cutovers; `PortalSession` stays; inline `OpenOptions` at existing sites, omit when defaults
- [OpenOptions on Browsing](issues/12-openoptions-on-browsing.md): `open(ContextKey, ?OpenOptions)` only; omit = v1 defaults; `headful: true` throws unless long-lived; types published; factory tests rewritten; 0.1.0; v1 pointer
- [OpenOptions in flights, luxmed, and typy](issues/13-openoptions-in-flights-luxmed-typy.md): three apps on `open(ContextKey, ?OpenOptions)`; flights Chrome ephemeral; luxmed `PortalSession` wrapper; typy fetcher omits options; no app wrappers; still `^0.1` / 0.1.0
- [Named persistent Chrome and Cookie provider](issues/14-named-persistent-chrome-and-cookie-provider.md): named-persistent profile `{chrome.profiles_dir}/{ContextKey}`, exclusive lock, close-after-GET; Cookie provider restore/persist including HttpBrowser follow-up; `Response` cookies; NullCookieProvider cookieless; `captureNetwork` throws; `clear` injects empty port
- [Identity provider](issues/15-identity-provider.md): optional UA-only port (omit = none); filesystem impl injected, never a path; first request seeds YAML UA and sticks; bound UA is HTTP and Chrome launch; per-request wins without rewriting the store; `OpenOptions.userAgent` when omitted; `clear()` does not wipe identity
- [Long-lived Chrome](issues/16-long-lived-chrome.md): long-lived reuses the page on `{profiles_dir}/{ContextKey}`; cookies stay in the Chromium profile (Cookie provider not wired; `clear()` does not drop them); headful at `open` only; `waitUntilDisconnect` / `close` on BrowsingContext; `captureNetwork` throws; no post-scroll; cooldown not per get
- [Long-lived Browse acts](issues/17-long-lived-browse-acts.md): long-lived `browse()->evaluate` / `cdpSend` / `keyboard` / `waitForNavigation`; HTTP, ephemeral, and named persistent throw; URL change is `get`; acts skip delay-before-request; no click/type/clipboard/CSS
- [Logistic whole cutover](issues/18-logistic-whole-cutover.md): standing path `^0.1` + Chrome extra; in-tree Crawler/CLI deleted; Ceneo provider opens named-persistent `ceneo` with Identity on `open`; remaining-offers regex/XHR stay in Scrapper; uncommitted in logistic `feature/ceneo-product-parser`
- [Translator whole cutover](issues/19-translator-whole-cutover.md): standing path `^0.1` + Chrome extra; in-tree session/`ChromeConfiguration` deleted; adapter + headful CLI open long-lived `google-translate`; locators/pauses/Messenger stay; uncommitted in translator

## Not yet specified



## Out of scope

- Performing the PHP cutover (implementation tickets 12–19).
- Packagist / GitHub send / 1.0 stamp (1.0 becomes eligible after both apps have no in-tree browsing; hosting is a later effort).
- Cook-it; extracting cook-it DDD or live-grid as packages.
- Rewriting the locked v1 spec except a pointer once the later spec exists.
- Changing bundle default `verify_peer`.
- Site parsers and site drivers (Ceneo remaining-offers regex, Google locators, Translate job pipeline, Messenger).
- Captcha / consent recovery as a bundle product (translator CLI). Origin permission grants.
- CSS/XPath, wait-for-selector, selector click, type, dedicated clipboard — later scrape/browse, not this cutover. Action-scoped paste/read/nav pauses as Bot prevention (translator `DriverPausePolicy`).
- HTTP + long-lived Cookie-provider sync (neither app needs it; long-lived isolation is ContextKey → profile).
