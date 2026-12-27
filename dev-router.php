<?php
// Solo para desarrollo: hace de .htaccess con el servidor de PHP. No se sube al hosting.
//   php -S localhost:8090 -t web dev-router.php
$path = rawurldecode(explode('?', $_SERVER['REQUEST_URI'], 2)[0]);
if (preg_match('~^/app(/|$)|/\.~i', $path)) {
    http_response_code(403);
    exit('Forbidden');
}
if ($path !== '/' && $path !== '/index.php' && is_file(__DIR__ . '/web' . $path)) {
    return false;
}
require __DIR__ . '/web/index.php';
