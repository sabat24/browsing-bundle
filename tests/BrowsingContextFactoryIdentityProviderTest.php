<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use sabat24\Browsing\BrowsingContextFactory;
use sabat24\Browsing\ContextKey;
use sabat24\Browsing\FilesystemIdentityProvider;
use sabat24\Browsing\OpenOptions;
use sabat24\Browsing\Tests\Fixture\HttpFixtureServer;
use sabat24\Browsing\Tests\Support\InMemoryIdentityProvider;
use sabat24\Browsing\Transport;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[CoversClass(BrowsingContextFactory::class)]
final class BrowsingContextFactoryIdentityProviderTest extends KernelTestCase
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
    public function testBoundIdentityUserAgentIsSentAsHttpUserAgent(Transport $transport): void
    {
        $provider = new InMemoryIdentityProvider();
        $provider->saveUserAgent('identity-http-' . $transport->value, 'BoundIdentityAgent/1.0');

        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('identity-http-' . $transport->value),
            new OpenOptions(
                transport: $transport,
                identity: $provider,
            ),
        );
        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers');

        $decoded = json_decode($response->content, true);
        self::assertIsArray($decoded);
        self::assertSame('BoundIdentityAgent/1.0', $decoded['User-Agent'] ?? null);
    }

    public function testOmittedIdentityDoesNotLoadStoredUserAgent(): void
    {
        $provider = new InMemoryIdentityProvider();
        $provider->saveUserAgent('omit-identity', 'StoredIdentityAgent/1.0');

        $withIdentity = $this->browsingContextFactory->open(
            ContextKey::fromString('omit-identity'),
            new OpenOptions(identity: $provider),
        );
        $withDecoded = json_decode(
            $withIdentity->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers')->content,
            true,
        );
        self::assertIsArray($withDecoded);
        self::assertSame('StoredIdentityAgent/1.0', $withDecoded['User-Agent'] ?? null);

        $withoutIdentity = $this->browsingContextFactory->open(ContextKey::fromString('omit-identity'));
        $withoutDecoded = json_decode(
            $withoutIdentity->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers')->content,
            true,
        );
        self::assertIsArray($withoutDecoded);
        $omittedUserAgent = $withoutDecoded['User-Agent'] ?? '';
        self::assertIsString($omittedUserAgent);
        self::assertNotSame('StoredIdentityAgent/1.0', $omittedUserAgent);
        self::assertStringContainsString('Chrome/131', $omittedUserAgent);
    }

    public function testBoundIdentitySeedsYamlDefaultOnFirstRequestAndSticks(): void
    {
        $provider = new InMemoryIdentityProvider();
        $key = ContextKey::fromString('seed-identity');

        $first = $this->browsingContextFactory->open(
            $key,
            new OpenOptions(identity: $provider),
        );
        $firstDecoded = json_decode(
            $first->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers')->content,
            true,
        );
        self::assertIsArray($firstDecoded);
        $seeded = $firstDecoded['User-Agent'] ?? null;
        self::assertIsString($seeded);
        self::assertStringContainsString('Chrome/131', $seeded);
        self::assertSame($seeded, $provider->getUserAgent($key->value));
    }

    public function testFilesystemIdentitySticksAfterYamlUserAgentWouldHaveChanged(): void
    {
        $identityDir = sys_get_temp_dir() . '/browsing-identity-' . uniqid('', true);
        $key = ContextKey::fromString('filesystem-identity-stick');

        $firstKernel = new BotPreventionConfigKernel('test', true, [
            'identity_dir' => $identityDir,
            'http' => [
                'headers' => [
                    'User-Agent' => 'FirstYamlAgent/1.0',
                    'Accept' => 'text/html',
                ],
            ],
        ]);
        $firstKernel->boot();
        $firstFactory = $firstKernel->getContainer()->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $firstFactory);
        $firstIdentity = $firstKernel->getContainer()->get(FilesystemIdentityProvider::class);
        self::assertInstanceOf(FilesystemIdentityProvider::class, $firstIdentity);

        $firstDecoded = json_decode(
            $firstFactory->open(
                $key,
                new OpenOptions(identity: $firstIdentity),
            )->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers')->content,
            true,
        );
        self::assertIsArray($firstDecoded);
        self::assertSame('FirstYamlAgent/1.0', $firstDecoded['User-Agent'] ?? null);
        $firstKernel->shutdown();

        $secondKernel = new BotPreventionConfigKernel('test', true, [
            'identity_dir' => $identityDir,
            'http' => [
                'headers' => [
                    'User-Agent' => 'SecondYamlAgent/2.0',
                    'Accept' => 'text/html',
                ],
            ],
        ]);
        $secondKernel->boot();
        $secondFactory = $secondKernel->getContainer()->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $secondFactory);
        $secondIdentity = $secondKernel->getContainer()->get(FilesystemIdentityProvider::class);
        self::assertInstanceOf(FilesystemIdentityProvider::class, $secondIdentity);

        $secondDecoded = json_decode(
            $secondFactory->open(
                $key,
                new OpenOptions(identity: $secondIdentity),
            )->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers')->content,
            true,
        );
        self::assertIsArray($secondDecoded);
        self::assertSame('FirstYamlAgent/1.0', $secondDecoded['User-Agent'] ?? null);
        $secondKernel->shutdown();
    }

    public function testPerRequestUserAgentWinsAndDoesNotRewriteStore(): void
    {
        $provider = new InMemoryIdentityProvider();
        $provider->saveUserAgent('per-request-ua', 'StoredIdentityAgent/1.0');

        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('per-request-ua'),
            new OpenOptions(identity: $provider),
        );

        $overridden = json_decode(
            $context->browse()->get(
                HttpFixtureServer::baseUrl() . '/echo-headers',
                headers: ['User-Agent' => 'PerRequestAgent/9.0'],
            )->content,
            true,
        );
        self::assertIsArray($overridden);
        self::assertSame('PerRequestAgent/9.0', $overridden['User-Agent'] ?? null);
        self::assertSame('StoredIdentityAgent/1.0', $provider->getUserAgent('per-request-ua'));

        $followUp = json_decode(
            $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers')->content,
            true,
        );
        self::assertIsArray($followUp);
        self::assertSame('StoredIdentityAgent/1.0', $followUp['User-Agent'] ?? null);
    }

    public function testOpenOptionsUserAgentIsHttpUserAgentWhenIdentityOmittedAndIsNotPersisted(): void
    {
        $key = ContextKey::fromString('open-options-ua');
        $first = $this->browsingContextFactory->open(
            $key,
            new OpenOptions(userAgent: 'OpenOptionsAgent/1.0'),
        );
        $firstDecoded = json_decode(
            $first->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers')->content,
            true,
        );
        self::assertIsArray($firstDecoded);
        self::assertSame('OpenOptionsAgent/1.0', $firstDecoded['User-Agent'] ?? null);

        $second = $this->browsingContextFactory->open($key);
        $secondDecoded = json_decode(
            $second->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers')->content,
            true,
        );
        self::assertIsArray($secondDecoded);
        $secondUserAgent = $secondDecoded['User-Agent'] ?? '';
        self::assertIsString($secondUserAgent);
        self::assertNotSame('OpenOptionsAgent/1.0', $secondUserAgent);
        self::assertStringContainsString('Chrome/131', $secondUserAgent);
    }

    public function testBoundIdentityIgnoresOpenOptionsUserAgent(): void
    {
        $provider = new InMemoryIdentityProvider();
        $provider->saveUserAgent('bound-ignores-options-ua', 'BoundIdentityAgent/1.0');

        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('bound-ignores-options-ua'),
            new OpenOptions(
                identity: $provider,
                userAgent: 'OpenOptionsAgent/1.0',
            ),
        );
        $decoded = json_decode(
            $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers')->content,
            true,
        );
        self::assertIsArray($decoded);
        self::assertSame('BoundIdentityAgent/1.0', $decoded['User-Agent'] ?? null);
        self::assertSame('BoundIdentityAgent/1.0', $provider->getUserAgent('bound-ignores-options-ua'));
    }

    public function testClearDoesNotWipeIdentity(): void
    {
        $provider = new InMemoryIdentityProvider();
        $provider->saveUserAgent('clear-keeps-identity', 'BoundIdentityAgent/1.0');

        $context = $this->browsingContextFactory->open(
            ContextKey::fromString('clear-keeps-identity'),
            new OpenOptions(identity: $provider),
        );
        $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers');
        $context->clear();

        $decoded = json_decode(
            $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers')->content,
            true,
        );
        self::assertIsArray($decoded);
        self::assertSame('BoundIdentityAgent/1.0', $decoded['User-Agent'] ?? null);
        self::assertSame('BoundIdentityAgent/1.0', $provider->getUserAgent('clear-keeps-identity'));
    }
}
