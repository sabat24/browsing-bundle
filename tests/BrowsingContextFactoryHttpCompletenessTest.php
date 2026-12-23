<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Sabat24\Browsing\BrowsingContextFactory;
use Sabat24\Browsing\ChromeLifecycle;
use Sabat24\Browsing\ContextKey;
use Sabat24\Browsing\OpenOptions;
use Sabat24\Browsing\Request;
use Sabat24\Browsing\Tests\Fixture\HttpFixtureServer;
use Sabat24\Browsing\Tests\Support\InMemoryCookieProvider;
use Sabat24\Browsing\Transport;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

#[CoversClass(BrowsingContextFactory::class)]
final class BrowsingContextFactoryHttpCompletenessTest extends KernelTestCase
{
    private BrowsingContextFactory $browsingContextFactory;

    protected function setUp(): void
    {
        self::bootKernel();
        $browsingContextFactory = static::getContainer()->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);
        $this->browsingContextFactory = $browsingContextFactory;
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
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('get-' . $transport->value),
            new OpenOptions(transport: $transport),
        );
        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/page');

        self::assertSame(200, $response->status);
        self::assertStringContainsString('<h1>fixture</h1>', $response->content);
    }

    public function testPerRequestTransportOverrideDoesNotStick(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('override-stick'),
            new OpenOptions(transport: Transport::HttpBrowser),
        );
        $url = HttpFixtureServer::baseUrl() . '/page';

        $clientResponse = $context->browse()->get($url, transport: Transport::HttpClient);
        self::assertSame(200, $clientResponse->status);

        $browserResponse = $context->browse()->get($url);
        self::assertSame(200, $browserResponse->status);
    }

    #[DataProvider('httpTransports')]
    public function testBrowsePostEchoesBody(Transport $transport): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('post-' . $transport->value),
            new OpenOptions(transport: $transport),
        );
        $response = $context->browse()->post(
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
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('request-' . $transport->value),
            new OpenOptions(transport: $transport),
        );
        $response = $context->browse()->request(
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
    public function testContextHeadersMergeUnderPerRequestHeaders(Transport $transport): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('headers-' . $transport->value),
            new OpenOptions(
                transport: $transport,
                headers: [
                    'User-Agent' => 'context-mobile-ua',
                    'Accept' => 'application/json',
                ],
            ),
        );

        $response = $context->browse()->get(
            HttpFixtureServer::baseUrl() . '/echo-headers',
            headers: ['Authorization' => 'Bearer token-1'],
        );

        $decoded = json_decode($response->content, true);
        self::assertIsArray($decoded);
        self::assertSame('Bearer token-1', $decoded['Authorization'] ?? null);
        self::assertSame('context-mobile-ua', $decoded['User-Agent'] ?? null);
        self::assertSame('application/json', $decoded['Accept'] ?? null);
    }

    #[DataProvider('httpTransports')]
    public function testUserAgentArgumentThrowsOnHttpTransports(Transport $transport): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('ua-' . $transport->value),
            new OpenOptions(transport: $transport),
        );
        $this->expectException(\InvalidArgumentException::class);
        $context->browse()->get(HttpFixtureServer::baseUrl() . '/page', userAgent: 'chrome-only');
    }

    #[DataProvider('httpTransports')]
    public function testBaseUrlResolvesRelativeUrls(Transport $transport): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('base-' . $transport->value),
            new OpenOptions(
                transport: $transport,
                baseUrl: HttpFixtureServer::baseUrl(),
            ),
        );

        $response = $context->browse()->get('/echo-query', query: ['q' => 'rel']);

        self::assertSame(200, $response->status);
        self::assertSame('q=rel', $response->content);
    }

    #[DataProvider('httpTransports')]
    public function testAbsoluteUrlIgnoresBaseUrl(Transport $transport): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('abs-' . $transport->value),
            new OpenOptions(
                transport: $transport,
                baseUrl: 'https://example.invalid',
            ),
        );

        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/page');

        self::assertSame(200, $response->status);
    }

    public function testRelativeUrlWithoutBaseUrlThrows(): void
    {
        $context = $this->browsingContextFactory->open(ContextKey::fromString('no-base'));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Relative URL requires a Base URL');

        $context->browse()->get('/page');
    }

    #[DataProvider('httpTransports')]
    public function testHttp4xxReturnsResponse(Transport $transport): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('4xx-' . $transport->value),
            new OpenOptions(transport: $transport),
        );
        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/status/401');

        self::assertSame(401, $response->status);
        self::assertSame('status-401', $response->content);
    }

    #[DataProvider('httpTransports')]
    public function testHttp5xxReturnsResponse(Transport $transport): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('5xx-' . $transport->value),
            new OpenOptions(transport: $transport),
        );
        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/status/503');

        self::assertSame(503, $response->status);
        self::assertSame('status-503', $response->content);
    }

    #[DataProvider('httpTransports')]
    public function testBrowseGetMergesQueryWithExistingUrlQueryAndOverridesKeys(Transport $transport): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('query-merge-' . $transport->value),
            new OpenOptions(transport: $transport),
        );
        $url = HttpFixtureServer::baseUrl() . '/echo-query?keep=1&override=old';

        $response = $context->browse()->get($url, query: ['override' => 'new', 'added' => '2']);

        self::assertSame(200, $response->status);
        parse_str($response->content, $merged);
        self::assertSame('1', $merged['keep'] ?? null);
        self::assertSame('new', $merged['override'] ?? null);
        self::assertSame('2', $merged['added'] ?? null);
        self::assertStringContainsString('override=new', $response->url);
    }

    #[DataProvider('httpTransports')]
    public function testTransportFailureThrows(Transport $transport): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('fail-' . $transport->value),
            new OpenOptions(transport: $transport),
        );
        $this->expectException(TransportExceptionInterface::class);
        $context->browse()->get('http://127.0.0.1:1/closed');
    }

    public function testCookiesOptionOnOpenUsesCustomProvider(): void
    {
        $provider = new InMemoryCookieProvider();
        $cookie = new \Sabat24\Browsing\Cookie(
            'fixture_context',
            'from-memory',
            new \DateTimeImmutable('+1 hour'),
            '/',
            '127.0.0.1',
            false,
            false,
            'Lax',
        );
        $provider->saveCookiesByDomain('custom-cookies', ['127.0.0.1' => [$cookie]]);

        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('custom-cookies'),
            new OpenOptions(cookies: $provider),
        );

        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-cookie');

        self::assertSame('from-memory', $response->content);
    }

    #[DataProvider('httpTransports')]
    public function testRelatedDomainCookiesAreSent(Transport $transport): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('related-' . $transport->value),
            new OpenOptions(transport: $transport),
        );
        $sub = HttpFixtureServer::hostUrl('sub.example.test');
        $other = HttpFixtureServer::hostUrl('other.example.test');

        $context->browse()->get($sub . '/set-parent-cookie');
        $echo = $context->browse()->get($other . '/echo-parent-cookie');

        self::assertSame('parent-value', $echo->content);
    }

    public function testClearDomainWipesOnlyOneHost(): void
    {
        $key = ContextKey::fromString('clear-domain-' . uniqid('', true));
        $context = $this->browsingContextFactory->open($key);
        $base = HttpFixtureServer::baseUrl();
        $sub = HttpFixtureServer::hostUrl('sub.example.test');

        $context->browse()->get($base . '/set-cookie');
        $context->browse()->get($sub . '/set-cookie-host');

        $context->clear('127.0.0.1');

        $localEcho = $context->browse()->get($base . '/echo-cookie');
        self::assertSame('', $localEcho->content);

        $subEcho = $context->browse()->get($sub . '/echo-host-cookie');
        self::assertSame('host-specific', $subEcho->content);
    }

    #[DataProvider('httpTransports')]
    public function testPortalShapedSequence(Transport $transport): void
    {
        $provider = new InMemoryCookieProvider();
        $base = HttpFixtureServer::baseUrl();
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('portal-' . $transport->value),
            new OpenOptions(
                transport: $transport,
                cookies: $provider,
                headers: [
                    'User-Agent' => 'okhttp/4.12.0',
                    'Accept' => 'application/json',
                ],
                baseUrl: $base,
            ),
        );

        $tokenResponse = $context->browse()->post(
            '/token',
            body: 'grant_type=password',
            headers: ['Content-Type' => 'application/x-www-form-urlencoded'],
        );
        self::assertSame(200, $tokenResponse->status);
        self::assertSame('fixture-access-token', $tokenResponse->content);

        $meResponse = $context->browse()->get(
            '/me',
            headers: ['Authorization' => 'fixture-access-token'],
        );
        self::assertSame(200, $meResponse->status);
        self::assertSame('ok:fixture-access-token', $meResponse->content);
    }

    /**
     * @return iterable<string, array{?ChromeLifecycle}>
     */
    public static function nonLongLivedLifecycles(): iterable
    {
        yield 'omitted' => [null];
        yield 'ephemeral' => [ChromeLifecycle::Ephemeral];
        yield 'named_persistent' => [ChromeLifecycle::NamedPersistent];
    }

    #[DataProvider('nonLongLivedLifecycles')]
    public function testHeadfulTrueThrowsUnlessLongLived(?ChromeLifecycle $lifecycle): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('headful is only supported when Chrome lifecycle is long-lived.');

        $this->browsingContextFactory->open(
            ContextKey::fromString(
                'headful-forbidden-' . ($lifecycle->value ?? 'omitted'),
            ),
            new OpenOptions(headful: true, lifecycle: $lifecycle),
        );
    }

    public function testHeadfulTrueDoesNotThrowWhenLifecycleIsLongLived(): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('headful-long-lived'),
            new OpenOptions(headful: true, lifecycle: ChromeLifecycle::LongLived),
        );

        self::assertSame('headful-long-lived', $context->key()->value);
    }

    /**
     * @return iterable<string, array{OpenOptions}>
     */
    public static function nonLongLivedBrowseActOpens(): iterable
    {
        yield 'http_browser' => [new OpenOptions(transport: Transport::HttpBrowser)];
        yield 'http_client' => [new OpenOptions(transport: Transport::HttpClient)];
        yield 'ephemeral_chrome' => [new OpenOptions(transport: Transport::Chrome)];
        yield 'named_persistent' => [new OpenOptions(
            transport: Transport::Chrome,
            lifecycle: ChromeLifecycle::NamedPersistent,
        )];
    }

    #[DataProvider('nonLongLivedBrowseActOpens')]
    public function testEvaluateThrowsUnlessLongLived(OpenOptions $options): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('evaluate-forbidden-' . uniqid('', true)),
            $options,
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('evaluate is only supported when Chrome lifecycle is long-lived.');
        $context->browse()->evaluate('function () { return 1; }');
    }

    #[DataProvider('nonLongLivedBrowseActOpens')]
    public function testCdpSendThrowsUnlessLongLived(OpenOptions $options): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('cdp-forbidden-' . uniqid('', true)),
            $options,
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('cdpSend is only supported when Chrome lifecycle is long-lived.');
        $context->browse()->cdpSend('Browser.getVersion');
    }

    #[DataProvider('nonLongLivedBrowseActOpens')]
    public function testKeyboardThrowsUnlessLongLived(OpenOptions $options): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('keyboard-forbidden-' . uniqid('', true)),
            $options,
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('keyboard is only supported when Chrome lifecycle is long-lived.');
        $context->browse()->keyboard('Backspace');
    }

    #[DataProvider('nonLongLivedBrowseActOpens')]
    public function testWaitForNavigationThrowsUnlessLongLived(OpenOptions $options): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('wait-nav-forbidden-' . uniqid('', true)),
            $options,
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('waitForNavigation is only supported when Chrome lifecycle is long-lived.');
        $context->browse()->waitForNavigation();
    }

    #[DataProvider('nonLongLivedLifecycles')]
    public function testWaitUntilDisconnectThrowsUnlessLongLived(?ChromeLifecycle $lifecycle): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString(
                'wait-disconnect-forbidden-' . ($lifecycle->value ?? 'omitted'),
            ),
            new OpenOptions(lifecycle: $lifecycle),
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'waitUntilDisconnect is only supported when Chrome lifecycle is long-lived.',
        );
        $context->waitUntilDisconnect();
    }

    #[DataProvider('nonLongLivedLifecycles')]
    public function testCloseIsNoOpUnlessLongLived(?ChromeLifecycle $lifecycle): void
    {
        $context = $this->browsingContextFactory->open(
            ContextKey::fromString(
                'close-noop-' . ($lifecycle->value ?? 'omitted'),
            ),
            new OpenOptions(lifecycle: $lifecycle),
        );

        $context->close();
        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/page');

        self::assertSame(200, $response->status);
        self::assertStringContainsString('<h1>fixture</h1>', $response->content);
    }
}
