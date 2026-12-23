<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use sabat24\Browsing\BrowsingContext;
use sabat24\Browsing\BrowsingContextFactory;
use sabat24\Browsing\ChromeLifecycle;
use sabat24\Browsing\ContextKey;
use sabat24\Browsing\Cookie;
use sabat24\Browsing\OpenOptions;
use sabat24\Browsing\Tests\Support\InMemoryIdentityProvider;
use sabat24\Browsing\NetworkKeep;
use sabat24\Browsing\Scrape;
use sabat24\Browsing\Tests\Fixture\HttpFixtureServer;
use sabat24\Browsing\Tests\Support\ChromeTestRequirements;
use sabat24\Browsing\Transport;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[CoversClass(BrowsingContextFactory::class)]
#[Group('chrome')]
final class BrowsingContextFactoryChromeTest extends KernelTestCase
{
    private const string PRIMARY_XHR_FRAGMENT = '/xhr/primary';

    private const string PRIMARY_XHR_BODY = '{"capture":"primary"}';

    private BrowsingContextFactory $browsingContextFactory;

    protected function setUp(): void
    {
        ChromeTestRequirements::requireChromeOrSkip($this);
        self::bootKernel();
        $browsingContextFactory = static::getContainer()->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);
        $this->browsingContextFactory = $browsingContextFactory;
    }

    public function testOpenChromeBrowsingContextHasKeyAndScrape(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-context-key'),
            new OpenOptions(transport: Transport::Chrome),
        );
        self::assertSame('chrome-context-key', $context->key()->value);
        self::assertInstanceOf(Scrape::class, $context->scrape());
    }

    public function testNamedPersistentChromeGetReturnsPageHtmlAndExportedCookies(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('named-persistent-get-' . uniqid('', true)),
            new OpenOptions(
                transport: Transport::Chrome,
                lifecycle: ChromeLifecycle::NamedPersistent,
            ),
        );
        $base = HttpFixtureServer::baseUrl();

        $page = $context->browse()->get($base . '/page');
        self::assertSame(200, $page->status);
        self::assertStringContainsString('<h1>fixture</h1>', $page->content);

        $setCookie = $context->browse()->get($base . '/set-cookie');
        self::assertSame(200, $setCookie->status);
        self::assertStringContainsString('cookie-set', $setCookie->content);
        $cookieNames = array_map(static fn (Cookie $cookie): string => $cookie->name, $setCookie->cookies);
        self::assertContains('fixture_context', $cookieNames);
    }

    public function testCaptureNetworkThrowsOnNamedPersistent(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('named-persistent-capture'),
            new OpenOptions(
                transport: Transport::Chrome,
                lifecycle: ChromeLifecycle::NamedPersistent,
            ),
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('captureNetwork is only supported when Chrome lifecycle is ephemeral.');
        $context->scrape()->captureNetwork(
            HttpFixtureServer::baseUrl() . '/xhr-page',
            NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT),
        );
    }

    public function testCaptureNetworkThrowsOnLongLived(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('long-lived-capture'),
            new OpenOptions(
                transport: Transport::Chrome,
                lifecycle: ChromeLifecycle::LongLived,
            ),
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('captureNetwork is only supported when Chrome lifecycle is ephemeral.');
        $context->scrape()->captureNetwork(
            HttpFixtureServer::baseUrl() . '/xhr-page',
            NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT),
        );
    }

    public function testNamedPersistentChromeGetThenHttpBrowserSendsCookies(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('named-persistent-share-' . uniqid('', true)),
            new OpenOptions(
                transport: Transport::HttpBrowser,
                lifecycle: ChromeLifecycle::NamedPersistent,
            ),
        );
        $base = HttpFixtureServer::baseUrl();

        $context->browse()->get($base . '/set-cookie', transport: Transport::Chrome);
        $httpEcho = $context->browse()->get($base . '/echo-cookie');

        self::assertSame('persisted-value', $httpEcho->content);
    }

    public function testClearThenNamedPersistentChromeGetInjectsEmptyCookieProvider(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('named-persistent-clear-' . uniqid('', true)),
            new OpenOptions(
                transport: Transport::HttpBrowser,
                lifecycle: ChromeLifecycle::NamedPersistent,
            ),
        );
        $base = HttpFixtureServer::baseUrl();

        $context->browse()->get($base . '/set-cookie', transport: Transport::Chrome);
        $beforeClear = $context->browse()->get($base . '/echo-cookie');
        self::assertSame('persisted-value', $beforeClear->content);

        $context->clear();

        $chromeEcho = $context->browse()->get($base . '/echo-cookie', transport: Transport::Chrome);
        self::assertStringNotContainsString('persisted-value', $chromeEcho->content);

        $httpEcho = $context->browse()->get($base . '/echo-cookie');
        self::assertSame('', $httpEcho->content);
    }

    public function testBrowseGetChromeReturnsPageHtml(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-get'),
            new OpenOptions(transport: Transport::Chrome),
        );
        $url = HttpFixtureServer::baseUrl() . '/page';

        $response = $context->browse()->get($url);

        self::assertSame(200, $response->status);
        self::assertStringContainsString('<h1>fixture</h1>', $response->content);
        self::assertStringNotContainsString(self::PRIMARY_XHR_BODY, $response->content);
        self::assertSame([], $response->cookies);
    }

    public function testBrowsePostOnChromeThrows(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-post'),
            new OpenOptions(transport: Transport::Chrome),
        );
        $this->expectException(\InvalidArgumentException::class);
        $context->browse()->post(HttpFixtureServer::baseUrl() . '/echo-body', body: 'x');
    }

    public function testBrowsePostWithChromeTransportOverrideThrows(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-post-override'),
            new OpenOptions(transport: Transport::HttpBrowser),
        );

        $this->expectException(\InvalidArgumentException::class);
        $context->browse()->post(
            HttpFixtureServer::baseUrl() . '/echo-body',
            body: 'x',
            transport: Transport::Chrome,
        );
    }

    public function testUserAgentOnChromeGet(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-ua'),
            new OpenOptions(transport: Transport::Chrome),
        );
        $agent = 'BrowsingChromeTestAgent/1.0';

        $response = $context->browse()->get(
            HttpFixtureServer::baseUrl() . '/echo-ua',
            userAgent: $agent,
        );

        self::assertStringContainsString($agent, $response->content);
    }

    public function testBoundIdentityUserAgentIsChromeLaunchUserAgent(): void
    {
        $provider = new InMemoryIdentityProvider();
        $provider->saveUserAgent('chrome-identity-ua', 'BoundChromeIdentityAgent/1.0');

        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-identity-ua'),
            new OpenOptions(
                transport: Transport::Chrome,
                identity: $provider,
            ),
        );
        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-ua');

        self::assertStringContainsString('BoundChromeIdentityAgent/1.0', $response->content);
    }

    public function testBoundIdentityUserAgentIsNamedPersistentChromeLaunchUserAgent(): void
    {
        $key = 'chrome-named-identity-ua-' . uniqid('', true);
        $provider = new InMemoryIdentityProvider();
        $provider->saveUserAgent($key, 'BoundChromeIdentityAgent/1.0');

        $context = $this->browsingContextFactory->open(
            ContextKey::fromString($key),
            new OpenOptions(
                transport: Transport::Chrome,
                lifecycle: ChromeLifecycle::NamedPersistent,
                identity: $provider,
            ),
        );
        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-ua');

        self::assertStringContainsString('BoundChromeIdentityAgent/1.0', $response->content);
    }

    public function testPerRequestChromeUserAgentWinsAndDoesNotRewriteIdentity(): void
    {
        $provider = new InMemoryIdentityProvider();
        $provider->saveUserAgent('chrome-per-request-ua', 'BoundChromeIdentityAgent/1.0');

        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-per-request-ua'),
            new OpenOptions(
                transport: Transport::Chrome,
                identity: $provider,
            ),
        );
        $overridden = $context->browse()->get(
            HttpFixtureServer::baseUrl() . '/echo-ua',
            userAgent: 'PerRequestChromeAgent/9.0',
        );
        self::assertStringContainsString('PerRequestChromeAgent/9.0', $overridden->content);
        self::assertSame('BoundChromeIdentityAgent/1.0', $provider->getUserAgent('chrome-per-request-ua'));

        $followUp = $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-ua');
        self::assertStringContainsString('BoundChromeIdentityAgent/1.0', $followUp->content);
    }

    public function testOpenOptionsUserAgentIsChromeLaunchUserAgentWhenIdentityOmitted(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-open-options-ua'),
            new OpenOptions(
                transport: Transport::Chrome,
                userAgent: 'OpenOptionsChromeAgent/1.0',
            ),
        );
        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-ua');

        self::assertStringContainsString('OpenOptionsChromeAgent/1.0', $response->content);
    }

    public function testCaptureNetworkUsesBoundIdentityUserAgent(): void
    {
        $provider = new InMemoryIdentityProvider();
        $provider->saveUserAgent('chrome-capture-identity', 'BoundChromeIdentityAgent/1.0');

        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-capture-identity'),
            new OpenOptions(
                transport: Transport::Chrome,
                identity: $provider,
            ),
        );
        $response = $context->scrape()->captureNetwork(
            HttpFixtureServer::baseUrl() . '/echo-ua',
            NetworkKeep::contains('/echo-ua'),
        );

        self::assertStringContainsString('BoundChromeIdentityAgent/1.0', $response->content);
    }

    public function testPerRequestChromeOverrideDoesNotStick(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-override'),
            new OpenOptions(transport: Transport::HttpBrowser),
        );
        $url = HttpFixtureServer::baseUrl() . '/page';

        $chromeResponse = $context->browse()->get($url, transport: Transport::Chrome);
        self::assertStringContainsString('<h1>fixture</h1>', $chromeResponse->content);

        $httpResponse = $context->browse()->get($url);
        self::assertSame(200, $httpResponse->status);
        self::assertStringContainsString('<h1>fixture</h1>', $httpResponse->content);
    }

    public function testCaptureNetworkReturnsMatchedBodyAndUrl(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-capture'),
            new OpenOptions(transport: Transport::Chrome),
        );
        $pageUrl = HttpFixtureServer::baseUrl() . '/xhr-page';

        $response = $context->scrape()->captureNetwork(
            $pageUrl,
            NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT),
        );

        self::assertStringContainsString(self::PRIMARY_XHR_FRAGMENT, $response->url);
        self::assertSame(self::PRIMARY_XHR_BODY, $response->content);
        self::assertSame([], $response->cookies);
    }

    public function testCaptureNetworkAcceptsCustomKeepClosure(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-custom-keep'),
            new OpenOptions(transport: Transport::Chrome),
        );
        $pageUrl = HttpFixtureServer::baseUrl() . '/xhr-page';

        $response = $context->scrape()->captureNetwork(
            $pageUrl,
            static fn (string $url): bool => str_ends_with($url, '/xhr/decoy'),
        );

        self::assertStringContainsString('/xhr/decoy', $response->url);
        self::assertSame('{"capture":"decoy"}', $response->content);
    }

    public function testCaptureNetworkThrowsWhenNoMatch(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-no-match'),
            new OpenOptions(transport: Transport::Chrome),
        );
        $pageUrl = HttpFixtureServer::baseUrl() . '/xhr-decoy-only';

        $this->expectException(\RuntimeException::class);
        $context->scrape()->captureNetwork($pageUrl, NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT));
    }

    public function testChromeIsCookieless(): void
    {
        $key = ContextKey::fromString('chrome-cookieless-' . uniqid('', true));
        $context = $this->browsingContextFactory->open(
            $key,
            new OpenOptions(transport: Transport::HttpBrowser),
        );
        $base = HttpFixtureServer::baseUrl();

        $context->browse()->get($base . '/set-cookie');
        $chromeEcho = $context->browse()->get($base . '/echo-cookie', transport: Transport::Chrome);

        self::assertStringNotContainsString('persisted-value', $chromeEcho->content);

        $context->scrape()->captureNetwork($base . '/xhr-page', NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT));

        $httpEcho = $context->browse()->get($base . '/echo-cookie');
        self::assertSame('persisted-value', $httpEcho->content);
    }

    public function testEphemeralProfileRemovedAfterCapture(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-profile'),
            new OpenOptions(transport: Transport::Chrome),
        );
        $pageUrl = HttpFixtureServer::baseUrl() . '/xhr-page';

        $before = glob(sys_get_temp_dir() . '/browsing_chrome_*') ?: [];

        $context->scrape()->captureNetwork($pageUrl, NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT));

        $after = glob(sys_get_temp_dir() . '/browsing_chrome_*') ?: [];
        self::assertSame($before, $after);

        $response = $context->scrape()->captureNetwork($pageUrl, NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT));
        self::assertSame(self::PRIMARY_XHR_BODY, $response->content);
    }

    public function testPageHtmlComesFromBrowseNotCapture(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-html-vs-capture'),
            new OpenOptions(transport: Transport::Chrome),
        );
        $pageUrl = HttpFixtureServer::baseUrl() . '/xhr-page';

        $page = $context->browse()->get($pageUrl);
        self::assertStringContainsString('<h1>fixture</h1>', $page->content);

        $captured = $context->scrape()->captureNetwork($pageUrl, NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT));
        self::assertSame(self::PRIMARY_XHR_BODY, $captured->content);
    }

    public function testLongLivedChromeGetReusesThePage(): void
    {
        $context = $this->openLongLived('long-lived-reuse-' . uniqid('', true));
        $base = HttpFixtureServer::baseUrl();

        try {
            $written = $context->browse()->get($base . '/session-write');
            self::assertSame(200, $written->status);
            self::assertStringContainsString('session-written', $written->content);

            $read = $context->browse()->get($base . '/session-read');
            self::assertStringContainsString('from-first-get', $read->content);
        } finally {
            $context->close();
        }
    }

    public function testLongLivedDoesNotWireCookieProvider(): void
    {
        $context = $this->openLongLived(
            'long-lived-no-cookie-port-' . uniqid('', true),
            Transport::HttpBrowser,
        );
        $base = HttpFixtureServer::baseUrl();

        try {
            $setCookie = $context->browse()->get($base . '/set-cookie', transport: Transport::Chrome);
            self::assertSame(200, $setCookie->status);
            self::assertSame([], $setCookie->cookies);

            $httpEcho = $context->browse()->get($base . '/echo-cookie');
            self::assertSame('', $httpEcho->content);

            $chromeEcho = $context->browse()->get($base . '/echo-cookie', transport: Transport::Chrome);
            self::assertStringContainsString('persisted-value', $chromeEcho->content);
        } finally {
            $context->close();
        }
    }

    public function testSameLongLivedKeySharesProfileCookiesAfterClose(): void
    {
        $key = 'long-lived-profile-cookies-' . uniqid('', true);
        $base = HttpFixtureServer::baseUrl();

        $first = $this->openLongLived($key);
        try {
            $first->browse()->get($base . '/set-cookie');
        } finally {
            $first->close();
        }

        $second = $this->openLongLived($key);
        try {
            $echo = $second->browse()->get($base . '/echo-cookie');
            self::assertStringContainsString('persisted-value', $echo->content);
        } finally {
            $second->close();
        }
    }

    public function testLongLivedClearDoesNotDropProfileCookies(): void
    {
        $context = $this->openLongLived(
            'long-lived-clear-' . uniqid('', true),
            Transport::HttpBrowser,
        );
        $base = HttpFixtureServer::baseUrl();

        try {
            $context->browse()->get($base . '/set-cookie', transport: Transport::Chrome);
            $context->clear();

            $httpEcho = $context->browse()->get($base . '/echo-cookie');
            self::assertSame('', $httpEcho->content);

            $chromeEcho = $context->browse()->get($base . '/echo-cookie', transport: Transport::Chrome);
            self::assertStringContainsString('persisted-value', $chromeEcho->content);
        } finally {
            $context->close();
        }
    }

    public function testPerRequestChromeKeepsLongLivedLifecycle(): void
    {
        $context = $this->openLongLived(
            'long-lived-override-' . uniqid('', true),
            Transport::HttpBrowser,
        );
        $base = HttpFixtureServer::baseUrl();

        try {
            $context->browse()->get($base . '/session-write', transport: Transport::Chrome);
            $http = $context->browse()->get($base . '/page');
            self::assertStringContainsString('<h1>fixture</h1>', $http->content);

            $read = $context->browse()->get($base . '/session-read', transport: Transport::Chrome);
            self::assertStringContainsString('from-first-get', $read->content);
        } finally {
            $context->close();
        }
    }

    public function testLongLivedGetDoesNotPostScroll(): void
    {
        $context = $this->openLongLived('long-lived-no-scroll-' . uniqid('', true));

        try {
            $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/scroll-detect');
            self::assertStringContainsString('<div id="scrolled">no</div>', $response->content);
        } finally {
            $context->close();
        }
    }

    public function testLongLivedCloseTearsDownChrome(): void
    {
        $key = 'long-lived-close-' . uniqid('', true);
        $base = HttpFixtureServer::baseUrl();

        $first = $this->openLongLived($key);
        try {
            $first->browse()->get($base . '/session-write');
        } finally {
            $first->close();
        }

        $second = $this->openLongLived($key);
        try {
            $read = $second->browse()->get($base . '/session-read');
            self::assertStringContainsString('empty', $read->content);
        } finally {
            $second->close();
        }
    }

    public function testEvaluateOnLongLivedReturnsPageJsValue(): void
    {
        $context = $this->openLongLived('long-lived-evaluate-' . uniqid('', true));

        try {
            $context->browse()->get(HttpFixtureServer::baseUrl() . '/page');
            $heading = $context->browse()->evaluate(
                'function () { return document.querySelector("h1").textContent; }',
            );
            self::assertSame('fixture', $heading);

            $sum = $context->browse()->evaluate(
                'function (a, b) { return a + b; }',
                [2, 3],
            );
            self::assertSame(5, $sum);
        } finally {
            $context->close();
        }
    }

    public function testCdpSendOnLongLivedReturnsDecodedValue(): void
    {
        $context = $this->openLongLived('long-lived-cdp-' . uniqid('', true));

        try {
            $context->browse()->get(HttpFixtureServer::baseUrl() . '/page');
            $version = $context->browse()->cdpSend('Browser.getVersion');
            self::assertIsArray($version);
            $product = $version['product'] ?? null;
            self::assertIsString($product);
            self::assertMatchesRegularExpression('/Chromium|Chrome/', $product);

            $granted = $context->browse()->cdpSend('Browser.grantPermissions', [
                'origin' => HttpFixtureServer::baseUrl(),
                'permissions' => ['clipboardReadWrite'],
            ]);
            self::assertTrue(is_array($granted) || $granted instanceof \stdClass);
        } finally {
            $context->close();
        }
    }

    public function testKeyboardOnLongLivedTypesChordAndRawKey(): void
    {
        $context = $this->openLongLived('long-lived-keyboard-' . uniqid('', true));

        try {
            $context->browse()->get(HttpFixtureServer::baseUrl() . '/input-page');
            $context->browse()->evaluate(
                'function () { document.getElementById("box").focus(); return true; }',
            );
            $context->browse()->keyboard('Ctrl+a');
            $context->browse()->keyboard('Backspace');
            $value = $context->browse()->evaluate(
                'function () { return document.getElementById("box").value; }',
            );
            self::assertSame('', $value);
        } finally {
            $context->close();
        }
    }

    public function testWaitForNavigationOnLongLivedAfterAct(): void
    {
        $context = $this->openLongLived('long-lived-wait-nav-' . uniqid('', true));

        try {
            $context->browse()->get(HttpFixtureServer::baseUrl() . '/nav-from');
            $context->browse()->evaluate(
                'function () { document.getElementById("go").click(); }',
            );
            $context->browse()->waitForNavigation();
            $heading = $context->browse()->evaluate(
                'function () { return document.querySelector("h1").textContent; }',
            );
            self::assertSame('arrived', $heading);
        } finally {
            $context->close();
        }
    }

    public function testLongLivedUrlChangeIsBrowseGet(): void
    {
        $context = $this->openLongLived('long-lived-url-change-' . uniqid('', true));
        $base = HttpFixtureServer::baseUrl();

        try {
            $context->browse()->get($base . '/nav-from');
            $first = $context->browse()->evaluate(
                'function () { return location.pathname; }',
            );
            self::assertSame('/nav-from', $first);

            $page = $context->browse()->get($base . '/nav-to');
            self::assertStringContainsString('<h1>arrived</h1>', $page->content);
            $second = $context->browse()->evaluate(
                'function () { return location.pathname; }',
            );
            self::assertSame('/nav-to', $second);
        } finally {
            $context->close();
        }
    }

    public function testWaitUntilDisconnectAfterCloseReturns(): void
    {
        $key = 'long-lived-wait-' . uniqid('', true);
        $context = $this->openLongLived($key);

        try {
            $context->browse()->get(HttpFixtureServer::baseUrl() . '/page');
            $context->close();
            $context->waitUntilDisconnect();
        } finally {
            $context->close();
        }

        $again = $this->openLongLived($key);
        try {
            $response = $again->browse()->get(HttpFixtureServer::baseUrl() . '/page');
            self::assertSame(200, $response->status);
            self::assertStringContainsString('<h1>fixture</h1>', $response->content);
        } finally {
            $again->close();
        }
    }

    private function openLongLived(
        string $key,
        Transport $transport = Transport::Chrome,
    ): BrowsingContext {
        return $this->browsingContextFactory->open(
            ContextKey::fromString($key),
            new OpenOptions(
                transport: $transport,
                lifecycle: ChromeLifecycle::LongLived,
            ),
        );
    }
}
