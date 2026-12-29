<?php
// Una función por página.
declare(strict_types=1);

function form_values(): array
{
    return [
        'url' => post('url'),
        'title' => post('title'),
        'description' => post('description'),
        'tags' => post('tags'),
        'is_public' => post('is_public') === '1',
    ];
}

/** Valida el formulario de un enlace: [datos, error]. */
function form_bookmark(array $values): array
{
    return validate_bookmark(['tags' => parse_tags($values['tags'])] + $values);
}

function home_page(): void
{
    if (current_user()) {
        redirect(url('/links'));
    }
    page('home', [], [
        'title' => 'Blogroll — Guarda y comparte lo que lees',
        'description' => 'Un guardador de enlaces minimalista. Entra con Google, guarda lo que lees con etiquetas y decide qué es privado y qué compartes en tu página pública.',
    ]);
}

function login_page(): void
{
    if (current_user()) {
        redirect(url('/links'));
    }
    auth_page(query('redirect'));
}

function google_start(): void
{
    redirect(google_login_url(safe_path(post('next')) ?? '/links'));
}

function google_callback(): void
{
    try {
        $next = finish_google_login(query('state'), query('code'));
    } catch (RuntimeException $e) {
        if ($e instanceof PDOException) {
            throw $e;
        }
        error_log('Blogroll, entrada con Google: ' . $e->getMessage());
        auth_page('', 'No se pudo entrar con Google. Inténtalo de nuevo.');
    }
    redirect(base_path() . (safe_path($next) ?? '/links'));
}

function logout_action(): void
{
    check_csrf();
    end_session();
    redirect(url('/'));
}

function add_page(): void
{
    $user = require_user();
    $error = '';
    if (is_post()) {
        check_csrf();
        $values = form_values();
        [$bookmark, $error] = form_bookmark($values);
        if ($bookmark) {
            add_bookmark($user['id'], $bookmark);
            // Abierta desde el botón de guardar: se confirma y se cierra la ventanita.
            if (post('popup') === '1') {
                redirect(url('/add', ['saved' => '1']));
            }
            flash('Enlace guardado');
            redirect(url('/links'));
        }
    } else {
        $values = [
            'url' => query('url'),
            'title' => mb_substr(query('title'), 0, 300, 'UTF-8'),
            'description' => mb_substr(query('description'), 0, 2000, 'UTF-8'),
            'tags' => '',
            'is_public' => false,
        ];
    }
    page(query('saved') === '1' && !is_post() ? 'saved' : 'add', ['values' => $values, 'error' => $error], [
        'title' => 'Guardar enlace — Blogroll',
        'description' => 'Guarda un enlace nuevo en Blogroll.',
        'noindex' => true,
    ]);
}

function links_page(): void
{
    $user = require_user();
    $mode = $user['tag_filter_mode'];
    $single = $mode === 'single';
    $q = trim_text(query('q'));
    $path = active_tags($mode, parse_tag_path(query('tags') !== '' ? query('tags') : query('tag')));
    $show = min(max(PAGE_SIZE, (int) query('show')), 100000);
    $here = ['q' => $q, 'tags' => implode(',', $path), 'show' => $show > PAGE_SIZE ? $show : null];
    $editing = (int) query('edit');
    $values = null;
    $error = '';

    if (is_post()) {
        check_csrf();
        $id = (int) post('id');
        $anchor = "#b-$id";
        switch (post('action')) {
            case 'update':
                $values = form_values();
                [$bookmark, $error] = form_bookmark($values);
                if ($bookmark) {
                    update_bookmark($user['id'], $id, $bookmark) || not_found();
                    redirect(url('/links', $here) . $anchor);
                }
                $editing = $id;
                break;
            case 'visibility':
                set_visibility($user['id'], $id, post('public') === '1');
                redirect(url('/links', $here) . $anchor);
                break;
            case 'delete':
                delete_bookmark($user['id'], $id);
                flash('Enlace borrado');
                redirect(url('/links', $here));
                break;
            default:
                not_found();
        }
    }

    $bookmarks = my_bookmarks($user['id'], $q, $path, $show + 1);
    $more = count($bookmarks) > $show;
    $bookmarks = array_slice($bookmarks, 0, $show);
    page('links', [
        'user' => $user,
        'single' => $single,
        'mode' => $mode,
        'q' => $q,
        'path' => $path,
        'show' => $show,
        'here' => $here,
        'bookmarks' => $bookmarks,
        'more' => $more,
        'savers' => saver_counts($user['id'], array_column($bookmarks, 'url_hash')),
        // Con una sola etiqueta, la barra lateral muestra siempre todas.
        'tagCounts' => my_tag_counts($user['id'], $single ? '' : $q, $single ? [] : $path),
        'editing' => $editing,
        'confirming' => (int) query('confirm'),
        'values' => $values,
        'error' => $error,
    ], [
        'title' => 'Mis enlaces — Blogroll',
        'description' => 'Tus enlaces guardados en Blogroll.',
        'noindex' => true,
    ]);
}

