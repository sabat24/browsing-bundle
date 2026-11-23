<?php

declare(strict_types=1);

namespace sabat24\Browsing;

interface Session
{
    public function key(): SessionKey;

    public function browse(): Browse;

    public function scrape(): Scrape;

    public function clear(?string $domain = null): void;
}
