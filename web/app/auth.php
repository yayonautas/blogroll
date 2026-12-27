<?php
// Entrada con Google (OAuth 2.0 + OpenID Connect) y sesiones.
declare(strict_types=1);

const SESSION_COOKIE = 'blogroll_session';
const STATE_COOKIE = 'blogroll_login';
const SESSION_DAYS = 60;

function random_token(): string
{
    return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
}

function set_app_cookie(string $name, string $value, int $expires): void
{
    setcookie($name, $value, [
        'expires' => $expires,
        'path' => base_path() . '/',
        'secure' => strncmp(config('base_url'), 'https://', 8) === 0,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function cookie_value(string $name): string
{
    $value = $_COOKIE[$name] ?? '';
    return is_string($value) ? $value : '';
}

function utc_in(int $seconds): string
{
    return gmdate('Y-m-d H:i:s', time() + $seconds);
}

/** La persona que ha entrado, o null. */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $token = cookie_value(SESSION_COOKIE);
    if ($token === '') {
        return $user = null;
    }
    $row = run(
        'SELECT u.id, u.username, u.display_name, u.tag_filter_mode, s.expires_at
         FROM {sessions} s JOIN {users} u ON u.id = s.user_id WHERE s.token_hash = ? AND s.expires_at > ?',
        [hash('sha256', $token), utc_in(0)]
    )->fetch();
    if (!$row) {
        return $user = null;
    }
    // Se alarga con el uso, como mucho una vez al día.
    if ($row['expires_at'] < utc_in((SESSION_DAYS - 1) * 86400)) {
        run('UPDATE {sessions} SET expires_at = ? WHERE token_hash = ?', [utc_in(SESSION_DAYS * 86400), hash('sha256', $token)]);
        set_app_cookie(SESSION_COOKIE, $token, time() + SESSION_DAYS * 86400);
    }
    $row['id'] = (int) $row['id'];
    return $user = $row;
}

function start_session(int $userId): void
{
    run('DELETE FROM {sessions} WHERE expires_at <= ?', [utc_in(0)]);
    $token = random_token();
    run(
        'INSERT INTO {sessions} (token_hash, user_id, expires_at) VALUES (?, ?, ?)',
        [hash('sha256', $token), $userId, utc_in(SESSION_DAYS * 86400)]
    );
    set_app_cookie(SESSION_COOKIE, $token, time() + SESSION_DAYS * 86400);
}

function end_session(): void
{
    run('DELETE FROM {sessions} WHERE token_hash = ?', [hash('sha256', cookie_value(SESSION_COOKIE))]);
    set_app_cookie(SESSION_COOKIE, '', 1);
}

/** Ligado a la sesión: otra web no puede conocerlo ni enviar formularios en nombre de la persona. */
function csrf_token(): string
{
    return hash_hmac('sha256', 'csrf', cookie_value(SESSION_COOKIE));
}

function check_csrf(): void
{
    if (!hash_equals(csrf_token(), post('csrf'))) {
        abort(403, 'La página ha caducado', 'Vuelve atrás, recárgala e inténtalo de nuevo.');
    }
}

/** Prepara la entrada y devuelve la dirección de Google a la que hay que ir. */
function google_login_url(string $next): string
{
    $state = random_token();
    $nonce = random_token();
    $verifier = random_token();
    run('DELETE FROM {login_attempts} WHERE expires_at <= ?', [utc_in(0)]);
    run(
        'INSERT INTO {login_attempts} (state_hash, nonce, verifier, next_path, expires_at) VALUES (?, ?, ?, ?, ?)',
        [hash('sha256', $state), $nonce, $verifier, $next, utc_in(600)]
    );
    set_app_cookie(STATE_COOKIE, $state, time() + 600);
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => config('google')['client_id'],
        'redirect_uri' => config('base_url') . '/auth/callback',
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'nonce' => $nonce,
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
    ], '', '&', PHP_QUERY_RFC3986);
}

/** Termina la entrada cuando Google devuelve a la persona. Devuelve la ruta a la que quería ir. */
function finish_google_login(string $state, string $code): string
{
    $cookie = cookie_value(STATE_COOKIE);
    set_app_cookie(STATE_COOKIE, '', 1);
    if ($state === '' || $code === '' || !hash_equals($cookie, $state)) {
        throw new RuntimeException('El parámetro state no coincide');
    }
    $hash = hash('sha256', $state);
    $attempt = run('SELECT * FROM {login_attempts} WHERE state_hash = ? AND expires_at > ?', [$hash, utc_in(0)])->fetch();
    // Cada intento sirve una vez.
    if (!$attempt || run('DELETE FROM {login_attempts} WHERE state_hash = ?', [$hash])->rowCount() !== 1) {
        throw new RuntimeException('Intento de entrada caducado');
    }
    [$status, $body] = http_post('https://oauth2.googleapis.com/token', http_build_query([
        'client_id' => config('google')['client_id'],
        'client_secret' => config('google')['client_secret'],
        'code' => $code,
        'code_verifier' => $attempt['verifier'],
        'grant_type' => 'authorization_code',
        'redirect_uri' => config('base_url') . '/auth/callback',
    ]), ['Content-Type: application/x-www-form-urlencoded'], 15);
    $data = json_decode($body, true);
    if ($status !== 200 || !is_string($data['id_token'] ?? null)) {
        throw new RuntimeException("Google respondió $status: " . (is_string($data['error'] ?? null) ? $data['error'] : 'sin detalle'));
    }
    $claims = google_claims($data['id_token'], config('google')['client_id'], $attempt['nonce'], time());
    start_session(find_or_create_user($claims['sub'], $claims['email'], $claims['name']));
    return $attempt['next_path'];
}

/**
 * Lee y comprueba el id_token. No hace falta verificar la firma porque llega directamente
 * de Google por HTTPS, y no a través del navegador (OpenID Connect Core, 3.1.3.7).
 */
function google_claims(string $idToken, string $clientId, string $nonce, int $now): array
{
    $payload = explode('.', $idToken)[1] ?? '';
    $claims = json_decode((string) base64_decode(strtr($payload, '-_', '+/')), true);
    if (
        !is_array($claims)
        || !in_array($claims['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
        || ($claims['aud'] ?? '') !== $clientId
        || ($claims['nonce'] ?? '') !== $nonce
        || (int) ($claims['exp'] ?? 0) < $now - 60
        || !is_string($claims['sub'] ?? null)
        || $claims['sub'] === ''
    ) {
        throw new RuntimeException('El id_token de Google no es válido');
    }
    return [
        'sub' => $claims['sub'],
        'email' => mb_substr(clean_text($claims['email'] ?? ''), 0, 320, 'UTF-8'),
        'name' => clean_text($claims['name'] ?? ''),
    ];
}
