# 11: Chrome network-body capture

**What to build:** A Session opened with `Transport::Chrome` can `scrape()->captureNetwork` against a local fixture page that emits an XHR: the `Response` is the matching network body and URL, not the page HTML. Chrome is a Composer extra. This is the flights Airline path (`NetworkKeep::contains` with an app needle).

**Blocked by:** 09 HttpBrowser GET Session

**Status:** ready-for-agent

- [ ] Every Session still has a key, including cookieless Chrome; v1 Chrome does not wire the cookie port
- [ ] `browse()->get` on Chrome returns the page body; `browse()->post` on Chrome throws and does not silently use HTTP
- [ ] `scrape()->captureNetwork($url, keep:)` Chrome-GETs the page, waits for navigation, fetches only bodies whose URL passes `keep`, returns the first non-empty match, throws if none, and closes the ephemeral profile before return
- [ ] `keep` is a required `callable(string $url): bool`; `NetworkKeep::contains($needle)` is the v1 helper; a custom Closure is allowed; site needles stay in the caller
- [ ] Optional `userAgent:` on Chrome GET, `request`, and `captureNetwork` sets the launch UA; page HTML remains `browse()->get()->content`, not a Scrape method
- [ ] Per-request Transport override from an HTTP Session to Chrome GET works; the next call without override uses the Session default again
- [ ] `chrome-php/chrome` is a Composer suggest (not a hard require) and package require-dev; the HTTP suite autoloads with that library removed; `CHROME_PATH` is an application env
- [ ] Chrome tests are `@group chrome`, skip when the library or binary is missing, and hit only a local fixture; CI has a Chromium fixture job and a job that removes `chrome-php/chrome` and runs the non-Chrome suite
- [ ] Chrome types do not assume ephemeral is the only lifecycle forever (named/long-lived stay later); CSS/XPath, wait-for-selector, click/type, cookie sync, and Chrome POST stay unimplemented

Capture surface, from the throwaway prototype:

```php
public function captureNetwork(
    string $url,
    callable $keep, // callable(string): bool
    ?string $userAgent = null,
): Response;

NetworkKeep::contains(string $needle): Closure

enum Transport: string { HttpClient, HttpBrowser, Chrome }
```
