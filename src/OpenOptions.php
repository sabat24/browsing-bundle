<?php

declare(strict_types=1);

namespace Sabat24\Browsing;

final readonly class OpenOptions
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public ?Transport $transport = null,
        public ?CookieProvider $cookies = null,
        public array $headers = [],
        public ?string $baseUrl = null,
        public ?ChromeLifecycle $lifecycle = null,
        public ?IdentityProvider $identity = null,
        public bool $headful = false,
        public ?string $userAgent = null,
    ) {
    }
}
