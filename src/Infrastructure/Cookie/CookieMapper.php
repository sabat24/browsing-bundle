<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\Cookie;

use Sabat24\Browsing\Cookie;
use Symfony\Component\BrowserKit\Cookie as BrowserKitCookie;

final class CookieMapper
{
    public static function fromBrowserKit(BrowserKitCookie $cookie, string $fallbackDomain): Cookie
    {
        $expiresAt = null;
        $expires = $cookie->getExpiresTime();
        if ($expires !== null && $expires !== '') {
            $timestamp = (int) $expires;
            if ($timestamp > 0) {
                $expiresAt = new \DateTimeImmutable()->setTimestamp($timestamp);
            }
        }

        return new Cookie(
            $cookie->getName(),
            $cookie->getValue(),
            $expiresAt,
            $cookie->getPath(),
            $cookie->getDomain() !== '' ? $cookie->getDomain() : $fallbackDomain,
            $cookie->isSecure(),
            $cookie->isHttpOnly(),
            $cookie->getSameSite(),
        );
    }

    public static function toBrowserKit(Cookie $cookie): BrowserKitCookie
    {
        $expiresTime = null;
        if ($cookie->expiresAt !== null) {
            $expiresTime = (string) $cookie->expiresAt->getTimestamp();
        }

        return new BrowserKitCookie(
            $cookie->name,
            $cookie->value,
            $expiresTime,
            $cookie->path,
            $cookie->domain,
            $cookie->secure,
            $cookie->httpOnly,
            true,
            $cookie->sameSite,
        );
    }

    /**
     * @return array{
     *     name: string,
     *     value: string,
     *     expiresAt: string|null,
     *     path: string,
     *     domain: string,
     *     secure: bool,
     *     httpOnly: bool,
     *     sameSite: string|null
     * }
     */
    public static function toStorageArray(Cookie $cookie): array
    {
        return [
            'name' => $cookie->name,
            'value' => $cookie->value,
            'expiresAt' => $cookie->expiresAt?->format(\DateTimeInterface::ATOM),
            'path' => $cookie->path,
            'domain' => $cookie->domain,
            'secure' => $cookie->secure,
            'httpOnly' => $cookie->httpOnly,
            'sameSite' => $cookie->sameSite,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromStorageArray(array $data): Cookie
    {
        if (!isset($data['name'], $data['value']) || !is_string($data['name']) || !is_string($data['value'])) {
            throw new \InvalidArgumentException('Cookie storage row must include string name and value.');
        }

        $expiresAt = null;
        if (isset($data['expiresAt']) && is_string($data['expiresAt']) && $data['expiresAt'] !== '') {
            $expiresAt = new \DateTimeImmutable($data['expiresAt']);
        }

        return new Cookie(
            $data['name'],
            $data['value'],
            $expiresAt,
            isset($data['path']) && is_string($data['path']) ? $data['path'] : '/',
            isset($data['domain']) && is_string($data['domain']) ? $data['domain'] : '',
            isset($data['secure']) && is_bool($data['secure']) ? $data['secure'] : false,
            !isset($data['httpOnly']) || (bool) $data['httpOnly'],
            isset($data['sameSite']) && is_string($data['sameSite']) ? $data['sameSite'] : null,
        );
    }
}
