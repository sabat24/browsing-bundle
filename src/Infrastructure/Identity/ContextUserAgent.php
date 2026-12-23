<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\Identity;

use Sabat24\Browsing\IdentityProvider;
use Sabat24\Browsing\Infrastructure\Config\BrowsingSettings;

final readonly class ContextUserAgent
{
    public function __construct(
        private ?IdentityProvider $identityProvider,
        private ?string $openOptionsUserAgent,
        private BrowsingSettings $settings,
        private string $contextKey,
    ) {
    }

    /**
     * @param array<string, string> $headers
     *
     * @return array<string, string>
     */
    public function applyToHeaders(array $headers): array
    {
        $this->ensureSeeded();

        $userAgent = $this->contextUserAgent();
        if ($userAgent !== null) {
            $headers['User-Agent'] = $userAgent;
        }

        return $headers;
    }

    public function resolve(?string $perRequestUserAgent): string
    {
        $this->ensureSeeded();

        if ($perRequestUserAgent !== null) {
            return $perRequestUserAgent;
        }

        return $this->contextUserAgent() ?? $this->settings->defaultUserAgent();
    }

    private function contextUserAgent(): ?string
    {
        if ($this->identityProvider !== null) {
            return $this->identityProvider->getUserAgent($this->contextKey);
        }

        return $this->openOptionsUserAgent;
    }

    private function ensureSeeded(): void
    {
        if ($this->identityProvider === null) {
            return;
        }

        if ($this->identityProvider->getUserAgent($this->contextKey) !== null) {
            return;
        }

        $this->identityProvider->saveUserAgent($this->contextKey, $this->settings->defaultUserAgent());
    }
}
