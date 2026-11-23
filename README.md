# Browsing (`sabat24/browsing-bundle`)

Symfony bundle for site browsing (sessions, cookies, transports, generic reads). Site parsers stay in consuming apps. MIT, Packagist. Namespace `sabat24\Browsing\`.

Chrome transport and network-body capture require the optional Composer package `chrome-php/chrome` (`composer require chrome-php/chrome`). Point the browser binary with the `CHROME_PATH` environment variable in consuming applications (Docker images often use `/usr/bin/chromium`), or set `browsing.chrome.binary` in YAML. There is no Flex recipe; Flex registers the bundle from `type: symfony-bundle`.

## Configuration (optional)

Extension defaults are enough to boot (no `config/packages/browsing.yaml` required): filesystem cookies under `var/browsing`, Bot prevention delay and Chrome cooldown at `0`, HTTP timeout `30`, and Chrome via `CHROME_PATH`.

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
```

Spec: [`.scratch/crawler-spec/spec.md`](.scratch/crawler-spec/spec.md). Wayfinder map that locked it: [`.scratch/crawler-spec/map.md`](.scratch/crawler-spec/map.md).