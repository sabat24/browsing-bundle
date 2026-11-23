<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\Chrome;

final class ChromeBinaryResolver
{
    /**
     * @return list<string>
     */
    public static function candidatePaths(): array
    {
        $fromEnv = getenv('CHROME_PATH');
        $envPath = is_string($fromEnv) && $fromEnv !== '' ? $fromEnv : null;

        return array_values(array_filter([
            $envPath,
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
            '/opt/chrome/browser-linux',
        ]));
    }

    public static function resolve(): string
    {
        foreach (self::candidatePaths() as $path) {
            if (is_executable($path)) {
                return $path;
            }
        }

        throw new \RuntimeException(sprintf(
            'Chrome binary not found. Set CHROME_PATH or install Chromium. Tried: %s',
            implode(', ', self::candidatePaths()),
        ));
    }
}
