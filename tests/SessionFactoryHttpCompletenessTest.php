<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use sabat24\Browsing\Request;
use sabat24\Browsing\SessionFactory;
use sabat24\Browsing\SessionKey;
use sabat24\Browsing\Tests\Fixture\HttpFixtureServer;
use sabat24\Browsing\Tests\Support\InMemoryCookieProvider;
use sabat24\Browsing\Transport;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

#[CoversClass(SessionFactory::class)]
final class SessionFactoryHttpCompletenessTest extends KernelTestCase
{
    private SessionFactory $sessions;

    protected function setUp(): void
    {
        self::bootKernel();
        $sessions = static::getContainer()->get(SessionFactory::class);
        self::assertInstanceOf(SessionFactory::class, $sessions);
        $this->sessions = $sessions;
    }

    /**
     * @return iterable<string, array{Transport}>
     */
    public static function httpTransports(): iterable
    {
        yield 'HttpBrowser' => [Transport::HttpBrowser];
        yield 'HttpClient' => [Transport::HttpClient];
    }

    #[DataProvider('httpTransports')]
    public function testBrowseGetWorksOnTransport(Transport $transport): void
    {
        $session = $this->sessions->open(SessionKey::fromString('get-' . $transport->value), transport: $transport);
        $response = $session->browse()->get(HttpFixtureServer::baseUrl() . '/page');

        self::assertSame(200, $response->status);
        self::assertStringContainsString('<h1>fixture</h1>', $response->content);
    }

    public function testPerRequestTransportOverrideDoesNotStick(): void
    {
        $session = $this->sessions->open(
            SessionKey::fromString('override-stick'),
            transport: Transport::HttpBrowser,
        );
        $url = HttpFixtureServer::baseUrl() . '/page';

        $clientResponse = $session->browse()->get($url, transport: Transport::HttpClient);
        self::assertSame(200, $clientResponse->status);

        $browserResponse = $session->browse()->get($url);
        self::assertSame(200, $browserResponse->status);
    }

    #[DataProvider('httpTransports')]
    public function testBrowsePostEchoesBody(Transport $transport): void
    {
        $session = $this->sessions->open(SessionKey::fromString('post-' . $transport->value), transport: $transport);
        $response = $session->browse()->post(
            HttpFixtureServer::baseUrl() . '/echo-body',
            body: 'grant_type=password&username=u',
            headers: ['Content-Type' => 'application/x-www-form-urlencoded'],
        );

        self::assertSame(200, $response->status);
        self::assertSame('grant_type=password&username=u', $response->content);
    }

    #[DataProvider('httpTransports')]
    public function testBrowseRequestObject(Transport $transport): void
    {
        $session = $this->sessions->open(SessionKey::fromString('request-' . $transport->value), transport: $transport);
        $response = $session->browse()->request(
            Request::get(HttpFixtureServer::baseUrl() . '/echo-query', ['q' => 'x']),
        );

        self::assertSame(200, $response->status);
        self::assertSame('q=x', $response->content);
    }

    public function testRequestHelpers(): void
    {
        $get = Request::get('/path', ['a' => '1'], ['X-Custom' => 'v']);
        self::assertSame('GET', $get->method);
        self::assertSame('POST', Request::post('/path', 'body', ['Content-Type' => 'text/plain'])->method);
    }

    #[DataProvider('httpTransports')]
    public function testSessionHeadersMergeUnderPerRequestHeaders(Transport $transport): void
    {
        $session = $this->sessions->open(
            SessionKey::fromString('headers-' . $transport->value),
            transport: $transport,
            headers: [
                'User-Agent' => 'session-mobile-ua',
                'Accept' => 'application/json',
            ],
        );

        $response = $session->browse()->get(
            HttpFixtureServer::baseUrl() . '/echo-headers',
            headers: ['Authorization' => 'Bearer token-1'],
        );

        $decoded = json_decode($response->content, true);
        self::assertIsArray($decoded);
        self::assertSame('Bearer token-1', $decoded['Authorization'] ?? null);
        self::assertSame('session-mobile-ua', $decoded['User-Agent'] ?? null);
        self::assertSame('application/json', $decoded['Accept'] ?? null);
    }

    #[DataProvider('httpTransports')]
    public function testUserAgentArgumentThrowsOnHttpTransports(Transport $transport): void
    {
        $session = $this->sessions->open(SessionKey::fromString('ua-' . $transport->value), transport: $transport);

        $this->expectException(\InvalidArgumentException::class);
        $session->browse()->get(HttpFixtureServer::baseUrl() . '/page', userAgent: 'chrome-only');
    }

