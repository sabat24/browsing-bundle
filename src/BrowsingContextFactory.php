<?php

declare(strict_types=1);

namespace sabat24\Browsing;

use sabat24\Browsing\Infrastructure\BotPrevention\BotPreventionDelayer;
use sabat24\Browsing\Infrastructure\Chrome\EphemeralChromeExecutor;
use sabat24\Browsing\Infrastructure\Config\BrowsingSettings;
use sabat24\Browsing\Infrastructure\Context\HttpBrowsingContext;

final readonly class BrowsingContextFactory implements BrowsingContextFactoryInterface
{
    public function __construct(
        private CookieProvider $defaultCookieProvider,
        private BrowsingSettings $settings,
        private BotPreventionDelayer $delayer,
        private EphemeralChromeExecutor $chromeExecutor,
    ) {
    }

    /**
     * @param array<string, string> $headers
     */
    public function open(
        ContextKey $key,
        ?Transport $transport = null,
        ?CookieProvider $cookies = null,
        array $headers = [],
        ?string $baseUrl = null,
    ): BrowsingContext {
        $defaultTransport = $transport ?? Transport::HttpBrowser;

        $cookieProvider = $cookies ?? $this->defaultCookieProvider;

        return new HttpBrowsingContext(
            $key,
            $defaultTransport,
            $cookieProvider,
            $headers,
            $baseUrl,
            $this->settings,
            $this->delayer,
            $this->chromeExecutor,
        );
    }
}
