<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\Chrome;

use Sabat24\Browsing\Infrastructure\BotPrevention\BotPreventionDelayer;
use Sabat24\Browsing\Infrastructure\Config\BrowsingSettings;
use Sabat24\Browsing\Response;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Communication\Message;
use HeadlessChromium\Page;

final readonly class EphemeralChromeExecutor
{
    public function __construct(
        private BrowsingSettings $settings,
        private BotPreventionDelayer $delayer,
    ) {
    }

    public static function ensureChromeLibraryAvailable(): void
    {
        if (!class_exists(BrowserFactory::class)) {
            throw new \RuntimeException(
                'chrome-php/chrome is not installed. Require the Composer package to use Chrome transport.',
            );
        }
    }

    public function getPage(string $url, ?string $userAgent = null): Response
    {
        self::ensureChromeLibraryAvailable();
        $binaryPath = ChromeBinaryResolver::resolve($this->settings->chromeBinary());
        $userDataDir = $this->createProfileDir();

        $browserFactory = new BrowserFactory($binaryPath);
        $agent = $userAgent ?? $this->settings->defaultUserAgent();

        $browser = $browserFactory->createBrowser([
            'headless' => $this->settings->chromeHeadless(),
            'noSandbox' => true,
            'customFlags' => [
                '--disable-gpu',
                '--disable-dev-shm-usage',
                '--disable-blink-features=AutomationControlled',
                '--user-agent=' . $agent,
                '--user-data-dir=' . $userDataDir,
            ],
        ]);

        try {
            $page = $browser->createPage();
            $observer = new ChromeDocumentStatusObserver($page);

            $navigation = $page->navigate($url);

            $timeoutMs = $this->settings->chromeTimeoutMs();

            try {
                $navigation->waitForNavigation(Page::NETWORK_IDLE, $timeoutMs);
            } catch (\Throwable $exception) {
                throw new \RuntimeException(sprintf('Chrome navigation failed for URL %s', $url), 0, $exception);
            }

            $this->simulateHumanScroll($page);
            $page->evaluate(
                'document.documentElement.setAttribute("data-browsing-scroll-y", String(window.scrollY));',
            );

            $html = $page->evaluate('document.documentElement.outerHTML')->getReturnValue();
            $content = is_string($html) ? $html : '';
            $currentUrl = $page->getCurrentUrl();
            if (!is_string($currentUrl) || $currentUrl === '') {
                $currentUrl = $url;
            }

            $documentStatus = $observer->status();
            if ($documentStatus === null) {
                throw new \RuntimeException(sprintf('No main-frame document response for URL %s', $url));
            }

            return new Response($documentStatus, $currentUrl, $content, []);
        } finally {
            $browser->close();
            $this->delayer->delayAfterChromeClose();
            $this->removeProfileDir($userDataDir);
        }
    }

  /**
     * @param callable(string): bool $keep
     */
    public function captureNetwork(string $url, callable $keep, ?string $userAgent = null): Response
    {
        self::ensureChromeLibraryAvailable();
        $binaryPath = ChromeBinaryResolver::resolve($this->settings->chromeBinary());
        $userDataDir = $this->createProfileDir();

        $browserFactory = new BrowserFactory($binaryPath);
        $agent = $userAgent ?? $this->settings->defaultUserAgent();

        $browser = $browserFactory->createBrowser([
            'headless' => $this->settings->chromeHeadless(),
            'noSandbox' => true,
            'customFlags' => [
                '--disable-gpu',
                '--disable-dev-shm-usage',
                '--disable-blink-features=AutomationControlled',
                '--user-agent=' . $agent,
                '--user-data-dir=' . $userDataDir,
            ],
        ]);

        try {
            $page = $browser->createPage();
            $capturedUrl = null;
            $capturedBody = null;
            $capturedStatus = 200;
            /** @var array<string, true> $matchingRequestIds */
            $matchingRequestIds = [];
            /** @var array<string, array{url: string, status: int}> $matchedResponses */
            $matchedResponses = [];

            $fetchBody = static function (
                Page $page,
                string $requestId
            ) use (
                &$capturedBody,
                &$capturedUrl,
                &$capturedStatus,
                &$matchedResponses,
            ): void {
                if ($capturedBody !== null) {
                    return;
                }

                $data = $page->getSession()->sendMessageSync(
                    new Message('Network.getResponseBody', ['requestId' => $requestId]),
                )->getData();

                $result = $data['result'] ?? null;

                if (!is_array($result)) {
                    return;
                }

                $body = $result['body'] ?? null;

                if (!is_string($body) || $body === '') {
                    return;
                }

                $meta = $matchedResponses[$requestId] ?? null;
                if (is_array($meta)) {
                    $capturedUrl = $meta['url'];
                    $capturedStatus = $meta['status'];
                }

                $capturedBody = $body;
            };

            $responseHandler = static function (array $params) use (
                $keep,
                &$matchingRequestIds,
                &$matchedResponses,
            ): void {
                $response = $params['response'] ?? null;

                if (!is_array($response)) {
                    return;
                }

                $responseUrl = $response['url'] ?? '';

                if (!is_string($responseUrl) || !$keep($responseUrl)) {
                    return;
                }

                $requestId = $params['requestId'] ?? null;

                if (!is_string($requestId)) {
                    return;
                }

                $matchingRequestIds[$requestId] = true;
                $status = $response['status'] ?? 200;
                $matchedResponses[$requestId] = [
                    'url' => $responseUrl,
                    'status' => is_int($status) ? $status : 200,
                ];
            };

            $loadingFinishedHandler = function (array $params) use (
                $page,
                &$matchingRequestIds,
                &$capturedBody,
                $fetchBody,
            ): void {
                if ($capturedBody !== null) {
                    return;
                }

                $requestId = $params['requestId'] ?? null;

                if (!is_string($requestId) || !isset($matchingRequestIds[$requestId])) {
                    return;
                }

                $fetchBody($page, $requestId);
            };

            $page->getSession()->sendMessage(new Message('Network.enable'));
            $page->getSession()->on('method:Network.responseReceived', $responseHandler);
            $page->getSession()->on('method:Network.loadingFinished', $loadingFinishedHandler);

            $navigation = $page->navigate($url);

            $timeoutMs = $this->settings->chromeTimeoutMs();

            try {
                $navigation->waitForNavigation(Page::NETWORK_IDLE, $timeoutMs);
            } catch (\Throwable) {
            }

            $this->simulateHumanScroll($page);

            $deadline = microtime(true) + ($timeoutMs / 1000);

            while ($capturedBody === null && microtime(true) < $deadline) {
                usleep(250_000);
            }

            if ($capturedBody === null || $capturedUrl === null) {
                throw new \RuntimeException(sprintf(
                    'No network response captured matching keep predicate for URL %s',
                    $url,
                ));
            }

            return new Response($capturedStatus, $capturedUrl, $capturedBody, []);
        } finally {
            $browser->close();
            $this->delayer->delayAfterChromeClose();
            $this->removeProfileDir($userDataDir);
        }
    }

    private function simulateHumanScroll(Page $page): void
    {
        try {
            $scrollY = random_int(100, 400);
            $page->evaluate("window.scrollTo(0, {$scrollY});");
            usleep(random_int(200_000, 800_000));
        } catch (\Throwable) {
        }
    }

    private function createProfileDir(): string
    {
        $dir = sys_get_temp_dir() . '/browsing_chrome_' . uniqid('', true);
        if (!mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new \RuntimeException(sprintf('Cannot create Chrome profile directory "%s".', $dir));
        }

        return $dir;
    }

    private function removeProfileDir(string $userDataDir): void
    {
        if (!is_dir($userDataDir)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($userDataDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo) {
                continue;
            }

            $path = $file->getPathname();
            if ($file->isDir()) {
                rmdir($path);
            } else {
                unlink($path);
            }
        }

        rmdir($userDataDir);
    }
}
