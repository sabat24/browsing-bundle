<?php

declare(strict_types=1);

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
if (!is_string($requestUri)) {
    $requestUri = '/';
}

$path = parse_url($requestUri, PHP_URL_PATH) ?? '/';

if ($path === '/page') {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<html><body><h1>fixture</h1></body></html>';

    return;
}

if ($path === '/set-cookie') {
    setcookie('fixture_session', 'persisted-value', [
        'expires' => time() + 3600,
        'path' => '/',
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'cookie-set';

    return;
}

if ($path === '/echo-cookie') {
    header('Content-Type: text/plain; charset=UTF-8');
    $cookieValue = $_COOKIE['fixture_session'] ?? '';
    echo is_string($cookieValue) ? $cookieValue : '';

    return;
}

if ($path === '/echo-query') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo http_build_query($_GET);

    return;
}

http_response_code(404);
header('Content-Type: text/plain; charset=UTF-8');
echo 'not found';
