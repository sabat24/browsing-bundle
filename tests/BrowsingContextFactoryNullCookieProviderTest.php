<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use sabat24\Browsing\BrowsingContextFactory;
use sabat24\Browsing\ChromeLifecycle;
use sabat24\Browsing\ContextKey;
use sabat24\Browsing\NullCookieProvider;
use sabat24\Browsing\OpenOptions;
use sabat24\Browsing\Tests\Fixture\HttpFixtureServer;
use sabat24\Browsing\Tests\Support\ChromeTestRequirements;
use sabat24\Browsing\Transport;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[CoversClass(BrowsingContextFactory::class)]
final class BrowsingContextFactoryNullCookieProviderTest extends KernelTestCase
{
    private BrowsingContextFactory $browsingContextFactory;

    protected function setUp(): void
    {
        self::bootKernel();
        $browsingContextFactory = static::getContainer()->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);
        $this->browsingContextFactory = $browsingContextFactory;
    }

    public function testHttpClientGetWithNullCookieProviderReturnsResponse(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('null-cookie-get-page'),
            new OpenOptions(
                transport: Transport::HttpClient,
                cookies: new NullCookieProvider(),
            ),
        );
        $url = HttpFixtureServer::baseUrl() . '/page';

        $response = $context->browse()->get($url);

        self::assertSame(200, $response->status);
        self::assertStringContainsString('/page', $response->url);
        self::assertStringContainsString('<h1>fixture</h1>', $response->content);
    }

    public function testHttpClientGetWithNullCookieProviderDoesNotPersistCookies(): void
    {
        $key = ContextKey::fromString('null-cookie-no-persist-' . uniqid('', true));
        $setUrl = HttpFixtureServer::baseUrl() . '/set-cookie';
        $echoUrl = HttpFixtureServer::baseUrl() . '/echo-cookie';

        $nullContext = $this->browsingContextFactory->open(
            $key,
            new OpenOptions(
                transport: Transport::HttpClient,
                cookies: new NullCookieProvider(),
            ),
        );
        $setResponse = $nullContext->browse()->get($setUrl);
        self::assertSame(200, $setResponse->status);

        $filesystemContext = $this->browsingContextFactory->open($key);
        $echoResponse = $filesystemContext->browse()->get($echoUrl);

        self::assertSame(200, $echoResponse->status);
        self::assertSame('', $echoResponse->content);
    }

    #[Group('chrome')]
    public function testNamedPersistentChromeWithNullCookieProviderDoesNotPersistCookies(): void
    {
        ChromeTestRequirements::requireChromeOrSkip($this);

        $key = ContextKey::fromString('null-cookie-named-persistent-' . uniqid('', true));
        $base = HttpFixtureServer::baseUrl();
        $context = $this->browsingContextFactory->open(
            $key,
            new OpenOptions(
                transport: Transport::Chrome,
                cookies: new NullCookieProvider(),
                lifecycle: ChromeLifecycle::NamedPersistent,
            ),
        );

        $context->browse()->get($base . '/set-cookie');
        $chromeEcho = $context->browse()->get($base . '/echo-cookie');
        self::assertStringNotContainsString('persisted-value', $chromeEcho->content);

        $filesystemContext = $this->browsingContextFactory->open($key);
        $httpEcho = $filesystemContext->browse()->get($base . '/echo-cookie');
        self::assertSame('', $httpEcho->content);
    }
}
