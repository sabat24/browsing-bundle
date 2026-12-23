# 15: Identity provider

**What to build:** A consuming app can bind an Identity provider globally or pass it at `open`. Omit means none (not filesystem-by-default). Payload is user agent only. First create seeds the YAML default and then sticks. Bound UA is the HTTP `User-Agent` and Chrome launch UA. Per-request UA wins that request and does not rewrite the store.

**Blocked by:** 12 OpenOptions on Browsing

**Status:** resolved

- [x] Published `FilesystemIdentityProvider` implements `IdentityProvider`; apps inject the service and never pass a storage path (stories 44, 52)
- [x] Omitted identity means no UA persistence; a second `open` of the same key does not load a stored UA (story 45)
- [x] Null `getUserAgent` means not yet created; first request saves the YAML default UA; a second `open` with the same provider and key still sends that UA after YAML would have changed (story 47)
- [x] Bound identity UA is sent as HTTP `User-Agent` and as Chrome launch UA (story 48)
- [x] Per-request `User-Agent` / `userAgent:` wins that request and does not rewrite the store (story 49)
- [x] `OpenOptions.userAgent` is this BrowsingContext’s HTTP and Chrome UA when identity is omitted, and is not persisted (story 50)
- [x] Bound identity ignores `OpenOptions.userAgent` (story 51)
- [x] `$context->clear()` does not wipe the Identity provider (story 41)
- [x] Tests go only through `BrowsingContextFactory` (in-memory Identity provider when the story is a custom port; filesystem when UA must survive a second `open`; local fixture)

## Answer

Identity provider is optional; omit = none (not filesystem-by-default). Bind globally (`IdentityProvider` alias) or pass at `open`. Payload is UA only. Null `getUserAgent` seeds the YAML default on first request and then sticks (even after YAML UA would have changed). Bound UA is HTTP `User-Agent` and Chrome launch UA (ephemeral, named persistent, `captureNetwork`). Per-request `User-Agent` / `userAgent:` wins that request and does not rewrite the store. `OpenOptions.userAgent` is this BrowsingContext’s HTTP and Chrome UA when identity is omitted, not persisted. Bound identity ignores `OpenOptions.userAgent`. `$context->clear()` does not wipe identity. `FilesystemIdentityProvider` is published in `sabat24\Browsing`; apps inject the service, never a path (`identity_dir` defaults to `var/browsing/identity`). HTTP header config keeps hyphens (`normalizeKeys(false)`) so YAML `User-Agent` seeds correctly. Tests: `BrowsingContextFactoryIdentityProviderTest`, `BrowsingContextFactoryGlobalIdentityProviderTest`, identity cases in `BrowsingContextFactoryChromeTest`. Local fixture `127.0.0.1` only. `make test`: 87 tests OK. Uncommitted (user asked not to commit). Long-lived Chrome identity remains ticket 16.
