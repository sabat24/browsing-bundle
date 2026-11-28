# Internal Session vs BrowsingContext

Type: grilling
Status: resolved
Blocked by:

## Question

Apply the Session-vs-BrowsingContext rule to every bundle PHP type, parameter, message, and directory that currently says Session: keep **Session** only when the meaning is an HTTP session, a cookie-jar session, or Symfony’s `SessionInterface`; rename when the meaning is the Browsing aggregate (keyed identity: cookies, headers, base URL, transport, façades).

Public types are already settled (`BrowsingContext`, `ContextKey`, `BrowsingContextFactory`, `BrowsingContextFactoryInterface`). This ticket is the leftovers, so the later PHP rename does not invent names.

Starting inventory (src):

| Symbol | Apparent meaning | Recommended |
|--------|------------------|---------------|
| `Session` interface | Browsing aggregate | `BrowsingContext` (already settled) |
| `SessionKey` | Aggregate key | `ContextKey` (already settled) |
| `SessionFactory` / `SessionFactoryInterface` | Opens the aggregate | `BrowsingContextFactory` / `…Interface` (already settled) |
| `HttpSession` | Implements the aggregate | Rename (e.g. `HttpBrowsingContext`) |
| `Infrastructure\Session\` (`HttpBrowse`, `ChromeScrape`, `HttpSession`) | Aggregate implementation folder | Rename folder (e.g. `Infrastructure\Context\`) |
| `SessionCookieSynchronizer` | Restore/persist cookies keyed by the aggregate key into a BrowserKit `CookieJar` | Rename the type (`ContextCookieSynchronizer` or similar); keep `CookieJar` as the HTTP cookie session |
| `SessionUrlResolver` | Join relative URL to Base URL; exception text says “on the Session” | Rename (likely `ContextUrlResolver` or just `UrlResolver` — it has no HTTP session) |
| `CookieProvider::{get,save,clear}Cookies($sessionKey, …)` | Aggregate key string | `$contextKey` |
| `HttpBrowse` `$sessionHeaders` / `HttpSession` `$sessionHeaders` | Headers on the aggregate | `$contextHeaders` |
| BrowserKit `CookieJar` | HTTP cookie session | Keep |
| Symfony `SessionInterface` | HTTP session | Keep (not this product) |

The answer is a table: each symbol → keep or new name, and one line why. That table is what [Glossary and ADR](02-glossary-and-adr.md) and [Language spec](03-language-spec.md) cite.

This unblocks [Glossary and ADR](02-glossary-and-adr.md).

## Answer

Keep **Session** only for a real HTTP / cookie-jar / Symfony / CDP session. Everything else follows **BrowsingContext** / **ContextKey**.

| Symbol | Decision | Why |
|--------|----------|-----|
| `Session` | `BrowsingContext` | Aggregate (already settled) |
| `SessionKey` | `ContextKey` | Aggregate key (already settled) |
| `SessionFactory` / `SessionFactoryInterface` | `BrowsingContextFactory` / `BrowsingContextFactoryInterface` | Opens the aggregate (already settled) |
| `HttpSession` | `HttpBrowsingContext` | Implements the aggregate |
| `Infrastructure\Session\` | `Infrastructure\Context\` | Aggregate implementation (`HttpBrowse`, `ChromeScrape` move; class names stay) |
| `SessionCookieSynchronizer` | `ContextCookieSynchronizer` | Keyed by ContextKey |
| `$sessionKey` on that type | `$contextKey` | Aggregate key |
| BrowserKit `CookieJar` | keep | HTTP cookie session |
| `SessionUrlResolver` | `UrlResolver` | URL join only; no HTTP session |
| Its exception | `Relative URL requires a Base URL on the BrowsingContext.` | Aggregate, not HTTP session |
| `CookieProvider` `$sessionKey` | `$contextKey` | Aggregate key |
| `FilesystemCookieProvider::sessionDir()` / `$sessionDir` | `contextDir()` / `$contextDir` | PHP names; path is already `cookie_dir/<sanitized key>/` |
| On-disk cookie layout (`var/browsing/<key>/<domain>.json`) | keep | Root is already `var/browsing`; per-key dirs are ContextKey values, not a product folder named session. Rename a path component only if it is the word `session` as a product directory, not a key. |
| `$sessionHeaders` | `$contextHeaders` | Headers on the aggregate |
| Factory `$sessionTransport` | `$defaultTransport` | `open()` default transport |
| `SessionKey must be non-empty.` | `ContextKey must be non-empty.` | Follows the type |
| Symfony `SessionInterface` | keep | HTTP session; not this product |
| chrome-php `$page->getSession()` | keep | CDP session |
| Test class names (`SessionFactory*Test`) | not this table | [Language spec](03-language-spec.md) |

[Glossary and ADR](02-glossary-and-adr.md) cites this table. Glossary still does not list these implementation types.
