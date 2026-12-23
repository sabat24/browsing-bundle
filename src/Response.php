<?php

declare(strict_types=1);

namespace Sabat24\Browsing;

final readonly class Response
{
    /**
     * @param list<Cookie> $cookies
     */
    public function __construct(
        public int $status,
        public string $url,
        public string $content,
        public array $cookies,
    ) {
    }
}
