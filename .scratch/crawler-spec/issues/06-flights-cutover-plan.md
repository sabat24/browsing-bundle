# Flights cutover plan

Type: grilling
Status: resolved
Blocked by: 03, 04, 05

## Question

How does flights adopt this package in one cutover: Composer require (path vs hosted), what is deleted or wrapped (`src/Crawler`, `ChromeBrowserSession`), and what stays in flights (`WizzairTimetableResponseParser`, Search planner, Messenger, alerts)?

Blocked by [Package identity](03-package-identity.md), [v1 capability set](04-v1-capability-set.md), and [Public API façades](05-public-api-facades.md). The answer is the adoption plan the spec needs, not the cutover itself.

## Answer

One change, after the first Packagist tag. Constraint `^0.1` from [Semver / BC policy](07-semver-bc-policy.md). Callers use [Public API façades](05-public-api-facades.md). This map does not perform the cutover.

### Composer (committed)

`composer require sabat24/browsing-bundle` from Packagist.org, Chrome extra enabled. No `repositories` path in committed `composer.json`. `composer.lock` always records the Packagist tag. Deploy/CI/MyDevil never see a path package.

### Local overlay (opt-in, automatic)

Not a global symlink: other apps keep their Packagist pins. Facts: [local bundle consumption](../research/local-bundle-consumption.md).

- Committed `post-install-cmd` / `post-update-cmd` no-ops unless a gitignored overlay marker is present (Compose volume + path/versions).
- `composer require` / `update` always use committed `composer.json` + `composer.lock`. Do **not** set `COMPOSER` on the container (that would write the gitignored file and skip committed json).
- When the marker exists, the hook **regenerates** `composer.local.json` from current `composer.json` (path repo, `symlink: true`, `options.versions` satisfying this app’s constraint — usually the locked Packagist version), then `COMPOSER=composer.local.json composer update sabat24/browsing-bundle`. `composer.local.lock` is gitignored.
- Gitignored `docker-compose.override.yml` bind-mounts the host checkout to that path URL. Committed compose still mounts only the app. Refresh of the local json is the hook, not a hand copy.

### Delete (no wrapper)

Delete `src/Crawler` (including `flights:crawler:fetch` — no replacement), `ChromeBrowserSession`, `BrowserSessionInterface`, `tests/Crawler`, `flights_crawler.yaml`. No adapter that keeps `captureJsonResponse($url, $urlPattern)`.

Register `BrowsingBundle` and add bundle YAML by hand in the same change. Flex recipe is a later ticket.

### Callers (rewrite onto the façade)

`WizzairTimetableScraper`, `SyncAirlineNetworkHandler`, `ProbeTimetableLimitsConsoleCommand`: inject `SessionFactory`, `open(SessionKey::fromString('wizzair'), transport: Transport::Chrome)`, `scrape()->captureNetwork($url, keep: NetworkKeep::contains(…))`. Needles `timetableV2` and `asset/map` stay in the app.

### Stay in flights

`WizzairTimetableResponseParser`, `WizzairNetworkMapParser`, `WizzairSearchUrlBuilder`, `WizzairTimetableScraper`, `AirlineScraperRegistry`, Search planner / work items, Messenger, alerts, scrape delay/budget/shuffle/retry, `flights:network:sync`, `flights:scrape:plan`, `flights:wizzair:probe-timetable-limits`, `CHROME_PATH`.

Messenger delay / daily budget / shuffle / retry stay in `ScrapeConfiguration`. Random UA, Chrome close-cooldown, and bundle request delay become Browsing Bot prevention / Chrome config. Messenger `DelayStamp` is not Bot prevention.
