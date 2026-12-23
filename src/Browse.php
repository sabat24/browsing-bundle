<?php

declare(strict_types=1);

namespace Sabat24\Browsing;

interface Browse
{
    /**
     * @param array<array-key, mixed> $query
     * @param array<string, string>   $headers
     */
    public function get(
        string $url,
        array $query = [],
        array $headers = [],
        ?Transport $transport = null,
        ?string $userAgent = null,
    ): Response;

    /**
     * @param array<string, string> $headers
     */
    public function post(
        string $url,
        ?string $body = null,
        array $headers = [],
        ?Transport $transport = null,
    ): Response;

    public function request(
        Request $request,
        ?Transport $transport = null,
        ?string $userAgent = null,
    ): Response;

    /**
     * @param list<mixed> $arguments
     */
    public function evaluate(string $script, array $arguments = []): mixed;

    /**
     * @param array<string, mixed> $params
     */
    public function cdpSend(string $method, array $params = []): mixed;

    public function keyboard(string $keys): void;

    public function waitForNavigation(): void;
}
