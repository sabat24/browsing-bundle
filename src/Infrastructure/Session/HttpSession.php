<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\Session;

use sabat24\Browsing\Browse;
use sabat24\Browsing\CookieProvider;
use sabat24\Browsing\Infrastructure\Chrome\EphemeralChromeExecutor;
use sabat24\Browsing\Infrastructure\Http\SessionCookieSynchronizer;
use sabat24\Browsing\Scrape;
use sabat24\Browsing\Session;
use sabat24\Browsing\SessionKey;
use sabat24\Browsing\Transport;
use Symfony\Component\BrowserKit\CookieJar;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class HttpSession implements Session
{
    private ?HttpBrowser $browser = null;

    private ?HttpClientInterface $httpClient = null;

    private ?CookieJar $httpClientCookieJar = null;

    private ?EphemeralChromeExecutor $chromeExecutor = null;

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
            new SessionCookieSynchronizer(),
            $this->getChromeExecutor(),
            $this->getBrowser(...),
            $this->getHttpClient(...),
            $this->getHttpClientCookieJar(...),
        );
    }

    public function scrape(): Scrape
    {
        return new ChromeScrape($this->baseUrl, $this->getChromeExecutor());
    }

    public function clear(?string $domain = null): void
    {
        $this->cookieProvider->clearCookies($this->key->value, $domain);

        if ($domain === null) {
            $this->browser?->getCookieJar()->clear();
            $this->browser = null;
            $this->httpClientCookieJar?->clear();
            $this->httpClientCookieJar = null;
            $this->httpClient = null;

            return;
        }

        $this->expireDomainFromJar($this->browser?->getCookieJar(), $domain);
        $this->expireDomainFromJar($this->httpClientCookieJar, $domain);
    }

    private function getChromeExecutor(): EphemeralChromeExecutor
    {
        return $this->chromeExecutor ??= new EphemeralChromeExecutor();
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

    private function getHttpClient(): HttpClientInterface
    {
        $this->httpClient ??= HttpClient::create([
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (compatible; sabat24/browsing-bundle)',
                'Accept' => 'text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8',
            ],
            'timeout' => 30,
            'max_redirects' => 5,
            'verify_peer' => false,
            'verify_host' => false,
        ]);

        return $this->httpClient;
    }

    private function getHttpClientCookieJar(): CookieJar
    {
        $this->httpClientCookieJar ??= new CookieJar();

        return $this->httpClientCookieJar;
    }

    private function expireDomainFromJar(?CookieJar $jar, string $domain): void
    {
        if ($jar === null) {
            return;
        }

        foreach ($jar->all() as $cookie) {
            if ($cookie->getDomain() === $domain || $cookie->getDomain() === '.' . ltrim($domain, '.')) {
                $jar->expire(
                    $cookie->getName(),
                    $cookie->getPath(),
                    $cookie->getDomain(),
                );
            }
        }
    }
}
