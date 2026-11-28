# Spec lock

Type: grilling
Status: resolved
Blocked by: 03, 04

## Question

Write [spec.md](../spec.md) so a later session can change the bundle (if at all) and cut luxmed without further product decisions.

The spec assumes locked v1 ([crawler-spec/spec.md](../../crawler-spec/spec.md)) and only states luxmed deltas, any helper surface from [Bundle helper surface](04-bundle-helper-surface.md), the [Luxmed cutover playbook](03-luxmed-cutover-playbook.md), testing at the `SessionFactory` seam plus luxmed caller rewrites, version stay 0.1.0 with flights update if the public contract moves, and out of scope. Add a pointer from the v1 spec’s Further Notes; do not rewrite v1 stories.

Blocked by [Luxmed cutover playbook](03-luxmed-cutover-playbook.md) and [Bundle helper surface](04-bundle-helper-surface.md).

## Answer

Locked: [spec.md](../spec.md) (`Status: ready-for-agent`). v1 pointer in [crawler-spec/spec.md](../../crawler-spec/spec.md) Further Notes and Out of scope. Implementation tickets: [Bundle HTTP test gaps](06-bundle-http-test-gaps.md), then [Luxmed whole cutover](07-luxmed-whole-cutover.md).
