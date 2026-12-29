<?php
// Acceso a datos. Cada función que toca enlaces privados recibe el id de su dueño y filtra por él:
// sustituye a las políticas RLS de la versión con Supabase.
declare(strict_types=1);

const PAGE_SIZE = 50;

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config('db');
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'] ?? 3306, $c['name']),
            $c['user'],
            $c['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $pdo->exec("SET time_zone = '+00:00'");
        refresh_url_hashes();
    }
    return $pdo;
}

/** Los nombres de tabla se escriben {así} y aquí reciben el prefijo de la instalación. */
function with_prefix(string $sql, string $prefix): string
{
    return preg_replace('/\{(\w+)\}/', $prefix . '$1', $sql);
}

function run(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare(with_prefix($sql, config('db')['prefix'] ?? ''));
    $statement->execute($params);
    return $statement;
}

/** Recalcula las huellas de versiones anteriores. Si no hay ninguna, es una consulta al índice. */
function refresh_url_hashes(): void
{
    $old = 'SELECT id, url FROM {bookmarks} WHERE url_hash < ? LIMIT 500';
    while ($rows = run($old, [URL_HASH_VERSION])->fetchAll()) {
        in_transaction(static function () use ($rows) {
            foreach ($rows as $row) {
                run('UPDATE {bookmarks} SET url_hash = ? WHERE id = ? AND url = ?', [url_hash($row['url']), $row['id'], $row['url']]);
            }
        });
    }
}

function marks(array $values): string
{
    return implode(',', array_fill(0, count($values), '?'));
}

function in_transaction(callable $work)
{
    db()->beginTransaction();
    try {
        $result = $work();
        db()->commit();
        return $result;
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }
}

function is_duplicate(PDOException $e): bool
{
    return ($e->errorInfo[1] ?? null) === 1062;
}

function utc_now(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.v');
}

// --- Personas ----------------------------------------------------------------

/** Devuelve el id de la cuenta de Google y la crea la primera vez. */
function find_or_create_user(string $sub, string $email, string $name): int
{
    $find = static fn() => run('SELECT id FROM {users} WHERE google_sub = ?', [$sub])->fetchColumn();
    $id = $find();
    if ($id !== false) {
        run('UPDATE {users} SET email = ? WHERE id = ?', [$email, $id]);
        return (int) $id;
    }
    $base = username_base($email);
    $display = mb_substr(trim_text($name), 0, 80, 'UTF-8');
    for ($n = 0; $n < 10000; $n++) {
        $username = $n === 0 ? $base : "$base-$n";
        if (run('SELECT 1 FROM {users} WHERE username = ?', [$username])->fetchColumn()) {
            continue;
        }
        try {
            run(
                'INSERT INTO {users} (google_sub, email, username, display_name, created_at) VALUES (?, ?, ?, ?, ?)',
                [$sub, $email, $username, $display === '' ? null : $display, utc_now()]
            );
            return (int) db()->lastInsertId();
        } catch (PDOException $e) {
            if (!is_duplicate($e)) {
                throw $e;
            }
            // Otra petición se adelantó: con la misma cuenta, o solo con el mismo nombre.
            $id = $find();
            if ($id !== false) {
                return (int) $id;
            }
        }
    }
    throw new RuntimeException('No queda ningún nombre público libre');
}

/** Devuelve false si el nombre público ya es de otra persona. */
function update_profile(int $userId, string $username, ?string $displayName): bool
{
    try {
        run('UPDATE {users} SET username = ?, display_name = ? WHERE id = ?', [$username, $displayName, $userId]);
        return true;
    } catch (PDOException $e) {
        if (is_duplicate($e)) {
            return false;
        }
        throw $e;
    }
}

function update_tag_mode(int $userId, string $mode): void
{
    run('UPDATE {users} SET tag_filter_mode = ? WHERE id = ?', [$mode, $userId]);
}

/** Borra la cuenta; sus sesiones, enlaces y etiquetas se van con ella. */
function delete_user(int $userId): void
{
    run('DELETE FROM {users} WHERE id = ?', [$userId]);
}

/** Una persona solo tiene página si comparte algún enlace público. */
function find_public_user(string $username): ?array
{
    $row = run(
        'SELECT id, username, display_name FROM {users} u
         WHERE username = ? AND EXISTS (SELECT 1 FROM {bookmarks} b WHERE b.user_id = u.id AND b.is_public = 1)',
        [$username]
    )->fetch();
    return $row ?: null;
}

// --- Enlaces -----------------------------------------------------------------

