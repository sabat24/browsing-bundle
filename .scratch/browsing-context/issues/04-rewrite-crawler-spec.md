# Rewrite crawler-spec

Type: task
Status: resolved
Blocked by: 03

## Question

Apply the locked language from [Language spec](03-language-spec.md) and [GLOSSARY.md](../../../GLOSSARY.md) to [crawler-spec/spec.md](../../crawler-spec/spec.md) in place: stories, implementation decisions, coverage tables, and code sketches. Session as the aggregate becomes BrowsingContext; SessionKey becomes ContextKey; SessionFactory becomes BrowsingContextFactory; `session->` sketches become `$context->`; CLI `--session` becomes `--context`. Do not rewrite closed issue files under `crawler-spec/issues/`. Do not extract PHP.

Blocked by [Language spec](03-language-spec.md). Record in the answer which substitutions were applied and any story that kept “session” because it meant HTTP / cookie-jar session.

## Answer

Applied [Language spec](03-language-spec.md) to [crawler-spec/spec.md](../../crawler-spec/spec.md) in place. Closed `crawler-spec/issues/` files untouched. No PHP.

**Substitutions:** Session (aggregate) → BrowsingContext; SessionKey → ContextKey; SessionFactory / SessionFactoryInterface → BrowsingContextFactory / BrowsingContextFactoryInterface; `$session` / `$sessions` → `$context` / `$browsingContextFactory`; `--session` → `--context`; session headers → context headers. Coverage Test column uses post-rename names (files still `SessionFactory*` until the PHP rename). ADR 0003 cited in Implementation Decisions and Further Notes.

**Kept “session”:** `saveSession` (later capability, not this rename); story 65 `ChromeBrowserSession` / `BrowserSessionInterface` (flights types to delete); story 99 `SiteSession` (product name to avoid); ADR 0003’s “not Session” (the discarded aggregate name). No leftover HTTP-cookie-jar “Session” as a product type.
