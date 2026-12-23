<?php

declare(strict_types=1);

namespace Sabat24\Browsing;

final readonly class FilesystemIdentityProvider implements IdentityProvider
{
    public function __construct(
        private string $storageDir,
    ) {
    }

    public function getUserAgent(string $contextKey): ?string
    {
        $path = $this->filePath($contextKey);
        if (!is_file($path)) {
            return null;
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            return null;
        }

        $decoded = json_decode($contents, true);
        if (!is_array($decoded)) {
            return null;
        }

        $userAgent = $decoded['userAgent'] ?? null;
        if (!is_string($userAgent) || $userAgent === '') {
            return null;
        }

        return $userAgent;
    }

    public function saveUserAgent(string $contextKey, string $userAgent): void
    {
        if (!is_dir($this->storageDir) && !mkdir($this->storageDir, 0775, true) && !is_dir($this->storageDir)) {
            throw new \RuntimeException(sprintf('Cannot create identity directory "%s".', $this->storageDir));
        }

        $encoded = json_encode(['userAgent' => $userAgent], JSON_THROW_ON_ERROR);
        $path = $this->filePath($contextKey);
        if (file_put_contents($path, $encoded) === false) {
            throw new \RuntimeException(sprintf('Cannot write identity to "%s".', $path));
        }
    }

    private function filePath(string $contextKey): string
    {
        return rtrim($this->storageDir, '/') . '/' . $this->sanitizeKey($contextKey) . '.json';
    }

    private function sanitizeKey(string $value): string
    {
        return preg_replace('/[^a-zA-Z0-9._-]+/', '_', $value) ?? 'invalid';
    }
}
