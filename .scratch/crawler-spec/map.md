# Crawler bundle spec

## Destination

A locked spec for **Browsing** (`sabat24/browsing-bundle`) in this repo: product boundary, Session model, transports, browse/scrape façades, packaging/hosting, and a whole-flights adoption plan. Complete enough that a later session can write the bundle and cut flights over (HTTP Crawler plus Airline Chrome capture) without further product decisions. Site parsers stay in apps. This map does not extract PHP or migrate apps.

## Notes

- Domain: site browsing as a reusable Symfony bundle. Skills: grilling, domain-modeling, research. DDD layers follow cook-it; bundle packaging follows live-grid (`*Bundle`, DI Extension, `Resources/config`).
- Language: [GLOSSARY.md](../../../GLOSSARY.md). Architecture: [0001-one-crawler-context](../../../docs/adr/0001-one-crawler-context.md), [0002-package-identity](../../../docs/adr/0002-package-identity.md).
- One bounded context. Session aggregate. Browse façade (act) and scrape façade (generic read). Three transports (HttpClient, HttpBrowser, Chrome); consumer chooses, per-request override; Chrome is a Composer extra.
- Session is the bundle concept, not User. Cookie provider port; filesystem default. Apps bind users (Luxmed `user-{id}`).
- Consumers that constrain the spec: flights, typy, luxmed, logistic/php, translator. First cutover is whole flights. Other cutovers are later efforts.
- PHP ≥ 8.4, Symfony 8.1. No PHP scaffold until this map is clear.
- Tracker: [docs/agents/issue-tracker.md](../../../docs/agents/issue-tracker.md).

## Decisions so far

<!-- the index: one line per closed ticket, enough to judge relevance, then zoom the link for the detail the ticket holds -->

- [Inventory consumer browsing requirements](issues/01-inventory-consumer-browsing-requirements.md): HTTP is SessionKey + cookies + HttpBrowser GET (Luxmed POST/headers/cookie-port override); Chrome is three lifecycles (flights ephemeral JSON capture, logistic named profile+flock, translator long-lived headful) — findings: [research file](research/inventory-consumer-browsing-requirements.md)

- [Package hosting options](issues/02-package-hosting-options.md): Public Packagist, VCS-in-each-app, Satis, or Private Packagist; GitHub Packages has no Composer registry; no hosting choice yet — findings: [research file](research/package-hosting-options.md)

- [Package identity](issues/03-package-identity.md): `sabat24/browsing-bundle`, MIT, Packagist.org, namespace `sabat24\Browsing\` — [0002-package-identity](../../../docs/adr/0002-package-identity.md)

## Not yet specified

- Flex recipe and CI for the package.
- Semver / BC policy once a public API exists.
- How local path-repos vs tagged versions are used while flights is first consumer.
- Cutover playbooks for typy, luxmed, logistic, and translator (later efforts). Their needs are inventoried; v1 vs later is [v1 capability set](issues/04-v1-capability-set.md).

## Out of scope

- Site parsers and site drivers in this package (Wizzair timetable mapping, Ceneo remaining-offers regex, Luxmed portal JSON, Google Translate job pipeline).
- Messenger, scrape planning, and alert orchestration (flights Search, luxmed Client, translator jobs).
- Implementing the bundle or cutting over any app inside this map.
- Extracting cook-it DDD or live-grid as part of this effort.
