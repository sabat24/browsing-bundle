# Flights cutover plan

Type: grilling
Status: resolved
Blocked by: 03, 04, 05

## Question

How does flights adopt this package in one cutover: Composer require (path vs hosted), what is deleted or wrapped (`src/Crawler`, `ChromeBrowserSession`), and what stays in flights (`WizzairTimetableResponseParser`, Search planner, Messenger, alerts)?

Blocked by [Package identity](03-package-identity.md), [v1 capability set](04-v1-capability-set.md), and [Public API façades](05-public-api-facades.md). The answer is the adoption plan the spec needs, not the cutover itself.

## Answer

One change, before Packagist (GitHub/Packagist send is 1.0). Constraint `^0.1` from [Semver / BC policy](07-semver-bc-policy.md). Callers use [Public API façades](05-public-api-facades.md). This map does not perform the cutover.

### Composer (committed, until Packagist)

`composer require sabat24/browsing-bundle:^0.1` with a committed path repository at `/opt/browsing-bundle` (`symlink: true`, `options.versions` `0.1.0`). Chrome extra is already in flights. Lock records a path dist. Deploy/CI/MyDevil cannot `composer install` without that volume; accepted until 1.0.

After the Packagist tag: delete the `repositories` entry, `composer update` from Packagist, commit lock. Stories 63–64.

### Local checkout (Compose volume)

Not a global symlink: other apps without the path repository are unaffected. Facts: [local bundle consumption](../research/local-bundle-consumption.md).

- Gitignored `docker-compose.override.yml` bind-mounts the host checkout at `/opt/browsing-bundle`. Committed compose still mounts only the app.
- `composer require` / `update` write committed `composer.json` / `composer.lock`. No `COMPOSER=` filename, no second lock, no PHP hook.
- `composer update sabat24/browsing-bundle` (volume present) symlinks `vendor/` to the checkout.
- After Packagist, local edits in one app are an optional volume over `vendor/sabat24/browsing-bundle`.

### Delete (no wrapper)

Delete `src/Crawler` (including `flights:crawler:fetch` — no replacement), `ChromeBrowserSession`, `BrowserSessionInterface`, `tests/Crawler`, `flights_crawler.yaml`. No adapter that keeps `captureJsonResponse($url, $urlPattern)`.

Register `BrowsingBundle` and add bundle YAML by hand in the same change. Flex recipe is a later ticket.

### Callers (rewrite onto the façade)

`WizzairTimetableScraper`, `SyncAirlineNetworkHandler`, `ProbeTimetableLimitsConsoleCommand`: inject `SessionFactory`, `open(SessionKey::fromString('wizzair'), transport: Transport::Chrome)`, `scrape()->captureNetwork($url, keep: NetworkKeep::contains(…))`. Needles `timetableV2` and `asset/map` stay in the app.

### Stay in flights

`WizzairTimetableResponseParser`, `WizzairNetworkMapParser`, `WizzairSearchUrlBuilder`, `WizzairTimetableScraper`, `AirlineScraperRegistry`, Search planner / work items, Messenger, alerts, scrape delay/budget/shuffle/retry, `flights:network:sync`, `flights:scrape:plan`, `flights:wizzair:probe-timetable-limits`, `CHROME_PATH`.

Messenger delay / daily budget / shuffle / retry stay in `ScrapeConfiguration`. Random UA, Chrome close-cooldown, and bundle request delay become Browsing Bot prevention / Chrome config. Messenger `DelayStamp` is not Bot prevention.

## Comments

Composer and local-consume sections amended by [16 Standing path consumption](16-standing-path-consumption.md): standing path until Packagist; the PHP overlay hook is gone.
