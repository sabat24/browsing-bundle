<?php

declare(strict_types=1);

namespace sabat24\Browsing;

use sabat24\Browsing\Infrastructure\Session\HttpSession;

final readonly class SessionFactory
{
    public function __construct(
        private CookieProvider $defaultCookieProvider,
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

        if ($sessionTransport !== Transport::HttpBrowser) {
            throw new \InvalidArgumentException(sprintf(
                'Transport "%s" is not supported in this version. Use HttpBrowser or omit transport for defaults.',
                $sessionTransport->value,
            ));
        }

        $cookieProvider = $cookies ?? $this->defaultCookieProvider;

        return new HttpSession(
            $key,
            $sessionTransport,
            $cookieProvider,
            $headers,
            $baseUrl,
        );
    }
}