/** Etiquetas sugeridas, en JSON; las piden los formularios de guardar y editar. */
function suggest_action(): void
{
    $user = current_user();
    header('Content-Type: application/json; charset=utf-8');
    if (!$user || !hash_equals(csrf_token(), post('csrf'))) {
        http_response_code(403);
        echo '{"tags":[],"error":"No se pudieron sugerir etiquetas ahora."}';
        return;
    }
    $form = [
        'url' => mb_substr(post('url'), 0, 2048, 'UTF-8'),
        'title' => mb_substr(post('title'), 0, 300, 'UTF-8'),
        'description' => mb_substr(post('description'), 0, 2000, 'UTF-8'),
    ];
    echo json_encode(suggestions_for($user['id'], (int) post('id'), $form, post('ai') === '1'), JSON_UNESCAPED_UNICODE);
}

function savers_page(): void
{
    $url = query('url');
    page('savers', ['url' => $url, 'savers' => $url === '' ? [] : savers_of($url)], [
        'title' => 'Quién guarda este enlace — Blogroll',
        'description' => 'Las personas que guardan este enlace en público.',
        'noindex' => true,
    ]);
}

function settings_page(): void
{
    $user = require_user();
    $username = $user['username'];
    $displayName = $user['display_name'] ?? '';
    $error = '';
    $importResult = '';

    if (is_post()) {
        // PHP descarta el formulario entero cuando el archivo supera post_max_size.
        if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $importResult = 'El archivo es demasiado grande (máximo 10 MB).';
        } else {
            check_csrf();
            switch (post('action')) {
                case 'profile':
                    $username = mb_strtolower(trim_text(post('username')), 'UTF-8');
                    $displayName = mb_substr(trim_text(post('display_name')), 0, 80, 'UTF-8');
                    if (!preg_match(USERNAME_PATTERN, $username)) {
                        $error = 'Usa de 3 a 30 letras minúsculas, números o guiones';
                    } elseif (!update_profile($user['id'], $username, $displayName === '' ? null : $displayName)) {
                        $error = 'Ese nombre ya está en uso. Prueba con otro.';
                    } else {
                        flash('Ajustes guardados');
                        redirect(url('/settings'));
                    }
                    break;
                case 'mode':
                    update_tag_mode($user['id'], post('mode') === 'single' ? 'single' : 'path');
                    flash('Ajustes guardados');
                    redirect(url('/settings'));
                    break;
                case 'import':
                    $importResult = import_upload($user['id'], $_FILES['file'] ?? []);
                    break;
                case 'delete':
                    delete_user($user['id']);
                    end_session();
                    flash('Tu cuenta se ha eliminado');
                    redirect(url('/'));
                    break;
                default:
                    not_found();
            }
        }
    }

    page('settings', compact('user', 'username', 'displayName', 'error', 'importResult'), [
        'title' => 'Ajustes — Blogroll',
        'description' => 'Tu nombre público, tus datos y tu cuenta de Blogroll.',
        'noindex' => true,
    ]);
}

