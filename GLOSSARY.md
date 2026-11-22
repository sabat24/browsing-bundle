# Browsing

The reusable browsing tool: isolate a Session, drive a site (HTTP, simplified browser, or Chrome), and read generic structure from that session. Consuming apps own site-specific parsers.

## Language

**Browsing**:
The product and its one bounded context. Driving a site as a Session: navigate and act, and generic reads from the current state.
_Avoid_: Crawler (as the published product name), SiteSession, spider, two-context split of Crawler vs Scraper, site driver

**Session**:
An isolated browsing identity: cookies, optional headers, cookie and identity ports, default transport. Apps may key a Session with a user id; the bundle has no User. Session is a feature of Browsing, not the product.
_Avoid_: User, account, login

**Transport**:
How a request is executed for a Session: HttpClient (raw HTTP/API), HttpBrowser (simplified browser-kit), Chrome (real browser). The consumer sets the default; a request may override. The bundle does not guess from the URL.

**Browse façade**:
Session operations that change browsing state: get/post, click, type, wait-for-navigation.

**Scrape façade**:
Session operations that read current browsing state: CSS/XPath, wait-for-selector, capture a network body matching a pattern.
_Avoid_: Scrapper as a second bounded context, Wizzair/Ceneo/Luxmed parsers

**Site parser**:
App-owned mapping from fetched HTML or JSON onto that app's domain objects. Out of this product.

**Cookie provider**:
A port that persists a Session's cookies. Filesystem is the default; an app may bind another store.
