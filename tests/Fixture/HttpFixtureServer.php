<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests\Fixture;

final class HttpFixtureServer
{
    private static ?int $port = null;

    /** @var resource|null */
    private static $process = null;

    public static function start(): void
    {
        if (self::$port !== null) {
            return;
        }

        $router = dirname(__DIR__) . '/Fixtures/http/router.php';
        $socket = @stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
        if ($socket === false) {
            throw new \RuntimeException(sprintf('Cannot bind fixture port: %s (%d)', $errorMessage, $errorCode));
        }

        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        if (!is_string($address) || !str_contains($address, ':')) {
            throw new \RuntimeException('Cannot resolve fixture port.');
        }

        self::$port = (int) substr($address, (int) strrpos($address, ':') + 1);

        $command = sprintf(
            'php -S 127.0.0.1:%d %s',
            self::$port,
            escapeshellarg($router),
        );

        $descriptorSpec = [
            0 => ['pipe', 'r'],
            1 => ['file', sys_get_temp_dir() . '/browsing-fixture-server.log', 'a'],
            2 => ['file', sys_get_temp_dir() . '/browsing-fixture-server.log', 'a'],
        ];

        $process = proc_open($command, $descriptorSpec, $pipes, dirname($router));
        if (!is_resource($process)) {
            throw new \RuntimeException('Cannot start fixture HTTP server.');
        }

        self::$process = $process;

        self::waitUntilReady();
    }

    public static function stop(): void
    {
        if (is_resource(self::$process)) {
            proc_terminate(self::$process);
            proc_close(self::$process);
            self::$process = null;
        }

        self::$port = null;
    }

    public static function port(): int
    {
        if (self::$port === null) {
            throw new \RuntimeException('Fixture HTTP server is not running.');
        }

        return self::$port;
    }

    public static function baseUrl(): string
    {
        return 'http://127.0.0.1:' . self::port();
    }

    public static function hostUrl(string $host): string
    {
        return 'http://' . $host . ':' . self::port();
    }

    private static function waitUntilReady(): void
    {
        $deadline = microtime(true) + 5.0;
        while (microtime(true) < $deadline) {
            $errno = 0;
            $errstr = '';
            $connection = @fsockopen('127.0.0.1', self::$port ?? 0, $errno, $errstr, 0.2);
            if (is_resource($connection)) {
                fclose($connection);

                return;
            }

            usleep(50_000);
        }

        throw new \RuntimeException('Fixture HTTP server did not become ready in time.');
    }
}
