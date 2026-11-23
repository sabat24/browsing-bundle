<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use sabat24\Browsing\Cookie;
use sabat24\Browsing\CookieProvider;
use sabat24\Browsing\SessionFactory;
use sabat24\Browsing\SessionKey;
use sabat24\Browsing\Tests\Fixture\HttpFixtureServer;
use sabat24\Browsing\Tests\Support\InMemoryCookieProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\KernelInterface;

#[CoversClass(SessionFactory::class)]
final class SessionFactoryGlobalCookieProviderTest extends KernelTestCase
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
            'fixture_session',
            'global-bound',
            new \DateTimeImmutable('+1 hour'),
            '/',
            '127.0.0.1',
            false,
            false,
            'Lax',
        );
        $provider->saveCookiesByDomain('global-session', ['127.0.0.1' => [$cookie]]);

        $sessions = $container->get(SessionFactory::class);
        self::assertInstanceOf(SessionFactory::class, $sessions);

        $session = $sessions->open(SessionKey::fromString('global-session'));
        $response = $session->browse()->get(HttpFixtureServer::baseUrl() . '/echo-cookie');

        self::assertSame('global-bound', $response->content);
    }
}
