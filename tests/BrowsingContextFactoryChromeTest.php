<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use sabat24\Browsing\BrowsingContextFactory;
use sabat24\Browsing\ContextKey;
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
            transport: Transport::Chrome,
        );
        self::assertSame('chrome-context-key', $context->key()->value);
        self::assertInstanceOf(Scrape::class, $context->scrape());
    }

    public function testBrowseGetChromeReturnsPageHtml(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-get'),
            transport: Transport::Chrome,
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
            transport: Transport::Chrome,
        );
        $this->expectException(\InvalidArgumentException::class);
        $context->browse()->post(HttpFixtureServer::baseUrl() . '/echo-body', body: 'x');
    }

    public function testBrowsePostWithChromeTransportOverrideThrows(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-post-override'),
            transport: Transport::HttpBrowser,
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
            transport: Transport::Chrome,
        );
        $agent = 'BrowsingChromeTestAgent/1.0';

        $response = $context->browse()->get(
            HttpFixtureServer::baseUrl() . '/echo-ua',
            userAgent: $agent,
        );

        self::assertStringContainsString($agent, $response->content);
    }

    public function testPerRequestChromeOverrideDoesNotStick(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('chrome-override'),
            transport: Transport::HttpBrowser,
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
            transport: Transport::Chrome,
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
            transport: Transport::Chrome,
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
            transport: Transport::Chrome,
        );
        $pageUrl = HttpFixtureServer::baseUrl() . '/xhr-decoy-only';

        $this->expectException(\RuntimeException::class);
        $context->scrape()->captureNetwork($pageUrl, NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT));
    }

    public function testChromeIsCookieless(): void
    {
        $key = ContextKey::fromString('chrome-cookieless-' . uniqid('', true));
        $context = $this->browsingContextFactory->open($key, transport: Transport::HttpBrowser);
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
            transport: Transport::Chrome,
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
            transport: Transport::Chrome,
        );
        $pageUrl = HttpFixtureServer::baseUrl() . '/xhr-page';

        $page = $context->browse()->get($pageUrl);
        self::assertStringContainsString('<h1>fixture</h1>', $page->content);

        $captured = $context->scrape()->captureNetwork($pageUrl, NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT));
        self::assertSame(self::PRIMARY_XHR_BODY, $captured->content);
    }
}
