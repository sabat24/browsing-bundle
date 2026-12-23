<?php

declare(strict_types=1);

namespace Sabat24\Browsing;

interface CookieProvider
{
    /**
     * @return list<Cookie>
     */
    public function getCookies(string $contextKey, string $domain): array;

    /**
     * @param array<string, list<Cookie>> $cookiesByDomain
     */
    public function saveCookiesByDomain(string $contextKey, array $cookiesByDomain): void;

    public function clearCookies(string $contextKey, ?string $domain = null): void;
}
