<?php

declare(strict_types=1);

namespace Sabat24\Browsing;

final readonly class Request
{
    /**
     * @param array<array-key, mixed> $query
     * @param array<string, string>   $headers
     */
    public function __construct(
        public string $method,
        public string $url,
        public array $query = [],
        public array $headers = [],
        public ?string $body = null,
    ) {
    }

    /**
     * @param array<array-key, mixed> $query
     * @param array<string, string>   $headers
     */
    public static function get(string $url, array $query = [], array $headers = []): self
    {
        return new self('GET', $url, $query, $headers);
    }

    /**
     * @param array<string, string> $headers
     */
    public static function post(string $url, ?string $body = null, array $headers = []): self
    {
        return new self('POST', $url, [], $headers, $body);
    }
}
