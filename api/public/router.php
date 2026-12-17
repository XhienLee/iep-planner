<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (str_starts_with($path, '/api/') || $path === '/api') {
    require __DIR__ . '/index.php';

    return true;
}

$file = realpath(__DIR__ . $path);
if ($path !== '/' && $file !== false && str_starts_with($file, __DIR__) && is_file($file)) {
    if (str_ends_with($file, '.webmanifest')) {
        header('Content-Type: application/manifest+json');
        readfile($file);

        return true;
    }
    if (str_ends_with($file, 'sw.js')) {
        header('Content-Type: text/javascript; charset=utf-8');
        header('Cache-Control: no-cache');
        readfile($file);

        return true;
    }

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
