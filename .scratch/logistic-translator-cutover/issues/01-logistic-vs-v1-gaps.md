# Logistic vs v1 gaps

Type: research
Status: resolved
Blocked by:

## Question

What remaining holes does logistic **production** browsing have versus the locked v1 surface (`BrowsingContextFactory::open`, filesystem Cookie provider, context and per-request headers, `browse()->get` / `post`, persist-after-request, 4xx as `Response`, transport failure throws; Chrome: ephemeral cookieless GET plus `scrape()->captureNetwork`)?

Treat **two** production paths:

1. HTTP: Ceneo remaining-offers XHR via HttpBrowser GET, filesystem cookies, stable per-session UA, random delay, per-request headers.
2. Chrome: Ceneo page GET via named persistent profile, exclusive flock, cookie sync with the cookie port, GET HTML only, browser closed after each GET.

Charting already allows bundle growth for proven gaps. Record evidence so we do not invent APIs. Separate: (1) expressible on v1 with an app rewrite, (2) a proven bundle hole, (3) deferred v1 capabilities logistic needs vs does not need, (4) site-specific pieces that stay in logistic (Ceneo parsers, remaining-offers regex, Messenger).

Primary sources:

- `/home/sabat/projects/logistic/php/src/Crawler`
- `/home/sabat/projects/logistic/php/src/Scrapper` (Ceneo drivers only as callers of Crawler)
- `/home/sabat/projects/logistic/php/config/packages/crawler.yaml`
- `/home/sabat/projects/symfony/crawler` published types (`BrowsingContextFactory`, `Browse`, `Scrape`, `Transport`, Cookie provider)
- Locked v1: [crawler-spec/spec.md](../../crawler-spec/spec.md) and [v1 capability set](../../crawler-spec/issues/04-v1-capability-set.md)
- Inventory as an index only, not a source of truth: [inventory-consumer-browsing-requirements.md](../../crawler-spec/research/inventory-consumer-browsing-requirements.md)

Write findings to [research/logistic-vs-v1-gaps.md](../research/logistic-vs-v1-gaps.md) with citations. This unblocks [Chrome lifecycle surface](04-chrome-lifecycle-surface.md), [Chrome cookie sync and identity port](05-chrome-cookie-sync-and-identity-port.md), and [Logistic cutover playbook](07-logistic-cutover-playbook.md).

## Answer

No proven bundle hole. HTTP remaining-offers is rewrite-only onto `BrowsingContextFactory::open` + HttpBrowser + filesystem cookies + `browse()->get` + per-request XHR headers. Chrome product GET HTML is already v1 (`browse()->get` + per-request Chrome override, story 97); production named-persistent profile, flock, and cookie sync with that HTTP second leg are deferred capabilities logistic needs (identity port too, or an app-owned UA until then). `captureNetwork` is unused; Ceneo regex stays in logistic.

Findings: [research/logistic-vs-v1-gaps.md](../research/logistic-vs-v1-gaps.md).
