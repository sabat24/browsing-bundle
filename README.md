# Browsing (`sabat24/browsing-bundle`)

Symfony bundle for site browsing (sessions, cookies, transports, generic reads). Site parsers stay in consuming apps. MIT, Packagist. Namespace `sabat24\Browsing\`.

Chrome transport and network-body capture require the optional Composer package `chrome-php/chrome` (`composer require chrome-php/chrome`). Point the browser binary with the `CHROME_PATH` environment variable in consuming applications (Docker images often use `/usr/bin/chromium`). There is no Flex recipe; Flex registers the bundle from `type: symfony-bundle`.

Spec: [`.scratch/crawler-spec/spec.md`](.scratch/crawler-spec/spec.md). Wayfinder map that locked it: [`.scratch/crawler-spec/map.md`](.scratch/crawler-spec/map.md).
