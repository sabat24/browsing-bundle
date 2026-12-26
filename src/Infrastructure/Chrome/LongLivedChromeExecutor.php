<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\Chrome;

use HeadlessChromium\Browser;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Communication\Message;
use HeadlessChromium\Page;
use Sabat24\Browsing\ContextKey;
use Sabat24\Browsing\Infrastructure\Config\BrowsingSettings;
use Sabat24\Browsing\Response;

final class LongLivedChromeExecutor
{
    private const int DISCONNECT_POLL_MICROSECONDS = 200_000;

    /**
     * @var array<string, array{
     *     browser: Browser,
     *     page: Page,
     *     headful: bool,
     *     documentStatus: ChromeDocumentStatusObserver
     * }>
     */
    private array $chromeByKey = [];

    /**
     * @var array<string, string>
     */
    private array $loaderIdByKey = [];

    public function __construct(
        private readonly BrowsingSettings $settings,
    ) {
    }

    public function getPage(
        ContextKey $key,
        string $url,
        ?string $userAgent,
        bool $headful,
    ): Response {
        $page = $this->page($key, $userAgent, $headful);
        $observer = $this->chromeByKey[$key->value]['documentStatus'];
        $observer->reset();

        $navigation = $page->navigate($url);
        $timeoutMs = $this->settings->chromeTimeoutMs();

        try {
            $navigation->waitForNavigation(Page::NETWORK_IDLE, $timeoutMs);
        } catch (\Throwable $exception) {
            throw new \RuntimeException(sprintf('Chrome navigation failed for URL %s', $url), 0, $exception);
        }

        $html = $page->evaluate('document.documentElement.outerHTML')->getReturnValue();
        $content = is_string($html) ? $html : '';
        $currentUrl = $page->getCurrentUrl();
        if (!is_string($currentUrl) || $currentUrl === '') {
            $currentUrl = $url;
        }

        $this->rememberLoaderId($key, $page);

        $documentStatus = $observer->status();
        if ($documentStatus === null) {
            throw new \RuntimeException(sprintf('No main-frame document response for URL %s', $url));
        }

        return new Response($documentStatus, $currentUrl, $content, []);
    }

    /**
     * @param list<mixed> $arguments
     */
    public function evaluate(
        ContextKey $key,
        ?string $userAgent,
        bool $headful,
        string $script,
        array $arguments,
    ): mixed {
        $page = $this->page($key, $userAgent, $headful);
        $this->rememberLoaderId($key, $page);

        return $page->callFunction($script, $arguments)->getReturnValue($this->settings->chromeTimeoutMs());
    }

    /**
     * @param array<string, mixed> $params
     */
    public function cdpSend(
        ContextKey $key,
        ?string $userAgent,
        bool $headful,
        string $method,
        array $params,
    ): mixed {
        $page = $this->page($key, $userAgent, $headful);
        $this->rememberLoaderId($key, $page);
        $chrome = $this->chromeByKey[$key->value];
        $response = $chrome['browser']->getConnection()->sendMessageSync(
            new Message($method, $params),
            $this->settings->chromeTimeoutMs(),
        );
        if (!$response->isSuccessful()) {
            throw new \RuntimeException($response->getErrorMessage() ?? 'CDP method failed.');
        }

        return $response['result'] ?? null;
    }

