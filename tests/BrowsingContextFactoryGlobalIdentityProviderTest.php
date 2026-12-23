<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use Sabat24\Browsing\BrowsingContextFactory;
use Sabat24\Browsing\ContextKey;
use Sabat24\Browsing\IdentityProvider;
use Sabat24\Browsing\Tests\Fixture\HttpFixtureServer;
use Sabat24\Browsing\Tests\Support\InMemoryIdentityProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\KernelInterface;

#[CoversClass(BrowsingContextFactory::class)]
final class BrowsingContextFactoryGlobalIdentityProviderTest extends KernelTestCase
{
    /**
     * @param array<string, mixed> $options
     */
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new GlobalIdentityProviderKernel('test', true);
    }

    public function testOpenWithoutIdentityUsesGloballyBoundProvider(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $provider = $container->get(IdentityProvider::class);
        self::assertInstanceOf(InMemoryIdentityProvider::class, $provider);
        $provider->saveUserAgent('global-identity', 'GlobalBoundAgent/1.0');

        $browsingContextFactory = $container->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);

        $context = $browsingContextFactory->open(ContextKey::fromString('global-identity'));
        $decoded = json_decode(
            $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-headers')->content,
            true,
        );
        self::assertIsArray($decoded);
        self::assertSame('GlobalBoundAgent/1.0', $decoded['User-Agent'] ?? null);
    }
}
