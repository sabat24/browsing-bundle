<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\Http;

final class HttpHeaderServerParameters
{
    /**
     * @param array<string, string> $headers
     *
     * @return array<string, string>
     */
    public static function fromHeaders(array $headers): array
    {
        $serverParameters = [];
        foreach ($headers as $key => $value) {
            $normalized = strtoupper(str_replace('-', '_', $key));
            if ($normalized === 'CONTENT_TYPE') {
                $serverParameters['CONTENT_TYPE'] = $value;

                continue;
            }

            $serverParameters['HTTP_' . $normalized] = $value;
        }

        return $serverParameters;
    }
}
