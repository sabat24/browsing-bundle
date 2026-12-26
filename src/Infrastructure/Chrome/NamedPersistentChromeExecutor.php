<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\Chrome;

use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Communication\Message;
use HeadlessChromium\Cookies\Cookie as ChromeCookie;
use HeadlessChromium\Cookies\CookiesCollection;
use HeadlessChromium\Page;
use HeadlessChromium\PageUtils\ResponseWaiter;
use Sabat24\Browsing\ContextKey;
use Sabat24\Browsing\Cookie;
use Sabat24\Browsing\CookieProvider;
use Sabat24\Browsing\Infrastructure\BotPrevention\BotPreventionDelayer;
use Sabat24\Browsing\Infrastructure\Config\BrowsingSettings;
use Sabat24\Browsing\Response;

final readonly class NamedPersistentChromeExecutor
{
    public function __construct(
        private BrowsingSettings $settings,
        private BotPreventionDelayer $delayer,
    ) {
    }

    public function getPage(
        ContextKey $key,
        CookieProvider $cookieProvider,
        string $url,
        ?string $userAgent = null,
    ): Response {
        EphemeralChromeExecutor::ensureChromeLibraryAvailable();

        $lock = new ChromeProfileLock($this->lockPath($key));
        $lock->acquire();

        try {
            return $this->fetch($key, $cookieProvider, $url, $userAgent);
        } finally {
            $lock->release();
        }
    }

    private function fetch(
        ContextKey $key,
        CookieProvider $cookieProvider,
        string $url,
        ?string $userAgent,
    ): Response {
        $profileDir = $this->profileDir($key);
        if (!is_dir($profileDir) && !mkdir($profileDir, 0755, true) && !is_dir($profileDir)) {
            throw new \RuntimeException(sprintf('Unable to create Chrome profile directory "%s".', $profileDir));
        }

        $binaryPath = ChromeBinaryResolver::resolve($this->settings->chromeBinary());
        $agent = $userAgent ?? $this->settings->defaultUserAgent();
        $browser = new BrowserFactory($binaryPath)->createBrowser([
            'headless' => $this->settings->chromeHeadless(),
            'noSandbox' => true,
            'userDataDir' => $profileDir,
            'customFlags' => [
                '--disable-gpu',
                '--disable-dev-shm-usage',
                '--disable-blink-features=AutomationControlled',
                '--user-agent=' . $agent,
            ],
        ]);

        try {
            $page = $browser->createPage();
            $host = parse_url($url, PHP_URL_HOST);
            $domain = is_string($host) ? $host : '';
            $observer = new ChromeDocumentStatusObserver($page);
            $page->getSession()->sendMessageSync(new Message('Network.clearBrowserCookies'));
            $this->injectCookies($page, $cookieProvider, $key, $domain);

            $navigation = $page->navigate($url);
            $timeoutMs = $this->settings->chromeTimeoutMs();

            try {
                $navigation->waitForNavigation(Page::NETWORK_IDLE, $timeoutMs);
            } catch (\Throwable $exception) {
                throw new \RuntimeException(sprintf('Chrome navigation failed for URL %s', $url), 0, $exception);
            }

            $this->simulateHumanScroll($page);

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

            $cookies = $this->exportCookies($page, $domain);
            $this->persistCookies($cookieProvider, $key, $cookies);

            return new Response($documentStatus, $currentUrl, $content, $cookies);
        } finally {
            $browser->close();
            $this->delayer->delayAfterChromeClose();
        }
    }

    private function injectCookies(
        Page $page,
        CookieProvider $cookieProvider,
        ContextKey $key,
        string $domain,
    ): void {
        $chromeCookies = [];
        foreach ($cookieProvider->getCookies($key->value, $domain) as $cookie) {
            $chromeCookies[] = ChromeCookieMapper::toChrome($cookie, $domain);
        }

        if ($chromeCookies === []) {
            return;
        }

        $waiter = $page->setCookies(new CookiesCollection($chromeCookies));
        if ($waiter instanceof ResponseWaiter) {
            $waiter->await();
        }
    }

    /**
     * @return list<Cookie>
     */
    private function exportCookies(Page $page, string $fallbackDomain): array
    {
        $exported = [];
        foreach ($page->getAllCookies() as $cookie) {
            if (!$cookie instanceof ChromeCookie) {
                continue;
            }

            $mapped = ChromeCookieMapper::fromChrome($cookie, $fallbackDomain);
            if ($mapped !== null) {
                $exported[] = $mapped;
            }
        }

        return $exported;
    }

    /**
     * @param list<Cookie> $cookies
     */
    private function persistCookies(CookieProvider $cookieProvider, ContextKey $key, array $cookies): void
    {
        if ($cookies === []) {
            return;
        }

        /** @var array<string, list<Cookie>> $cookiesByDomain */
        $cookiesByDomain = [];
        foreach ($cookies as $cookie) {
            $cookiesByDomain[$cookie->domain][] = $cookie;
        }

        $cookieProvider->saveCookiesByDomain($key->value, $cookiesByDomain);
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

    private function profileDir(ContextKey $key): string
    {
        return rtrim($this->settings->chromeProfilesDir(), '/') . '/' . $this->sanitizeKey($key->value);
    }

    private function lockPath(ContextKey $key): string
    {
        return $this->profileDir($key) . '.lock';
    }

    private function sanitizeKey(string $value): string
    {
        return preg_replace('/[^a-zA-Z0-9._-]+/', '_', $value) ?? 'invalid';
    }
}
