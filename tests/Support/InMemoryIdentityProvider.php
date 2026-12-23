<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests\Support;

use sabat24\Browsing\IdentityProvider;

final class InMemoryIdentityProvider implements IdentityProvider
{
    /**
     * @var array<string, string>
     */
    private array $userAgents = [];

    public function getUserAgent(string $contextKey): ?string
    {
        return $this->userAgents[$contextKey] ?? null;
    }

    public function saveUserAgent(string $contextKey, string $userAgent): void
    {
        $this->userAgents[$contextKey] = $userAgent;
    }
}
