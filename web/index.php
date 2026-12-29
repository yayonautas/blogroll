<?php
// Única puerta de entrada: .htaccess envía aquí todo lo que no sea un archivo.
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: private, no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; font-src 'self'; img-src 'self'; "
    . "connect-src 'self'; form-action 'self' https://accounts.google.com; base-uri 'none'; frame-ancestors 'none'");

function setup_problem(string $text): void
{
    http_response_code(503);
    exit('<!doctype html><meta charset="utf-8"><title>Blogroll</title><p>' . $text);
}

$missing = array_filter(['pdo_mysql', 'mbstring', 'curl', 'json'], static fn($x) => !extension_loaded($x));
if (PHP_VERSION_ID < 80000 || $missing) {
    setup_problem('Blogroll necesita PHP 8.0 o posterior' . ($missing ? ' y estas extensiones: ' . implode(', ', $missing) : '') . '.');
}
if (!is_file(__DIR__ . '/app/config.php')) {
    header('Location: ' . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/install.php', true, 302);
    exit;
}

ini_set('display_errors', '0');
ini_set('log_errors', '1');
$blogroll_config = require __DIR__ . '/app/config.php';
$blogroll_config['base_url'] = rtrim($blogroll_config['base_url'], '/');
foreach (['http', 'lib', 'store', 'auth', 'suggestions', 'pages'] as $file) {
    require __DIR__ . "/app/$file.php";
}

$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
if (base_path() !== '' && strpos($path, base_path()) === 0) {
    $path = substr($path, strlen(base_path()));
}
$path = '/' . trim(clean_text(rawurldecode($path)), '/');

$routes = [
    'GET /' => 'home_page',
    'GET /auth' => 'login_page',
    'POST /auth/google' => 'google_start',
    'GET /auth/callback' => 'google_callback',
    'POST /logout' => 'logout_action',
    'GET /links' => 'links_page',
    'POST /links' => 'links_page',
    'POST /links/suggest' => 'suggest_action',
    'GET /add' => 'add_page',
    'POST /add' => 'add_page',
    'GET /savers' => 'savers_page',
    'GET /settings' => 'settings_page',
    'POST /settings' => 'settings_page',
    'GET /settings/export' => 'export_action',
    'GET /blogroll' => 'blogroll_page',
    'GET /random' => 'random_action',
    'GET /bookmarklet' => 'bookmarklet_page',
    'GET /privacidad' => 'privacy_page',
];
$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];

try {
    if (isset($routes["$method $path"])) {
        $routes["$method $path"]();
    } elseif ($method === 'GET' && preg_match('~^/u/([^/]+)(?:/([^/]+))?$~D', $path, $match)) {
        profile_page($match[1], $match[2] ?? '');
    } else {
        not_found();
    }
} catch (Throwable $e) {
    error_log('Blogroll: ' . $e);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width">',
        '<title>Esta página no se pudo cargar</title><h1>Esta página no se pudo cargar</h1>',
        '<p>Algo ha fallado por nuestra parte. Puedes intentarlo de nuevo o <a href="', e(url('/')), '">volver al inicio</a>.</p>';
}
