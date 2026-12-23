# Lokalna edycja bundla przez bind-mount na vendor

2026-12-24 11:43

**Changes**

- Normalny install: `composer require sabat24/browsing-bundle:^0.1` z Packagist; committed `composer.json` / `composer.lock` bez path repository.
- Opcjonalna edycja checkoutu bundla z jednej aplikacji: po `composer install` merge `docker-compose.override.browsing-bundle.yml.dist` do gitignore’owanego `docker-compose.override.yml` i bind-mount checkoutu na `vendor/sabat24/browsing-bundle`, potem recreate kontenera.
- Workflow jest per-aplikacja; pozostałe apki trzymają pin Packagist bez override.

**Refused**

- Brak committed path repository (`/opt/browsing-bundle` i podobnych) po wejściu na Packagist.
- Brak overlay `COMPOSER` + `composer.local.json`, hooków PHP regenerujących json, `wikimedia/composer-merge-plugin` i globalnego `composer config` path repo dla całej maszyny.
- Vendor bind-mount nie zastępuje installu — służy tylko do edycji kodu bundla po dist/Packagist install.