# v1 capability set

Type: grilling
Status: open
Blocked by: 01

## Question

Which inventoried browsing capabilities are in v1 of this package, and which are specified for later?

Already locked for v1: HttpClient, HttpBrowser, Chrome as Composer extra; Session with pluggable cookie provider (filesystem default); per-request transport override; Chrome network-body capture and ephemeral profiles (whole-flights cutover includes Airline). [Inventory consumer browsing requirements](01-inventory-consumer-browsing-requirements.md) will surface Luxmed `CrawlerRequest` / custom cookie store, logistic profile lock and SessionIdentity, translator headful/long-lived profile, POST/headers, and similar. Decide what must ship so flights can cut over and the others are not painted into a corner, without implementing every consumer's extras in v1.

This unblocks [Public API façades](05-public-api-facades.md) and [Flights cutover plan](06-flights-cutover-plan.md).
