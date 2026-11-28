# Ninja feed on Browsing

Type: grilling
Status: resolved
Blocked by: 01

## Question

Should `FlashScoreNinjaFeedClient` rewrite onto `BrowsingContextFactory` with `Transport::HttpClient`, or stay on Symfony `HttpClient`?

Today it is one GET, one `x-fsign` header, 2xx + optional empty-body checks, no cookies. v1 can already `open` an HttpClient BrowsingContext with headers and `browse()->get`. Every BrowsingContext still needs a ContextKey; HTTP transports restore/persist cookies; Bot prevention delay defaults to 0.

Decide for **long-term** usage: one browsing stack versus not inventing a ContextKey for a stateless feed GET. Site-specific URL building, `feedSign`, and feed parsers stay in typy either way. Do not add a bundle “simple GET without a key” API unless [Typy vs v1 gaps](01-typy-vs-v1-gaps.md) proved a hole.

Blocked by [Typy vs v1 gaps](01-typy-vs-v1-gaps.md). This unblocks [Typy cutover playbook](04-typy-cutover-playbook.md).

## Answer

Ninja (and harvest Core JS GET) rewrite onto `BrowsingContextFactory` with `Transport::HttpClient`. ContextKey stays required — no nullable key, no anonymous BrowsingContext. Stateless feed support is a published **`NullCookieProvider`** (`getCookies` → `[]`, save/clear no-op), still keyed.

- Ninja: `open(ContextKey::fromString('ninja:flashscore'), Transport::HttpClient, cookies: $nullCookies)`, then `browse()->get($url, headers: ['x-fsign' => $feedSign])`. 2xx / empty-body policy stays in typy.
- Core JS harvest GET: same stack, no `x-fsign`, its own real ContextKey.
- Additive on **0.1.0**. Flights and luxmed call sites untouched. No `cookies: false` sentinel.

Site-specific URL builders, `feedSign`, and parsers stay in typy. [Bundle helper surface](05-bundle-helper-surface.md) still judges other extractable helpers; `NullCookieProvider` is already in.
