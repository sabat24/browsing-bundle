# Rewrite luxmed-cutover spec

Type: task
Status: resolved
Blocked by: 03

## Question

Apply the locked language from [Language spec](03-language-spec.md) and [GLOSSARY.md](../../../GLOSSARY.md) to [luxmed-cutover/spec.md](../../luxmed-cutover/spec.md) in place (and the luxmed-cutover map destination/notes if they still say SessionFactory as the aggregate factory). Keep `PortalSession` as the luxmed façade. Do not rewrite closed issue files. Do not cut luxmed PHP.

Blocked by [Language spec](03-language-spec.md). Record in the answer which substitutions were applied and that `PortalSession` was left unchanged.

## Answer

Applied [Language spec](03-language-spec.md) to [luxmed-cutover/spec.md](../../luxmed-cutover/spec.md) and to that map’s Destination / Notes. Closed issue files and Decisions-so-far gists untouched. No luxmed PHP.

**Substitutions:** Session (aggregate) → BrowsingContext; ContextKey `user-{id}`; SessionFactory → BrowsingContextFactory; session headers → context headers. Coverage Test names that mentioned SessionKey / throwaway Session use the locked post-rename names.

**Unchanged:** `PortalSession` / `PortalSessionFactory` (luxmed façade); `saveSession` (later capability); story 28 “live portal sessions” (HTTP cookie survival, not the aggregate).
