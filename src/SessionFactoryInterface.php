<?php

declare(strict_types=1);

namespace sabat24\Browsing;

interface SessionFactoryInterface
{
    /**
     * @param array<string, string> $headers
     */
    public function open(
        SessionKey $key,
        ?Transport $transport = null,
        ?CookieProvider $cookies = null,
        array $headers = [],
        ?string $baseUrl = null,
    ): Session;
}
