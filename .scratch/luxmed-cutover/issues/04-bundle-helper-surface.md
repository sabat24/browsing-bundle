# Bundle helper surface

Type: grilling
Status: resolved
Blocked by: 02

## Question

Given candidates from [Extractable helpers](02-extractable-helpers.md), which land on Browsing versus stay in consuming apps?

A helper is in only if it is generic browsing and a later cutover (typy, logistic, translator) would call it. No portal URLs, token form, or `isSuccess`. Stay on 0.1.0; if the public contract grows or moves, flights is updated in the same implementation wave. If the research list is empty, the answer is none.

Blocked by [Extractable helpers](02-extractable-helpers.md). This unblocks [Spec lock](05-spec-lock.md).

## Answer

**None.** No luxmed-era helper lands on Browsing. Cookie mapping, header merge, GET/POST, and persist-after-request already exist on `SessionFactory` / `Browse`. `Cookie::fromString` stays in luxmed `UserTokenCookieProvider` (token-store BrowserKit strings; typy/logistic would not call it). `PortalHttpResponse` stays Client anti-corruption. Stay 0.1.0; flights untouched. The later-cutover bar still holds for typy / logistic / translator maps.

Findings: [Extractable helpers](02-extractable-helpers.md) / [research/extractable-helpers.md](../research/extractable-helpers.md).
