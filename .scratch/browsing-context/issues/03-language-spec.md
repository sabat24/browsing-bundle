# Language spec

Type: grilling
Status: resolved
Blocked by: 02

## Question

Write [spec.md](../spec.md) so a later session can rename crawler, luxmed, and flights with no product decisions left.

The spec states: public type mapping; `open()` / `key()`; locals (`$context`, `$browsingContextFactory`, `$browsingContext` only next to Symfony `SessionInterface`); luxmed `PortalSession` stays; internals follow [Internal Session vs BrowsingContext](01-internal-session-vs-browsing-context.md); CookieProvider / header parameter names; test class rename pattern (`SessionFactory*Test` → `BrowsingContextFactory*Test`); CLI story `--session` → `--context` (that flag is a ContextKey, not an HTTP session); which live docs this map rewrites vs which wait for the PHP session.

This map rewrites in place: [GLOSSARY.md](../../../GLOSSARY.md) (done in [Glossary and ADR](02-glossary-and-adr.md)), [crawler-spec/spec.md](../../crawler-spec/spec.md), [luxmed-cutover/spec.md](../../luxmed-cutover/spec.md). Closed historical issues stay. PHP, tests, and DI stay for the later session.

Include a short published-signature sketch (factory `open`, handle `key` / `browse` / `scrape` / `clear`) so the later session copies types, not prose.

Blocked by [Glossary and ADR](02-glossary-and-adr.md). This unblocks [Rewrite crawler-spec](04-rewrite-crawler-spec.md) and [Rewrite luxmed-cutover spec](05-rewrite-luxmed-cutover-spec.md).

## Answer

Locked: [spec.md](../spec.md) (`Status: ready-for-agent`). Public types, signatures, locals, `PortalSession` stays, internals pointer, tests, `--context`, docs split (live specs this map; AGENTS.md / README / prototype with the PHP rename). Unblocks [Rewrite crawler-spec](04-rewrite-crawler-spec.md) and [Rewrite luxmed-cutover spec](05-rewrite-luxmed-cutover-spec.md).
