# Browsing (`sabat24/browsing-bundle`)

Symfony bundle for site browsing (BrowsingContext, cookies, transports, generic reads). Site parsers stay in consuming apps. MIT. Namespace `Sabat24\Browsing\`.

Chrome transport and network-body capture require the optional Composer package `chrome-php/chrome` (`composer require chrome-php/chrome`). Composer prints a `suggest` message after install. Point the browser binary with the `CHROME_PATH` environment variable in consuming applications (Docker images often use `/usr/bin/chromium`), or set `browsing.chrome.binary` in YAML. There is no Flex recipe; Flex registers the bundle from `type: symfony-bundle`.

## Publishing

**0.1.0** is on [GitHub](https://github.com/sabat24/browsing-bundle) and [Packagist](https://packagist.org/packages/sabat24/browsing-bundle). Install with `composer require sabat24/browsing-bundle:^0.1`. This checkout may still live at `symfony/crawler` on your machine; the public repo is `sabat24/browsing-bundle`.

Register `Sabat24\Browsing\BrowsingBundle` in the app’s `config/bundles.php` by hand (no Flex recipe). Override defaults in `config/packages/browsing.yaml` only when needed (see Configuration below).

## Versioning

No backwards-compatibility promise and no deprecations on **0.x**.

- **0.1.z**: bugfix or small enhancement.
- **0.2.0**, **0.3.0**, …: significant feature or any breaking change.

Each consuming app should require `^0.y` and bump when it wants a new minor line — not `>=0.1 <1.0`.

**1.0.0** is stamped only when flights, typy, luxmed, logistic/php, and translator have no in-tree browsing left. After 1.0, semver follows Symfony-like rules (major = break; minor = feature with deprecations; patch = bugfix or small enhancement).

## Local development (consuming apps)

**Default:** `composer require sabat24/browsing-bundle:^0.1` resolves from Packagist. Committed `composer.json` / `composer.lock` use a normal dist install; CI and production need no path repository and no Compose override for browsing.

**Editing this bundle from one app** (optional): run `composer install` in that app’s container first so `vendor/sabat24/browsing-bundle` exists, then merge the app’s `docker-compose.override.browsing-bundle.yml.dist` into gitignored `docker-compose.override.yml` to bind-mount your checkout over `/var/www/vendor/sabat24/browsing-bundle`. Recreate the container (`make up`). Other apps keep Packagist pins. Do not reintroduce a Composer path repository or PHP overlay hooks — see [`.scratch/crawler-spec/research/local-bundle-consumption.md`](.scratch/crawler-spec/research/local-bundle-consumption.md).

Per-app steps: see each consumer’s `AGENTS.md` (flights, typy, luxmed, logistic/php, translator).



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

Spec: [`.scratch/crawler-spec/spec.md`](.scratch/crawler-spec/spec.md). Wayfinder map: [`.scratch/crawler-spec/map.md`](.scratch/crawler-spec/map.md).
