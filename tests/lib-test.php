<?php
// Pruebas de las reglas: php tests/lib-test.php
declare(strict_types=1);
require __DIR__ . '/../web/app/lib.php';
require __DIR__ . '/../web/app/auth.php';
require __DIR__ . '/../web/app/suggestions.php';

$failed = 0;
function same($expected, $actual, string $what): void
{
    global $failed;
    if ($expected !== $actual) {
        $failed++;
        echo "FALLO: $what\n  esperado: ", json_encode($expected, JSON_UNESCAPED_UNICODE), "\n  obtenido: ", json_encode($actual, JSON_UNESCAPED_UNICODE), "\n";
    }
}

// Etiquetas
same(['diseño', 'ux', 'lectura'], parse_tags('Diseño, #UX  lectura ux'), 'separa, pasa a minúsculas y quita repetidas');
same(20, count(parse_tags(implode(' ', array_map(static fn($i) => "t$i", range(1, 30))))), 'máximo 20');
same(['2024', '0'], parse_tags('2024 0 2024'), 'las numéricas siguen siendo texto');
same(['inteligencia-artificial', 'github'], clean_suggested_tags(['Inteligencia Artificial', '#GitHub', 'github', ' ']), 'limpia las sugeridas');
same(8, count(clean_suggested_tags(array_map(static fn($i) => "t$i", range(1, 12)))), 'máximo 8 sugeridas');
same(['españa', 'valencia'], parse_tag_path('españa,,valencia,españa'), 'lee el camino');
same([], parse_tag_path(''), 'camino vacío');
same(['españa', 'valencia'], tags_after_choosing('path', ['españa'], 'valencia'), 'suma al camino');
same(['españa', 'valencia'], tags_after_choosing('path', ['españa', 'valencia', 'museos', 'gratis'], 'valencia'), 'recorta el camino');
same(['valencia'], tags_after_choosing('single', ['españa'], 'valencia'), 'sustituye en modo de una');
same(['valencia'], active_tags('single', ['españa', 'valencia']), 'solo la última en modo de una');

same(['valencia', 'museo', 'recetas', 'bases-de-datos', 'diseño', '2024'],
    tags_in_text(['valencia', 'museo', 'recetas', 'bases-de-datos', 'diseño', '2024', 'gratis', 'arte', 'c', 'c++'],
        "Museos de VALENCIA 2024: una receta de diseno\nBases de datos y artesanía c"), 'etiquetas en el texto');
same(['php'], tags_in_text(['php', 'script'], 'Curso de PHP, javascript'), 'solo palabras enteras');

// Direcciones
same('https://ejemplo.com/a', normalize_url('ejemplo.com/a'), 'añade https');
same('http://ejemplo.com', normalize_url('http://ejemplo.com'), 'respeta http');
foreach (['https://ejemplo.com', 'http://localhost:8080/x', 'https://ejemplo.com/año?q=1#a', 'HTTPS://Ejemplo.com'] as $ok) {
    same(true, is_web_url($ok), "válida: $ok");
}
foreach (['javascript:alert(1)', 'data:text/html,x', 'https://', 'https:///x', "https://a.com/\nx", 'ftp://a.com'] as $bad) {
    same(false, is_web_url($bad), "no válida: $bad");
}
same('ejemplo.com', host_of('https://www.ejemplo.com/a'), 'servidor sin www');

// Variantes de una dirección
foreach ([
    ['https://e.com/a', 'https://e.com/a/'], ['https://e.com', 'https://E.com/'],
    ['https://e.com/a', 'https://e.com/a/?utm_source=x&utm_medium=y'], ['https://e.com/a?id=1', 'https://e.com/a/?utm_source=x&id=1&fbclid=z'],
    ['https://e.com/a#b', 'https://e.com/a/?UTM_Campaign=x#b'], ['https://e.com/a', 'https://e.com/a?#'],
] as [$one, $other]) {
    same(url_hash($one), url_hash($other), "misma dirección: $one y $other");
}
foreach ([
    ['https://e.com/a', 'https://e.com/A'], ['https://e.com/a', 'https://e.com/a?id=1'], ['https://e.com/a?id=1', 'https://e.com/a?id=2'],
    ['https://e.com/a', 'https://e.com/a#b'], ['https://e.com/a', 'https://e.com/a/b'], ['https://e.com/a', 'https://e.com/a?utm=1'],
    ['https://e.com/a', 'https://otra.com/a'], ['https://e.com/?u=/a/', 'https://e.com/?u=/a'],
] as [$one, $other]) {
    same(false, url_hash($one) === url_hash($other), "direcciones distintas: $one y $other");
}
same([64, 'https://e.com/ñ?q=a+b'], [strlen(url_hash('https://e.com')), canonical_url('https://e.com/ñ/?q=a+b&gclid=1')], 'conserva el resto');

