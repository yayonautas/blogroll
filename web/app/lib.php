<?php
// Reglas de la aplicación: funciones puras, sin base de datos ni petición.
declare(strict_types=1);

const MAX_TAGS = 20;
const MAX_TAG_LENGTH = 40;
const MAX_SUGGESTED_TAGS = 8;
const MAX_IMPORT_LINKS = 5000;
const MAX_IMPORT_FILE_BYTES = 10 * 1024 * 1024;
const USERNAME_PATTERN = '/^[a-z0-9][a-z0-9-]{2,29}$/D';

/** Deja un texto recibido en UTF-8 válido, con saltos de línea \n y sin bytes nulos. */
function clean_text($value): string
{
    if (!is_string($value)) {
        return '';
    }
    return str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], mb_scrub($value, 'UTF-8'));
}

function trim_text(string $value): string
{
    return preg_replace('/^[\s\p{Z}\x{FEFF}]+|[\s\p{Z}\x{FEFF}]+$/u', '', $value) ?? '';
}

/** Quita los valores repetidos y conserva el orden y el tipo texto. */
function unique_strings(array $values): array
{
    $out = [];
    foreach ($values as $value) {
        if (!in_array($value, $out, true)) {
            $out[] = $value;
        }
    }
    return $out;
}

/** Convierte "Diseño, #UX  lectura" en ["diseño", "ux", "lectura"]. */
function parse_tags(string $input): array
{
    $tags = [];
    foreach (preg_split('/[\s,]+/u', $input) ?: [] as $raw) {
        $tag = mb_substr(mb_strtolower(ltrim($raw, '#'), 'UTF-8'), 0, MAX_TAG_LENGTH, 'UTF-8');
        if ($tag !== '' && !in_array($tag, $tags, true)) {
            $tags[] = $tag;
        }
        if (count($tags) >= MAX_TAGS) {
            break;
        }
    }
    return $tags;
}

/** Añade https:// si la dirección no lleva esquema. */
function normalize_url(string $input): string
{
    $value = trim_text($input);
    if ($value === '' || preg_match('/^[a-z][a-z0-9+.-]*:/i', $value)) {
        return $value;
    }
    return 'https://' . $value;
}

function host_of(string $url): string
{
    $host = parse_url($url, PHP_URL_HOST);
    return is_string($host) && $host !== ''
        ? preg_replace('/^www\./', '', mb_strtolower($host, 'UTF-8'))
        : $url;
}

function is_web_url(string $url): bool
{
    if (!preg_match('~^https?://[^\s/?#]+~iu', $url) || preg_match('/[\x00-\x1F\x7F]/', $url)) {
        return false;
    }
    $host = parse_url($url, PHP_URL_HOST);
    return is_string($host) && $host !== '';
}

/** Parámetros que solo sirven para saber de dónde llega la visita. */
const TRACKING_PARAMS = '/^(utm_.+|fbclid|gclid|dclid|gbraid|wbraid|msclkid|yclid|igshid|mc_cid|mc_eid)$/i';

/** Forma común de las variantes de una dirección: sin barra final ni parámetros de seguimiento. */
function canonical_url(string $url): string
{
    if (!preg_match('~^(https?)://((?:[^/?#]*@)?)([^/?#]*)([^?#]*)(?:\\?([^#]*))?(#.+)?~isu', $url, $m)) {
        return $url;
    }
    $params = array_filter(explode('&', $m[5] ?? ''), static function ($param) {
        return $param !== '' && !preg_match(TRACKING_PARAMS, urldecode(explode('=', $param, 2)[0]));
    });
    return strtolower($m[1]) . '://' . $m[2] . mb_strtolower($m[3], 'UTF-8') . rtrim($m[4], '/')
        . ($params ? '?' . implode('&', $params) : '') . ($m[6] ?? '');
}

/**
 * Huella con la que se reconoce una misma dirección. Si cambian las reglas de canonical_url hay que subir
 * la versión («v2»), siempre a un texto posterior: así refresh_url_hashes sabe cuáles son antiguas.
 */
const URL_HASH_VERSION = 'v2';

function url_hash(string $url): string
{
    return URL_HASH_VERSION . substr(hash('sha256', canonical_url($url)), 0, 62);
}

/**
 * Valida un enlace. Devuelve [datos, null] o [null, mensaje de error].
 * $raw: url, title, description, tags (lista), is_public.
 */
function validate_bookmark(array $raw): array
{
    $url = normalize_url($raw['url']);
    $title = trim_text($raw['title']);
    if ($title === '') {
        $title = host_of($url);
    }
    $description = trim_text($raw['description']);

    if (mb_strlen($url, 'UTF-8') > 2048) {
        return [null, 'La dirección es demasiado larga'];
    }
    if (!is_web_url($url)) {
        return [null, 'Escribe una dirección web válida'];
    }
    if (mb_strlen($title, 'UTF-8') > 300) {
        return [null, 'El título es demasiado largo'];
    }
    if (mb_strlen($description, 'UTF-8') > 2000) {
        return [null, 'La descripción es demasiado larga'];
    }
    return [[
        'url' => $url,
        'title' => $title,
        'description' => $description,
        'tags' => $raw['tags'],
        'is_public' => (bool) $raw['is_public'],
    ], null];
}

