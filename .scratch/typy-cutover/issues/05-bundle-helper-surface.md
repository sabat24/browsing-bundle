# Bundle helper surface

Type: grilling
Status: resolved
Blocked by: 02

## Question

Given candidates from [Extractable helpers](02-extractable-helpers.md), which **other** helpers land on Browsing versus stay in consuming apps?

[Ninja feed on Browsing](03-ninja-feed-on-browsing.md) already placed published **`NullCookieProvider`** on Browsing (additive 0.1.0). Do not reverse that. A helper besides that is in only if it is generic browsing and a later cutover (logistic, translator) would call it. No Flashscore URLs, feed signs, or `isSuccess`. If the remaining research list is empty, the answer is `NullCookieProvider` only.

Blocked by [Extractable helpers](02-extractable-helpers.md). This unblocks [Spec lock](06-spec-lock.md).

## Answer

**`NullCookieProvider` only.** No further typy-era helper lands on Browsing. Query merge, cookie sync, headers, HTTP status, and filesystem cookies already exist on `BrowsingContextFactory` / `Browse`. `isSuccess`, empty-body checks, `DataProviderPage`, and Flashscore `x-fsign` stay in typy. Cookie-file import is not a Browse method ([Typy cutover playbook](04-typy-cutover-playbook.md) does not migrate `var/crawler`). Additive on **0.1.0**; flights and luxmed call sites untouched.

`NullCookieProvider` was placed by [Ninja feed on Browsing](03-ninja-feed-on-browsing.md) (`getCookies` → `[]`, save/clear no-op, still keyed). This ticket does not reverse that.

Findings: [Extractable helpers](02-extractable-helpers.md) / [research/extractable-helpers.md](../research/extractable-helpers.md).
