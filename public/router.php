<?php
/**
 * Router for PHP's built-in server only:
 *   php -S 127.0.0.1:8000 -t public public/router.php
 * It serves real files as they are, and sends anything else to the friendly 404 page,
 * which is what the .htaccess ErrorDocument line does under Apache.
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;                       // let the server deliver it
}
if ($path === '/' || is_dir($file)) {
    $index = rtrim($file, '/') . '/index.php';
    if (is_file($index)) {
        require $index;
        return true;
    }
}
http_response_code(404);
require __DIR__ . '/404.php';
