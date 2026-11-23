<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\Session;

use sabat24\Browsing\Infrastructure\BotPrevention\BotPreventionDelayer;
use sabat24\Browsing\Infrastructure\Chrome\EphemeralChromeExecutor;
use sabat24\Browsing\Infrastructure\Http\SessionUrlResolver;
use sabat24\Browsing\Response;
use sabat24\Browsing\Scrape;

final readonly class ChromeScrape implements Scrape
{
    public function __construct(
        private ?string $baseUrl,
        private BotPreventionDelayer $delayer,
        private EphemeralChromeExecutor $chromeExecutor,
    ) {
    }

    public function captureNetwork(
        string $url,
        callable $keep,
        ?string $userAgent = null,
    ): Response {
        $this->delayer->delayBeforeRequest();
        $resolvedUrl = SessionUrlResolver::resolve($url, $this->baseUrl);

        return $this->chromeExecutor->captureNetwork($resolvedUrl, $keep, $userAgent);
    }
}
