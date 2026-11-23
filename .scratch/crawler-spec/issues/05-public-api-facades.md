# Public API façades

Type: prototype
Status: resolved
Blocked by: 04

## Question

What does the public PHP API look like: opening a Session, browse façade, scrape façade, transport choice, cookie provider injection?

One bounded context, Session aggregate, browse vs scrape façades — not a second BC and not a twenty-method god client. Produce a cheap concrete artifact (namespace sketch, factory + client method list, maybe a stub) that a human can react to. Blocked by [v1 capability set](04-v1-capability-set.md) so the façade only exposes v1. This unblocks [Flights cutover plan](06-flights-cutover-plan.md).

## Answer

v1 public types live at `sabat24\Browsing\`. Signatures: [Browsing.php](../prototype/Browsing.php). Language: [GLOSSARY.md](../../../GLOSSARY.md).

**Entry.** Inject `SessionFactory`. `open(SessionKey, transport:, cookies:, headers:, baseUrl:)` returns a `Session`. Omitted transport and cookies use bundle defaults (filesystem CookieProvider). `baseUrl` is optional; relative URLs resolve against it, absolute URLs are unchanged; relative without a base throws. Every Session has a key, including cookieless Chrome.

**Session** is a handle: `key()`, `browse()`, `scrape()`, `clear(?string $domain = null)`. Not a god client; not two injected services.

**Browse:** `get`, `post`, `request(Request)`. `Request` is method, URL, query, headers, body only. Transport and Chrome `userAgent:` are call arguments. `userAgent:` on HttpClient/HttpBrowser throws. HTTP User-Agent is a header. GET on all three transports; POST on HttpClient and HttpBrowser only.

**Scrape (v1):** `captureNetwork(string $url, callable $keep, ?string $userAgent = null): Response`. Chrome GET of the page URL, wait-for-navigation, fetch **only** bodies whose URL passes `keep`, return the first non-empty match, throw if none, close the ephemeral profile. Page HTML is `browse()->get()->content`, not a Scrape method. CSS/XPath later.

**Keep.** Required predicate `callable(string $url): bool`. v1 helper: `NetworkKeep::contains(string $needle): Closure`. Custom closures allowed. Other helpers later. Site needles (`timetableV2`) stay in the app.

**Errors.** Transport failure (timeout, Chrome crash, no keep match) throws. HTTP 4xx/5xx is a `Response` with that status. No `success` / `error` fields. `Response` is status, url, content, cookies. After capture, `url`/`content` are the matched network request, not the search page.

**CookieProvider** is the app-implemented port (get/save-by-domain/clear). Bind globally or pass `cookies:` to `open()`.

This amends [v1 capability set](04-v1-capability-set.md): capture is a keep predicate, not a URL-pattern argument.

## Comments

- Prototype (throwaway): [Browsing.php](../prototype/Browsing.php) (signatures; source of truth), [public-api.html](../prototype/public-api.html) (early clickable model; lagging).
