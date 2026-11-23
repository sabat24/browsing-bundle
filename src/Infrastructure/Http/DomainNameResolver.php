<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\Http;

final class DomainNameResolver
{
    /**
     * @return list<string>
     */
    public static function getRelatedDomains(string $domain): array
    {
        $domains = [$domain];

        if (str_starts_with($domain, '.')) {
            return $domains;
        }

        $parts = explode('.', $domain);
        $partsCount = count($parts);

        for ($i = 1; $i < $partsCount - 1; $i++) {
            $domains[] = '.' . implode('.', array_slice($parts, $i));
        }

        return $domains;
    }
}