    #[DataProvider('httpTransports')]
    public function testBaseUrlResolvesRelativeUrls(Transport $transport): void
    {
        $session = $this->sessions->open(
            SessionKey::fromString('base-' . $transport->value),
            transport: $transport,
            baseUrl: HttpFixtureServer::baseUrl(),
        );

        $response = $session->browse()->get('/echo-query', query: ['q' => 'rel']);

        self::assertSame(200, $response->status);
        self::assertSame('q=rel', $response->content);
    }

    #[DataProvider('httpTransports')]
    public function testAbsoluteUrlIgnoresBaseUrl(Transport $transport): void
    {
        $session = $this->sessions->open(
            SessionKey::fromString('abs-' . $transport->value),
            transport: $transport,
            baseUrl: 'https://example.invalid',
        );

        $response = $session->browse()->get(HttpFixtureServer::baseUrl() . '/page');

        self::assertSame(200, $response->status);
    }

    public function testRelativeUrlWithoutBaseUrlThrows(): void
    {
        $session = $this->sessions->open(SessionKey::fromString('no-base'));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Relative URL requires a Base URL');

        $session->browse()->get('/page');
    }

    #[DataProvider('httpTransports')]
    public function testHttp4xxReturnsResponse(Transport $transport): void
    {
        $session = $this->sessions->open(SessionKey::fromString('4xx-' . $transport->value), transport: $transport);
        $response = $session->browse()->get(HttpFixtureServer::baseUrl() . '/status/401');

        self::assertSame(401, $response->status);
        self::assertSame('status-401', $response->content);
    }

    #[DataProvider('httpTransports')]
    public function testTransportFailureThrows(Transport $transport): void
    {
        $session = $this->sessions->open(SessionKey::fromString('fail-' . $transport->value), transport: $transport);

        $this->expectException(TransportExceptionInterface::class);
        $session->browse()->get('http://127.0.0.1:1/closed');
    }

    public function testCookiesOptionOnOpenUsesCustomProvider(): void
    {
        $provider = new InMemoryCookieProvider();
        $cookie = new \sabat24\Browsing\Cookie(
            'fixture_session',
            'from-memory',
            new \DateTimeImmutable('+1 hour'),
            '/',
            '127.0.0.1',
            false,
            false,
            'Lax',
        );
        $provider->saveCookiesByDomain('custom-cookies', ['127.0.0.1' => [$cookie]]);

        $session = $this->sessions->open(
            SessionKey::fromString('custom-cookies'),
            cookies: $provider,
        );

        $response = $session->browse()->get(HttpFixtureServer::baseUrl() . '/echo-cookie');

        self::assertSame('from-memory', $response->content);
    }

    #[DataProvider('httpTransports')]
    public function testRelatedDomainCookiesAreSent(Transport $transport): void
    {
        $session = $this->sessions->open(
            SessionKey::fromString('related-' . $transport->value),
            transport: $transport,
        );
        $sub = HttpFixtureServer::hostUrl('sub.example.test');
        $other = HttpFixtureServer::hostUrl('other.example.test');

        $session->browse()->get($sub . '/set-parent-cookie');
        $echo = $session->browse()->get($other . '/echo-parent-cookie');

        self::assertSame('parent-value', $echo->content);
    }

    public function testClearDomainWipesOnlyOneHost(): void
    {
        $key = SessionKey::fromString('clear-domain-' . uniqid('', true));
        $session = $this->sessions->open($key);
        $base = HttpFixtureServer::baseUrl();
        $sub = HttpFixtureServer::hostUrl('sub.example.test');

        $session->browse()->get($base . '/set-cookie');
        $session->browse()->get($sub . '/set-cookie-host');

        $session->clear('127.0.0.1');

        $localEcho = $session->browse()->get($base . '/echo-cookie');
        self::assertSame('', $localEcho->content);

        $subEcho = $session->browse()->get($sub . '/echo-host-cookie');
        self::assertSame('host-specific', $subEcho->content);
    }

    #[DataProvider('httpTransports')]
    public function testPortalShapedSequence(Transport $transport): void
    {
        $provider = new InMemoryCookieProvider();
        $base = HttpFixtureServer::baseUrl();
        $session = $this->sessions->open(
            SessionKey::fromString('portal-' . $transport->value),
            transport: $transport,
            cookies: $provider,
            headers: [
                'User-Agent' => 'okhttp/4.12.0',
                'Accept' => 'application/json',
            ],
            baseUrl: $base,
        );

        $tokenResponse = $session->browse()->post(
            '/token',
            body: 'grant_type=password',
            headers: ['Content-Type' => 'application/x-www-form-urlencoded'],
        );
        self::assertSame(200, $tokenResponse->status);
        self::assertSame('fixture-access-token', $tokenResponse->content);

        $meResponse = $session->browse()->get(
            '/me',
            headers: ['Authorization' => 'fixture-access-token'],
        );
        self::assertSame(200, $meResponse->status);
        self::assertSame('ok:fixture-access-token', $meResponse->content);
    }
}
