<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\Session;

use sabat24\Browsing\Browse;
use sabat24\Browsing\CookieProvider;
use sabat24\Browsing\Session;
use sabat24\Browsing\SessionKey;
use sabat24\Browsing\Transport;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\HttpClient\HttpClient;

final class HttpSession implements Session
{
    private ?HttpBrowser $browser = null;

    /**
     * @param array<string, string> $sessionHeaders
     */
    public function __construct(
        private readonly SessionKey $key,
        private readonly Transport $defaultTransport,
        private readonly CookieProvider $cookieProvider,
        private readonly array $sessionHeaders,
        private readonly ?string $baseUrl,
    ) {
    }

    public function key(): SessionKey
    {
        return $this->key;
    }

    public function browse(): Browse
    {
        return new HttpBrowse(
            $this->key,
            $this->defaultTransport,
            $this->cookieProvider,
            $this->sessionHeaders,
            $this->baseUrl,
            $this->getBrowser(),
        );
    }

    public function clear(?string $domain = null): void
    {
        $this->cookieProvider->clearCookies($this->key->value, $domain);

        if ($this->browser === null) {
            return;
        }

        if ($domain === null) {
            $this->browser->getCookieJar()->clear();
            $this->browser = null;

            return;
        }

        foreach ($this->browser->getCookieJar()->all() as $cookie) {
            if ($cookie->getDomain() === $domain) {
                $this->browser->getCookieJar()->expire(
                    $cookie->getName(),
                    $cookie->getPath(),
                    $cookie->getDomain(),
                );
            }
        }
    }

    private function getBrowser(): HttpBrowser
    {
        if ($this->browser === null) {
            $client = HttpClient::create([
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0 (compatible; sabat24/browsing-bundle)',
                    'Accept' => 'text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8',
                ],
                'timeout' => 30,
                'max_redirects' => 5,
                'verify_peer' => false,
                'verify_host' => false,
            ]);

            $this->browser = new HttpBrowser($client);
        }

        return $this->browser;
    }
}
