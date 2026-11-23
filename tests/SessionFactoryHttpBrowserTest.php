<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use sabat24\Browsing\Browse;
use sabat24\Browsing\Scrape;
use sabat24\Browsing\SessionFactory;
use sabat24\Browsing\SessionFactoryInterface;
use sabat24\Browsing\SessionKey;
use sabat24\Browsing\Tests\Fixture\HttpFixtureServer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[CoversClass(SessionFactory::class)]
final class SessionFactoryHttpBrowserTest extends KernelTestCase
{
    private SessionFactory $sessions;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $sessions = $container->get(SessionFactoryInterface::class);
        self::assertInstanceOf(SessionFactory::class, $sessions);
        $this->sessions = $sessions;
    }

    public function testOpenReturnsSessionWithBrowseAndClear(): void
    {
        $session = $this->sessions->open(SessionKey::fromString('integration-session'));

        self::assertSame('integration-session', $session->key()->value);
        self::assertInstanceOf(Browse::class, $session->browse());
        self::assertInstanceOf(Scrape::class, $session->scrape());
    }

    public function testBrowseGetReturnsHtmlPage(): void
    {
        $session = $this->sessions->open(SessionKey::fromString('get-page'));
        $url = HttpFixtureServer::baseUrl() . '/page';

        $response = $session->browse()->get($url);

        self::assertSame(200, $response->status);
        self::assertStringContainsString('/page', $response->url);
        self::assertStringContainsString('<h1>fixture</h1>', $response->content);
    }

    public function testBrowseGetAcceptsQueryParameters(): void
    {
        $session = $this->sessions->open(SessionKey::fromString('get-query'));
        $url = HttpFixtureServer::baseUrl() . '/echo-query';

        $response = $session->browse()->get($url, ['q' => '1']);

        self::assertSame(200, $response->status);
        self::assertSame('q=1', $response->content);
    }

    public function testFilesystemCookiesSurviveSecondOpen(): void
    {
        $key = SessionKey::fromString('cookie-persist-' . uniqid('', true));
        $setUrl = HttpFixtureServer::baseUrl() . '/set-cookie';
        $echoUrl = HttpFixtureServer::baseUrl() . '/echo-cookie';

        $first = $this->sessions->open($key);
        $setResponse = $first->browse()->get($setUrl);
        self::assertSame(200, $setResponse->status);
        self::assertNotEmpty($setResponse->cookies);

        $second = $this->sessions->open($key);
        $echoResponse = $second->browse()->get($echoUrl);

        self::assertSame(200, $echoResponse->status);
        self::assertSame('persisted-value', $echoResponse->content);
    }

    public function testClearWipesSession(): void
    {
        $key = SessionKey::fromString('clear-session-' . uniqid('', true));
        $setUrl = HttpFixtureServer::baseUrl() . '/set-cookie';
        $echoUrl = HttpFixtureServer::baseUrl() . '/echo-cookie';

        $session = $this->sessions->open($key);
        $session->browse()->get($setUrl);
        $session->clear();

        $fresh = $this->sessions->open($key);
        $echoResponse = $fresh->browse()->get($echoUrl);

        self::assertSame('', $echoResponse->content);
    }
}
