# 15: Flights whole cutover

**What to build:** Flights adopts Browsing in one change: Packagist `^0.1` with Chrome enabled, in-tree HTTP Crawler and Airline Chrome session gone, Airline callers on `SessionFactory` / `captureNetwork`. Site parsers, Search planner, Messenger, and alerts stay in flights. No wrapper keeps the old capture name.

**Blocked by:** 13 Public 0.1.0, 14 Flights local overlay

**Status:** ready-for-agent

- [ ] `composer require sabat24/browsing-bundle` from Packagist.org, Chrome extra enabled; committed `composer.json` / `composer.lock` have no path repository; constraint is `^0.1`
- [ ] In-tree `src/Crawler` (including `flights:crawler:fetch`, with no replacement), Airline Chrome session, its interface, Crawler tests, and crawler bundle YAML are deleted in the same change
- [ ] No adapter remains that keeps `captureJsonResponse($url, $urlPattern)`
- [ ] `BrowsingBundle` is registered and bundle YAML written by hand (no Flex recipe)
- [ ] Timetable scrape, network sync, and timetable-limits probe inject `SessionFactory`, open `SessionKey` `wizzair` with `Transport::Chrome`, and `scrape()->captureNetwork` with `NetworkKeep::contains`; needles `timetableV2` and `asset/map` stay in flights
- [ ] Wizzair parsers, search URL builder, scraper registry, Search planner / work items, Messenger, alerts, scrape delay/budget/shuffle/retry, network-sync and scrape-plan commands, and `CHROME_PATH` stay in flights
- [ ] Random UA, Chrome close-cooldown, and bundle request delay come from Browsing Bot prevention / Chrome config; Messenger delay, daily budget, shuffle, retry, and `DelayStamp` stay in flights scrape configuration
- [ ] Cutover is verified by flights’ existing Airline callers/tests rewritten onto `SessionFactory`, not by this package booting flights or parsing Wizzair JSON
