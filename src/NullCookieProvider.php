<?php

declare(strict_types=1);

namespace Sabat24\Browsing;

final readonly class NullCookieProvider implements CookieProvider
{
    /**
     * @return list<Cookie>
     */
    public function getCookies(string $contextKey, string $domain): array
    {
        return [];
    }

    /**
     * @param array<string, list<Cookie>> $cookiesByDomain
     */
    public function saveCookiesByDomain(string $contextKey, array $cookiesByDomain): void
    {
    }

    public function clearCookies(string $contextKey, ?string $domain = null): void
    {
    }
}
