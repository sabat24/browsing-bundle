# Public API façades

Type: prototype
Status: open
Blocked by: 04

## Question

What does the public PHP API look like: opening a Session, browse façade, scrape façade, transport choice, cookie provider injection?

One bounded context, Session aggregate, browse vs scrape façades — not a second BC and not a twenty-method god client. Produce a cheap concrete artifact (namespace sketch, factory + client method list, maybe a stub) that a human can react to. Blocked by [v1 capability set](04-v1-capability-set.md) so the façade only exposes v1. This unblocks [Flights cutover plan](06-flights-cutover-plan.md).
