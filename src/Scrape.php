<?php

declare(strict_types=1);

namespace sabat24\Browsing;

interface Scrape
{
    /**
     * Chrome GET of $url, wait-for-navigation, return the first network body
     * whose URL passes $keep. Content is that body, not the page HTML.
     * Only matching bodies are fetched. Cookieless. Ephemeral profile, closed
     * before return. $keep is required.
     *
     * @param callable(string): bool $keep
     */
    public function captureNetwork(
        string $url,
        callable $keep,
        ?string $userAgent = null,
    ): Response;
}
