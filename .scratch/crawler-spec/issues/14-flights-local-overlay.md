# 14: Flights local overlay

**What to build:** A flights developer can opt in, on that machine only, to consume a local checkout of Browsing without committing a path repository and without changing other apps’ Packagist pins. Committed `composer require` / `update` still use committed `composer.json` and `composer.lock`.

**Blocked by:** 13 Public 0.1.0

**Status:** resolved

- [x] Committed `post-install-cmd` / `post-update-cmd` no-op unless a gitignored overlay marker is present (Compose volume + path/versions)
- [x] When the marker exists, the hook regenerates gitignored `composer.local.json` from current `composer.json` (path repo, `symlink: true`, `options.versions` satisfying this app’s constraint — usually the locked Packagist version) and runs `COMPOSER=composer.local.json composer update sabat24/browsing-bundle`
- [x] `composer require` / `update` of committed json/lock run without `COMPOSER` set on the container, so Composer does not write the gitignored file in place of committed json
- [x] Gitignored Compose override bind-mounts the host checkout to the path URL; committed compose still mounts only the app
- [x] `composer.local.lock` is gitignored; typy (or any app without the marker) keeps its Packagist pin
- [x] This is not a global symlink and not a vendor bind-mount over the Packagist dist

## Answer

Flights overlay lives in `App\Shared\Infrastructure\Composer\BrowsingOverlay`, wired after `@auto-scripts`. Marker `browsing-overlay.local.json` + Compose volume `/opt/browsing-bundle` are gitignored; committed `composer.json` / `composer.lock` are unchanged (no path repo, no `sabat24/browsing-bundle` require — that is issue 15). Until the package is in require, the hook writes `composer.local.json` and skips `composer update`. Recurse guard: no-op when `COMPOSER` is already `composer.local.json`. Dist files: `docker-compose.override.yml.dist`, `browsing-overlay.local.json.dist` (`version` `0.1.0`). Tests: `BrowsingOverlayTest`. Unblocks [15 Flights whole cutover](15-flights-whole-cutover.md).

## Comments

The hook, marker, and second lock are superseded by [16 Standing path consumption](16-standing-path-consumption.md). Local consume until Packagist is a committed path repository plus a gitignored Compose volume. 15 is unblocked by 16, not by this overlay.
