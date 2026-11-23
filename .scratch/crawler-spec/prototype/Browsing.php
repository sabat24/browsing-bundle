<?php

/**
 * PROTOTYPE — throwaway public API sketch for Public API façades.
 * Not production. Not autoloaded. The question: does this Session / Browse / Scrape
 * surface feel right for v1?
 */

declare(strict_types=1);

namespace sabat24\Browsing;

use Closure;
use DateTimeImmutable;

/**
 * Injected entry. Bundle default transport and filesystem CookieProvider apply
 * when those arguments are omitted.
 */
interface SessionFactory
{
    /**
     * @param array<string, string> $headers Session headers, merged under per-request headers
     */
    public function open(
        SessionKey $key,
        ?Transport $transport = null,
        ?CookieProvider $cookies = null,
        array $headers = [],
        ?string $baseUrl = null,
    ): Session;
}

/**
 * Aggregate handle. Identity and cookies live here; acts go through Browse,
 * generic reads through Scrape. Not a god client.
 */
interface Session
{
    public function key(): SessionKey;

    public function browse(): Browse;

    public function scrape(): Scrape;

    /** Omit $domain to clear the whole Session. */
    public function clear(?string $domain = null): void;
}

/** Session operations that change browsing state. v1: GET/POST/request only. */
interface Browse
{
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
    ): Response;

    /**
     * @param array<string, string> $headers
     */
    public function post(
        string $url,
        ?string $body = null,
        array $headers = [],
        ?Transport $transport = null,
    ): Response;

    public function request(
        Request $request,
        ?Transport $transport = null,
        ?string $userAgent = null,
    ): Response;
}

/**
 * Session operations that read browsing state. v1: network-body capture only.
 * CSS/XPath and wait-for-selector are later. Page HTML is Response::content
 * from Browse, not a Scrape method.
 */
interface Scrape
{
    /**
     * Chrome GET of $url, wait-for-navigation, return the first network body
     * whose URL passes $keep. Content is that body, not the page HTML.
     * Only matching bodies are fetched. Cookieless. Ephemeral profile, closed
     * before return. $keep is required.
     *
     * @param callable(string): bool $keep
     */
    public function captureNetwork(
        string $url,
        callable $keep,
        ?string $userAgent = null,
    ): Response;
}

/** Reusable keep predicates. Apps may also pass a Closure. */
final class NetworkKeep
{
    /**
     * @return Closure(string): bool
     */
    public static function contains(string $needle): Closure
    {
        return static fn (string $url): bool => str_contains($url, $needle);
    }
}

enum Transport: string
{
    case HttpClient = 'http_client';
    case HttpBrowser = 'http_browser';
    case Chrome = 'chrome';
}

final readonly class SessionKey
{
    public function __construct(public string $value)
    {
        if ($value === '') {
            throw new \InvalidArgumentException('SessionKey must be non-empty.');
        }
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }
}

/**
 * Port apps may bind (Luxmed portal tokens) or override per open().
 * Filesystem is the bundle default.
 */
interface CookieProvider
{
    /** @return list<Cookie> */
    public function getCookies(string $sessionKey, string $domain): array;

    /** @param array<string, list<Cookie>> $cookiesByDomain */
    public function saveCookiesByDomain(string $sessionKey, array $cookiesByDomain): void;

    public function clearCookies(string $sessionKey, string $domain): void;
}

final readonly class Cookie
{
    public function __construct(
        public string $name,
        public string $value,
        public ?DateTimeImmutable $expiresAt,
        public string $path,
        public string $domain,
        public bool $secure,
        public bool $httpOnly,
        public ?string $sameSite,
    ) {
    }
}

final readonly class Request
{
    /**
     * @param array<array-key, mixed> $query
     * @param array<string, string>   $headers
     */
    public function __construct(
        public string $method,
        public string $url,
        public array $query = [],
        public array $headers = [],
        public ?string $body = null,
    ) {
    }

    /** @param array<string, string> $headers */
    public static function get(string $url, array $query = [], array $headers = []): self
    {
        return new self('GET', $url, $query, $headers);
    }

    /** @param array<string, string> $headers */
    public static function post(string $url, ?string $body = null, array $headers = []): self
    {
        return new self('POST', $url, [], $headers, $body);
    }
}

final readonly class Response
{
    /**
     * @param list<Cookie> $cookies
     */
    public function __construct(
        public int $status,
        public string $url,
        public string $content,
        public array $cookies,
    ) {
    }
}

/*
 * --- consumer shapes this is meant to replace ---
 *
 * typy:
 *   $session = $sessions->open(SessionKey::fromString('data-provider:flashscore:results:42'));
 *   $html = $session->browse()->get($url)->content;
 *
 * luxmed portal:
 *   $session = $sessions->open(
 *       SessionKey::fromString('user-'.$id),
 *       cookies: new UserTokenCookieProvider(...),
 *       headers: $mobileHeaders,
 *       baseUrl: 'https://portalpacjenta.luxmed.pl',
 *   );
 *   $session->browse()->post('/token', body: $form, headers: ['Content-Type' => 'application/x-www-form-urlencoded']);
 *   $session->browse()->get($url, headers: ['Authorization' => $token]);
 *
 * flights Airline:
 *   $session = $sessions->open(SessionKey::fromString('wizzair'), transport: Transport::Chrome);
 *   $json = $session->scrape()->captureNetwork(
 *       $searchUrl,
 *       keep: NetworkKeep::contains('timetableV2'),
 *       userAgent: $randomUa,
 *   )->content;
 *
 * flights CLI:
 *   $session = $sessions->open(SessionKey::fromString($cliSession));
 *   $page = $session->browse()->get($url);
 *   if ($clear) { $session->clear(); }
 */
