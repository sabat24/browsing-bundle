<?php

declare(strict_types=1);

namespace sabat24\Browsing;

use sabat24\Browsing\Infrastructure\BotPrevention\BotPreventionDelayer;
use sabat24\Browsing\Infrastructure\Chrome\EphemeralChromeExecutor;
use sabat24\Browsing\Infrastructure\Config\BrowsingSettings;
use sabat24\Browsing\Infrastructure\Session\HttpSession;

final readonly class SessionFactory implements SessionFactoryInterface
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
        SessionKey $key,
        ?Transport $transport = null,
        ?CookieProvider $cookies = null,
        array $headers = [],
        ?string $baseUrl = null,
    ): Session {
        $sessionTransport = $transport ?? Transport::HttpBrowser;

        $cookieProvider = $cookies ?? $this->defaultCookieProvider;

        return new HttpSession(
            $key,
            $sessionTransport,
            $cookieProvider,
            $headers,
            $baseUrl,
            $this->settings,
            $this->delayer,
            $this->chromeExecutor,
        );
    }
}
