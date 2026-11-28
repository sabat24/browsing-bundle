# Luxmed cutover

## Destination

Locked: [spec.md](spec.md) (`Status: ready-for-agent`). **Luxmed cutover onto Browsing**: any bundle deltas luxmed actually needs (proven HTTP holes, or generic helpers a later consumer would call), staying on **0.1.0** and updating flights if a public contract moves; plus a whole-luxmed adoption plan (standing path like flights, delete in-tree `Luxmed\Crawler`, rewrite portal callers onto `BrowsingContextFactory` with `PortalSession` kept as the app façade). A later session can bump the bundle and cut luxmed without further product decisions. Site parsers, token store, watches, and Messenger stay in luxmed. typy, logistic, and translator stay later maps.

## Notes

- Domain: site browsing as `sabat24/browsing-bundle`. Skills: grilling, domain-modeling, research. Spec is locked. Implementation tickets: [Bundle HTTP test gaps](issues/06-bundle-http-test-gaps.md), then [Luxmed whole cutover](issues/07-luxmed-whole-cutover.md).
- Language: [GLOSSARY.md](../../../GLOSSARY.md). Product **Browsing**, **BrowsingContext** (ContextKey `user-{id}` is not a User), **Cookie provider**. Architecture: [0001-one-crawler-context](../../../docs/adr/0001-one-crawler-context.md), [0002-package-identity](../../../docs/adr/0002-package-identity.md), [0003-browsing-context-not-session](../../../docs/adr/0003-browsing-context-not-session.md). v1 contract: [crawler-spec/spec.md](../crawler-spec/spec.md). This spec states luxmed deltas + cutover only; it does not rewrite v1.
- Rewrite-first: luxmed is `open` + custom CookieProvider + context headers + `browse()->post`/`get`. Bundle work only for a proven hole or a **reusable helper** (generic browsing, no portal/site knowledge, a later cutover would call it). Chrome / `captureNetwork` stay flights-shaped until logistic/translator.
- Version: stay **0.1.0**. Internal refactors that flights never sees do not touch flights. If a public API contract changes, update flights in the same implementation wave; do not bump to 0.2. Do not stamp 1.0.
- Drop explicit `saveSession`; persist-after-request is enough. HTTP 4xx/5xx stay `Response` with status; transport failure throws. No success flag on `Response`.
- `PortalSession` stays in luxmed (token ensure, Authorization, mobile headers, portal Base URL). `UserTokenCookieProvider` stays in luxmed, implements bundle `CookieProvider` with bundle `Cookie`.
- Delete `luxmed:crawler:fetch` and `luxmed_crawler.yaml` with in-tree Crawler. `verify-{uuid}` uses `open()` and the default filesystem cookie provider.
- Config: luxmed `browsing.yaml` for HTTP timeout, max redirects, `verify_peer: true` (do not change bundle default `false`), cookie dir if needed. Mobile headers on `open(headers:)`. Copy flights standing path (`^0.1`, `/opt/browsing-bundle`, gitignored Compose volume).
- Tracker: [docs/agents/issue-tracker.md](../../../docs/agents/issue-tracker.md).

## Decisions so far

<!-- the index: one line per closed ticket, enough to judge relevance, then zoom the link for the detail the ticket holds -->

- [Luxmed vs v1 gaps](issues/01-luxmed-vs-v1-gaps.md): no proven bundle hole; rewrite onto existing HTTP façade — findings: [research file](research/luxmed-vs-v1-gaps.md)
- [Extractable helpers](issues/02-extractable-helpers.md): no helper clears the later-cutover bar; cookie/header/GET-POST already in the bundle — findings: [research file](research/extractable-helpers.md)
- [Luxmed cutover playbook](issues/03-luxmed-cutover-playbook.md): one change, standing path, delete in-tree Crawler; `PortalSession` + `PortalHttpResponse`; transport → `PortalFailure` Unreachable; BrowserKit Cookie parser only for token-store strings; bundle tests add 5xx + query merge
- [Bundle helper surface](issues/04-bundle-helper-surface.md): none — no luxmed-era helper on Browsing; `Cookie::fromString` and `PortalHttpResponse` stay in luxmed
- [Spec lock](issues/05-spec-lock.md): [spec.md](spec.md) ready-for-agent; v1 pointer; implementation [Bundle HTTP test gaps](issues/06-bundle-http-test-gaps.md) then [Luxmed whole cutover](issues/07-luxmed-whole-cutover.md)
- [Bundle HTTP test gaps](issues/06-bundle-http-test-gaps.md): SessionFactory tests for HTTP 5xx `Response` and query merge/override on local fixture; stories 35–37 covered — unblocks [Luxmed whole cutover](issues/07-luxmed-whole-cutover.md)
- [Luxmed whole cutover](issues/07-luxmed-whole-cutover.md): standing path `^0.1`, in-tree Crawler deleted, `PortalSession` + `PortalHttpResponse`, transport → Unreachable; Client tests on SessionFactory stubs — 59 tests OK

## Not yet specified

## Out of scope

- Cutover playbooks for typy, logistic, and translator (later maps; they copy standing path).
- Chrome lifecycles, Chrome cookie sync, Chrome POST, identity port, `saveSession`, `isSuccess` / success flag on `Response`.
- Changing bundle default `verify_peer`.
- Packagist / GitHub send / 1.0 stamp.
- Site parsers, portal JSON, token store, watches, Messenger, `MobileAppVersionFetcher` (raw HttpClient to app stores).
- Rewriting the locked v1 spec except a pointer once this spec exists.
