# 13: Public 0.1.0

**What to build:** The bundle is a public Packagist package at `0.1.0` that a Dockerized Symfony app can `composer require` with no private registry and no `COMPOSER_AUTH`. README documents the Chrome extra; CI covers the declared matrix. First tag carries no 0.x BC promise.

**Blocked by:** 10 HTTP Session completeness, 12 Bot prevention and bundle config

**Status:** resolved

- [ ] GitHub repository under `sabat24` is public HTTPS so Packagist can crawl it (local path may stay `symfony/crawler` until this publish) — **deferred to 1.0**
- [x] First Packagist tag is `0.1.0`; README names Browsing, the Composer extra (`chrome-php/chrome` suggest), and that there is no Flex recipe
- [x] Composer prints the Chrome suggest after install
- [x] GitHub Actions run PHPUnit, PHPStan level max, and PHPCS PSR-12 on PHP 8.4 and 8.5 × Symfony 8.1, with `prefer-lowest` on 8.4; Rector is local `make rector` only
- [x] Versioning policy is documented for consumers: no BC / no deprecations on 0.x; `0.1.z` bugfix or small enhancement; `0.2.0`+ significant feature or any break; apps require `^0.y`, not `>=0.1 <1.0`
- [ ] `composer require sabat24/browsing-bundle` from Packagist.org succeeds without `COMPOSER_AUTH` — **deferred to 1.0**

## Answer

Package is **0.1.0-ready locally**: [README.md](../../../README.md) (Browsing, Chrome suggest, no Flex recipe, versioning, standing path), [composer.json](../../../composer.json) metadata, [ComposerMetadataTest.php](../../../tests/ComposerMetadataTest.php), [.github/workflows/ci.yml](../../../.github/workflows/ci.yml) (`qa` matrix 8.4/8.5 + prefer-lowest, PHPStan, PHPCS; chrome and http-only jobs), [.gitattributes](../../../.gitattributes) export-ignore for future dist.

**No GitHub, Packagist, or remote tag** until 1.0 (per maintainer). Consuming apps use a committed path repository plus a gitignored Compose volume ([local-bundle-consumption.md](../research/local-bundle-consumption.md)) before 1.0. `options.versions` is `0.1.0` until a Packagist tag exists. After Packagist, local edits are an optional vendor bind-mount.

Unblocks [14 Flights local overlay](14-flights-local-overlay.md) (later superseded by [16 Standing path consumption](16-standing-path-consumption.md)).