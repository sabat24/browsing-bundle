# Crawler bundle spec

## Destination

Locked: [spec.md](spec.md) (`Status: ready-for-agent`). **Browsing** (`sabat24/browsing-bundle`): product boundary, Session model, transports, browse/scrape façades, packaging/hosting, and a whole-flights adoption plan. A later session can write the bundle and cut flights over (HTTP Crawler plus Airline Chrome capture) without further product decisions. Site parsers stay in apps. This map does not extract PHP or migrate apps.

## Notes

- Domain: site browsing as a reusable Symfony bundle. Skills: grilling, domain-modeling, research. DDD layers follow cook-it; bundle packaging follows live-grid (`*Bundle`, DI Extension, `Resources/config`).
- Language: [GLOSSARY.md](../../../GLOSSARY.md). Architecture: [0001-one-crawler-context](../../../docs/adr/0001-one-crawler-context.md), [0002-package-identity](../../../docs/adr/0002-package-identity.md).
- One bounded context. Session aggregate. Browse façade (act) and scrape façade (generic read). Three transports (HttpClient, HttpBrowser, Chrome); consumer chooses, per-request override; Chrome is a Composer extra.
- Session is the bundle concept, not User. Cookie provider port; filesystem default. Apps bind users (Luxmed `user-{id}`).
- Consumers that constrain the spec: flights, typy, luxmed, logistic/php, translator. First cutover is whole flights. Other cutovers are later efforts.
- PHP ≥ 8.4, Symfony 8.1. First PHP slice: issue 09 (HttpBrowser GET).
- Tracker: [docs/agents/issue-tracker.md](../../../docs/agents/issue-tracker.md).

## Decisions so far

<!-- the index: one line per closed ticket, enough to judge relevance, then zoom the link for the detail the ticket holds -->

- [Inventory consumer browsing requirements](issues/01-inventory-consumer-browsing-requirements.md): HTTP is SessionKey + cookies + HttpBrowser GET (Luxmed POST/headers/cookie-port override); Chrome is three lifecycles (flights ephemeral JSON capture, logistic named profile+flock, translator long-lived headful) — findings: [research file](research/inventory-consumer-browsing-requirements.md)

- [Package hosting options](issues/02-package-hosting-options.md): Public Packagist, VCS-in-each-app, Satis, or Private Packagist; GitHub Packages has no Composer registry; no hosting choice yet — findings: [research file](research/package-hosting-options.md)

- [Package identity](issues/03-package-identity.md): `sabat24/browsing-bundle`, MIT, Packagist.org, namespace `sabat24\Browsing\` — [0002-package-identity](../../../docs/adr/0002-package-identity.md)

- [v1 capability set](issues/04-v1-capability-set.md): v1 is three transports + Session/cookies + GET/POST HTTP + ephemeral cookieless Chrome (GET + network capture with keep predicate) + configurable Bot prevention; later are other Chrome lifecycles, DOM scrape, page acts, identity port, cookie sync

- [Public API façades](issues/05-public-api-facades.md): `SessionFactory::open` → Session handle with browse/scrape; `captureNetwork($url, keep:)`; `NetworkKeep::contains` — stub: [Browsing.php](prototype/Browsing.php)

- [Flights cutover plan](issues/06-flights-cutover-plan.md): path require `^0.1` until Packagist + delete in-tree Crawler/Chrome; callers use `SessionFactory` / `captureNetwork`; local checkout is a Compose volume at `/opt/browsing-bundle` — findings: [research file](research/local-bundle-consumption.md)

- [Semver / BC policy](issues/07-semver-bc-policy.md): first tag 0.1.0, no BC on 0.x; flights `^0.1` and bump per 0.y; 1.0 when five apps have no in-tree browsing, then Symfony-like BC (patch may be a small enhancement)

- [Flex recipe and CI](issues/08-flex-recipe-and-ci.md): no Flex recipe (`type: symfony-bundle` auto-register); Chrome is `suggest`; GHA PHPUnit/PHPStan/PHPCS on 8.4+8.5 × Symfony 8.1, prefer-lowest on 8.4; Chrome tests skip or fixture job; one job without chrome-php

- [HttpBrowser GET Session](issues/09-httpbrowser-get-session.md): package scaffold + `SessionFactory` / HttpBrowser GET + filesystem cookies; CLI Docker dev stack; tests only through `SessionFactory` and local fixture

- [HTTP Session completeness](issues/10-http-session-completeness.md): HttpClient transport, POST/`Request`, headers/Base URL, 4xx `Response`, CookieProvider global + per-open, related-domain cookies, `clear($domain)`, portal-shaped integration tests — findings: issue Answer + `SessionFactoryHttpCompletenessTest`

- [Chrome network-body capture](issues/11-chrome-network-body-capture.md): `Scrape::captureNetwork`, `NetworkKeep::contains`, cookieless ephemeral Chrome GET, Composer suggest + `@group chrome` fixture tests and two CI jobs — findings: issue Answer + `SessionFactoryChromeTest`

- [Bot prevention and bundle config](issues/12-bot-prevention-and-bundle-config.md): Extension `bot_prevention` / `http` / `chrome` YAML, delay before requests, Chrome cooldown + scroll, consumer HTTP defaults, boots without YAML — findings: issue Answer + `SessionFactoryBotPreventionTest`

- [Public 0.1.0](issues/13-public-0.1.0.md): local 0.1.0 prep (README, CI matrix, Composer metadata test); GitHub/Packagist send deferred to 1.0; standing path is the consume path until then — findings: issue Answer + README + `.github/workflows/ci.yml`

- [Flights local overlay](issues/14-flights-local-overlay.md): overlay hook + `composer.local.json` — **superseded** by [16 Standing path consumption](issues/16-standing-path-consumption.md)

- [Standing path consumption](issues/16-standing-path-consumption.md): committed path `/opt/browsing-bundle` plus gitignored Compose volume; no PHP hook, no second lock; Packagist and vendor bind-mount after 1.0 — findings: issue Answer + flights `docker-compose.override.yml.dist` + AGENTS.md

- [Flights whole cutover](issues/15-flights-whole-cutover.md): flights requires `^0.1` from path repo; in-tree Crawler and Airline Chrome session deleted; callers on `SessionFactory` / `captureNetwork`; tests stub bundle — findings: issue Answer + flights `config/packages/browsing.yaml` + caller tests

## Not yet specified

- Typy: [typy cutover](../typy-cutover/map.md) / [spec](../typy-cutover/spec.md). Luxmed: [luxmed cutover](../luxmed-cutover/map.md). Logistic and translator: [logistic-translator-cutover](../logistic-translator-cutover/map.md).

## Out of scope

- Site parsers and site drivers in this package (Wizzair timetable mapping, Ceneo remaining-offers regex, Luxmed portal JSON, Google Translate job pipeline).
- Messenger, scrape planning, and alert orchestration (flights Search, luxmed Client, translator jobs).
- Implementing the bundle or cutting over any app inside this map.
- Extracting cook-it DDD or live-grid as part of this effort.
- Which PHP types and bundle config keys are frozen at 1.0 (catalog after the five-app stamp, not this spec).
