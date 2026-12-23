<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\Chrome;

final class ChromeBinaryResolver
{
    /**
     * @return list<string>
     */
    public static function candidatePaths(?string $configuredBinary = null): array
    {
        $fromEnv = getenv('CHROME_PATH');
        $envPath = is_string($fromEnv) && $fromEnv !== '' ? $fromEnv : null;

        $configured = is_string($configuredBinary) && $configuredBinary !== '' ? $configuredBinary : null;

        return array_values(array_filter([
            $configured,
            $envPath,
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
            '/opt/chrome/browser-linux',
        ]));
    }

    public static function resolve(?string $configuredBinary = null): string
    {
        foreach (self::candidatePaths($configuredBinary) as $path) {
            if (is_executable($path)) {
                return $path;
            }
        }

        throw new \RuntimeException(sprintf(
            'Chrome binary not found. Set CHROME_PATH or install Chromium. Tried: %s',
            implode(', ', self::candidatePaths($configuredBinary)),
        ));
    }
}
