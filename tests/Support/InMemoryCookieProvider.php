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
    public function getCookies(string $contextKey, string $domain): array
    {
        $cookies = [];

        foreach (DomainNameResolver::getRelatedDomains($domain) as $relatedDomain) {
            foreach ($this->store[$contextKey][$relatedDomain] ?? [] as $cookie) {
                $cookies[] = $cookie;
            }
        }

        return $cookies;
    }

    /**
     * @param array<string, list<Cookie>> $cookiesByDomain
     */
    public function saveCookiesByDomain(string $contextKey, array $cookiesByDomain): void
    {
        foreach ($cookiesByDomain as $domain => $cookies) {
            $this->store[$contextKey][$domain] = $cookies;
        }
    }

    public function clearCookies(string $contextKey, ?string $domain = null): void
    {
        if ($domain === null) {
            unset($this->store[$contextKey]);

            return;
        }

        unset($this->store[$contextKey][$domain]);
    }

    public function hasDomain(string $contextKey, string $domain): bool
    {
        return isset($this->store[$contextKey][$domain]);
    }
}
