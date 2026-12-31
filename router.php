<?php
/**
 * Router for PHP's built-in development server.
 * Usage: php -S 127.0.0.1:8080 router.php
 *
 * Blocks private app files (database, includes, setup utilities) while serving
 * the public pages and static assets normally.
 */

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rawurldecode($uri);

$blocked = $path === '/'
    ? false
    : (bool)preg_match(
        '#^/(?:includes(?:/|$)|config\.php$|google-config(?:\.example)?\.php$|setup_db\.php$|setup\.bat$|router\.php$|Dockerfile$|README\.md$|DEPLOY\.md$|\.|.*\.(?:db|sqlite|sqlite3|db-wal|db-shm|db-journal|bat|md|log)$)#i',
        $path
    );

if ($blocked) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Not found\n";
    return true;
}

// Uploaded files are limited to the image extensions the app accepts.
if (str_starts_with(strtolower($path), '/uploads/') && !preg_match('/\.(?:jpe?g|png|webp)$/i', $path)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Not found\n";
    return true;
}

return false;
