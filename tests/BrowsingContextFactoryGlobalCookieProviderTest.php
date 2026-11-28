<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use sabat24\Browsing\BrowsingContextFactory;
use sabat24\Browsing\ContextKey;
use sabat24\Browsing\Cookie;
use sabat24\Browsing\CookieProvider;
use sabat24\Browsing\Tests\Fixture\HttpFixtureServer;
use sabat24\Browsing\Tests\Support\InMemoryCookieProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\KernelInterface;

#[CoversClass(BrowsingContextFactory::class)]
final class BrowsingContextFactoryGlobalCookieProviderTest extends KernelTestCase
{
    /**
     * @param array<string, mixed> $options
     */
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new GlobalCookieProviderKernel('test', true);
    }

    public function testOpenWithoutCookiesUsesGloballyBoundProvider(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $provider = $container->get(CookieProvider::class);
        self::assertInstanceOf(InMemoryCookieProvider::class, $provider);

        $cookie = new Cookie(
            'fixture_context',
            'global-bound',
            new \DateTimeImmutable('+1 hour'),
            '/',
            '127.0.0.1',
            false,
            false,
            'Lax',
        );
        $provider->saveCookiesByDomain('global-context', ['127.0.0.1' => [$cookie]]);

        $browsingContextFactory = $container->get(BrowsingContextFactory::class);
        self::assertInstanceOf(BrowsingContextFactory::class, $browsingContextFactory);

        $context = $browsingContextFactory->open(ContextKey::fromString('global-context'));
        $response = $context->browse()->get(HttpFixtureServer::baseUrl() . '/echo-cookie');

        self::assertSame('global-bound', $response->content);
    }
}
