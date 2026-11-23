# 16: Standing path consumption

**What to build:** Replace the flights Composer overlay (PHP hook, marker, second lock) with a standing path repository plus a gitignored Compose volume. Spec, README, and issue 15’s Composer bullet are updated so the cutover can require the unpublished bundle without Packagist. The flights code cutover itself stays issue 15.

**Blocked by:** 13 Public 0.1.0

**Status:** resolved

- [x] Delete `BrowsingOverlay`, its tests, composer script hooks, and the overlay marker dist; no `COMPOSER=` filename overlay and no second lock
- [x] Gitignored Compose override bind-mounts the host checkout at `/opt/browsing-bundle:ro`; committed compose still mounts only the app
- [x] Spec stories 74–79 and Implementation Decisions describe standing path until Packagist, then vendor bind-mount for local edits; Packagist stories 63–64 stay 1.0
- [x] Issue 15 Composer bullet is `require ^0.1` with committed path `/opt/browsing-bundle`, not Packagist; 14’s hook is superseded
- [x] README and [local-bundle-consumption.md](../research/local-bundle-consumption.md) document the two eras; later apps copy path+volume, not a hook

## Answer

Until Packagist, a consuming app that has cut over commits `require` `sabat24/browsing-bundle:^0.1` and a path repository at `/opt/browsing-bundle` (`symlink: true`, `options.versions` `0.1.0`). A gitignored Compose override bind-mounts the host checkout there. `composer update sabat24/browsing-bundle` makes `vendor/` a symlink. Lock records a path dist — install without that volume fails; accepted until 1.0.

Issue 15 adds the `require` and the path repository together. This issue only removes overlay machinery and locks the architecture.

After the Packagist tag: delete the `repositories` entry, update from Packagist, commit lock. Local bundle edits in one app are an optional gitignored volume over `vendor/sabat24/browsing-bundle`. Other apps keep their `^0.y` pins.

Flights: overlay class, tests, hooks, and marker dist deleted; `docker-compose.override.yml.dist` kept with `:ro`; `AGENTS.md` documents copy-override then (after 15) `composer update`. Unblocks [15 Flights whole cutover](15-flights-whole-cutover.md).
