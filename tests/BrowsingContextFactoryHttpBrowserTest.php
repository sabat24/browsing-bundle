<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use sabat24\Browsing\Browse;
use sabat24\Browsing\BrowsingContextFactory;
use sabat24\Browsing\BrowsingContextFactoryInterface;
use sabat24\Browsing\ContextKey;
use sabat24\Browsing\Scrape;
use sabat24\Browsing\Tests\Fixture\HttpFixtureServer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[CoversClass(BrowsingContextFactory::class)]
final class BrowsingContextFactoryHttpBrowserTest extends KernelTestCase
{
    private BrowsingContextFactory $browsingContextFactory;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $browsingContextFactory = $container->get(BrowsingContextFactoryInterface::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);
        $this->browsingContextFactory = $browsingContextFactory;
    }

    public function testOpenReturnsBrowsingContextWithBrowseAndClear(): void
    {
        $context = $this->browsingContextFactory->open(ContextKey::fromString('integration-context'));

        self::assertSame('integration-context', $context->key()->value);
        self::assertInstanceOf(Browse::class, $context->browse());
        self::assertInstanceOf(Scrape::class, $context->scrape());
    }

    public function testBrowseGetReturnsHtmlPage(): void
    {
        $context = $this->browsingContextFactory->open(ContextKey::fromString('get-page'));
        $url = HttpFixtureServer::baseUrl() . '/page';

        $response = $context->browse()->get($url);

        self::assertSame(200, $response->status);
        self::assertStringContainsString('/page', $response->url);
        self::assertStringContainsString('<h1>fixture</h1>', $response->content);
    }

    public function testBrowseGetAcceptsQueryParameters(): void
    {
        $context = $this->browsingContextFactory->open(ContextKey::fromString('get-query'));
        $url = HttpFixtureServer::baseUrl() . '/echo-query';

        $response = $context->browse()->get($url, ['q' => '1']);

        self::assertSame(200, $response->status);
        self::assertSame('q=1', $response->content);
    }

    public function testFilesystemCookiesSurviveSecondOpen(): void
    {
        $key = ContextKey::fromString('cookie-persist-' . uniqid('', true));
        $setUrl = HttpFixtureServer::baseUrl() . '/set-cookie';
        $echoUrl = HttpFixtureServer::baseUrl() . '/echo-cookie';

        $first = $this->browsingContextFactory->open($key);
        $setResponse = $first->browse()->get($setUrl);
        self::assertSame(200, $setResponse->status);
        self::assertNotEmpty($setResponse->cookies);

        $second = $this->browsingContextFactory->open($key);
        $echoResponse = $second->browse()->get($echoUrl);

        self::assertSame(200, $echoResponse->status);
        self::assertSame('persisted-value', $echoResponse->content);
    }

    public function testClearWipesBrowsingContext(): void
    {
        $key = ContextKey::fromString('clear-context-' . uniqid('', true));
        $setUrl = HttpFixtureServer::baseUrl() . '/set-cookie';
        $echoUrl = HttpFixtureServer::baseUrl() . '/echo-cookie';

        $context = $this->browsingContextFactory->open($key);
        $context->browse()->get($setUrl);
        $context->clear();

        $fresh = $this->browsingContextFactory->open($key);
        $echoResponse = $fresh->browse()->get($echoUrl);

        self::assertSame('', $echoResponse->content);
    }
}
