<?php

declare(strict_types=1);

namespace sabat24\Browsing;

interface BrowsingContextFactoryInterface
{
    /**
     * @param array<string, string> $headers
     */
    public function open(
        ContextKey $key,
        ?Transport $transport = null,
        ?CookieProvider $cookies = null,
        array $headers = [],
        ?string $baseUrl = null,
    ): BrowsingContext;
}
