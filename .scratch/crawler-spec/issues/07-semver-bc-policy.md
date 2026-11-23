# Semver / BC policy

Type: grilling
Status: resolved
Blocked by: 05

## Question

What is the semver and backwards-compatibility policy for `sabat24/browsing-bundle` now that a public API exists?

The published surface is `sabat24\Browsing\` as locked in [Public API façades](05-public-api-facades.md): SessionFactory, Session, Browse, Scrape, NetworkKeep, Transport, SessionKey, CookieProvider, Cookie, Request, Response. Decide 0.x vs 1.0 at first Packagist tag, what is BC (those types, keep helpers, bundle config), and how deprecations work. This is the policy the implementation and [Flights cutover plan](06-flights-cutover-plan.md) can rely on.

## Answer

First Packagist tag is **0.1.0**. No BC promise and no deprecations on 0.x. [Flights cutover plan](06-flights-cutover-plan.md) requires `^0.1`.

### 0.x numbering

- `0.1.z`: bugfix or small enhancement.
- `0.2.0`, `0.3.0`, …: significant feature or a change (including a break).
- Each app requires `^0.y` and bumps the constraint when it wants the new 0.y. Not `>=0.1 <1.0`.

### 1.0

Stamp **1.0.0** when flights, typy, luxmed, logistic, and translator have no in-tree browsing left. Site parsers stay in the apps. Capabilities specified for later need not exist yet. `1.0.0` freezes the API those five apps already run; last breaks are 0.y.

### 1.x

Symfony-like: major = BC break; minor = significant feature (deprecations here; removals in the next major); patch = bugfix or small enhancement.

Which PHP types and config keys are frozen is a 1.0 concern, not this map.
