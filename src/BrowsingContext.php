<?php

declare(strict_types=1);

namespace Sabat24\Browsing;

interface BrowsingContext
{
    public function key(): ContextKey;

    public function browse(): Browse;

    public function scrape(): Scrape;

    public function clear(?string $domain = null): void;

    public function waitUntilDisconnect(): void;

    public function close(): void;
}
