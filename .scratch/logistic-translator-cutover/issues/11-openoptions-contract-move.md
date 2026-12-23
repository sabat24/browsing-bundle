# OpenOptions contract move

Type: grilling
Status: resolved
Blocked by: 09

## Question

How do **flights**, **luxmed**, **typy**, **logistic**, and **translator** adopt `open(ContextKey, ?OpenOptions)` when this contract move ships?

[Bundle helper surface](09-bundle-helper-surface.md) moved `open` off positional transport/cookies/headers/baseUrl onto one `OpenOptions` value object. That is a public-contract move: every existing `BrowsingContextFactory::open` call site in flights, luxmed, and typy must rewrite; logistic and translator playbooks already wait on those names ([Logistic cutover playbook](07-logistic-cutover-playbook.md), [Translator cutover playbook](08-translator-cutover-playbook.md)). Same implementation wave as bundle `OpenOptions` — not a silent additive. Stay **0.1.0** / `^0.1` ([Semver for Chrome-lifecycle growth](10-semver-for-chrome-lifecycle-growth.md)); no 0.2 tag. This map does not perform the rewrite.

Decide: one wave versus staggered apps; whether bundle tests in this repo move in the same wave; that luxmed `PortalSession` wrapping stays; no new Browsing-named types in the apps.

Blocked by [Bundle helper surface](09-bundle-helper-surface.md).

## Answer

No dual `open`. No leftover positional signature. Stay **0.1.0** / `^0.1` ([Semver for Chrome-lifecycle growth](10-semver-for-chrome-lifecycle-growth.md)). This map does not perform the rewrite.

**Wave.** Crawler signature + crawler tests, and the three path-mounted apps, land together: flights (3 call sites), luxmed (2), typy (3). Logistic and translator are not on Browsing yet; they construct `OpenOptions` in their already-planned single cutovers ([Logistic cutover playbook](07-logistic-cutover-playbook.md), [Translator cutover playbook](08-translator-cutover-playbook.md)) after that contract exists — not one mega-PR of all five. “Same wave” means no old `open` left live and no 0.2 tag, not one commit across five repos.

**luxmed.** `PortalSession` stays the portal wrapper. Do not unwrap onto raw `BrowsingContextFactory` at every luxmed model. Rewrite the two existing sites: `PortalSession` constructor (`cookies` / `headers` / `baseUrl` on `OpenOptions`) and `PortalCredentialsVerifier` (`headers` only).

**Call sites.** No new Browsing-named types in any app (`WizzairOpenOptions`, a luxmed options wrapper, a typy factory façade). Import published `OpenOptions`; import `ChromeLifecycle` / `IdentityProvider` only where the playbooks already do. App test doubles of `BrowsingContextFactoryInterface` rewrite `open` in the same app change.

- typy `DataProviderPageFetcher`: `open($key)` — second argument omitted.
- flights: `open($key, new OpenOptions(transport: Transport::Chrome))` (lifecycle omitted = ephemeral).
- typy Flashscore clients: today’s positional `Transport::HttpClient` + `NullCookieProvider` move onto `OpenOptions`.
- luxmed as above; `UserTokenCookieProvider` stays, passed as `cookies`.
- logistic / translator: the `open` lines already written in those playbooks.