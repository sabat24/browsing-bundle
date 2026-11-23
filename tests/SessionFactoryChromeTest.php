<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use sabat24\Browsing\NetworkKeep;
use sabat24\Browsing\Scrape;
use sabat24\Browsing\SessionFactory;
use sabat24\Browsing\SessionKey;
use sabat24\Browsing\Tests\Fixture\HttpFixtureServer;
use sabat24\Browsing\Tests\Support\ChromeTestRequirements;
use sabat24\Browsing\Transport;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[CoversClass(SessionFactory::class)]
#[Group('chrome')]
final class SessionFactoryChromeTest extends KernelTestCase
{
    private const string PRIMARY_XHR_FRAGMENT = '/xhr/primary';

    private const string PRIMARY_XHR_BODY = '{"capture":"primary"}';

    private SessionFactory $sessions;

    protected function setUp(): void
    {
        ChromeTestRequirements::requireChromeOrSkip($this);
        self::bootKernel();
        $sessions = static::getContainer()->get(SessionFactory::class);
        self::assertInstanceOf(SessionFactory::class, $sessions);
        $this->sessions = $sessions;
    }

    public function testOpenChromeSessionHasKeyAndScrape(): void
    {
        $session = $this->sessions->open(SessionKey::fromString('chrome-session-key'), transport: Transport::Chrome);

        self::assertSame('chrome-session-key', $session->key()->value);
        self::assertInstanceOf(Scrape::class, $session->scrape());
    }

    public function testBrowseGetChromeReturnsPageHtml(): void
    {
        $session = $this->sessions->open(SessionKey::fromString('chrome-get'), transport: Transport::Chrome);
        $url = HttpFixtureServer::baseUrl() . '/page';

        $response = $session->browse()->get($url);

        self::assertSame(200, $response->status);
        self::assertStringContainsString('<h1>fixture</h1>', $response->content);
        self::assertStringNotContainsString(self::PRIMARY_XHR_BODY, $response->content);
        self::assertSame([], $response->cookies);
    }

    public function testBrowsePostOnChromeThrows(): void
    {
        $session = $this->sessions->open(SessionKey::fromString('chrome-post'), transport: Transport::Chrome);

        $this->expectException(\InvalidArgumentException::class);
        $session->browse()->post(HttpFixtureServer::baseUrl() . '/echo-body', body: 'x');
    }

    public function testBrowsePostWithChromeTransportOverrideThrows(): void
    {
        $session = $this->sessions->open(
            SessionKey::fromString('chrome-post-override'),
            transport: Transport::HttpBrowser,
        );

        $this->expectException(\InvalidArgumentException::class);
        $session->browse()->post(
            HttpFixtureServer::baseUrl() . '/echo-body',
            body: 'x',
            transport: Transport::Chrome,
        );
    }

    public function testUserAgentOnChromeGet(): void
    {
        $session = $this->sessions->open(SessionKey::fromString('chrome-ua'), transport: Transport::Chrome);
        $agent = 'BrowsingChromeTestAgent/1.0';

        $response = $session->browse()->get(
            HttpFixtureServer::baseUrl() . '/echo-ua',
            userAgent: $agent,
        );

        self::assertStringContainsString($agent, $response->content);
    }

    public function testPerRequestChromeOverrideDoesNotStick(): void
    {
        $session = $this->sessions->open(SessionKey::fromString('chrome-override'), transport: Transport::HttpBrowser);
        $url = HttpFixtureServer::baseUrl() . '/page';

        $chromeResponse = $session->browse()->get($url, transport: Transport::Chrome);
        self::assertStringContainsString('<h1>fixture</h1>', $chromeResponse->content);

        $httpResponse = $session->browse()->get($url);
        self::assertSame(200, $httpResponse->status);
        self::assertStringContainsString('<h1>fixture</h1>', $httpResponse->content);
    }

    public function testCaptureNetworkReturnsMatchedBodyAndUrl(): void
    {
        $session = $this->sessions->open(SessionKey::fromString('chrome-capture'), transport: Transport::Chrome);
        $pageUrl = HttpFixtureServer::baseUrl() . '/xhr-page';

        $response = $session->scrape()->captureNetwork(
            $pageUrl,
            NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT),
        );

        self::assertStringContainsString(self::PRIMARY_XHR_FRAGMENT, $response->url);
        self::assertSame(self::PRIMARY_XHR_BODY, $response->content);
        self::assertSame([], $response->cookies);
    }

    public function testCaptureNetworkAcceptsCustomKeepClosure(): void
    {
        $session = $this->sessions->open(SessionKey::fromString('chrome-custom-keep'), transport: Transport::Chrome);
        $pageUrl = HttpFixtureServer::baseUrl() . '/xhr-page';

        $response = $session->scrape()->captureNetwork(
            $pageUrl,
            static fn (string $url): bool => str_ends_with($url, '/xhr/decoy'),
        );

        self::assertStringContainsString('/xhr/decoy', $response->url);
        self::assertSame('{"capture":"decoy"}', $response->content);
    }

    public function testCaptureNetworkThrowsWhenNoMatch(): void
    {
        $session = $this->sessions->open(SessionKey::fromString('chrome-no-match'), transport: Transport::Chrome);
        $pageUrl = HttpFixtureServer::baseUrl() . '/xhr-decoy-only';

        $this->expectException(\RuntimeException::class);
        $session->scrape()->captureNetwork($pageUrl, NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT));
    }

    public function testChromeIsCookieless(): void
    {
        $key = SessionKey::fromString('chrome-cookieless-' . uniqid('', true));
        $session = $this->sessions->open($key, transport: Transport::HttpBrowser);
        $base = HttpFixtureServer::baseUrl();

        $session->browse()->get($base . '/set-cookie');
        $chromeEcho = $session->browse()->get($base . '/echo-cookie', transport: Transport::Chrome);

        self::assertStringNotContainsString('persisted-value', $chromeEcho->content);

        $session->scrape()->captureNetwork($base . '/xhr-page', NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT));

        $httpEcho = $session->browse()->get($base . '/echo-cookie');
        self::assertSame('persisted-value', $httpEcho->content);
    }

    public function testEphemeralProfileRemovedAfterCapture(): void
    {
        $session = $this->sessions->open(SessionKey::fromString('chrome-profile'), transport: Transport::Chrome);
        $pageUrl = HttpFixtureServer::baseUrl() . '/xhr-page';

        $before = glob(sys_get_temp_dir() . '/browsing_chrome_*') ?: [];

        $session->scrape()->captureNetwork($pageUrl, NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT));

        $after = glob(sys_get_temp_dir() . '/browsing_chrome_*') ?: [];
        self::assertSame($before, $after);

        $response = $session->scrape()->captureNetwork($pageUrl, NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT));
        self::assertSame(self::PRIMARY_XHR_BODY, $response->content);
    }

    public function testPageHtmlComesFromBrowseNotCapture(): void
    {
        $session = $this->sessions->open(
            SessionKey::fromString('chrome-html-vs-capture'),
            transport: Transport::Chrome,
        );
        $pageUrl = HttpFixtureServer::baseUrl() . '/xhr-page';

        $page = $session->browse()->get($pageUrl);
        self::assertStringContainsString('<h1>fixture</h1>', $page->content);

        $captured = $session->scrape()->captureNetwork($pageUrl, NetworkKeep::contains(self::PRIMARY_XHR_FRAGMENT));
        self::assertSame(self::PRIMARY_XHR_BODY, $captured->content);
    }
}
