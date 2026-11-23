<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\Http;

use sabat24\Browsing\Cookie;
use sabat24\Browsing\CookieProvider;
use sabat24\Browsing\Infrastructure\Cookie\CookieMapper;
use Symfony\Component\BrowserKit\CookieJar;

final class SessionCookieSynchronizer
{
    public function restore(CookieProvider $provider, string $sessionKey, string $domain, CookieJar $jar): void
    {
        $cookies = $provider->getCookies($sessionKey, $domain);

        foreach ($cookies as $cookie) {
            $jar->set(CookieMapper::toBrowserKit($cookie));
        }
    }

    public function persist(CookieProvider $provider, string $sessionKey, string $domain, CookieJar $jar): void
    {
        /** @var array<string, list<Cookie>> $cookiesByDomain */
        $cookiesByDomain = [];

        foreach ($jar->all() as $cookie) {
            $cookieDomain = $cookie->getDomain() !== '' ? $cookie->getDomain() : $domain;
            $cookiesByDomain[$cookieDomain][] = CookieMapper::fromBrowserKit($cookie, $domain);
        }

        if ($cookiesByDomain !== []) {
            $provider->saveCookiesByDomain($sessionKey, $cookiesByDomain);
        }
    }

    /**
     * @return list<Cookie>
     */
    public function mapJarCookies(CookieJar $jar, string $fallbackDomain): array
    {
        $cookies = [];
        foreach ($jar->all() as $cookie) {
            $cookies[] = CookieMapper::fromBrowserKit($cookie, $fallbackDomain);
        }

        return $cookies;
    }
}