/** Importa el archivo subido y devuelve el resumen que se enseña. */
function import_upload(int $userId, array $file): string
{
    $status = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if (in_array($status, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || ($file['size'] ?? 0) > MAX_IMPORT_FILE_BYTES) {
        return 'El archivo es demasiado grande (máximo 10 MB).';
    }
    if ($status === UPLOAD_ERR_NO_FILE) {
        return 'Elige un archivo.';
    }
    if ($status !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'No se pudo leer el archivo.';
    }
    set_time_limit(180);
    $parsed = parse_import_file(
        (string) file_get_contents($file['tmp_name']),
        new DateTimeImmutable('now', new DateTimeZone('UTC'))
    );
    $found = count($parsed['bookmarks']);
    if ($found === 0) {
        return 'No hemos encontrado enlaces en ese archivo.';
    }
    $result = import_bookmarks($userId, array_slice($parsed['bookmarks'], 0, MAX_IMPORT_LINKS));
    $parts = ["Enlaces importados: {$result['saved']}."];
    if ($result['duplicates'] > 0) {
        $parts[] = "Ya los tenías: {$result['duplicates']}.";
    }
    if ($parsed['skipped'] > 0) {
        $parts[] = "No eran direcciones web válidas: {$parsed['skipped']}.";
    }
    if ($found > MAX_IMPORT_LINKS) {
        $parts[] = 'Se quedaron fuera por el límite de ' . MAX_IMPORT_LINKS . ': ' . ($found - MAX_IMPORT_LINKS) . '.';
    }
    if ($result['failed']) {
        $parts[] = 'La importación se interrumpió; vuelve a subir el archivo para seguir.';
    }
    return implode(' ', $parts);
}

function export_action(): void
{
    $user = require_user();
    $bookmarks = array_map(static fn($b) => [
        'url' => $b['url'],
        'title' => $b['title'],
        'description' => $b['description'],
        'tags' => $b['tags'],
        'is_public' => (bool) $b['is_public'],
        'created_at' => iso_date($b['created_at']),
    ], all_my_bookmarks($user['id']));
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="blogroll-enlaces.json"');
    echo json_encode(
        ['username' => $user['username'], 'bookmarks' => $bookmarks],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
}

function profile_page(string $name, string $pathTag): void
{
    $username = mb_strtolower($name, 'UTF-8');
    $owner = preg_match(USERNAME_PATTERN, $username) ? find_public_user($username) : null;
    if (!$owner) {
        page('profile-missing', ['username' => $username], ['title' => 'Blogroll', 'noindex' => true], 404);
    }
    $given = $pathTag !== '' ? $pathTag : query('tag');
    $tag = mb_substr(mb_strtolower($given, 'UTF-8'), 0, MAX_TAG_LENGTH, 'UTF-8');
    // Una sola dirección por página: las antiguas (?tag=) y las que llevan mayúsculas van a la buena.
    if ($tag !== '') {
        $address = profile_tag_url($owner['username'], $tag);
        if ($name !== $owner['username'] || $given !== $tag || ($pathTag === '') !== (strpos($address, '?') !== false)) {
            redirect($address, 301);
        }
    }

    $bookmarks = public_bookmarks((int) $owner['id'], $tag);
    $by = $owner['display_name'] ?? '@' . $owner['username'];
    // Una etiqueta que solo está en enlaces privados responde igual que una que no existe.
    $missing = $tag !== '' && !$bookmarks;
    page('profile', ['owner' => $owner, 'tag' => $tag, 'bookmarks' => $bookmarks], [
        'title' => $tag === '' ? "Enlaces de $by — Blogroll" : "#$tag, enlaces de $by — Blogroll",
        'description' => $tag === ''
            ? "Los enlaces públicos que $by guarda y comparte en Blogroll."
            : "Los enlaces públicos sobre $tag que $by guarda y comparte en Blogroll.",
        'type' => $tag === '' ? 'profile' : 'website',
        'noindex' => $missing,
    ], $missing ? 404 : 200);
}

function blogroll_page(): void
{
    $tag = mb_substr(query('tag'), 0, MAX_TAG_LENGTH, 'UTF-8');
    $q = trim_text(query('q'));
    $number = min(max(1, (int) query('pagina')), 100000);
    $bookmarks = everyones_bookmarks($q, $tag, PAGE_SIZE + 1, ($number - 1) * PAGE_SIZE);
    page('blogroll', [
        'q' => $q,
        'tag' => $tag,
        'number' => $number,
        'more' => count($bookmarks) > PAGE_SIZE,
        'bookmarks' => array_slice($bookmarks, 0, PAGE_SIZE),
        'tagCounts' => everyones_tag_counts(),
    ], [
        'title' => $tag === '' ? 'Enlaces de todos — Blogroll' : "Enlaces sobre $tag — Blogroll",
        'description' => 'Los enlaces públicos que guardan y comparten todas las personas que usan Blogroll.',
    ]);
}

/** Salta a un enlace público al azar. */
function random_action(): void
{
    header('X-Robots-Tag: noindex');
    $url = random_public_url();
    if ($url === null) {
        redirect(url('/blogroll'));
    }
    // Una cabecera solo admite ASCII: lo demás (ñ, acentos) va codificado.
    redirect(preg_replace_callback('/[^\x21-\x7E]/', static fn($m) => rawurlencode($m[0]), $url));
}

function bookmarklet_page(): void
{
    $target = json_encode(config('base_url') . '/add', JSON_UNESCAPED_SLASHES);
    page('bookmarklet', ['code' => "javascript:(function(){var d=document,e=encodeURIComponent,"
        . "s=window.getSelection?String(window.getSelection()):'',"
        . "m=d.querySelector('meta[name=\"description\"]');"
        . "window.open($target+'?url='+e(location.href)+'&title='+e(d.title)"
        . "+'&description='+e((s||(m&&m.content)||'').slice(0,500)),"
        . "'blogroll','width=560,height=680')})()"], [
        'title' => 'Botón de guardar — Blogroll',
        'description' => 'Añade a tu navegador un botón para guardar en Blogroll la página que estás leyendo con un solo clic.',
    ]);
}

function privacy_page(): void
{
    page('privacy', ['legal' => config('legal')], [
        'title' => 'Privacidad y cookies — Blogroll',
        'description' => 'Qué datos guarda Blogroll, para qué los usa, quién los recibe y cómo ejercer tus derechos sobre ellos.',
        'type' => 'article',
    ]);
}
