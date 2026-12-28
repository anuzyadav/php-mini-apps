<?php

declare(strict_types=1);

use Anuz\MiniApps\Site;
use Anuz\MiniApps\Studio;

require __DIR__ . '/../autoload.php';

$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url(is_string($uri) ? $uri : '/', PHP_URL_PATH);

// PHP's built-in server asks this script first, so let it serve the stylesheet itself.
if (PHP_SAPI === 'cli-server' && $path === '/style.css') {
    return false;
}

(new Site(Studio::default()))->handle(is_string($path) ? $path : '/', $_GET)->send();
