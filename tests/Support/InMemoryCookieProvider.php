<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests\Support;

use sabat24\Browsing\Cookie;
use sabat24\Browsing\CookieProvider;
use sabat24\Browsing\Infrastructure\Http\DomainNameResolver;

final class InMemoryCookieProvider implements CookieProvider
{
    /**
     * @var array<string, array<string, list<Cookie>>>
     */
    private array $store = [];

    /**
     * @return list<Cookie>
     */
    public function getCookies(string $sessionKey, string $domain): array
    {
        $cookies = [];

        foreach (DomainNameResolver::getRelatedDomains($domain) as $relatedDomain) {
            foreach ($this->store[$sessionKey][$relatedDomain] ?? [] as $cookie) {
                $cookies[] = $cookie;
            }
        }

        return $cookies;
    }

    /**
     * @param array<string, list<Cookie>> $cookiesByDomain
     */
    public function saveCookiesByDomain(string $sessionKey, array $cookiesByDomain): void
    {
        foreach ($cookiesByDomain as $domain => $cookies) {
            $this->store[$sessionKey][$domain] = $cookies;
        }
    }

    public function clearCookies(string $sessionKey, ?string $domain = null): void
    {
        if ($domain === null) {
            unset($this->store[$sessionKey]);

            return;
        }

        unset($this->store[$sessionKey][$domain]);
    }

    public function hasDomain(string $sessionKey, string $domain): bool
    {
        return isset($this->store[$sessionKey][$domain]);
    }
}
