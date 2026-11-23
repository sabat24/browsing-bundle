# 14: Flights local overlay

**What to build:** A flights developer can opt in, on that machine only, to consume a local checkout of Browsing without committing a path repository and without changing other apps’ Packagist pins. Committed `composer require` / `update` still use committed `composer.json` and `composer.lock`.

**Blocked by:** 13 Public 0.1.0

**Status:** ready-for-agent

- [ ] Committed `post-install-cmd` / `post-update-cmd` no-op unless a gitignored overlay marker is present (Compose volume + path/versions)
- [ ] When the marker exists, the hook regenerates gitignored `composer.local.json` from current `composer.json` (path repo, `symlink: true`, `options.versions` satisfying this app’s constraint — usually the locked Packagist version) and runs `COMPOSER=composer.local.json composer update sabat24/browsing-bundle`
- [ ] `composer require` / `update` of committed json/lock run without `COMPOSER` set on the container, so Composer does not write the gitignored file in place of committed json
- [ ] Gitignored Compose override bind-mounts the host checkout to the path URL; committed compose still mounts only the app
- [ ] `composer.local.lock` is gitignored; typy (or any app without the marker) keeps its Packagist pin
- [ ] This is not a global symlink and not a vendor bind-mount over the Packagist dist
