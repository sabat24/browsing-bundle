<?php

declare(strict_types=1);

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
if (!is_string($requestUri)) {
    $requestUri = '/';
}

$path = parse_url($requestUri, PHP_URL_PATH) ?? '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path === '/slow') {
    sleep(2);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'slow-ok';

    return;
}

if ($path === '/html-then-hang') {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<html><body><h1>early</h1><img src="/hang-subresource" alt=""></body></html>';

    return;
}

if ($path === '/hang-subresource') {
    header('Content-Type: image/gif');
    for ($i = 0; $i < 30; ++$i) {
        if (connection_aborted()) {
            return;
        }

        usleep(100_000);
    }

    echo 'late';

    return;
}

if ($path === '/redirect-a') {
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
    if (!is_string($host)) {
        $host = '127.0.0.1';
    }
    header('Location: http://' . $host . '/redirect-b', true, 302);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '';

    return;
}

if ($path === '/redirect-b') {
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
    if (!is_string($host)) {
        $host = '127.0.0.1';
    }
    header('Location: http://' . $host . '/page', true, 302);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '';

    return;
}

if ($path === '/scroll-page') {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<html><body style="height:3000px"><div id="scroll-y">0</div>'
        . '<script>setInterval(function(){var e=document.getElementById("scroll-y");'
        . 'if(e){e.textContent=String(window.scrollY);}},50);</script></body></html>';

    return;
}

if ($path === '/scroll-detect') {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<html><body style="height:3000px"><div id="scrolled">no</div>'
        . '<script>window.addEventListener("scroll", function(){'
        . 'var e=document.getElementById("scrolled"); if(e){e.textContent="yes";}});</script>'
        . '</body></html>';

    return;
}

if ($path === '/session-write') {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<html><body>session-written'
        . '<script>sessionStorage.setItem("browsing-mark", "from-first-get");</script>'
        . '</body></html>';

    return;
}

if ($path === '/session-read') {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<html><body><div id="mark">unset</div>'
        . '<script>document.getElementById("mark").textContent'
        . ' = sessionStorage.getItem("browsing-mark") || "empty";</script>'
        . '</body></html>';

    return;
}

if ($path === '/nav-from') {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<html><body><h1>from</h1><a id="go" href="/nav-to">go</a></body></html>';

    return;
}

if ($path === '/nav-to') {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<html><body><h1>arrived</h1></body></html>';

    return;
}

if ($path === '/input-page') {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<html><body><input id="box" value="hello"></body></html>';

    return;
}

if ($path === '/page') {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<html><body><h1>fixture</h1></body></html>';

    return;
}

if ($path === '/echo-ua') {
    header('Content-Type: text/html; charset=UTF-8');
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $safeUa = htmlspecialchars(is_string($ua) ? $ua : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<html><body>' . $safeUa . '</body></html>';

    return;
}

if ($path === '/xhr/primary') {
    header('Content-Type: application/json; charset=UTF-8');
    echo '{"capture":"primary"}';

    return;
}

if ($path === '/xhr/decoy') {
    header('Content-Type: application/json; charset=UTF-8');
    echo '{"capture":"decoy"}';

    return;
}

if ($path === '/xhr/missing') {
    http_response_code(404);
    header('Content-Type: application/json; charset=UTF-8');
    echo '{"capture":"missing"}';

    return;
}

if ($path === '/xhr-page') {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<html><body><h1>fixture</h1>'
        . '<script>fetch("/xhr/primary").then(() => fetch("/xhr/decoy"));</script>'
        . '</body></html>';

    return;
}

if ($path === '/xhr-missing-page') {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<html><body><h1>missing-xhr</h1>'
        . '<script>fetch("/xhr/missing");</script>'
        . '</body></html>';

    return;
}

if ($path === '/xhr-decoy-only') {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<html><body><h1>decoy-only</h1>'
        . '<script>fetch("/xhr/decoy");</script>'
        . '</body></html>';

    return;
}

if ($path === '/set-cookie') {
    setcookie('fixture_context', 'persisted-value', [
        'expires' => time() + 3600,
        'path' => '/',
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'cookie-set';

    return;
}

if ($path === '/set-parent-cookie') {
    setcookie('parent_session', 'parent-value', [
        'expires' => time() + 3600,
        'path' => '/',
        'domain' => '.example.test',
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'parent-cookie-set';

    return;
}

if ($path === '/set-cookie-host') {
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
    if (!is_string($host)) {
        $host = '127.0.0.1';
    }
    $cookieHost = explode(':', $host, 2)[0];
    setcookie('host_session', 'host-specific', [
        'expires' => time() + 3600,
        'path' => '/',
        'domain' => $cookieHost,
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'host-cookie-set';

    return;
}

if ($path === '/echo-cookie') {
    header('Content-Type: text/plain; charset=UTF-8');
    $cookieValue = $_COOKIE['fixture_context'] ?? '';
    echo is_string($cookieValue) ? $cookieValue : '';

    return;
}

if ($path === '/echo-parent-cookie') {
    header('Content-Type: text/plain; charset=UTF-8');
    $cookieValue = $_COOKIE['parent_session'] ?? '';
    echo is_string($cookieValue) ? $cookieValue : '';

    return;
}

if ($path === '/echo-host-cookie') {
    header('Content-Type: text/plain; charset=UTF-8');
    $cookieValue = $_COOKIE['host_session'] ?? '';
    echo is_string($cookieValue) ? $cookieValue : '';

    return;
}

if ($path === '/echo-query') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo http_build_query($_GET);

    return;
}

if ($method === 'POST' && $path === '/echo-body') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo file_get_contents('php://input') ?: '';

    return;
}

if ($method === 'POST' && $path === '/token') {
    header('Content-Type: text/plain; charset=UTF-8');
    setcookie('portal_session', 'portal-cookie', [
        'expires' => time() + 3600,
        'path' => '/',
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
    echo 'fixture-access-token';

    return;
}

if ($path === '/echo-headers') {
    header('Content-Type: application/json; charset=UTF-8');
    $wanted = ['User-Agent', 'Accept', 'Authorization', 'Content-Type', 'X-Custom'];
    $out = [];
    foreach ($wanted as $header) {
        $serverKey = 'HTTP_' . str_replace('-', '_', strtoupper($header));
        if ($header === 'Content-Type' && isset($_SERVER['CONTENT_TYPE'])) {
            $out[$header] = $_SERVER['CONTENT_TYPE'];
            continue;
        }
        if (isset($_SERVER[$serverKey]) && is_string($_SERVER[$serverKey])) {
            $out[$header] = $_SERVER[$serverKey];
        }
    }
    echo json_encode($out, JSON_THROW_ON_ERROR);

    return;
}

if ($path === '/me') {
    $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!is_string($authorization) || $authorization === '') {
        http_response_code(401);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'unauthorized';

        return;
    }

    header('Content-Type: text/plain; charset=UTF-8');
    echo 'ok:' . $authorization;

    return;
}

if (is_string($path) && preg_match('#^/status/(\d{3})$#', $path, $matches) === 1) {
    $code = (int) $matches[1];
    http_response_code($code);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'status-' . $code;

    return;
}

http_response_code(404);
header('Content-Type: text/plain; charset=UTF-8');
echo 'not found';
