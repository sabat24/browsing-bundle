# Bundle helper surface

Type: grilling
Status: resolved
Blocked by: 03, 04, 05, 06, 08

## Question

Given candidates from [Extractable helpers](03-extractable-helpers.md) and the product placements in [Chrome lifecycle surface](04-chrome-lifecycle-surface.md), [Chrome cookie sync and identity port](05-chrome-cookie-sync-and-identity-port.md), [Browse façade acts](06-browse-facade-acts.md), and [Translator cutover playbook](08-translator-cutover-playbook.md), which **published** types and methods does this effort add to Browsing versus leave in logistic or translator?

Already placed, still unnamed: lifecycle/`open` (including long-lived headful), Cookie provider on named-persistent Chrome, optional Identity port, Browse **evaluate** / **keyboard** / **wait-for-navigation** / **CDP send**, `BrowsingContext` **wait-until-disconnect** and **close**. A helper is in only if it is generic browsing and a future app would call it. No Ceneo URLs, no Google locators, no captcha, no grant API. Flights `captureNetwork` and existing HTTP `open` stay unless a public contract must move. If the research list is empty beyond those placements, say so — do not invent extras.

This unblocks [Semver for Chrome-lifecycle growth](10-semver-for-chrome-lifecycle-growth.md) and [OpenOptions contract move](11-openoptions-contract-move.md).

## Answer

**No extra helpers.** Published additions are the already-placed capabilities, named below. Cookie sync stays the existing `CookieProvider` (no public synchronizer). `clear` stays. Ceneo URLs, Google locators, captcha CLI, grant API, `DriverPausePolicy`, and chrome-php `Page` / `Browser` / `Message` stay in the apps. `captureNetwork` stays ephemeral-only and unchanged. Parameter lists for Browse acts stay for the later spec.

**`open` contract moves** to `open(ContextKey $key, ?OpenOptions $options = null)`. Omit options = today’s defaults (ephemeral, filesystem cookies, YAML transport/headers, no identity, `headful: false`). `headful: true` throws unless `lifecycle` is `LongLived`. Flights / luxmed / typy / logistic / translator rewrite call sites in the later implementation wave ([OpenOptions contract move](11-openoptions-contract-move.md)).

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

`FilesystemIdentityProvider` is published in `sabat24\Browsing` (apps inject the service, never a storage path). Null `getUserAgent` = not yet created; the bundle saves the YAML default on first use. `BrowsingContext::clear` does not wipe identity.

**Browse** (long-lived Chrome only): `evaluate`, `cdpSend`, `keyboard`, `waitForNavigation`. **BrowsingContext**: `waitUntilDisconnect`, `close`. No `Keyboard` type.

**Chrome profiles:** YAML `chrome.profiles_dir` default `%kernel.project_dir%/var/browsing/chrome`; on disk `{profiles_dir}/{ContextKey}`. No path on `open` / `OpenOptions`. Translator one-time copy: `var/chrome` → `var/browsing/chrome/google-translate`.

Glossary: **Identity provider** (PHP `IdentityProvider`). `OpenOptions` is an `open` argument, not a glossary term.
