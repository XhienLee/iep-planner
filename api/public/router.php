<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (str_starts_with($path, '/api/') || $path === '/api') {
    require __DIR__ . '/index.php';

    return true;
}

$file = realpath(__DIR__ . $path);
if ($path !== '/' && $file !== false && str_starts_with($file, __DIR__) && is_file($file)) {
    return false;
}

$spa = __DIR__ . '/index.html';
if (is_file($spa)) {
    header('Content-Type: text/html; charset=utf-8');
    readfile($spa);

    return true;
}

http_response_code(404);
echo 'Build the frontend first: cd web && npm run build';

return true;
