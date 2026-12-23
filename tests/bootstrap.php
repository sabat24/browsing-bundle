<?php

declare(strict_types=1);

use Sabat24\Browsing\Tests\Fixture\HttpFixtureServer;

require dirname(__DIR__) . '/vendor/autoload.php';

HttpFixtureServer::start();

register_shutdown_function(static function (): void {
    HttpFixtureServer::stop();
});
