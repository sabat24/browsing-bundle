# Browsing

The reusable browsing tool: isolate a BrowsingContext, drive a site (HTTP, simplified browser, or Chrome), and read generic structure from that context. Consuming apps own site-specific parsers.

## Language

**Browsing**:
The product and its one bounded context. Driving a site as a BrowsingContext: navigate and act, and generic reads from the current state.
_Avoid_: Crawler (as the published product name), SiteSession, spider, two-context split of Crawler vs Scraper, site driver

**BrowsingContext**:
An isolated browsing identity, always opened by a ContextKey: cookies, optional headers, optional base URL, Cookie provider, Identity provider, default transport, Bot prevention, Chrome lifecycle. Apps may use a user id as that key; the bundle has no User. BrowsingContext is a feature of Browsing, not the product.
_Avoid_: Session (as the aggregate), SiteSession, User, account, login, client (as the aggregate)

**Close**:
A BrowsingContext operation that tears down long-lived Chrome. Ephemeral and named persistent are already closed after the request.
_Avoid_: clear (that is the Cookie provider)

**Wait-until-disconnect**:
A BrowsingContext operation that waits until long-lived Chrome is no longer connected.
_Avoid_: waitUntilClosed, captcha recovery as a bundle product

**ContextKey**:
The non-empty string that identifies a BrowsingContext.
_Avoid_: SessionKey, session id

**Base URL**:
An optional BrowsingContext origin. Relative request URLs resolve against it; absolute URLs are unchanged.
_Avoid_: host, domain, base_uri as the product term

**Transport**:
How a request is executed for a BrowsingContext: HttpClient (raw HTTP/API), HttpBrowser (simplified browser-kit), Chrome (real browser). The consumer sets the default; a request may override. The bundle does not guess from the URL.

**Chrome lifecycle**:
How a BrowsingContext holds Chrome: ephemeral (throwaway profile), named persistent (profile on disk, exclusive lock), or long-lived (reused page, optional headful).
_Avoid_: user-data-dir as the product concept

**Browse façade**:
BrowsingContext operations that change browsing state: get/post, evaluate, CDP send, click, type, keyboard, wait-for-navigation.

**Evaluate**:
A Browse façade operation that runs page JavaScript in the BrowsingContext and returns a value.
_Avoid_: callFunction, executeScript, Page handle

**CDP send**:
A Browse façade operation that sends a Chrome DevTools Protocol method in the BrowsingContext and returns a value.
_Avoid_: grantPermissions as a product, Page handle, chrome-php Message

**Scrape façade**:
BrowsingContext operations that read current browsing state: CSS/XPath, wait-for-selector, network-body capture.
_Avoid_: Scrapper as a second bounded context, Wizzair/Ceneo/Luxmed parsers

**Network-body capture**:
A scrape read that navigates, then returns the first network body whose URL the caller's keep predicate accepts. The page HTML is not the result.
_Avoid_: captureJsonResponse, intercept, URL pattern as a product argument

**Site parser**:
App-owned mapping from fetched HTML or JSON onto that app's domain objects. Out of this product.

**Cookie provider**:
A port that persists a BrowsingContext's cookies. Filesystem is the default; an app may bind another store, globally or for one BrowsingContext.

**Identity provider**:
A port that persists a BrowsingContext's user agent. Optional; omit means no identity. The bundle has no User.
_Avoid_: IdentityPort, Identity port, User, fingerprint, session identity

**Bot prevention**:
A BrowsingContext policy that spaces and humanizes browsing so a site treats the BrowsingContext as a person. Apps configure it or replace it.
_Avoid_: pacing, rate limit, daily budget
