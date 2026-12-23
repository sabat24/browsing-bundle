<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\Chrome;

use HeadlessChromium\Cookies\Cookie as ChromeCookie;
use Sabat24\Browsing\Cookie;

final class ChromeCookieMapper
{
    public static function toChrome(Cookie $cookie, string $fallbackDomain): ChromeCookie
    {
        $params = [
            'domain' => $cookie->domain !== '' ? $cookie->domain : $fallbackDomain,
            'path' => $cookie->path,
            'secure' => $cookie->secure,
            'httpOnly' => $cookie->httpOnly,
        ];

        if ($cookie->sameSite !== null) {
            $params['sameSite'] = $cookie->sameSite;
        }

        if ($cookie->expiresAt !== null) {
            $params['expires'] = $cookie->expiresAt->getTimestamp();
        }

        return ChromeCookie::create($cookie->name, $cookie->value, $params);
    }

    public static function fromChrome(ChromeCookie $cookie, string $fallbackDomain): ?Cookie
    {
        $name = $cookie->getName();
        $value = $cookie->getValue();
        if (!is_string($name) || $name === '' || !is_string($value)) {
            return null;
        }

        $path = $cookie->offsetGet('path');
        $domain = $cookie->getDomain();
        $sameSite = $cookie->offsetGet('sameSite');

        return new Cookie(
            $name,
            $value,
            self::expiresAt($cookie->offsetGet('expires')),
            is_string($path) && $path !== '' ? $path : '/',
            is_string($domain) && $domain !== '' ? $domain : $fallbackDomain,
            (bool) $cookie->offsetGet('secure'),
            (bool) $cookie->offsetGet('httpOnly'),
            is_string($sameSite) ? $sameSite : null,
        );
    }

    private static function expiresAt(mixed $expires): ?\DateTimeImmutable
    {
        if (is_int($expires) && $expires > 0) {
            return new \DateTimeImmutable()->setTimestamp($expires);
        }

        if (is_float($expires) && $expires > 0) {
            return new \DateTimeImmutable()->setTimestamp((int) $expires);
        }

        if (is_string($expires) && $expires !== '' && is_numeric($expires) && (int) $expires > 0) {
            return new \DateTimeImmutable()->setTimestamp((int) $expires);
        }

        return null;
    }
}
