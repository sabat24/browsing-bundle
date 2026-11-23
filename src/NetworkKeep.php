<?php

declare(strict_types=1);

namespace sabat24\Browsing;

use Closure;

/** Reusable keep predicates. Apps may also pass a Closure. */
final class NetworkKeep
{
    /**
     * @return Closure(string): bool
     */
    public static function contains(string $needle): Closure
    {
        return static fn (string $url): bool => str_contains($url, $needle);
    }
}
