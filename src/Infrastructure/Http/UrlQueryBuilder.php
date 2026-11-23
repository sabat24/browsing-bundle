<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\Http;

final class UrlQueryBuilder
{
    /**
     * @param array<array-key, mixed> $queryParams
     */
    public static function buildUrlWithQueryParams(string $url, array $queryParams): string
    {
        if ($queryParams === []) {
            return rtrim($url, '?');
        }

        $query = parse_url($url, PHP_URL_QUERY);
        $existingQuery = [];
        if (!empty($query)) {
            parse_str($query, $existingQuery);
        }

        $mergedParams = array_merge($existingQuery, $queryParams);
        $baseUrl = !empty($query)
            ? substr($url, 0, (int) strpos($url, '?'))
            : rtrim($url, '?');

        return $baseUrl . '?' . http_build_query($mergedParams);
    }
}
