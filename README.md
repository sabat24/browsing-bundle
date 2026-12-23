# Browsing (`sabat24/browsing-bundle`)

Symfony bundle for site browsing (BrowsingContext, cookies, transports, generic reads). Site parsers stay in consuming apps. MIT. Namespace `Sabat24\Browsing\`.

Chrome transport and network-body capture require the optional Composer package `chrome-php/chrome` (`composer require chrome-php/chrome`). Composer prints a `suggest` message after install. Point the browser binary with the `CHROME_PATH` environment variable in consuming applications (Docker images often use `/usr/bin/chromium`), or set `browsing.chrome.binary` in YAML. There is no Flex recipe; Flex registers the bundle from `type: symfony-bundle`.

## Local development (consuming apps)

**Default:** `composer require sabat24/browsing-bundle:^0.1` resolves from Packagist.

**Editing this bundle from one app** (optional): run `composer install` in that app’s container first so `vendor/sabat24/browsing-bundle` exists, then merge the app’s `docker-compose.override.browsing-bundle.yml.dist` into gitignored `docker-compose.override.yml` to bind-mount your checkout over `/var/www/vendor/sabat24/browsing-bundle`. Recreate the container (`make up`). Other apps keep Packagist pins. Do not reintroduce a Composer path repository or PHP overlay hooks — see [local bundle bind-mount brief](docs/decisions/changes/20261224114302-local-bundle-vendor-bindmount.md).

## Configuration (optional)

Extension defaults are enough to boot (no `config/packages/browsing.yaml` required): filesystem cookies under `var/browsing`, named-persistent Chrome profiles under `var/browsing/chrome/{ContextKey}`, Bot prevention delay and Chrome cooldown at `0`, HTTP timeout `30`, and Chrome via `CHROME_PATH`.

Override when you need production pacing or different HTTP options:

```yaml
# config/packages/browsing.yaml
browsing:
    cookie_dir: '%kernel.project_dir%/var/browsing'
    bot_prevention:
        delay_min_ms: 0
        delay_max_ms: 0
        chrome_cooldown_ms: 0
    http:
        timeout: 30
        max_redirects: 5
        verify_peer: false
        headers:
            User-Agent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36'
            Accept: 'text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8'
    chrome:
        binary: null
        headless: true
        timeout_ms: 30000
        profiles_dir: '%kernel.project_dir%/var/browsing/chrome'
```

## Quality (this repo)

PHPUnit, PHPStan level max, and PHPCS PSR-12 run locally via Docker (`make test`, `make static`). Rector is `make rector` only (not in CI).

## Decision briefs

Write change briefs to `docs/decisions/changes/` as `YYYYMMDDHis-slug.md`.
