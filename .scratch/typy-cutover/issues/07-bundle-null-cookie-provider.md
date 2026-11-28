# 07: Bundle NullCookieProvider

**What to build:** A consuming app can `open` a BrowsingContext with `NullCookieProvider` and `Transport::HttpClient`, GET a local fixture, and get a `Response` without any cookies being persisted. ContextKey stays required. Flights and luxmed behaviour is unchanged. Stay on 0.1.0.

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] Published `NullCookieProvider` implements `CookieProvider`: `getCookies` returns an empty list; save and clear are no-ops (stories 37, 40)
- [x] `BrowsingContextFactory::open` with `NullCookieProvider` and `Transport::HttpClient` GETs a local fixture and returns `Response` status/url/content (stories 44–45)
- [x] That GET does not persist cookies: a second `open` with the filesystem provider and the same ContextKey does not see them
- [x] Empty ContextKey is still rejected; no nullable key; `cookies:` is still a `CookieProvider` or omitted (stories 38–39)
- [x] Existing HTTP GET/POST/cookie/4xx coverage still passes; flights and luxmed call sites untouched; no 0.2 bump (stories 41–43)

## Answer

Published [`NullCookieProvider`](../../../src/NullCookieProvider.php) at `sabat24\Browsing\NullCookieProvider` (empty `getCookies`, no-op `saveCookiesByDomain` / `clearCookies`). Factory and global `CookieProvider` alias unchanged; additive 0.1.0.

[`BrowsingContextFactoryNullCookieProviderTest`](../../../tests/BrowsingContextFactoryNullCookieProviderTest.php): `testHttpClientGetWithNullCookieProviderReturnsResponse` (HttpClient + null cookies, `/page`); `testHttpClientGetWithNullCookieProviderDoesNotPersistCookies` (`/set-cookie` then second `open` with filesystem default, `/echo-cookie` empty). Stories 38–39 via existing `ContextKeyTest` and unchanged `open` signature.

`make test`: 62 tests OK. Typy cutover ([08-typy-whole-cutover.md](08-typy-whole-cutover.md)) unblocked.