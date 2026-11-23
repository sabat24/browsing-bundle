# 15: Flights whole cutover

**What to build:** Flights adopts Browsing in one change: `require` `^0.1` from a committed path repository at `/opt/browsing-bundle` (Packagist deferred to 1.0), Chrome extra already in flights, in-tree HTTP Crawler and Airline Chrome session gone, Airline callers on `SessionFactory` / `captureNetwork`. Site parsers, Search planner, Messenger, and alerts stay in flights. No wrapper keeps the old capture name.

**Blocked by:** 13 Public 0.1.0, 16 Standing path consumption

**Status:** resolved

- [x] `composer require sabat24/browsing-bundle:^0.1` with a committed path repository at `/opt/browsing-bundle` (`symlink: true`, `options.versions` `0.1.0`); Chrome extra already in flights; lock records a path dist until Packagist (1.0)
- [x] In-tree `src/Crawler` (including `flights:crawler:fetch`, with no replacement), Airline Chrome session, its interface, Crawler tests, and crawler bundle YAML are deleted in the same change
- [x] No adapter remains that keeps `captureJsonResponse($url, $urlPattern)`
- [x] `BrowsingBundle` is registered and bundle YAML written by hand (no Flex recipe)
- [x] Timetable scrape, network sync, and timetable-limits probe inject `SessionFactory`, open `SessionKey` `wizzair` with `Transport::Chrome`, and `scrape()->captureNetwork` with `NetworkKeep::contains`; needles `timetableV2` and `asset/map` stay in flights
- [x] Wizzair parsers, search URL builder, scraper registry, Search planner / work items, Messenger, alerts, scrape delay/budget/shuffle/retry, network-sync and scrape-plan commands, and `CHROME_PATH` stay in flights
- [x] Random UA, Chrome close-cooldown, and bundle request delay come from Browsing Bot prevention / Chrome config; Messenger delay, daily budget, shuffle, retry, and `DelayStamp` stay in flights scrape configuration
- [x] Cutover is verified by flights’ existing Airline callers/tests rewritten onto `SessionFactory`, not by this package booting flights or parsing Wizzair JSON

## Answer

Flights now requires `sabat24/browsing-bundle:^0.1` from a committed path repository at `/opt/browsing-bundle` (`symlink: true`, `options.versions` `0.1.0`). Lock records path dist `0.1.0`; `vendor/sabat24/browsing-bundle` symlinks to the host checkout when `docker-compose.override.yml` mounts `../symfony/crawler`. `chrome-php/chrome` remains a direct flights require.

Registered `sabat24\Browsing\BrowsingBundle` in `config/bundles.php`. Added `config/packages/browsing.yaml`: `bot_prevention.chrome_cooldown_ms: 1000`, `chrome.timeout_ms: 60000`, request delay `0` (Messenger `DelayStamp` unchanged in `flights_airline.yaml`).

Deleted `src/Crawler/`, `tests/Crawler/`, `flights_crawler.yaml`, `BrowserSessionInterface`, `ChromeBrowserSession`, `ChromeConfiguration`, and crawler env blocks. No `captureJsonResponse` adapter.

`WizzairTimetableScraper`, `SyncAirlineNetworkHandler`, and `ProbeTimetableLimitsConsoleCommand` inject `SessionFactory`, open `SessionKey::fromString('wizzair')` with `Transport::Chrome`, and call `captureNetwork` with `NetworkKeep::contains('timetableV2')` or `asset/map`. `ScrapeConfiguration` keeps messenger pacing only (removed UA list and session cooldown).

Tests: `WizzairTimetableScraperTest`, `SyncAirlineNetworkHandlerTest` stub `SessionFactory` (with `dg/bypass-finals`). `make test`, `make static`, `make cs`, `make rector` pass in Docker.

Pointers: flights repo — `composer.json`, `config/packages/browsing.yaml`, rewritten callers under `src/Flights/`, new tests under `tests/Flights/`.