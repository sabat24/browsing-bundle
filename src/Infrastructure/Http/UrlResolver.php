<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\Http;

final class UrlResolver
{
    public static function resolve(string $url, ?string $baseUrl): string
    {
        if (parse_url($url, PHP_URL_SCHEME) !== null) {
            return $url;
        }

        if ($baseUrl === null) {
            throw new \InvalidArgumentException('Relative URL requires a Base URL on the BrowsingContext.');
        }

        return rtrim($baseUrl, '/') . '/' . ltrim($url, '/');
    }

    public static function extractHost(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            throw new \InvalidArgumentException(sprintf('Cannot resolve host from URL "%s".', $url));
        }

        return $host;
    }
}
