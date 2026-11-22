# Inventory consumer browsing requirements

Type: research
Status: open
Blocked by:

## Question

What technical browsing capabilities does each consuming app actually use in production code today?

Inventory flights, typy, luxmed, logistic/php, and translator. For each, list session model, cookie/identity persistence, transports, Chrome lifecycle (ephemeral, named persistent, long-lived profile, locks, headful), HTTP methods and extras (headers, POST body, UA), and generic read/capture APIs (`findElement`, network JSON capture, wait-for-selector). Separate those generic operations from site-specific parsing that stays in the app.

Primary sources are the local trees:

- `/home/sabat/projects/flights/src/Crawler` and `/home/sabat/projects/flights/src/Flights/Airline`
- `/home/sabat/projects/typy/src/Crawler`
- `/home/sabat/projects/luxmed/src/Crawler` and Luxmed Client portal session
- `/home/sabat/projects/logistic/php/src/Crawler` and `src/Scrapper`
- `/home/sabat/projects/translator` Google Translate Chrome session

Write findings to `.scratch/crawler-spec/research/inventory-consumer-browsing-requirements.md` with citations to files. This ticket unblocks [v1 capability set](04-v1-capability-set.md).
