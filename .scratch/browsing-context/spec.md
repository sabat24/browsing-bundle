# BrowsingContext language

Status: done

Language: [GLOSSARY.md](../../GLOSSARY.md). ADR: [0003-browsing-context-not-session](../../docs/adr/0003-browsing-context-not-session.md). Internals table: [Internal Session vs BrowsingContext](issues/01-internal-session-vs-browsing-context.md).

This spec is the rename contract. [Rewrite crawler-spec](issues/04-rewrite-crawler-spec.md) and [Rewrite luxmed-cutover spec](issues/05-rewrite-luxmed-cutover-spec.md) applied it to the live specs. Crawler, luxmed, and flights PHP follow it.

## Problem Statement

The Browsing aggregate was named Session. In Symfony apps that reads as HttpFoundation `SessionInterface` or a Chrome tab. The aggregate is a keyed site identity (cookies, headers, transport), including HTTP-only portals.

## Solution

The aggregate is **BrowsingContext**, identified by **ContextKey**, opened by **BrowsingContextFactory** / **BrowsingContextFactoryInterface**. `open()` and `key()` stay. Session remains only for a real HTTP, cookie-jar, Symfony, or CDP session. No BC aliases.

## Public types

| Was | Becomes |
|-----|---------|
| `Session` | `BrowsingContext` |
| `SessionKey` | `ContextKey` |
| `SessionFactory` | `BrowsingContextFactory` |
| `SessionFactoryInterface` | `BrowsingContextFactoryInterface` |

Unchanged: `Browse`, `Scrape`, `Transport`, `Request`, `Response`, `Cookie`, `CookieProvider` (parameter names below), `NetworkKeep`, `BrowsingBundle`.

## Published signatures

```php
public function open(
    ContextKey $key,
    ?Transport $transport = null,
    ?CookieProvider $cookies = null,
    array $headers = [],
    ?string $baseUrl = null,
): BrowsingContext;

interface BrowsingContext
{
    public function key(): ContextKey;
    public function browse(): Browse;
    public function scrape(): Scrape;
    public function clear(?string $domain = null): void;
}

interface CookieProvider
{
    public function getCookies(string $contextKey, string $domain): array;
    public function saveCookiesByDomain(string $contextKey, array $cookiesByDomain): void;
    public function clearCookies(string $contextKey, ?string $domain = null): void;
}
```

`captureNetwork`, `NetworkKeep`, `Transport`, `Response`, and `Request` stay as in v1.

## Locals and parameters

- Handle: `$context`.
- Factory: `$browsingContextFactory`.
- `$browsingContext` only in a file that also has Symfony `SessionInterface`.
- Symfony `SessionInterface` stays `$session`.
- Luxmed `Auth::obtainTokenForCredentials(BrowsingContext $context, …)` (and `getAccessToken`).

## Consumers

Luxmed `PortalSession` / `PortalSessionFactory` stay. They wrap a `BrowsingContext` opened with `user-{id}`. `PortalCredentialsVerifier` opens a throwaway `verify-{uuid}` context via `BrowsingContextFactory`.

```php
// typy
$context = $browsingContextFactory->open(ContextKey::fromString('data-provider:flashscore:results:42'));
$html = $context->browse()->get($url)->content;

// luxmed portal
$context = $browsingContextFactory->open(
    ContextKey::fromString('user-'.$id),
    cookies: new UserTokenCookieProvider(...),
    headers: $mobileHeaders,
    baseUrl: 'https://portalpacjenta.luxmed.pl',
);
$context->browse()->post('/token', body: $form, headers: ['Content-Type' => 'application/x-www-form-urlencoded']);
$context->browse()->get($url, headers: ['Authorization' => $token]);

// flights Airline
$context = $browsingContextFactory->open(ContextKey::fromString('wizzair'), transport: Transport::Chrome);
$json = $context->scrape()->captureNetwork(
    $searchUrl,
    keep: NetworkKeep::contains('timetableV2'),
    userAgent: $randomUa,
)->content;
```

## Internals

Follow [Internal Session vs BrowsingContext](issues/01-internal-session-vs-browsing-context.md). Short list: `HttpBrowsingContext`, `Infrastructure\Context\`, `ContextCookieSynchronizer`, `UrlResolver`, `$contextKey`, `$contextHeaders`, `$defaultTransport`, `contextDir()`. Cookie disk layout stays `var/browsing/<key>/`. Keep BrowserKit `CookieJar`, Symfony `SessionInterface`, chrome-php `$page->getSession()`. Exception: `ContextKey must be non-empty.`; `Relative URL requires a Base URL on the BrowsingContext.`

## Tests

- `SessionFactory*Test` → `BrowsingContextFactory*Test`
- `SessionKeyTest` → `ContextKeyTest`
- Methods that name the aggregate: `testSessionHeadersMerge…` → `testContextHeadersMerge…`, `testOpenReturnsSession…` → `testOpenReturnsBrowsingContext…`, `testClearWipesSession` → `testClearWipesBrowsingContext`
- Fixture keys that contain `session` as the aggregate (`integration-session`) → context keys (`integration-context`), unless they name a real HTTP session

The seam stays one: `BrowsingContextFactory` → `BrowsingContext`.

## CLI

v1 story `--session` is a ContextKey flag: **`--context`**. No flights CLI uses it today.

## Docs this map vs later

**This map (tickets 04–05):** [crawler-spec/spec.md](../crawler-spec/spec.md) in place; [luxmed-cutover/spec.md](../luxmed-cutover/spec.md) in place, and that map’s destination/notes if they still say SessionFactory as the aggregate factory. Keep `PortalSession`. Closed historical issues stay.

**PHP (this change):** crawler / luxmed / flights types, tests, DI FQCNs, `AGENTS.md`, crawler `README.md`, `.scratch/crawler-spec/prototype/Browsing.php`. YAML config keys stay (`cookie_dir`).

## Substitution for live specs

When a sentence means the aggregate: Session → BrowsingContext, SessionKey → ContextKey, SessionFactory → BrowsingContextFactory, `session->` → `$context->`, `$sessions` → `$browsingContextFactory`, `--session` → `--context`, “session headers” → “context headers”, “verify Sessions” → “verify BrowsingContexts” (or “verify contexts”). Keep Session when the sentence means HTTP / cookie-jar / Symfony / CDP session.

## Out of scope

`PortalSession` rename; BC aliases; closed issue files; typy / logistic / translator cutovers; Packagist / 1.0; semver bump.
