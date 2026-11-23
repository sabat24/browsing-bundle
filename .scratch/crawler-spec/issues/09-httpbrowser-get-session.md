# 09: HttpBrowser GET Session

**What to build:** A consuming app can Composer-install `sabat24/browsing-bundle`, inject `SessionFactory`, open a Session by key, and `browse()->get` on HttpBrowser against a local site. Filesystem cookies survive a second GET. This is the typy Flashscore path: one key, one GET, HTML on `Response::content`.

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] Package identity is `sabat24/browsing-bundle`, `type: symfony-bundle`, MIT, namespace `sabat24\Browsing\`, PHP ≥ 8.4, Symfony 8.1; Flex registers `BrowsingBundle` from PSR-4 with no recipe
- [x] `SessionFactory` is injectable; `open` with a non-empty `SessionKey` returns a Session handle (`key()`, `browse()`, `clear()`); empty key is rejected
- [x] Omitted transport and cookies use bundle defaults (HttpBrowser, filesystem Cookie provider); no `browsing.yaml` is required to boot
- [x] `browse()->get` on HttpBrowser hits a local fixture and returns `Response` with status, final URL, content, and cookies; query parameters are accepted
- [x] Cookies set by the fixture are restored on a second GET to the same host for that Session key
- [x] Tests go only through `SessionFactory` (boot the bundle, local fixture, never a live site); PHPUnit, PHPStan level max, and PHPCS PSR-12 run on PHP 8.4
- [x] Later v1 methods are absent (no CSS/XPath, click/type, Chrome capture, identity port, `saveSession`); Transport is not guessed from the URL

Public `open` / Session / GET shape, from the throwaway prototype:

```php
public function open(
    SessionKey $key,
    ?Transport $transport = null,
    ?CookieProvider $cookies = null,
    array $headers = [],
    ?string $baseUrl = null,
): Session;

interface Session
{
    public function key(): SessionKey;
    public function browse(): Browse;
    public function clear(?string $domain = null): void;
}
```

## Answer

First bundle slice lives in the package home repo: `BrowsingBundle`, `SessionFactory`, HttpBrowser-only `browse()->get`, filesystem `CookieProvider`, Extension default `cookie_dir` (no YAML required). Dev and quality tools run in Docker (`browsing` service, `php:8.4-cli`, `make test|static|cs|rector`). Integration tests boot the bundle, hit a local `php -S` fixture inside the container, and prove cookie persistence via a second `open()` with the same key. `scrape()`, HttpClient, Chrome, and POST are not implemented yet (issues 10–11).