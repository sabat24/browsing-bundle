<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\Context;

use Sabat24\Browsing\Browse;
use Sabat24\Browsing\ChromeLifecycle;
use Sabat24\Browsing\ContextKey;
use Sabat24\Browsing\CookieProvider;
use Sabat24\Browsing\Infrastructure\BotPrevention\BotPreventionDelayer;
use Sabat24\Browsing\Infrastructure\Identity\ContextUserAgent;
use Sabat24\Browsing\Infrastructure\Chrome\EphemeralChromeExecutor;
use Sabat24\Browsing\Infrastructure\Chrome\LongLivedChromeExecutor;
use Sabat24\Browsing\Infrastructure\Chrome\NamedPersistentChromeExecutor;
use Sabat24\Browsing\Infrastructure\Config\BrowsingSettings;
use Sabat24\Browsing\Infrastructure\Http\ContextCookieSynchronizer;
use Sabat24\Browsing\Infrastructure\Http\HttpHeaderServerParameters;
use Sabat24\Browsing\Infrastructure\Http\UrlQueryBuilder;
use Sabat24\Browsing\Infrastructure\Http\UrlResolver;
use Sabat24\Browsing\Request;
use Sabat24\Browsing\Response;
use Sabat24\Browsing\Transport;
use Symfony\Component\BrowserKit\CookieJar;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class HttpBrowse implements Browse
{
    /**
     * @param array<string, string>                                      $contextHeaders
     * @param callable(): HttpBrowser                                    $browserFactory
     * @param callable(): HttpClientInterface                            $httpClientFactory
     * @param callable(): CookieJar                                      $httpClientCookieJarFactory
     */
    public function __construct(
        private ContextKey $key,
        private Transport $defaultTransport,
        private CookieProvider $cookieProvider,
        private array $contextHeaders,
        private ?string $baseUrl,
        private ContextCookieSynchronizer $cookieSynchronizer,
        private BotPreventionDelayer $delayer,
        private EphemeralChromeExecutor $chromeExecutor,
        private NamedPersistentChromeExecutor $namedPersistentChromeExecutor,
        private LongLivedChromeExecutor $longLivedChromeExecutor,
        private ChromeLifecycle $lifecycle,
        private bool $headful,
        private BrowsingSettings $settings,
        private mixed $browserFactory,
        private mixed $httpClientFactory,
        private mixed $httpClientCookieJarFactory,
        private ContextUserAgent $contextUserAgent,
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

    /**
     * @param list<mixed> $arguments
     */
    public function evaluate(string $script, array $arguments = []): mixed
    {
        $this->assertLongLivedBrowseAct('evaluate');

        return $this->longLivedChromeExecutor->evaluate(
            $this->key,
            $this->contextUserAgent->resolve(null),
            $this->headful,
            $script,
            $arguments,
        );
    }

    /**
     * @param array<string, mixed> $params
     */
    public function cdpSend(string $method, array $params = []): mixed
    {
        $this->assertLongLivedBrowseAct('cdpSend');

        return $this->longLivedChromeExecutor->cdpSend(
            $this->key,
            $this->contextUserAgent->resolve(null),
            $this->headful,
            $method,
            $params,
        );
    }

    public function keyboard(string $keys): void
    {
        $this->assertLongLivedBrowseAct('keyboard');

        $this->longLivedChromeExecutor->keyboard(
            $this->key,
            $this->contextUserAgent->resolve(null),
            $this->headful,
            $keys,
        );
    }

    public function waitForNavigation(): void
    {
        $this->assertLongLivedBrowseAct('waitForNavigation');

        $this->longLivedChromeExecutor->waitForNavigation(
            $this->key,
            $this->contextUserAgent->resolve(null),
            $this->headful,
        );
    }

    private function assertLongLivedBrowseAct(string $act): void
    {
        if ($this->lifecycle !== ChromeLifecycle::LongLived) {
            throw new \InvalidArgumentException(
                $act . ' is only supported when Chrome lifecycle is long-lived.',
            );
        }
    }

    private function executeWithChrome(Request $request, ?string $userAgent): Response
    {
        if (strtoupper($request->method) !== 'GET') {
            throw new \InvalidArgumentException('browse()->post on Chrome is not supported.');
        }

        $resolvedUrl = UrlResolver::resolve($request->url, $this->baseUrl);
        $requestUrl = UrlQueryBuilder::buildUrlWithQueryParams($resolvedUrl, $request->query);
        $launchUserAgent = $this->contextUserAgent->resolve($userAgent);

        if ($this->lifecycle === ChromeLifecycle::NamedPersistent) {
            return $this->namedPersistentChromeExecutor->getPage(
                $this->key,
                $this->cookieProvider,
                $requestUrl,
                $launchUserAgent,
            );
        }

        if ($this->lifecycle === ChromeLifecycle::LongLived) {
            return $this->longLivedChromeExecutor->getPage(
                $this->key,
                $requestUrl,
                $launchUserAgent,
                $this->headful,
            );
        }

        return $this->chromeExecutor->getPage($requestUrl, $launchUserAgent);
    }

    private function executeWithHttpBrowser(Request $request): Response
    {
        $browser = ($this->browserFactory)();
        $resolvedUrl = UrlResolver::resolve($request->url, $this->baseUrl);
        $requestUrl = UrlQueryBuilder::buildUrlWithQueryParams($resolvedUrl, $request->query);
        $domain = UrlResolver::extractHost($requestUrl);

        $this->cookieSynchronizer->restore(
            $this->cookieProvider,
            $this->key->value,
            $domain,
            $browser->getCookieJar(),
        );

        $mergedHeaders = array_merge($this->settings->httpHeaders(), $this->contextHeaders);
        $mergedHeaders = $this->contextUserAgent->applyToHeaders($mergedHeaders);
        $mergedHeaders = array_merge($mergedHeaders, $request->headers);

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
        $resolvedUrl = UrlResolver::resolve($request->url, $this->baseUrl);
        $requestUrl = UrlQueryBuilder::buildUrlWithQueryParams($resolvedUrl, $request->query);
        $domain = UrlResolver::extractHost($requestUrl);

        $this->cookieSynchronizer->restore($this->cookieProvider, $this->key->value, $domain, $jar);

        $mergedHeaders = array_merge($this->settings->httpHeaders(), $this->contextHeaders);
        $mergedHeaders = $this->contextUserAgent->applyToHeaders($mergedHeaders);
        $mergedHeaders = array_merge($mergedHeaders, $request->headers);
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