    public function keyboard(
        ContextKey $key,
        ?string $userAgent,
        bool $headful,
        string $keys,
    ): void {
        $page = $this->page($key, $userAgent, $headful);
        $this->rememberLoaderId($key, $page);
        $parts = [];
        foreach (explode('+', $keys) as $part) {
            if ($part !== '') {
                $parts[] = $part;
            }
        }
        if ($parts === []) {
            throw new \InvalidArgumentException('keyboard keys must be a key or chord.');
        }

        $session = $page->getSession();
        $modifiers = 0;
        $held = $parts;
        $final = array_pop($held);
        foreach ($held as $modifier) {
            $definition = $this->keyDefinition($modifier);
            $session->sendMessageSync(new Message(
                'Input.dispatchKeyEvent',
                $this->keyEventParams('keyDown', $definition, $modifiers),
            ));
            $modifiers |= $definition['modifier'];
        }

        $finalDefinition = $this->keyDefinition($final);
        $session->sendMessageSync(new Message(
            'Input.dispatchKeyEvent',
            $this->keyEventParams('keyDown', $finalDefinition, $modifiers),
        ));
        $session->sendMessageSync(new Message(
            'Input.dispatchKeyEvent',
            $this->keyEventParams('keyUp', $finalDefinition, $modifiers),
        ));

        foreach (array_reverse($held) as $modifier) {
            $definition = $this->keyDefinition($modifier);
            $modifiers &= ~$definition['modifier'];
            $session->sendMessageSync(new Message(
                'Input.dispatchKeyEvent',
                $this->keyEventParams('keyUp', $definition, $modifiers),
            ));
        }
    }

    public function waitForNavigation(
        ContextKey $key,
        ?string $userAgent,
        bool $headful,
    ): void {
        $page = $this->page($key, $userAgent, $headful);
        $timeoutMs = $this->settings->chromeTimeoutMs();
        $loaderId = $this->loaderIdByKey[$key->value] ?? null;
        // chrome-php phpdoc types $loaderId as null; the implementation accepts the previous loader id.
        $page->waitForReload(Page::LOAD, $timeoutMs, $loaderId); // @phpstan-ignore argument.type
    }

    /**
     * @return array{key: string, code: string, windowsVirtualKeyCode: int, text: ?string, modifier: int}
     */
    private function keyDefinition(string $key): array
    {
        $named = [
            'Backspace' => [
                'key' => 'Backspace',
                'code' => 'Backspace',
                'windowsVirtualKeyCode' => 8,
                'text' => null,
                'modifier' => 0,
            ],
            'Ctrl' => [
                'key' => 'Control',
                'code' => 'ControlLeft',
                'windowsVirtualKeyCode' => 17,
                'text' => null,
                'modifier' => 2,
            ],
            'Control' => [
                'key' => 'Control',
                'code' => 'ControlLeft',
                'windowsVirtualKeyCode' => 17,
                'text' => null,
                'modifier' => 2,
            ],
        ];
        if (isset($named[$key])) {
            return $named[$key];
        }

        if (strlen($key) !== 1) {
            throw new \InvalidArgumentException(sprintf('Unsupported keyboard key "%s".', $key));
        }

        $upper = strtoupper($key);

        return [
            'key' => $key,
            'code' => 'Key' . $upper,
            'windowsVirtualKeyCode' => ord($upper),
            'text' => $key,
            'modifier' => 0,
        ];
    }

    /**
     * @param array{key: string, code: string, windowsVirtualKeyCode: int, text: ?string, modifier: int} $definition
     *
     * @return array<string, mixed>
     */
    private function keyEventParams(string $type, array $definition, int $modifiers): array
    {
        $params = [
            'type' => $type,
            'modifiers' => $modifiers,
            'key' => $definition['key'],
            'code' => $definition['code'],
            'windowsVirtualKeyCode' => $definition['windowsVirtualKeyCode'],
        ];
        if ($type === 'keyDown' && $definition['text'] !== null && $modifiers === 0) {
            $params['text'] = $definition['text'];
            $params['unmodifiedText'] = $definition['text'];
        }

        return $params;
    }

    public function waitUntilDisconnect(ContextKey $key): void
    {
        $chrome = $this->chromeByKey[$key->value] ?? null;
        if ($chrome === null) {
            return;
        }

        $connection = $chrome['browser']->getConnection();
        while ($connection->isConnected()) {
            try {
                $connection->readData();
            } catch (\Throwable) {
                break;
            }

            usleep(self::DISCONNECT_POLL_MICROSECONDS);
        }

        $this->close($key);
    }

