<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\Cookie;

use sabat24\Browsing\Cookie;
use sabat24\Browsing\CookieProvider;
use sabat24\Browsing\Infrastructure\Http\DomainNameResolver;

final readonly class FilesystemCookieProvider implements CookieProvider
{
    public function __construct(
        private string $storageDir,
    ) {
    }

    /**
     * @return list<Cookie>
     */
    public function getCookies(string $sessionKey, string $domain): array
    {
        $allCookies = [];

        foreach (DomainNameResolver::getRelatedDomains($domain) as $relatedDomain) {
            $path = $this->domainFilePath($sessionKey, $relatedDomain);
            if (!is_file($path)) {
                continue;
            }

            $contents = file_get_contents($path);
            if ($contents === false) {
                continue;
            }

            $decoded = json_decode($contents, true);
            if (!is_array($decoded)) {
                continue;
            }

            foreach ($decoded as $row) {
                if (!is_array($row)) {
                    continue;
                }

                /** @var array<string, mixed> $row */
                $allCookies[] = CookieMapper::fromStorageArray($row);
            }
        }

        return $allCookies;
    }

    /**
     * @param array<string, list<Cookie>> $cookiesByDomain
     */
    public function saveCookiesByDomain(string $sessionKey, array $cookiesByDomain): void
    {
        foreach ($cookiesByDomain as $domain => $cookies) {
            $sessionDir = $this->sessionDir($sessionKey);
            if (!is_dir($sessionDir) && !mkdir($sessionDir, 0775, true) && !is_dir($sessionDir)) {
                throw new \RuntimeException(sprintf('Cannot create cookie directory "%s".', $sessionDir));
            }

            $payload = array_map(
                CookieMapper::toStorageArray(...),
                $cookies,
            );

            $encoded = json_encode($payload, JSON_THROW_ON_ERROR);
            $path = $this->domainFilePath($sessionKey, $domain);
            if (file_put_contents($path, $encoded) === false) {
                throw new \RuntimeException(sprintf('Cannot write cookies to "%s".', $path));
            }
        }
    }

    public function clearCookies(string $sessionKey, ?string $domain = null): void
    {
        if ($domain === null) {
            $sessionDir = $this->sessionDir($sessionKey);
            if (!is_dir($sessionDir)) {
                return;
            }

            $this->removeDirectory($sessionDir);

            return;
        }

        $path = $this->domainFilePath($sessionKey, $domain);
        if (is_file($path)) {
            unlink($path);
        }
    }

    private function sessionDir(string $sessionKey): string
    {
        return $this->storageDir . '/' . $this->sanitizeKey($sessionKey);
    }

    private function domainFilePath(string $sessionKey, string $domain): string
    {
        return $this->sessionDir($sessionKey) . '/' . $this->sanitizeKey($domain) . '.json';
    }

    private function sanitizeKey(string $value): string
    {
        return preg_replace('/[^a-zA-Z0-9._-]+/', '_', $value) ?? 'invalid';
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . '/' . $item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($directory);
    }
}
