# Spec lock

Type: grilling
Status: resolved
Blocked by: 04, 05

## Question

Write [spec.md](../spec.md) so a later session can change the bundle (if at all) and cut typy without further product decisions.

The spec assumes locked v1 ([crawler-spec/spec.md](../../crawler-spec/spec.md)) and only states typy deltas, any helper surface from [Bundle helper surface](05-bundle-helper-surface.md), the [Typy cutover playbook](04-typy-cutover-playbook.md), the [Ninja feed on Browsing](03-ninja-feed-on-browsing.md) choice, testing at the `BrowsingContextFactory` seam plus typy caller rewrites, version stay 0.1.0 with flights/luxmed update if the public contract moves, and out of scope. Add a pointer from the v1 spec’s Further Notes; do not rewrite v1 stories. Do not add implementation tickets on this map.

Blocked by [Typy cutover playbook](04-typy-cutover-playbook.md) and [Bundle helper surface](05-bundle-helper-surface.md).

## Answer

Locked: [spec.md](../spec.md) (`Status: ready-for-agent`). v1 pointer in [crawler-spec/spec.md](../../crawler-spec/spec.md) Further Notes and Out of scope. No implementation tickets on this map; next step is `to-ticket`.