    public function close(ContextKey $key): void
    {
        $chrome = $this->chromeByKey[$key->value] ?? null;
        unset($this->chromeByKey[$key->value], $this->loaderIdByKey[$key->value]);
        if ($chrome === null) {
            return;
        }

        try {
            $chrome['browser']->close();
        } catch (\Throwable) {
        }
    }

    public function __destruct()
    {
        foreach (array_keys($this->chromeByKey) as $keyValue) {
            $this->close(ContextKey::fromString($keyValue));
        }
    }

    private function rememberLoaderId(ContextKey $key, Page $page): void
    {
        $this->loaderIdByKey[$key->value] = $page->getFrameManager()->getMainFrame()->getLatestLoaderId();
    }

    private function page(ContextKey $key, ?string $userAgent, bool $headful): Page
    {
        $chrome = $this->chromeByKey[$key->value] ?? null;
        if ($chrome !== null && $chrome['headful'] === $headful) {
            try {
                $chrome['page']->assertNotClosed();

                return $chrome['page'];
            } catch (\Throwable) {
                $this->close($key);
            }
        } elseif ($chrome !== null) {
            $this->close($key);
        }

        return $this->start($key, $userAgent, $headful);
    }

    private function start(ContextKey $key, ?string $userAgent, bool $headful): Page
    {
        EphemeralChromeExecutor::ensureChromeLibraryAvailable();

        $profileDir = $this->profileDir($key);
        if (!is_dir($profileDir) && !mkdir($profileDir, 0755, true) && !is_dir($profileDir)) {
            throw new \RuntimeException(sprintf('Unable to create Chrome profile directory "%s".', $profileDir));
        }

        $this->releaseStaleSingletonLock($profileDir);

        $binaryPath = ChromeBinaryResolver::resolve($this->settings->chromeBinary());
        $agent = $userAgent ?? $this->settings->defaultUserAgent();
        $timeoutMs = $this->settings->chromeTimeoutMs();
        $browser = new BrowserFactory($binaryPath)->createBrowser([
            'headless' => !$headful,
            'noSandbox' => true,
            'userDataDir' => $profileDir,
            'sendSyncDefaultTimeout' => $timeoutMs,
            'customFlags' => [
                '--disable-gpu',
                '--disable-dev-shm-usage',
                '--disable-blink-features=AutomationControlled',
                '--user-agent=' . $agent,
            ],
        ]);
        $page = $browser->createPage();
        $this->chromeByKey[$key->value] = [
            'browser' => $browser,
            'page' => $page,
            'headful' => $headful,
            'documentStatus' => new ChromeDocumentStatusObserver($page),
        ];

        return $page;
    }

    private function profileDir(ContextKey $key): string
    {
        return rtrim($this->settings->chromeProfilesDir(), '/') . '/' . $this->sanitizeKey($key->value);
    }

    private function sanitizeKey(string $value): string
    {
        return preg_replace('/[^a-zA-Z0-9._-]+/', '_', $value) ?? 'invalid';
    }

    private function releaseStaleSingletonLock(string $userDataDir): void
    {
        $lock = $userDataDir . '/SingletonLock';
        if (!is_link($lock) && !file_exists($lock)) {
            return;
        }

        if (!$this->singletonLockIsStale($lock)) {
            return;
        }

        foreach (['SingletonLock', 'SingletonSocket', 'SingletonCookie'] as $name) {
            $path = $userDataDir . '/' . $name;
            if (is_link($path) || is_file($path)) {
                unlink($path);
            }
        }
    }

    private function singletonLockIsStale(string $lock): bool
    {
        $target = readlink($lock);
        if ($target === false) {
            return true;
        }

        if (preg_match('/^(.*)-(\d+)$/', $target, $matches) !== 1) {
            return true;
        }

        $hostname = $matches[1];
        $pid = (int) $matches[2];
        if ($hostname !== gethostname() || $pid <= 1) {
            return true;
        }

        return !file_exists('/proc/' . $pid);
    }
}
