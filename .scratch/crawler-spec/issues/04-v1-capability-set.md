# v1 capability set

Type: grilling
Status: resolved
Blocked by: 01

## Question

Which inventoried browsing capabilities are in v1 of this package, and which are specified for later?

Already locked for v1: HttpClient, HttpBrowser, Chrome as Composer extra; Session with pluggable cookie provider (filesystem default); per-request transport override; Chrome network-body capture and ephemeral profiles (whole-flights cutover includes Airline). [Inventory consumer browsing requirements](01-inventory-consumer-browsing-requirements.md) will surface Luxmed `CrawlerRequest` / custom cookie store, logistic profile lock and SessionIdentity, translator headful/long-lived profile, POST/headers, and similar. Decide what must ship so flights can cut over and the others are not painted into a corner, without implementing every consumer's extras in v1.

This unblocks [Public API façades](05-public-api-facades.md) and [Flights cutover plan](06-flights-cutover-plan.md).

## Answer

v1 **implements** the locked platform plus the flights cutover surface. Other consumers’ extras are **specified for later** (named in this spec so v1 Session/Chrome/request types do not block them) or **out of the product**. Language: [GLOSSARY.md](../../../GLOSSARY.md).

### In v1 (implemented)

- Three transports: HttpClient, HttpBrowser, Chrome (Composer extra). Per-request transport override. Consumer sets the Session default.
- Session factory by key. Cookie provider port (filesystem default, app may bind another). HttpClient and HttpBrowser restore cookies before a request and persist after (related-domain load). `clearSession` (optional domain; omit = whole Session).
- Generic request (method, URL, headers, body) and response (status, final URL, content, cookies). Session headers merged with per-request headers.
- GET on all three transports. POST on HttpClient and HttpBrowser.
- Chrome: ephemeral lifecycle only; binary/flags/headless; stealth flags as transport defaults; GET returns a body; network-body capture with a keep predicate (wait-for-navigation inside capture; only matching bodies fetched; `NetworkKeep::contains` in v1); cookieless (cookie port not wired); random UA per launch as a per-request Chrome option.
- Bot prevention: random delay before each request (config min/max, default 0), cooldown after Chrome close, post-navigation scroll on Chrome. Configurable numbers, not a strategy port.
- HTTP client options already used in consumers: default UA/Accept, timeout, max redirects, verify_peer.

### Specified for later (not implemented in v1)

- Chrome lifecycles: named persistent + exclusive lock; long-lived reused page / headful / SingletonLock hygiene.
- Chrome cookie sync; POST on Chrome.
- Identity port (stable per-session UA).
- Explicit `saveSession` flush; `clearAllCookies`.
- Scrape façade: CSS/XPath, wait-for-selector. v1 scrape is response body + network-body capture.
- Browse façade: click, type, keyboard, public wait-for-navigation. Clipboard read/write (Chrome-only).
- Bot prevention override port; action-scoped pauses (before paste / after read).

### Out of this product

- Site parsers, site locators, origin permission grants.
- Messenger / scrape planning: delay between work items, daily budget, shuffle, retry backoff.
- Captcha/headful recovery is the long-lived Chrome lifecycle, not Bot prevention.
- User as a bundle concept.

PHP signatures live in [Public API façades](05-public-api-facades.md).

## Comments

- Amended after [Public API façades](05-public-api-facades.md): capture is a keep predicate, not a URL-pattern argument.
