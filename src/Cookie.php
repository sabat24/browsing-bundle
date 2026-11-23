<?php

declare(strict_types=1);

namespace sabat24\Browsing;

final readonly class Cookie
{
    public function __construct(
        public string $name,
        public string $value,
        public ?\DateTimeImmutable $expiresAt,
        public string $path,
        public string $domain,
        public bool $secure,
        public bool $httpOnly,
        public ?string $sameSite,
    ) {
    }
}
