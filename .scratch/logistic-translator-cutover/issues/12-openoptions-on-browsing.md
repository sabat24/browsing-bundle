# 12: OpenOptions on Browsing

**What to build:** `open(ContextKey, ?OpenOptions)` is the only `open`. Omit options means today’s defaults (ephemeral Chrome, filesystem cookies, YAML transport/headers, no identity, `headful: false`). Existing HTTP, Chrome GET, and `captureNetwork` tests stay green. Stay on 0.1.0. A one-line pointer from the locked v1 spec to this cutover spec.

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] `BrowsingContextFactory::open` is `open(ContextKey $key, ?OpenOptions $options = null)` with no leftover positional signature (stories 1, 3, 6)
- [x] Omitted options keep v1 behaviour: filesystem cookies, YAML transport/headers, ephemeral Chrome, `captureNetwork` still returns the matched body (stories 2, 7, 18)
- [x] `OpenOptions` and `ChromeLifecycle` match the locked helper-surface types; `IdentityProvider` is a published port type so the `identity` field can be typed (stories 4, 17)
- [x] `headful: true` throws unless `lifecycle` is `LongLived` (stories 5, 21)
- [x] Tests go only through `BrowsingContextFactory` (local fixture, `@group chrome` where needed); existing factory tests rewritten onto `OpenOptions` (stories 1, 6)
- [x] No 0.2 or 1.0 bump; v1 spec has a pointer to this cutover spec (stories 7–8, 126)

Published types (from the locked helper-surface decision):

```php
public function open(ContextKey $key, ?OpenOptions $options = null): BrowsingContext;

final readonly class OpenOptions
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public ?Transport $transport = null,
        public ?CookieProvider $cookies = null,
        public array $headers = [],
        public ?string $baseUrl = null,
        public ?ChromeLifecycle $lifecycle = null,
        public ?IdentityProvider $identity = null,
        public bool $headful = false,
        public ?string $userAgent = null,
    ) {
    }
}

enum ChromeLifecycle: string
{
    case Ephemeral = 'ephemeral';
    case NamedPersistent = 'named_persistent';
    case LongLived = 'long_lived';
}

interface IdentityProvider
{
    public function getUserAgent(string $contextKey): ?string;

    public function saveUserAgent(string $contextKey, string $userAgent): void;
}
```

## Answer

`open(ContextKey, ?OpenOptions)` is the only factory signature. Published [`OpenOptions`](../../../src/OpenOptions.php), [`ChromeLifecycle`](../../../src/ChromeLifecycle.php), and [`IdentityProvider`](../../../src/IdentityProvider.php). Omit options keeps v1 defaults (ephemeral, filesystem cookies, YAML transport/headers). `headful: true` throws unless lifecycle is `LongLived` (LongLived is not executed yet — later tickets). Factory tests rewritten onto `OpenOptions`; headful coverage in `BrowsingContextFactoryHttpCompletenessTest`. Stay 0.1.0. v1 pointer: [crawler-spec/spec.md](../../crawler-spec/spec.md) Further Notes. `make test`: 66 tests OK.
