# Typy cutover

## Destination

Locked: [spec.md](spec.md) (`Status: ready-for-agent`). **Typy cutover onto Browsing**: any bundle deltas typy actually needs (proven HTTP holes, or generic helpers a later consumer would call — `NullCookieProvider` is the one already decided); staying on **0.1.0** and updating flights/luxmed if a public contract moves; plus a whole-typy adoption plan (standing path like flights/luxmed, delete in-tree `Bets\Crawler`, rewrite DataProvider HTML fetch onto `BrowsingContextFactory`, Ninja and Core JS GET onto HttpClient + `NullCookieProvider`). Implementation tickets can bump the bundle (`NullCookieProvider`) and cut typy without further product decisions. Site parsers stay in typy. Chrome lifecycles, logistic, and translator stay later maps.

## Notes

- Domain: site browsing as `sabat24/browsing-bundle`. Skills: grilling, domain-modeling, research. Spec is locked. Implementation tickets: [Bundle NullCookieProvider](issues/07-bundle-null-cookie-provider.md), then [Typy whole cutover](issues/08-typy-whole-cutover.md).
- Language: [GLOSSARY.md](../../GLOSSARY.md). Product **Browsing**, **BrowsingContext** (ContextKey `data-provider:…` is not a User), **Cookie provider**. Architecture: [0001-one-crawler-context](../../docs/adr/0001-one-crawler-context.md), [0002-package-identity](../../docs/adr/0002-package-identity.md), [0003-browsing-context-not-session](../../docs/adr/0003-browsing-context-not-session.md). v1 contract: [crawler-spec/spec.md](../crawler-spec/spec.md). This spec states typy deltas + cutover only; it does not rewrite v1.
- Rewrite-first: typy HTML fetch is keyed HttpBrowser GET + filesystem cookies via **`DataProviderPageFetcher`**. Bundle work only for a proven hole or a **reusable helper** (generic browsing, no Flashscore/site knowledge, a later cutover would call it). Chrome / `captureNetwork` stay flights-shaped until logistic/translator.
- Version: stay **0.1.0**. Internal refactors that flights/luxmed never see do not touch those apps. If a public API contract changes, update flights and luxmed in the same implementation wave; do not bump to 0.2. Do not stamp 1.0.
- Ninja and harvest Core JS GET rewrite onto `Transport::HttpClient` + published `NullCookieProvider`; ContextKey stays required (`ninja:flashscore`, `core-js:flashscore`; `x-fsign` per request). Flashscore URL builders, feed-key builders, and parsers stay in typy. HTML façade is `DataProviderPage` / `DataProviderPageFetcher` (not `*Browsing*`).
- Copy flights/luxmed standing path (`^0.1`, `/opt/browsing-bundle`, gitignored Compose volume). No Chrome extra. Register `BrowsingBundle` by hand.
- Tracker: [docs/agents/issue-tracker.md](../../docs/agents/issue-tracker.md).

## Decisions so far

<!-- the index: one line per closed ticket, enough to judge relevance, then zoom the link for the detail the ticket holds -->

- [Typy vs v1 gaps](issues/01-typy-vs-v1-gaps.md): no proven bundle hole; HTML fetch rewrites onto existing HttpBrowser GET; Ninja is already a one-header HttpClient GET — findings: [research file](research/typy-vs-v1-gaps.md)
- [Extractable helpers](issues/02-extractable-helpers.md): no helper clears the later-cutover bar; query/cookies/headers/status already in the bundle — findings: [research file](research/extractable-helpers.md)
- [Ninja feed on Browsing](issues/03-ninja-feed-on-browsing.md): Ninja + Core JS GET onto HttpClient + `NullCookieProvider`; ContextKey required (`ninja:flashscore`); `x-fsign` per request; no nullable key
- [Typy cutover playbook](issues/04-typy-cutover-playbook.md): standing path, delete in-tree Crawler; `DataProviderPageFetcher` façade; Ninja `ninja:flashscore` + Core JS `core-js:flashscore`; `verify_peer: true`; no fetch CLI
- [Bundle helper surface](issues/05-bundle-helper-surface.md): `NullCookieProvider` only — no `isSuccess`, empty-body helper, or cookie importer on Browsing — findings: [research file](research/extractable-helpers.md)
- [Spec lock](issues/06-spec-lock.md): [spec.md](spec.md) ready-for-agent; v1 pointer; implementation via `to-ticket`
- [Bundle NullCookieProvider](issues/07-bundle-null-cookie-provider.md): published `NullCookieProvider`; `BrowsingContextFactoryNullCookieProviderTest` at HttpClient + local fixture; 62 tests OK; typy issue 08 unblocked
- [Typy whole cutover](issues/08-typy-whole-cutover.md): typy on Browsing `^0.1` path dist; Crawler deleted; `DataProviderPageFetcher` + Ninja/Core JS façades; typy PHPUnit 1079 OK

## Not yet specified



## Out of scope

- Chrome lifecycles (ephemeral, named persistent, long-lived), Chrome cookie sync, Chrome POST, identity port, `saveSession`, success flag on `Response`.
- Cutover playbooks for logistic and translator (later maps; they copy standing path).
- Changing bundle default `verify_peer`.
- Packagist / GitHub send / 1.0 stamp.
- Flashscore site parsers, feed-key builders, URL builders, harvest/bootstrap orchestration, Messenger.
- Performing the PHP cutover inside wayfinder tickets (implementation is 07 then 08).
- Rewriting the locked v1 spec except a pointer once this spec exists.
