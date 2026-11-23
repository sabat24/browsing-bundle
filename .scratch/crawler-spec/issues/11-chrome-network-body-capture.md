# 11: Chrome network-body capture

**What to build:** A Session opened with `Transport::Chrome` can `scrape()->captureNetwork` against a local fixture page that emits an XHR: the `Response` is the matching network body and URL, not the page HTML. Chrome is a Composer extra. This is the flights Airline path (`NetworkKeep::contains` with an app needle).

**Blocked by:** 09 HttpBrowser GET Session

**Status:** resolved

- [x] Every Session still has a key, including cookieless Chrome; v1 Chrome does not wire the cookie port
- [x] `browse()->get` on Chrome returns the page body; `browse()->post` on Chrome throws and does not silently use HTTP
- [x] `scrape()->captureNetwork($url, keep:)` Chrome-GETs the page, waits for navigation, fetches only bodies whose URL passes `keep`, returns the first non-empty match, throws if none, and closes the ephemeral profile before return
- [x] `keep` is a required `callable(string $url): bool`; `NetworkKeep::contains($needle)` is the v1 helper; a custom Closure is allowed; site needles stay in the caller
- [x] Optional `userAgent:` on Chrome GET, `request`, and `captureNetwork` sets the launch UA; page HTML remains `browse()->get()->content`, not a Scrape method
- [x] Per-request Transport override from an HTTP Session to Chrome GET works; the next call without override uses the Session default again
- [x] `chrome-php/chrome` is a Composer suggest (not a hard require) and package require-dev; the HTTP suite autoloads with that library removed; `CHROME_PATH` is an application env
- [x] Chrome tests are `@group chrome`, skip when the library or binary is missing, and hit only a local fixture; CI has a Chromium fixture job and a job that removes `chrome-php/chrome` and runs the non-Chrome suite
- [x] Chrome types do not assume ephemeral is the only lifecycle forever (named/long-lived stay later); CSS/XPath, wait-for-selector, click/type, cookie sync, and Chrome POST stay unimplemented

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

## Answer

Chrome lands on the existing `SessionFactory` seam: `Session::scrape()`, published `Scrape` / `NetworkKeep`, and `Transport::Chrome` at `open`. `HttpSession` delegates Chrome GET and `captureNetwork` to `Infrastructure\Chrome\EphemeralChromeExecutor` (temp profile, CDP `Network.getResponseBody` only for kept requestIds, profile removed in `finally`). HTTP cookie restore/persist is unchanged; Chrome does not use the cookie port.

Integration tests: `SessionFactoryChromeTest` (`@group chrome`, skip without library/binary) against xhr fixture routes in `tests/Fixtures/http/router.php`. Docker image ships Chromium + `CHROME_PATH`; `composer.json` suggests `chrome-php/chrome`. CI: `.github/workflows/ci.yml` chrome-suite and http-only-suite jobs. Bot prevention and Extension Chrome YAML remain issue 12.