/** Añade a cada enlace su lista de etiquetas. */
function with_tags(array $rows): array
{
    $tags = [];
    foreach (array_chunk(array_column($rows, 'id'), 1000) as $ids) {
        $found = run(
            'SELECT bookmark_id, tag FROM {bookmark_tags} WHERE bookmark_id IN (' . marks($ids) . ') ORDER BY bookmark_id, position',
            $ids
        );
        foreach ($found as $row) {
            $tags[$row['bookmark_id']][] = $row['tag'];
        }
    }
    foreach ($rows as &$row) {
        $row['tags'] = $tags[$row['id']] ?? [];
    }
    return $rows;
}

/** Condición de búsqueda y etiquetas que se suma a otra: [sql, parámetros]. */
function links_filter(string $q, array $tags): array
{
    $sql = '';
    $params = [];
    $term = clean_search($q);
    if ($term !== '') {
        $sql .= ' AND (b.title LIKE ? OR b.description LIKE ? OR b.url COLLATE utf8mb4_unicode_ci LIKE ?)';
        array_push($params, "%$term%", "%$term%", "%$term%");
    }
    foreach ($tags as $tag) {
        $sql .= ' AND EXISTS (SELECT 1 FROM {bookmark_tags} f WHERE f.bookmark_id = b.id AND f.tag = ?)';
        $params[] = $tag;
    }
    return [$sql, $params];
}

/** Condición común de mi lista y de sus etiquetas: [sql, parámetros]. */
function my_links_filter(int $userId, string $q, array $tags): array
{
    [$sql, $params] = links_filter($q, $tags);
    return ['b.user_id = ?' . $sql, array_merge([$userId], $params)];
}

function my_bookmarks(int $userId, string $q, array $tags, int $limit): array
{
    [$where, $params] = my_links_filter($userId, $q, $tags);
    return with_tags(run(
        "SELECT b.id, b.url, b.url_hash, b.title, b.description, b.is_public, b.created_at
         FROM {bookmarks} b WHERE $where ORDER BY b.created_at DESC, b.id DESC LIMIT $limit",
        $params
    )->fetchAll());
}

function all_my_bookmarks(int $userId): array
{
    return with_tags(run(
        'SELECT id, url, title, description, is_public, created_at FROM {bookmarks}
         WHERE user_id = ? ORDER BY created_at DESC, id DESC',
        [$userId]
    )->fetchAll());
}

function my_bookmark(int $userId, int $id): ?array
{
    $row = run(
        'SELECT id, url, title, description, is_public, suggested_tags FROM {bookmarks} WHERE id = ? AND user_id = ?',
        [$id, $userId]
    )->fetch();
    return $row ? with_tags([$row])[0] : null;
}

/** Etiquetas de los enlaces que cumplen el filtro, sin las ya elegidas, de más a menos usadas. */
function my_tag_counts(int $userId, string $q, array $tags): array
{
    [$where, $params] = my_links_filter($userId, $q, $tags);
    if ($tags) {
        $where .= ' AND t.tag NOT IN (' . marks($tags) . ')';
        $params = array_merge($params, $tags);
    }
    return run(
        "SELECT t.tag, COUNT(*) AS total FROM {bookmarks} b JOIN {bookmark_tags} t ON t.bookmark_id = b.id
         WHERE $where GROUP BY t.tag ORDER BY total DESC, t.tag ASC",
        $params
    )->fetchAll();
}

function save_tags(int $bookmarkId, array $tags): void
{
    if (!$tags) {
        return;
    }
    $params = [];
    foreach (array_values($tags) as $position => $tag) {
        array_push($params, $bookmarkId, $tag, $position);
    }
    run(
        'INSERT INTO {bookmark_tags} (bookmark_id, tag, position) VALUES ' . implode(',', array_fill(0, count($tags), '(?,?,?)')),
        $params
    );
}

function insert_bookmark(int $userId, array $b): void
{
    $now = utc_now();
    run(
        'INSERT INTO {bookmarks} (user_id, url, url_hash, title, description, is_public, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $userId, $b['url'], url_hash($b['url']), $b['title'], $b['description'],
            (int) $b['is_public'], $b['created_at'] ?? $now, $now,
        ]
    );
    save_tags((int) db()->lastInsertId(), $b['tags']);
}

function add_bookmark(int $userId, array $b): void
{
    in_transaction(static fn() => insert_bookmark($userId, $b));
}

function update_bookmark(int $userId, int $id, array $b): bool
{
    return in_transaction(static function () use ($userId, $id, $b) {
        $old = run(
            'SELECT url, title, description, suggested_tags FROM {bookmarks} WHERE id = ? AND user_id = ? FOR UPDATE',
            [$id, $userId]
        )->fetch();
        if (!$old) {
            return false;
        }
        // Si cambia el enlace, las sugerencias guardadas ya no lo describen.
        $same = $old['url'] === $b['url'] && $old['title'] === $b['title'] && $old['description'] === $b['description'];
        run(
            'UPDATE {bookmarks} SET url = ?, url_hash = ?, title = ?, description = ?, is_public = ?,
             suggested_tags = ?, updated_at = ? WHERE id = ?',
            [
                $b['url'], url_hash($b['url']), $b['title'], $b['description'], (int) $b['is_public'],
                $same ? $old['suggested_tags'] : null, utc_now(), $id,
            ]
        );
        run('DELETE FROM {bookmark_tags} WHERE bookmark_id = ?', [$id]);
        save_tags($id, $b['tags']);
        return true;
    });
}

