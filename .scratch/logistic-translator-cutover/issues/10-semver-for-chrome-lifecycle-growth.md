# Semver for Chrome-lifecycle growth

Type: grilling
Status: resolved
Blocked by: 09

## Question

Does this effort stay on **0.1.0** (additive later-capability on the locked façade) or bump to **0.2.0** (significant feature per v1 policy)?

v1 policy: `0.1.z` is bugfix or small enhancement; `0.2.0`+ is a significant feature or any break. Apps require `^0.y`. Typy stayed 0.1.0 for `NullCookieProvider`. Named persistent / long-lived Chrome is larger. Do not stamp **1.0**. `open` moves to `OpenOptions` ([Bundle helper surface](09-bundle-helper-surface.md)); flights / luxmed / typy / logistic / translator rewrite in the later wave per [OpenOptions contract move](11-openoptions-contract-move.md).

Blocked by [Bundle helper surface](09-bundle-helper-surface.md). The playbooks describe standing path; they take this pin once it exists.

## Answer

Stay on **0.1.0** for this cutover. Path `options.versions` `0.1.0`; apps require `^0.1` (logistic, translator, and the three already on Browsing). Do not bump to 0.2.0. Do not stamp 1.0.

`OpenOptions` is still a public-contract break and named persistent / long-lived Chrome is a significant feature. Handle that the typy way: rewrite all five apps in the same implementation wave ([OpenOptions contract move](11-openoptions-contract-move.md)); do not invent a 0.2 tag. Nothing is on Packagist yet, so 0.1 vs 0.2 is not a published-tag signal.

A later publish-time version bump is off this map (Packagist / GitHub send / 1.0 already out of scope). This ticket does not pick 0.2 vs 1.0 for that future tag.
