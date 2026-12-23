# 17: Long-lived Browse acts

**What to build:** On long-lived Chrome only, `browse()` can evaluate page JS, send a CDP method, type a keyboard chord, and wait for navigation. HTTP, ephemeral, and named persistent throw. URL change remains long-lived `browse()->get`. No click, type, dedicated clipboard, CSS/XPath, or wait-for-selector.

**Blocked by:** 16 Long-lived Chrome

**Status:** resolved

- [x] `browse()->evaluate($script, $arguments = [])` on long-lived Chrome runs page JS and returns a value; non-empty arguments are that script’s function parameters (story 54)
- [x] `browse()->cdpSend($method, $params = [])` on long-lived Chrome sends a CDP method and returns a decoded value (story 55)
- [x] `browse()->keyboard($keys)` on long-lived Chrome types one key or chord (`Ctrl+a`, `Backspace`, `Ctrl+v`); no Keyboard type (story 56)
- [x] `browse()->waitForNavigation()` on long-lived Chrome waits after an act that caused navigation; timeout is `chrome.timeout_ms` (story 57)
- [x] Evaluate, CDP send, keyboard, and wait-for-navigation throw on HTTP, ephemeral, and named persistent (story 58)
- [x] A long-lived URL change is `browse()->get` (page stays); ephemeral and named-persistent wait stay inside get/capture (stories 59–60)
- [x] Evaluate, CDP send, keyboard, and wait-for-navigation do not take Bot-prevention delay-before-request (story 63)
- [x] No selector click, type, dedicated clipboard, CSS/XPath, or wait-for-selector (story 65)
- [x] Tests go only through `BrowsingContextFactory` (local fixture, `@group chrome`)

Browse signatures (from the locked spec):

```php
/**
 * @param list<mixed> $arguments
 */
public function evaluate(string $script, array $arguments = []): mixed;

/**
 * @param array<string, mixed> $params
 */
public function cdpSend(string $method, array $params = []): mixed;

public function keyboard(string $keys): void;

public function waitForNavigation(): void;
```

## Answer

Long-lived Browse acts are on `Browse`: `evaluate` (chrome-php `callFunction`; arguments are function parameters), `cdpSend` (browser-connection CDP; decoded `result`), `keyboard` (one key or chord string; CDP `Input.dispatchKeyEvent`; no Keyboard type), `waitForNavigation` (`waitForReload` with `chrome.timeout_ms` and the loader id from the previous act). HTTP, ephemeral, and named persistent throw `InvalidArgumentException`. URL change is still long-lived `browse()->get`. Acts skip delay-before-request. No click, type, clipboard, CSS/XPath, or wait-for-selector. Factory tests: `BrowsingContextFactoryChromeTest`, `BrowsingContextFactoryHttpCompletenessTest`, `BrowsingContextFactoryBotPreventionTest`. Local fixture `127.0.0.1` only. `make test`: 125 tests OK. Uncommitted (user asked not to commit).