function set_visibility(int $userId, int $id, bool $public): void
{
    run(
        'UPDATE {bookmarks} SET is_public = ?, updated_at = ? WHERE id = ? AND user_id = ?',
        [(int) $public, utc_now(), $id, $userId]
    );
}

function delete_bookmark(int $userId, int $id): void
{
    run('DELETE FROM {bookmarks} WHERE id = ? AND user_id = ?', [$id, $userId]);
}

/** Guarda enlaces importados, menos las direcciones que ya tiene tal cual. */
function import_bookmarks(int $userId, array $items): array
{
    $known = array_flip(run('SELECT url FROM {bookmarks} WHERE user_id = ?', [$userId])->fetchAll(PDO::FETCH_COLUMN));
    $fresh = array_filter($items, static fn($b) => !isset($known[$b['url']]));
    $saved = 0;
    $failed = false;
    foreach (array_chunk($fresh, 200) as $batch) {
        try {
            in_transaction(static function () use ($userId, $batch) {
                foreach ($batch as $b) {
                    insert_bookmark($userId, $b);
                }
            });
            $saved += count($batch);
        } catch (PDOException $e) {
            error_log('Blogroll, importación: ' . $e->getMessage());
            $failed = true;
            break;
        }
    }
    return ['saved' => $saved, 'duplicates' => count($items) - count($fresh), 'failed' => $failed];
}

function save_suggestions(int $userId, int $id, array $tags): void
{
    run(
        'UPDATE {bookmarks} SET suggested_tags = ? WHERE id = ? AND user_id = ?',
        [json_encode($tags, JSON_UNESCAPED_UNICODE), $id, $userId]
    );
}

/** Etiquetas que otras personas ponen en público a esa dirección, de más a menos repetidas. */
function tags_others_use(int $userId, string $url): array
{
    return run(
        'SELECT t.tag FROM {bookmarks} b JOIN {bookmark_tags} t ON t.bookmark_id = b.id
         WHERE b.url_hash = ? AND b.is_public = 1 AND b.user_id <> ?
         GROUP BY t.tag ORDER BY COUNT(DISTINCT b.user_id) DESC, t.tag LIMIT ' . MAX_SUGGESTED_TAGS,
        [url_hash($url), $userId]
    )->fetchAll(PDO::FETCH_COLUMN);
}

/** Etiquetas que la persona suele poner a ese sitio: en dos enlaces o más y en al menos uno de cada cuatro. */
function my_tags_for_site(int $userId, string $url): array
{
    $host = host_of($url);
    $rows = run(
        'SELECT id, url FROM {bookmarks} WHERE user_id = ? AND url COLLATE utf8mb4_unicode_ci LIKE ?
         ORDER BY created_at DESC, id DESC LIMIT 500',
        [$userId, '%://%' . addcslashes($host, '%_\\') . '%']
    )->fetchAll();
    $rows = with_tags(array_values(array_filter($rows, static fn($row) => host_of($row['url']) === $host)));
    $counts = [];
    foreach ($rows as $row) {
        foreach ($row['tags'] as $tag) {
            $counts[$tag] = ($counts[$tag] ?? 0) + 1;
        }
    }
    arsort($counts);
    $usual = array_filter($counts, static fn($n) => $n >= 2 && $n * 4 >= count($rows));
    return array_map('strval', array_keys($usual));
}

/** Etiquetas de sus últimos enlaces, para que la IA las reutilice. */
function recent_tags(int $userId): array
{
    $rows = run(
        'SELECT t.tag FROM (SELECT id, created_at FROM {bookmarks} WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 200) b
         JOIN {bookmark_tags} t ON t.bookmark_id = b.id ORDER BY b.created_at DESC, b.id DESC, t.position',
        [$userId]
    )->fetchAll(PDO::FETCH_COLUMN);
    return array_slice(unique_strings($rows), 0, 80);
}

// --- Enlaces públicos ----------------------------------------------------------

