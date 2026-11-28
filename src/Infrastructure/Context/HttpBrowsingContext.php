<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\Context;

use sabat24\Browsing\Browse;
use sabat24\Browsing\BrowsingContext;
use sabat24\Browsing\ContextKey;
use sabat24\Browsing\CookieProvider;
use sabat24\Browsing\Infrastructure\BotPrevention\BotPreventionDelayer;
use sabat24\Browsing\Infrastructure\Chrome\EphemeralChromeExecutor;
use sabat24\Browsing\Infrastructure\Config\BrowsingSettings;
use sabat24\Browsing\Infrastructure\Http\ContextCookieSynchronizer;
use sabat24\Browsing\Scrape;
use sabat24\Browsing\Transport;
use Symfony\Component\BrowserKit\CookieJar;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class HttpBrowsingContext implements BrowsingContext
{
    private ?HttpBrowser $browser = null;

    private ?HttpClientInterface $httpClient = null;

    private ?CookieJar $httpClientCookieJar = null;

    /**
     * @param array<string, string> $contextHeaders
     */
    public function __construct(
        private readonly ContextKey $key,
        private readonly Transport $defaultTransport,
        private readonly CookieProvider $cookieProvider,
        private readonly array $contextHeaders,
        private readonly ?string $baseUrl,
        private readonly BrowsingSettings $settings,
        private readonly BotPreventionDelayer $delayer,
        private readonly EphemeralChromeExecutor $chromeExecutor,
    ) {
    }

    public function key(): ContextKey
    {
        return $this->key;
    }

    public function browse(): Browse
    {
        return new HttpBrowse(
            $this->key,
            $this->defaultTransport,
            $this->cookieProvider,
            $this->contextHeaders,
            $this->baseUrl,
            new ContextCookieSynchronizer(),
            $this->delayer,
            $this->chromeExecutor,
            $this->settings,
            $this->getBrowser(...),
            $this->getHttpClient(...),
            $this->getHttpClientCookieJar(...),
        );
    }

    public function scrape(): Scrape
    {
        return new ChromeScrape($this->baseUrl, $this->delayer, $this->chromeExecutor);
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

    private function getBrowser(): HttpBrowser
    {
        if ($this->browser === null) {
            $client = HttpClient::create($this->settings->httpClientOptions());
            $this->browser = new HttpBrowser($client);
        }

        return $this->browser;
    }

    private function getHttpClient(): HttpClientInterface
    {
        $this->httpClient ??= HttpClient::create($this->settings->httpClientOptions());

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
