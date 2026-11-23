<?php

declare(strict_types=1);

namespace sabat24\Browsing;

interface CookieProvider
{
    /**
     * @return list<Cookie>
     */
    public function getCookies(string $sessionKey, string $domain): array;

    /**
     * @param array<string, list<Cookie>> $cookiesByDomain
     */
    public function saveCookiesByDomain(string $sessionKey, array $cookiesByDomain): void;

    public function clearCookies(string $sessionKey, ?string $domain = null): void;
}
