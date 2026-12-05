<?php

// Renders one URL of the built demo app (pages/.build/app) with the app's own HTTP
// kernel, as if it were served at {origin}{prefix}: the pages are kept exactly as
// rendered, since Livewire signs each component's snapshot, URLs included.
//
//   php prerender.php <app dir> <path> <origin> <prefix>

[, $root, $path, $origin, $prefix] = $argv;

$host = parse_url($origin, PHP_URL_HOST);
$https = parse_url($origin, PHP_URL_SCHEME) === 'https';
$port = (string) (parse_url($origin, PHP_URL_PORT) ?? ($https ? 443 : 80));

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$request = Illuminate\Http\Request::create($path, 'GET', server: [
    'HTTP_HOST' => $host,
    'HTTPS' => $https ? 'on' : 'off',
    'REMOTE_ADDR' => '127.0.0.1',
    'HTTP_X_FORWARDED_PREFIX' => $prefix,
    'HTTP_X_FORWARDED_HOST' => $host,
    'HTTP_X_FORWARDED_PROTO' => $https ? 'https' : 'http',
    'HTTP_X_FORWARDED_PORT' => $port,
]);

$response = $kernel->handle($request);

if ($response->getStatusCode() !== 200) {
    fwrite(STDERR, "{$path}: HTTP {$response->getStatusCode()}\n");
    exit(1);
}

echo $response instanceof Symfony\Component\HttpFoundation\BinaryFileResponse
    ? file_get_contents($response->getFile()->getPathname())
    : $response->getContent();

$kernel->terminate($request, $response);