function public_bookmarks(int $ownerId, string $tag): array
{
    $sql = '';
    $params = [$ownerId];
    if ($tag !== '') {
        $sql = 'AND EXISTS (SELECT 1 FROM {bookmark_tags} f WHERE f.bookmark_id = b.id AND f.tag = ?)';
        $params[] = $tag;
    }
    return with_tags(run(
        "SELECT b.id, b.url, b.title, b.description, b.created_at FROM {bookmarks} b
         WHERE b.user_id = ? AND b.is_public = 1 $sql ORDER BY b.created_at DESC, b.id DESC LIMIT 200",
        $params
    )->fetchAll());
}

/**
 * Enlaces públicos de todas las personas, cada dirección una sola vez. El título y la nota son de quien
 * la guardó primero; las etiquetas, de todas; la fecha, la de la última vez que alguien la guardó.
 */
function everyones_bookmarks(string $q, string $tag, int $limit, int $offset): array
{
    $where = '';
    $params = [];
    // Basta con que cumpla la búsqueda o lleve la etiqueta lo que guardó una de las personas.
    foreach ([links_filter($q, []), links_filter('', $tag === '' ? [] : [$tag])] as [$filter, $values]) {
        if ($filter !== '') {
            $where .= " AND p.url_hash IN (SELECT b.url_hash FROM {bookmarks} b WHERE b.is_public = 1$filter)";
            $params = array_merge($params, $values);
        }
    }
    $links = run(
        "SELECT p.url_hash, COUNT(DISTINCT p.user_id) AS savers, MAX(p.created_at) AS latest
         FROM {bookmarks} p WHERE p.is_public = 1$where
         GROUP BY p.url_hash ORDER BY latest DESC, p.url_hash LIMIT $limit OFFSET $offset",
        $params
    )->fetchAll();
    if (!$links) {
        return [];
    }

    $hashes = array_column($links, 'url_hash');
    $rows = with_tags(run(
        'SELECT b.id, b.url, b.url_hash, b.title, b.description, u.username
         FROM {bookmarks} b JOIN {users} u ON u.id = b.user_id
         WHERE b.is_public = 1 AND b.url_hash IN (' . marks($hashes) . ') ORDER BY b.created_at, b.id',
        $hashes
    )->fetchAll());
    $first = [];
    $tags = [];
    foreach ($rows as $row) {
        $first += [$row['url_hash'] => $row];
        $tags[$row['url_hash']] = array_merge($tags[$row['url_hash']] ?? [], $row['tags']);
    }
    $result = [];
    foreach ($links as $link) {
        $hash = $link['url_hash'];
        // Entre las dos consultas alguien puede haberlo borrado.
        if (isset($first[$hash])) {
            $result[] = [
                'tags' => array_slice(unique_strings($tags[$hash]), 0, MAX_TAGS),
                'created_at' => $link['latest'],
                'savers' => (int) $link['savers'],
            ] + $first[$hash];
        }
    }
    return $result;
}

/** Una dirección pública al azar. Todas tienen la misma probabilidad, las guarde una persona o muchas. */
function random_public_url(): ?string
{
    $hash = run('SELECT url_hash FROM {bookmarks} WHERE is_public = 1 GROUP BY url_hash ORDER BY RAND() LIMIT 1')->fetchColumn();
    $url = run(
        'SELECT url FROM {bookmarks} WHERE url_hash = ? AND is_public = 1 ORDER BY created_at, id LIMIT 1',
        [(string) $hash]
    )->fetchColumn();
    return $url === false ? null : $url;
}

/** Todas las etiquetas públicas y en cuántas direcciones distintas aparece cada una. */
function everyones_tag_counts(): array
{
    return run(
        'SELECT t.tag, COUNT(DISTINCT b.url_hash) AS total FROM {bookmarks} b JOIN {bookmark_tags} t ON t.bookmark_id = b.id
         WHERE b.is_public = 1 GROUP BY t.tag ORDER BY total DESC, t.tag ASC'
    )->fetchAll();
}

/** Cuántas otras personas guardan en público cada dirección: [url_hash => total]. */
function saver_counts(int $userId, array $hashes): array
{
    $counts = [];
    foreach (array_chunk(unique_strings($hashes), 1000) as $chunk) {
        $counts += run(
            'SELECT url_hash, COUNT(DISTINCT user_id) FROM {bookmarks}
             WHERE url_hash IN (' . marks($chunk) . ') AND is_public = 1 AND user_id <> ? GROUP BY url_hash',
            array_merge($chunk, [$userId])
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $counts;
}

/** Las personas que guardan en público una dirección. */
function savers_of(string $url): array
{
    return with_tags(run(
        'SELECT b.id, u.username, u.display_name, b.description, b.created_at
         FROM {bookmarks} b JOIN {users} u ON u.id = b.user_id
         WHERE b.url_hash = ? AND b.is_public = 1
         ORDER BY b.created_at DESC, b.id DESC LIMIT 200',
        [url_hash($url)]
    )->fetchAll());
}