/** Quita los caracteres que tienen significado en LIKE. */
function clean_search(string $input): string
{
    $value = preg_replace('/[%_,()*"\\\\]/u', ' ', $input) ?? '';
    $value = trim_text(preg_replace('/\s+/u', ' ', $value) ?? '');
    return mb_substr($value, 0, 100, 'UTF-8');
}

/** Limpia las etiquetas que propone la IA: una palabra, minúsculas, sin repetir, máximo 8. */
function clean_suggested_tags(array $raw): array
{
    $words = [];
    foreach ($raw as $tag) {
        if (is_string($tag)) {
            $words[] = preg_replace('/[\s,]+/u', '-', trim_text(clean_text($tag)));
        }
    }
    return array_slice(parse_tags(implode(' ', $words)), 0, MAX_SUGGESTED_TAGS);
}

/** Minúsculas y sin acentos, para comparar textos. */
function fold_text(string $text): string
{
    return strtr(mb_strtolower($text, 'UTF-8'), [
        'á' => 'a', 'à' => 'a', 'é' => 'e', 'è' => 'e', 'í' => 'i', 'ï' => 'i', 'ó' => 'o', 'ò' => 'o',
        'ú' => 'u', 'ü' => 'u', 'ñ' => 'n', 'ç' => 'c',
    ]);
}

/** De una lista de etiquetas, las que aparecen en un texto como palabra, en singular o en plural. */
function tags_in_text(array $tags, string $text): array
{
    $text = fold_text($text);
    return array_values(array_filter($tags, static function ($tag) use ($text) {
        $word = fold_text($tag);
        if (mb_strlen($word, 'UTF-8') < 2) {
            return false;
        }
        if (mb_strlen($word, 'UTF-8') > 4 && substr($word, -1) === 's') {
            $word = substr($word, 0, -1);
        }
        // «bases-de-datos» también coincide con «bases de datos».
        $pattern = implode('[\s_-]+', array_map(static fn($part) => preg_quote($part, '/'), preg_split('/[-_]+/', $word)));
        return preg_match("/(?<![\p{L}\p{N}])$pattern(?:s|es)?(?![\p{L}\p{N}])/u", $text) === 1;
    }));
}

/** Lee el camino de etiquetas de la dirección ("viajes,valencia"), en orden y sin repetir. */
function parse_tag_path(string $value): array
{
    $tags = array_filter(array_map('trim_text', explode(',', $value)), static fn($t) => $t !== '');
    return array_slice(unique_strings($tags), 0, MAX_TAGS);
}

/** Etiquetas que filtran la lista: todo el camino, o solo la última. */
function active_tags(string $mode, array $path): array
{
    return $mode === 'single' ? array_slice($path, -1) : $path;
}

/** Etiquetas tras elegir una: se suma al camino, lo recorta si ya estaba, o sustituye a la actual. */
function tags_after_choosing(string $mode, array $path, string $tag): array
{
    if ($mode === 'single') {
        return [$tag];
    }
    $at = array_search($tag, $path, true);
    return $at === false ? array_merge($path, [$tag]) : array_slice($path, 0, $at + 1);
}

function savers_label(int $others): string
{
    return "guardado por $others " . ($others === 1 ? 'persona' : 'personas') . ' más';
}

/** Primer nombre público que se propone para un correo. */
function username_base(string $email): string
{
    $base = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', explode('@', $email)[0]));
    $base = trim(substr(trim($base, '-'), 0, 24), '-');
    return strlen($base) < 3 ? 'lector' : $base;
}

/** Acepta solo rutas de este sitio, para no redirigir a otra web tras entrar. */
function safe_path(string $value): ?string
{
    return preg_match('~^/(?![/\\\\])[^\x00-\x20\\\\]*$~D', $value) ? $value : null;
}

/** Fecha UTC de la base de datos en formato ISO 8601. */
function iso_date(string $utc): string
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.v\Z');
}

/** "25 dic 2026" en la zona horaria indicada. */
function short_date(string $utc, string $timezone): string
{
    $months = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sept', 'oct', 'nov', 'dic'];
    $date = (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($timezone));
    return $date->format('j ') . $months[(int) $date->format('n') - 1] . $date->format(' Y');
}

// --- Importación -----------------------------------------------------------

