<?php
// Petición, respuesta y ayudas para las vistas.
declare(strict_types=1);

function config(string $key)
{
    return $GLOBALS['blogroll_config'][$key] ?? null;
}

/** Carpeta en la que está instalada la aplicación: "" o "/blogroll". */
function base_path(): string
{
    return rtrim((string) parse_url(config('base_url'), PHP_URL_PATH), '/');
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Dirección interna; los parámetros vacíos se omiten. */
function url(string $path, array $query = []): string
{
    $query = array_filter($query, static fn($v) => $v !== null && $v !== '');
    return base_path() . $path . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
}

/** Página pública de una etiqueta de una persona: /u/ana/viajes. */
function profile_tag_url(string $username, string $tag): string
{
    // Muchos servidores rechazan estos signos en el camino, aunque vayan codificados.
    if (preg_match('~[/\\\\?%]|^\.~', $tag)) {
        return url("/u/$username", ['tag' => $tag]);
    }
    return url("/u/$username/" . rawurlencode($tag));
}

function asset(string $file): string
{
    return url("/assets/$file", ['v' => (string) filemtime(dirname(__DIR__) . "/assets/$file")]);
}

function query(string $name): string
{
    return clean_text($_GET[$name] ?? '');
}

function post(string $name): string
{
    return clean_text($_POST[$name] ?? '');
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function redirect(string $location, int $status = 303): void
{
    header('Location: ' . $location, true, $status);
    exit;
}

/** Aviso breve que se muestra en la siguiente página. */
function flash(string $message): void
{
    set_app_cookie('blogroll_flash', $message, time() + 60);
}

function take_flash(): string
{
    $message = clean_text(cookie_value('blogroll_flash'));
    if ($message !== '') {
        set_app_cookie('blogroll_flash', '', 1);
    }
    return $message;
}

function view(string $name, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require __DIR__ . "/views/$name.php";
    return (string) ob_get_clean();
}

/** $meta: title, description, type (og:type) y noindex. */
function page(string $view, array $vars, array $meta, int $status = 200): void
{
    $content = view($view, $vars);
    $html = view('layout', ['content' => $content, 'meta' => $meta, 'user' => current_user(), 'flash' => take_flash()]);
    http_response_code($status);
    echo $html;
    exit;
}

function abort(int $status, string $title, string $text): void
{
    page('message', ['title' => $title, 'text' => $text], ['title' => "$title — Blogroll", 'noindex' => true], $status);
}

function not_found(): void
{
    abort(404, 'Página no encontrada', 'La página que buscas no existe o se ha movido.');
}

/** La persona que ha entrado; si no hay nadie, enseña la entrada y después vuelve a esta página. */
function require_user(): array
{
    $user = current_user();
    if ($user) {
        return $user;
    }
    auth_page(is_post() ? '' : substr($_SERVER['REQUEST_URI'], strlen(base_path())));
    exit;
}

function auth_page(string $next, string $error = ''): void
{
    page('auth', ['next' => safe_path($next) ?? '', 'error' => $error], [
        'title' => 'Entrar — Blogroll',
        'description' => 'Entra en Blogroll con tu cuenta de Google.',
        'noindex' => true,
    ]);
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Envía un POST y devuelve [estado HTTP, cuerpo]; estado 0 si no hubo conexión. */
function http_post(string $url, string $body, array $headers, int $timeout): array
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => $timeout,
    ]);
    $response = curl_exec($curl);
    if ($response === false) {
        error_log('Blogroll, conexión con ' . parse_url($url, PHP_URL_HOST) . ': ' . curl_error($curl));
        return [0, ''];
    }
    return [(int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $response];
}
