<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\Session;

use sabat24\Browsing\Browse;
use sabat24\Browsing\CookieProvider;
use sabat24\Browsing\Infrastructure\BotPrevention\BotPreventionDelayer;
use sabat24\Browsing\Infrastructure\Chrome\EphemeralChromeExecutor;
use sabat24\Browsing\Infrastructure\Config\BrowsingSettings;
use sabat24\Browsing\Infrastructure\Http\HttpHeaderServerParameters;
use sabat24\Browsing\Infrastructure\Http\SessionCookieSynchronizer;
use sabat24\Browsing\Infrastructure\Http\SessionUrlResolver;
use sabat24\Browsing\Infrastructure\Http\UrlQueryBuilder;
use sabat24\Browsing\Request;
use sabat24\Browsing\Response;
use sabat24\Browsing\SessionKey;
use sabat24\Browsing\Transport;
use Symfony\Component\BrowserKit\CookieJar;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class HttpBrowse implements Browse
{
    /**
     * @param array<string, string>                                      $sessionHeaders
     * @param callable(): HttpBrowser                                    $browserFactory
     * @param callable(): HttpClientInterface                            $httpClientFactory
     * @param callable(): CookieJar                                      $httpClientCookieJarFactory
     */
    public function __construct(
        private SessionKey $key,
        private Transport $defaultTransport,
        private CookieProvider $cookieProvider,
        private array $sessionHeaders,
        private ?string $baseUrl,
        private SessionCookieSynchronizer $cookieSynchronizer,
        private BotPreventionDelayer $delayer,
        private EphemeralChromeExecutor $chromeExecutor,
        private BrowsingSettings $settings,
        private mixed $browserFactory,
        private mixed $httpClientFactory,
        private mixed $httpClientCookieJarFactory,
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
        return $this->request(Request::get($url, $query, $headers), $transport, $userAgent);
    }

    /**
     * @param array<string, string> $headers
     */
    public function post(
        string $url,
        ?string $body = null,
        array $headers = [],
        ?Transport $transport = null,
    ): Response {
        return $this->request(Request::post($url, $body, $headers), $transport);
    }

    public function request(
        Request $request,
        ?Transport $transport = null,
        ?string $userAgent = null,
    ): Response {
        $effectiveTransport = $transport ?? $this->defaultTransport;

        if ($userAgent !== null && $effectiveTransport !== Transport::Chrome) {
            throw new \InvalidArgumentException('userAgent on HTTP transports is not supported.');
        }

        $this->delayer->delayBeforeRequest();

        return match ($effectiveTransport) {
            Transport::HttpBrowser => $this->executeWithHttpBrowser($request),
            Transport::HttpClient => $this->executeWithHttpClient($request),
            Transport::Chrome => $this->executeWithChrome($request, $userAgent),
        };
    }

    private function executeWithChrome(Request $request, ?string $userAgent): Response
    {
        if (strtoupper($request->method) !== 'GET') {
            throw new \InvalidArgumentException('browse()->post on Chrome is not supported.');
        }

        $resolvedUrl = SessionUrlResolver::resolve($request->url, $this->baseUrl);
        $requestUrl = UrlQueryBuilder::buildUrlWithQueryParams($resolvedUrl, $request->query);

        return $this->chromeExecutor->getPage($requestUrl, $userAgent);
    }

    private function executeWithHttpBrowser(Request $request): Response
    {
        $browser = ($this->browserFactory)();
        $resolvedUrl = SessionUrlResolver::resolve($request->url, $this->baseUrl);
        $requestUrl = UrlQueryBuilder::buildUrlWithQueryParams($resolvedUrl, $request->query);
        $domain = SessionUrlResolver::extractHost($requestUrl);

        $this->cookieSynchronizer->restore(
            $this->cookieProvider,
            $this->key->value,
            $domain,
            $browser->getCookieJar(),
        );

        $mergedHeaders = array_merge($this->settings->httpHeaders(), $this->sessionHeaders, $request->headers);

        $browser->request(
            strtoupper($request->method),
            $requestUrl,
            [],
            [],
            HttpHeaderServerParameters::fromHeaders($mergedHeaders),
            $request->body,
        );

        $this->cookieSynchronizer->persist(
            $this->cookieProvider,
            $this->key->value,
            $domain,
            $browser->getCookieJar(),
        );

        $status = $browser->getInternalResponse()->getStatusCode();
        $finalUrl = $browser->getInternalRequest()->getUri();
        $content = $browser->getInternalResponse()->getContent();

        return new Response(
            $status,
            $finalUrl,
            $content,
            $this->cookieSynchronizer->mapJarCookies($browser->getCookieJar(), $domain),
        );
    }

    private function executeWithHttpClient(Request $request): Response
    {
        $httpClient = ($this->httpClientFactory)();
        $jar = ($this->httpClientCookieJarFactory)();
        $resolvedUrl = SessionUrlResolver::resolve($request->url, $this->baseUrl);
        $requestUrl = UrlQueryBuilder::buildUrlWithQueryParams($resolvedUrl, $request->query);
        $domain = SessionUrlResolver::extractHost($requestUrl);

        $this->cookieSynchronizer->restore($this->cookieProvider, $this->key->value, $domain, $jar);

        $mergedHeaders = array_merge($this->settings->httpHeaders(), $this->sessionHeaders, $request->headers);
        $mergedHeaders = $this->applyCookieHeader($jar, $requestUrl, $mergedHeaders);

        $options = [
            'headers' => $mergedHeaders,
        ];
        if ($request->body !== null) {
            $options['body'] = $request->body;
        }

        $response = $httpClient->request(strtoupper($request->method), $requestUrl, $options);

        $status = $response->getStatusCode();
        $content = $response->getContent(false);
        $finalUrl = $response->getInfo('url');
        if (!is_string($finalUrl) || $finalUrl === '') {
            $finalUrl = $requestUrl;
        }

        $setCookieHeaders = $response->getHeaders(false)['set-cookie'] ?? [];
        if ($setCookieHeaders !== []) {
            $jar->updateFromSetCookie($setCookieHeaders, $finalUrl);
        }

        $this->cookieSynchronizer->persist($this->cookieProvider, $this->key->value, $domain, $jar);

        return new Response(
            $status,
            $finalUrl,
            $content,
            $this->cookieSynchronizer->mapJarCookies($jar, $domain),
        );
    }

    /**
     * @param array<string, string> $headers
     *
     * @return array<string, string>
     */
    private function applyCookieHeader(CookieJar $jar, string $url, array $headers): array
    {
        $parts = [];
        foreach ($jar->allValues($url) as $name => $value) {
            if (!is_string($name) || !is_scalar($value)) {
                continue;
            }

            $parts[] = $name . '=' . (string) $value;
        }

        if ($parts === []) {
            return $headers;
        }

        $headers['Cookie'] = implode('; ', $parts);

        return $headers;
    }
}
