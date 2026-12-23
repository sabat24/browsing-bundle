<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\Context;

use Sabat24\Browsing\ChromeLifecycle;
use Sabat24\Browsing\Infrastructure\BotPrevention\BotPreventionDelayer;
use Sabat24\Browsing\Infrastructure\Chrome\EphemeralChromeExecutor;
use Sabat24\Browsing\Infrastructure\Http\UrlResolver;
use Sabat24\Browsing\Infrastructure\Identity\ContextUserAgent;
use Sabat24\Browsing\Response;
use Sabat24\Browsing\Scrape;

final readonly class ChromeScrape implements Scrape
{
    public function __construct(
        private ?string $baseUrl,
        private BotPreventionDelayer $delayer,
        private EphemeralChromeExecutor $chromeExecutor,
        private ChromeLifecycle $lifecycle,
        private ContextUserAgent $contextUserAgent,
    ) {
    }

    public function captureNetwork(
        string $url,
        callable $keep,
        ?string $userAgent = null,
    ): Response {
        if ($this->lifecycle !== ChromeLifecycle::Ephemeral) {
            throw new \InvalidArgumentException(
                'captureNetwork is only supported when Chrome lifecycle is ephemeral.',
            );
        }

        $this->delayer->delayBeforeRequest();
        $resolvedUrl = UrlResolver::resolve($url, $this->baseUrl);

        return $this->chromeExecutor->captureNetwork(
            $resolvedUrl,
            $keep,
            $this->contextUserAgent->resolve($userAgent),
        );
    }
}
