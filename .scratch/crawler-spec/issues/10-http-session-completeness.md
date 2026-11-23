# 10: HTTP Session completeness

**What to build:** The same `SessionFactory` can express a luxmed-style portal Session: custom Cookie provider, Session headers, Base URL, POST token then GET with Authorization, and HTTP 4xx as a `Response`. HttpClient is a first-class Transport beside HttpBrowser. `clear` wipes a whole Session or one domain.

**Blocked by:** 09 HttpBrowser GET Session

**Status:** resolved

- [x] `browse()->get` works on HttpClient against the same local fixture as HttpBrowser; Session default transport is set at `open`; a per-request override does not stick
- [x] `browse()->post` works on HttpClient and HttpBrowser; `browse()->request(Request)` accepts method, URL, query, headers, body; `Request::get` / `Request::post` helpers exist
- [x] Session headers from `open` merge under per-request headers; HTTP User-Agent is an ordinary header; `userAgent:` on HttpClient or HttpBrowser throws
- [x] Optional Base URL: relative URLs resolve against it, absolute URLs are unchanged, relative without a base throws
- [x] HTTP 4xx/5xx is a `Response` with that status (no success/error fields); transport failure such as timeout throws
- [x] CookieProvider can be bound globally or passed as `cookies:` on one `open`; filesystem remains the default when omitted
- [x] HttpClient and HttpBrowser restore cookies before a request and persist after, including related-domain load (parent domain cookie sent to a subdomain)
- [x] `session->clear()` with no domain wipes the whole Session; `clear($domain)` wipes one domain
- [x] Tests remain on `SessionFactory` + local fixture; a portal-shaped sequence (custom provider, POST form, GET with Authorization) is covered

CookieProvider / Request / Response shape, from the throwaway prototype:

```php
interface CookieProvider
{
    public function getCookies(string $sessionKey, string $domain): array;
    public function saveCookiesByDomain(string $sessionKey, array $cookiesByDomain): void;
    public function clearCookies(string $sessionKey, string $domain): void;
}

Request(string $method, string $url, array $query = [], array $headers = [], ?string $body = null)
Response(int $status, string $url, string $content, array $cookies)
```

## Answer

HttpClient is a first-class `Transport` beside HttpBrowser: shared `Request`, `Browse::post` / `Browse::request`, Session headers, Base URL, 4xx-as-`Response`, Cookie restore/persist (including related domains), global or per-`open` `CookieProvider`, and `clear(?string $domain)`. Implemented with `HttpBrowse` + `SessionCookieSynchronizer`; added `symfony/mime` for HttpBrowser POST bodies. Integration tests: `SessionFactoryHttpCompletenessTest`, `SessionFactoryGlobalCookieProviderTest` (local fixture; `extra_hosts` for `.example.test`). Chrome/`scrape()` remain issue 11.