// Vuelta tras entrar
same('/add?url=https%3A%2F%2Fa.com', safe_path('/add?url=https%3A%2F%2Fa.com'), 'ruta propia');
foreach (['//malo.com', '/\\malo.com', 'https://malo.com', "/a\nb", '', "/\t/malo.com"] as $bad) {
    same(null, safe_path($bad), 'ruta ajena: ' . json_encode($bad));
}

// Nombre público
same('ana-lopez', username_base('Ana.Lopez@ejemplo.com'), 'nombre a partir del correo');
same('lector', username_base('a@ejemplo.com'), 'nombre demasiado corto');
same(24, strlen(username_base(str_repeat('a', 60) . '@x.com')), 'nombre recortado');
same('25 dic 2026', short_date('2026-12-24 23:30:00.000', 'Europe/Madrid'), 'fecha en hora local');

// Importación
$now = new DateTimeImmutable('2026-12-20T09:00:00Z');
$html = '<!DOCTYPE NETSCAPE-Bookmark-file-1>
<DL><p>
  <DT><H3>Lecturas</H3>
  <DL><p>
    <DT><A HREF="https://ejemplo.com/a" ADD_DATE="1700000000" TAGS="Diseño,ux" PRIVATE="0">Artículo A</A>
    <DD>Una nota
    <DT><A HREF="https://ejemplo.com/b">B</A>
    <DT><A HREF="javascript:alert(1)">Malo</A>
    <DT><A HREF="https://ejemplo.com/a">Repetido</A>
    <DT><A HREF="https://ejemplo.com/c?x=1&amp;y=2" TAGS="" ICON="data:,a>b">C &amp; <b>D</b></A>
  </DL><p>
</DL><p>';
$result = parse_import_file($html, $now);
same(1, $result['skipped'], 'descarta lo que no es web');
same([
    ['url' => 'https://ejemplo.com/a', 'title' => 'Artículo A', 'description' => 'Una nota', 'tags' => ['diseño', 'ux'], 'is_public' => false, 'created_at' => '2023-11-14 22:13:20.000'],
    ['url' => 'https://ejemplo.com/b', 'title' => 'B', 'description' => '', 'tags' => [], 'is_public' => false, 'created_at' => '2026-12-20 09:00:00.000'],
    ['url' => 'https://ejemplo.com/c?x=1&y=2', 'title' => 'C & D', 'description' => '', 'tags' => [], 'is_public' => false, 'created_at' => '2026-12-20 09:00:00.000'],
], $result['bookmarks'], 'lee marcadores del navegador');
$copy = '{"username":"ana","bookmarks":[{"url":"https://ejemplo.com/p","title":"P","description":"","tags":["a"],"is_public":true,"created_at":"2025-01-02T03:04:05.123456+00:00"}]}';
$first = parse_import_file($copy, $now)['bookmarks'][0];
same([true, '2025-01-02 03:04:05.123'], [$first['is_public'], $first['created_at']], 'copia de Blogroll: público y fecha');
foreach (['{ roto', '{"a":1}', '', 'hola', '[1,null]'] as $odd) {
    same([], parse_import_file($odd, $now)['bookmarks'], "sin enlaces: $odd");
}
$big = parse_import_file('<DL>' . str_repeat('<DT><A HREF="https://e.com/x" ICON="data:' . str_repeat('A', 4000) . '">x</A>', 2400), $now);
same(1, count($big['bookmarks']), 'archivo de casi 10 MB');

// Entrada con Google
$claims = ['iss' => 'https://accounts.google.com', 'aud' => 'yo', 'nonce' => 'n', 'exp' => 2000, 'sub' => '1', 'email' => 'a@b.c', 'name' => 'Ana'];
$jwt = static fn(array $c) => 'x.' . rtrim(strtr(base64_encode(json_encode($c)), '+/', '-_'), '=') . '.y';
same(['sub' => '1', 'email' => 'a@b.c', 'name' => 'Ana'], google_claims($jwt($claims), 'yo', 'n', 1000), 'id_token correcto');
foreach ([['iss' => 'https://malo.com'], ['aud' => 'otro'], ['nonce' => 'z'], ['exp' => 1], ['sub' => '']] as $change) {
    try {
        google_claims($jwt($change + $claims), 'yo', 'n', 1000);
        same('rechazo', 'aceptado', 'id_token con ' . key($change));
    } catch (RuntimeException $e) {
    }
}

// Respuesta de la IA
$text = json_encode(['tags' => ['PHP', 'Bases de datos']]);
same(['php', 'bases-de-datos'], tags_from_response(json_encode(['output' => [['type' => 'reasoning'], ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => $text]]]]])), 'lee las etiquetas');
same(null, tags_from_response('<html>'), 'respuesta que no se entiende');

echo $failed ? "$failed pruebas fallidas\n" : "Todo correcto\n";
exit($failed ? 1 : 0);
