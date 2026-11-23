# 13: Public 0.1.0

**What to build:** The bundle is a public Packagist package at `0.1.0` that a Dockerized Symfony app can `composer require` with no private registry and no `COMPOSER_AUTH`. README documents the Chrome extra; CI covers the declared matrix. First tag carries no 0.x BC promise.

**Blocked by:** 10 HTTP Session completeness, 12 Bot prevention and bundle config

**Status:** ready-for-agent

- [ ] GitHub repository under `sabat24` is public HTTPS so Packagist can crawl it (local path may stay `symfony/crawler` until this publish)
- [ ] First Packagist tag is `0.1.0`; README names Browsing, the Composer extra (`chrome-php/chrome` suggest), and that there is no Flex recipe
- [ ] Composer prints the Chrome suggest after install
- [ ] GitHub Actions run PHPUnit, PHPStan level max, and PHPCS PSR-12 on PHP 8.4 and 8.5 × Symfony 8.1, with `prefer-lowest` on 8.4; Rector is local `make rector` only
- [ ] Versioning policy is documented for consumers: no BC / no deprecations on 0.x; `0.1.z` bugfix or small enhancement; `0.2.0`+ significant feature or any break; apps require `^0.y`, not `>=0.1 <1.0`
- [ ] `composer require sabat24/browsing-bundle` from Packagist.org succeeds without `COMPOSER_AUTH`
