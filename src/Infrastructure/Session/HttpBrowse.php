<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\Session;

use sabat24\Browsing\Browse;
use sabat24\Browsing\Cookie;
use sabat24\Browsing\CookieProvider;
use sabat24\Browsing\Infrastructure\Cookie\CookieMapper;
use sabat24\Browsing\Infrastructure\Http\UrlQueryBuilder;
use sabat24\Browsing\Response;
use sabat24\Browsing\SessionKey;
use sabat24\Browsing\Transport;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\HttpFoundation\Request;

final readonly class HttpBrowse implements Browse
{
    /**
     * @param array<string, string> $sessionHeaders
     */
    public function __construct(
        private SessionKey $key,
        private Transport $defaultTransport,
        private CookieProvider $cookieProvider,
        private array $sessionHeaders,
        private ?string $baseUrl,
        private HttpBrowser $browser,
    ) {
    }

    /**
     * @param array<array-key, mixed> $query
     * @param array<string, string>   $headers
     */
    public function get(
        string $url,
        array $query = [],
        array $headers = [],
        ?Transport $transport = null,
        ?string $userAgent = null,
    ): Response {
        if ($userAgent !== null) {
            throw new \InvalidArgumentException('userAgent on HttpBrowser is not supported.');
        }

        $effectiveTransport = $transport ?? $this->defaultTransport;
        if ($effectiveTransport !== Transport::HttpBrowser) {
            throw new \InvalidArgumentException(sprintf(
                'Transport "%s" is not supported for browse()->get. Use HttpBrowser or omit override.',
                $effectiveTransport->value,
            ));
        }

        $resolvedUrl = $this->resolveUrl($url);
        $requestUrl = UrlQueryBuilder::buildUrlWithQueryParams($resolvedUrl, $query);
        $domain = $this->extractHost($requestUrl);

        $this->restoreCookies($domain);

        $mergedHeaders = array_merge($this->sessionHeaders, $headers);

        $this->browser->request(
            Request::METHOD_GET,
            $requestUrl,
            [],
            [],
            $this->formatRequestHeaders($mergedHeaders),
        );

        $this->saveCookies($domain);

        $status = $this->browser->getInternalResponse()->getStatusCode();
        $finalUrl = $this->browser->getInternalRequest()->getUri();
        $content = $this->browser->getInternalResponse()->getContent();

        return new Response(
            $status,
            $finalUrl,
            $content,
            $this->mapResponseCookies($domain),
        );
    }

    private function resolveUrl(string $url): string
    {
        if (parse_url($url, PHP_URL_SCHEME) !== null) {
            return $url;
        }

        if ($this->baseUrl === null) {
            throw new \InvalidArgumentException('Relative URL requires a Base URL on the Session.');
        }

        return rtrim($this->baseUrl, '/') . '/' . ltrim($url, '/');
    }

    private function extractHost(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            throw new \InvalidArgumentException(sprintf('Cannot resolve host from URL "%s".', $url));
        }

        return $host;
    }

  /**
     * @param array<string, string> $headers
     *
     * @return array<string, array<int, string>>
     */
    private function formatRequestHeaders(array $headers): array
    {
        $formatted = [];
        foreach ($headers as $name => $value) {
            $formatted[$name] = [$value];
        }

        return $formatted;
    }

    private function restoreCookies(string $domain): void
    {
        $cookies = $this->cookieProvider->getCookies($this->key->value, $domain);

        foreach ($cookies as $cookie) {
            $this->browser->getCookieJar()->set(CookieMapper::toBrowserKit($cookie));
        }
    }

    private function saveCookies(string $domain): void
    {
        /** @var array<string, list<Cookie>> $cookiesByDomain */
        $cookiesByDomain = [];

        foreach ($this->browser->getCookieJar()->all() as $cookie) {
            $cookieDomain = $cookie->getDomain() !== '' ? $cookie->getDomain() : $domain;
            $cookiesByDomain[$cookieDomain][] = CookieMapper::fromBrowserKit($cookie, $domain);
        }

        if ($cookiesByDomain !== []) {
            $this->cookieProvider->saveCookiesByDomain($this->key->value, $cookiesByDomain);
        }
    }

    /**
     * @return list<Cookie>
     */
    private function mapResponseCookies(string $fallbackDomain): array
    {
        $cookies = [];
        foreach ($this->browser->getCookieJar()->all() as $cookie) {
            $cookies[] = CookieMapper::fromBrowserKit($cookie, $fallbackDomain);
        }

        return $cookies;
    }
}
