<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use sabat24\Browsing\BrowsingContextFactory;
use sabat24\Browsing\ContextKey;
use sabat24\Browsing\Infrastructure\BotPrevention\MillisecondsSleeper;
use sabat24\Browsing\NetworkKeep;
use sabat24\Browsing\Tests\Fixture\HttpFixtureServer;
use sabat24\Browsing\Tests\Support\ChromeTestRequirements;
use sabat24\Browsing\Tests\Support\RecordingMillisecondsSleeper;
use sabat24\Browsing\Transport;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

#[CoversClass(BrowsingContextFactory::class)]
final class BrowsingContextFactoryBotPreventionTest extends KernelTestCase
{
    /**
     * @param array<string, mixed> $options
     */
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new ExtensionDefaultsKernel('test', true);
    }

    public function testBootsWithExtensionDefaultsAndNoForcedDelay(): void
    {
        self::bootKernel();
        $browsingContextFactory = self::getContainer()->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);

        $context = $browsingContextFactory->open(ContextKey::fromString('default-delay-zero'));
        $url = HttpFixtureServer::baseUrl() . '/page';

        $start = microtime(true);
        $response = $context->browse()->get($url);
        $elapsedMs = (microtime(true) - $start) * 1000;

        self::assertSame(200, $response->status);
        self::assertLessThan(200, $elapsedMs);
    }

    public function testConfiguredDelaySlowsHttpGet(): void
    {
        $kernel = new BotPreventionConfigKernel('test', true, [
            'bot_prevention' => [
                'delay_min_ms' => 80,
                'delay_max_ms' => 80,
            ],
        ]);
        $kernel->boot();
        $browsingContextFactory = $kernel->getContainer()->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);

        $context = $browsingContextFactory->open(ContextKey::fromString('delay-configured'));
        $url = HttpFixtureServer::baseUrl() . '/page';

        $start = microtime(true);
        $response = $context->browse()->get($url);
        $elapsedMs = (microtime(true) - $start) * 1000;

        self::assertSame(200, $response->status);
        self::assertGreaterThanOrEqual(80, $elapsedMs);

        $kernel->shutdown();
    }

    public function testHttpDefaultHeadersFromExtension(): void
    {
        self::bootKernel();
        $browsingContextFactory = self::getContainer()->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);

        $context = $browsingContextFactory->open(
            ContextKey::fromString('http-default-headers'),
            transport: Transport::HttpClient,
        );
        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers');

        $decoded = json_decode($response->content, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $userAgent = $decoded['User-Agent'] ?? '';
        self::assertIsString($userAgent);
        self::assertStringContainsString('Chrome/131', $userAgent);
        self::assertSame(
            'text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8',
            $decoded['Accept'] ?? null,
        );
    }

    public function testHttpHeadersOverrideViaYaml(): void
    {
        $kernel = new BotPreventionConfigKernel('test', true, [
            'http' => [
                'headers' => [
                    'User-Agent' => 'Browsing-Yaml-Override/2.0',
                    'Accept' => 'application/custom+json',
                ],
            ],
        ]);
        $kernel->boot();
        $browsingContextFactory = $kernel->getContainer()->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);

        $context = $browsingContextFactory->open(ContextKey::fromString('http-yaml-headers'));
        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers');
        $decoded = json_decode($response->content, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        self::assertSame('Browsing-Yaml-Override/2.0', $decoded['User-Agent'] ?? null);
        self::assertSame('application/custom+json', $decoded['Accept'] ?? null);

        $kernel->shutdown();
    }

    public function testHttpTimeoutFromYamlThrowsOnSlowFixture(): void
    {
        $kernel = new BotPreventionConfigKernel('test', true, [
            'http' => [
                'timeout' => 1,
            ],
        ]);
        $kernel->boot();
        $browsingContextFactory = $kernel->getContainer()->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);

        $context = $browsingContextFactory->open(
            ContextKey::fromString('http-timeout'),
            transport: Transport::HttpClient,
        );
        $this->expectException(TransportExceptionInterface::class);
        $context->browse()->get(HttpFixtureServer::baseUrl() . '/slow');

        $kernel->shutdown();
    }

    public function testHttpMaxRedirectsFromYamlStopsRedirectChain(): void
    {
        $kernel = new BotPreventionConfigKernel('test', true, [
            'http' => [
                'max_redirects' => 1,
            ],
        ]);
        $kernel->boot();
        $browsingContextFactory = $kernel->getContainer()->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);

        $context = $browsingContextFactory->open(
            ContextKey::fromString('http-redirects'),
            transport: Transport::HttpClient,
        );
        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/redirect-a');

        self::assertSame(302, $response->status);
        self::assertStringContainsString('/redirect-b', $response->url);

        $kernel->shutdown();
    }

    #[Group('chrome')]
    public function testChromeGetPerformsPostNavigationScroll(): void
    {
        ChromeTestRequirements::requireChromeOrSkip($this);
        self::bootKernel();
        $browsingContextFactory = self::getContainer()->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);

        $context = $browsingContextFactory->open(
            ContextKey::fromString('chrome-scroll'),
            transport: Transport::Chrome,
        );
        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/scroll-page');

        self::assertStringContainsString('data-browsing-scroll-y="', $response->content);
        self::assertDoesNotMatchRegularExpression('/data-browsing-scroll-y="0"/', $response->content);
    }

    #[Group('chrome')]
    public function testChromeDefaultUserAgentMatchesHttpBundleDefault(): void
    {
        ChromeTestRequirements::requireChromeOrSkip($this);
        self::bootKernel();
        $browsingContextFactory = self::getContainer()->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);

        $context = $browsingContextFactory->open(
            ContextKey::fromString('chrome-default-ua'),
            transport: Transport::Chrome,
        );
        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-ua');

        self::assertStringContainsString('Chrome/131', $response->content);
    }

    #[Group('chrome')]
    public function testChromeCooldownAfterCloseIsConfigurable(): void
    {
        ChromeTestRequirements::requireChromeOrSkip($this);
        $kernel = new BotPreventionConfigKernel('test', true, [
            'bot_prevention' => [
                'chrome_cooldown_ms' => 80,
            ],
        ], recordingSleeper: true);
        $kernel->boot();

        $sleeper = $kernel->getContainer()->get(MillisecondsSleeper::class);
        self::assertInstanceOf(RecordingMillisecondsSleeper::class, $sleeper);

        $browsingContextFactory = $kernel->getContainer()->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);

        $context = $browsingContextFactory->open(
            ContextKey::fromString('chrome-cooldown'),
            transport: Transport::Chrome,
        );
        $context->browse()->get(HttpFixtureServer::baseUrl() . '/page');

        self::assertContains(80, $sleeper->recorded);

        $sleeper->recorded = [];
        $context->scrape()->captureNetwork(
            HttpFixtureServer::baseUrl() . '/xhr-page',
            NetworkKeep::contains('/xhr/primary'),
        );

        self::assertContains(80, $sleeper->recorded);

        $kernel->shutdown();
    }
}
