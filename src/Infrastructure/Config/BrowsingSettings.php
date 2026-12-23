<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\Config;

final readonly class BrowsingSettings
{
    private const string DEFAULT_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 '
        . '(KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    /**
     * @param array<string, string> $httpHeaders
     */
    public function __construct(
        private int $delayMinMs,
        private int $delayMaxMs,
        private int $chromeCooldownMs,
        private int $httpTimeout,
        private int $httpMaxRedirects,
        private bool $httpVerifyPeer,
        private array $httpHeaders,
        private ?string $chromeBinary,
        private bool $chromeHeadless,
        private int $chromeTimeoutMs,
        private string $chromeProfilesDir,
    ) {
    }

    public function delayMinMs(): int
    {
        return $this->delayMinMs;
    }

    public function delayMaxMs(): int
    {
        return $this->delayMaxMs;
    }

    public function chromeCooldownMs(): int
    {
        return $this->chromeCooldownMs;
    }

    public function httpTimeout(): int
    {
        return $this->httpTimeout;
    }

    public function httpMaxRedirects(): int
    {
        return $this->httpMaxRedirects;
    }

    public function httpVerifyPeer(): bool
    {
        return $this->httpVerifyPeer;
    }

    /**
     * @return array<string, string>
     */
    public function httpHeaders(): array
    {
        return $this->httpHeaders;
    }

    public function defaultUserAgent(): string
    {
        return $this->httpHeaders['User-Agent'] ?? self::DEFAULT_USER_AGENT;
    }

    public function chromeBinary(): ?string
    {
        return $this->chromeBinary;
    }

    public function chromeHeadless(): bool
    {
        return $this->chromeHeadless;
    }

    public function chromeTimeoutMs(): int
    {
        return $this->chromeTimeoutMs;
    }

    public function chromeProfilesDir(): string
    {
        return $this->chromeProfilesDir;
    }

    public function randomDelayMs(): int
    {
        if ($this->delayMaxMs <= $this->delayMinMs) {
            return $this->delayMinMs;
        }

        return random_int($this->delayMinMs, $this->delayMaxMs);
    }

    /**
     * @return array<string, mixed>
     */
    public function httpClientOptions(): array
    {
        return [
            'headers' => $this->httpHeaders,
            'timeout' => $this->httpTimeout,
            'max_redirects' => $this->httpMaxRedirects,
            'verify_peer' => $this->httpVerifyPeer,
            'verify_host' => $this->httpVerifyPeer,
        ];
    }
}
