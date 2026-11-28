# Luxmed vs v1 gaps

Type: research
Status: resolved
Blocked by:

## Question

What remaining holes does luxmed **production** browsing have versus the locked v1 HTTP surface (`SessionFactory::open`, custom `CookieProvider`, session and per-request headers, Base URL, `browse()->post` / `get`, persist-after-request, 4xx as `Response`, transport failure throws)?

Charting already leans rewrite-only. This ticket records evidence from primary sources so we do not invent APIs. Separate: (1) expressible on v1 with an app rewrite, (2) a proven bundle hole, (3) deferred v1 capabilities luxmed does not need, (4) site-specific pieces that stay in luxmed.

Primary sources:

- `/home/sabat/projects/luxmed/src/Crawler` and `/home/sabat/projects/luxmed/src/Client` (`PortalSession`, `Auth`, `UserTokenCookieProvider`, `PortalCredentialsVerifier`, `MobileClientHeaders`)
- `/home/sabat/projects/symfony/crawler` published types and `SessionFactoryHttpCompletenessTest` (including portal-shaped sequence)
- Locked v1: [crawler-spec/spec.md](../../crawler-spec/spec.md) story 96 and Implementation Decisions

Write findings to [research/luxmed-vs-v1-gaps.md](../research/luxmed-vs-v1-gaps.md) with citations. This unblocks [Luxmed cutover playbook](03-luxmed-cutover-playbook.md).

## Answer

No proven bundle hole. Luxmed production browsing is HttpBrowser GET/POST with keyed sessions, custom or filesystem cookies, mobile headers, and persist-after-request — the locked v1 HTTP surface already covers it (`testPortalShapedSequence`). Cutover is an app rewrite (`ScrapedPage` → `Response`, catch transport throws, port `UserTokenCookieProvider`, drop redundant `saveSession`). Chrome, explicit `saveSession`, and Bot prevention are not required. Site parsers, token store, and header policy stay in luxmed.

Findings: [research/luxmed-vs-v1-gaps.md](../research/luxmed-vs-v1-gaps.md).
