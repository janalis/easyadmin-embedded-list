<?php

declare(strict_types=1);

use Janalis\EasyAdminEmbeddedList\Tests\Application\Kernel;
use Symfony\Component\HttpFoundation\Request;

// Under PHP's built-in server, the files assets:install copied here are served as they are.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ('cli-server' === PHP_SAPI && \is_string($path) && is_file(__DIR__ . $path)) {
    return false;
}

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$kernel = new Kernel('e2e', false);
$request = Request::createFromGlobals();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
