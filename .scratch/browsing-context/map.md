# BrowsingContext language

## Destination

Lock the Browsing aggregate language so a later session can rename crawler, luxmed, and flights with nothing left to decide: public types `BrowsingContext`, `ContextKey`, `BrowsingContextFactory` / `BrowsingContextFactoryInterface`; glossary, ADR, and live spec.md files rewritten in place. This map does not perform the PHP rename.

## Notes

- Domain: Browsing (`sabat24/browsing-bundle`). Skills: grilling, domain-modeling. Tracker: [docs/agents/issue-tracker.md](../../docs/agents/issue-tracker.md).
- Language source of truth: [GLOSSARY.md](../../GLOSSARY.md). Rename contract: [spec.md](spec.md). Architecture: [0001-one-crawler-context](../../docs/adr/0001-one-crawler-context.md), [0002-package-identity](../../docs/adr/0002-package-identity.md), [0003-browsing-context-not-session](../../docs/adr/0003-browsing-context-not-session.md). Live contracts: [crawler-spec/spec.md](../crawler-spec/spec.md), [luxmed-cutover/spec.md](../luxmed-cutover/spec.md).
- Settled names: `Session` → `BrowsingContext`; `SessionKey` → `ContextKey`; `SessionFactory` / `SessionFactoryInterface` → `BrowsingContextFactory` / `BrowsingContextFactoryInterface`. Keep `open()` and `key()`. Locals: `$context` for the handle, `$browsingContextFactory` for the factory; `$browsingContext` only in a file that also has Symfony `SessionInterface`.
- **Session** stays when it still means an HTTP / cookie-jar / Symfony session. It does not stay as the Browsing aggregate name. [Internal Session vs BrowsingContext](issues/01-internal-session-vs-browsing-context.md) applies that rule per symbol.
- Luxmed `PortalSession` / `PortalSessionFactory` stay (Client façade, not the aggregate). The handle they wrap becomes `BrowsingContext`.
- This map **writes** glossary, ADR, and live spec.md files (that is the lock). It does not rename PHP, tests, or YAML in crawler / luxmed / flights. No BC aliases. No rewrite of closed historical issue files.
- CookieProvider’s `$sessionKey` and per-context `$sessionHeaders` are the aggregate identity, not an HTTP session — they follow `ContextKey` / context headers unless [Internal Session vs BrowsingContext](issues/01-internal-session-vs-browsing-context.md) finds a real session meaning.
- Consumers of this language: luxmed and flights. typy, logistic, and translator stay later maps.

## Decisions so far

<!-- the index: one line per closed ticket, enough to judge relevance, then zoom the link for the detail the ticket holds -->

- [Internal Session vs BrowsingContext](issues/01-internal-session-vs-browsing-context.md): `HttpBrowsingContext`, `Infrastructure\Context\`, `ContextCookieSynchronizer`, `UrlResolver`; `$contextKey` / `$contextHeaders` / `contextDir()`; cookie disk layout stays `var/browsing/<key>/`; keep CookieJar, Symfony SessionInterface, chrome-php `getSession()`
- [Glossary and ADR](issues/02-glossary-and-adr.md): [GLOSSARY.md](../../GLOSSARY.md) uses BrowsingContext + ContextKey; Session is `_Avoid_` not a term; [0003-browsing-context-not-session](../../docs/adr/0003-browsing-context-not-session.md); 0001/0002 unchanged
- [Language spec](issues/03-language-spec.md): [spec.md](spec.md) ready-for-agent; live specs this map; AGENTS.md / README / prototype wait for the PHP rename — unblocks [Rewrite crawler-spec](issues/04-rewrite-crawler-spec.md) and [Rewrite luxmed-cutover spec](issues/05-rewrite-luxmed-cutover-spec.md)
- [Rewrite crawler-spec](issues/04-rewrite-crawler-spec.md): [crawler-spec/spec.md](../crawler-spec/spec.md) uses BrowsingContext / ContextKey / BrowsingContextFactory; kept `saveSession`, `ChromeBrowserSession`, `BrowserSessionInterface`, `SiteSession`
- [Rewrite luxmed-cutover spec](issues/05-rewrite-luxmed-cutover-spec.md): [luxmed-cutover/spec.md](../luxmed-cutover/spec.md) + map Destination/Notes use BrowsingContextFactory; `PortalSession` unchanged; kept `saveSession` and story 28 “live portal sessions”

## Not yet specified

## Out of scope

- Performing the PHP / test / DI rename in crawler, luxmed, and flights.
- Renaming luxmed `PortalSession` / `PortalSessionFactory`.
- Backward-compatible aliases (`Session` as a deprecated type).
- Rewriting closed historical issue files under `.scratch/`.
- Symfony `SessionInterface` (HTTP session in controllers).
- Cutover playbooks for typy, logistic, and translator.
- Packagist / GitHub send / 1.0 stamp.
- Semver bump vs staying on 0.1.0 (implementation session).
