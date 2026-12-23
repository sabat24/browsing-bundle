<?php

declare(strict_types=1);

namespace sabat24\Browsing;

interface IdentityProvider
{
    public function getUserAgent(string $contextKey): ?string;

    public function saveUserAgent(string $contextKey, string $userAgent): void;
}