/** Acepta fechas ISO y marcas Unix; lo que no se entienda pasa a ser "ahora". */
function import_date($value, DateTimeImmutable $now): string
{
    $date = null;
    if (is_int($value) || is_float($value) || (is_string($value) && preg_match('/^\s*\d{9,13}\s*$/', $value))) {
        $n = (float) $value;
        $seconds = (int) ($n > 1e11 ? $n / 1000 : $n);
        $date = (new DateTimeImmutable('@0'))->setTimestamp($seconds);
    } elseif (is_string($value) && preg_match('/^\s*\d{4}-\d{2}-\d{2}/', $value)) {
        try {
            $date = new DateTimeImmutable(trim($value), new DateTimeZone('UTC'));
        } catch (Exception $e) {
            $date = null;
        }
    }
    $utc = new DateTimeZone('UTC');
    if (!$date || $date > $now || (int) $date->setTimezone($utc)->format('Y') < 1990) {
        $date = $now;
    }
    return $date->setTimezone($utc)->format('Y-m-d H:i:s.v');
}

function import_entries_from_json(string $source): array
{
    $data = json_decode($source, true);
    $list = is_array($data) ? ($data['bookmarks'] ?? $data) : [];
    if (!is_array($list) || ($list !== [] && array_keys($list) !== range(0, count($list) - 1))) {
        return [];
    }
    return array_map(static function ($row) {
        $row = is_array($row) ? $row : [];
        $tags = $row['tags'] ?? '';
        return [
            'url' => $row['url'] ?? '',
            'title' => $row['title'] ?? '',
            'description' => $row['description'] ?? '',
            'tags' => is_array($tags) ? implode(' ', array_filter($tags, 'is_string')) : $tags,
            'is_public' => ($row['is_public'] ?? false) === true,
            'date' => $row['created_at'] ?? null,
        ];
    }, $list);
}

/** Lee el archivo de marcadores que exportan los navegadores (formato Netscape). */
function import_entries_from_html(string $source): array
{
    $decode = static fn(string $s) => html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $entries = [];
    $current = null; // Enlace del <DT> en curso: el <DD> que le siga es su nota.
    $reading = null; // Campo que recibe el texto: title, description o ninguno.

    preg_match_all(
        '~<(/?)([a-z][a-z0-9]*)((?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+)>([^<]*+)~i',
        $source,
        $tokens,
        PREG_SET_ORDER
    );
    foreach ($tokens as [, $closing, $name, $attributes, $text]) {
        $name = strtolower($name);
        if ($name === 'a') {
            $reading = null;
            if ($closing === '') {
                $attrs = [];
                preg_match_all('~([a-z_:-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))~i', $attributes, $found, PREG_SET_ORDER);
                foreach ($found as $a) {
                    $attrs[strtolower($a[1])] = $decode(end($a));
                }
                if (isset($attrs['href'])) {
                    $entries[] = [
                        'url' => $attrs['href'],
                        'title' => '',
                        'description' => '',
                        'tags' => $attrs['tags'] ?? '',
                        'is_public' => false,
                        'date' => $attrs['add_date'] ?? null,
                    ];
                    $current = count($entries) - 1;
                    $reading = 'title';
                }
            }
        } elseif ($name === 'dd') {
            $reading = $closing === '' && $current !== null ? 'description' : null;
        } elseif (in_array($name, ['dt', 'dl', 'h1', 'h2', 'h3'], true)) {
            $reading = null;
            if (!($name === 'dt' && $closing !== '')) {
                $current = null;
            }
        }
        if ($reading !== null && $current !== null) {
            $entries[$current][$reading] .= $decode($text);
        }
    }
    return $entries;
}

/**
 * Convierte un archivo exportado en enlaces listos para guardar. Entran como privados,
 * salvo los que una copia de Blogroll marca como públicos. Las repetidas cuentan una vez.
 * Devuelve ['bookmarks' => [...], 'skipped' => n].
 */
function parse_import_file(string $source, DateTimeImmutable $now): array
{
    $source = preg_replace('/^\xEF\xBB\xBF/', '', $source);
    $start = ltrim($source)[0] ?? '';
    $entries = $start === '{' || $start === '['
        ? import_entries_from_json($source)
        : import_entries_from_html(clean_text($source));

    $seen = [];
    $bookmarks = [];
    $skipped = 0;
    foreach ($entries as $entry) {
        $url = normalize_url(clean_text($entry['url']));
        [$bookmark] = validate_bookmark([
            'url' => $url,
            'title' => mb_substr(trim_text(clean_text($entry['title'])) ?: host_of($url), 0, 300, 'UTF-8'),
            'description' => mb_substr(trim_text(clean_text($entry['description'])), 0, 2000, 'UTF-8'),
            'tags' => parse_tags(clean_text($entry['tags'])),
            'is_public' => $entry['is_public'],
        ]);
        if ($bookmark === null) {
            $skipped++;
        } elseif (!isset($seen[$bookmark['url']])) {
            $seen[$bookmark['url']] = true;
            $bookmarks[] = $bookmark + ['created_at' => import_date($entry['date'], $now)];
        }
    }
    return ['bookmarks' => $bookmarks, 'skipped' => $skipped];
}
