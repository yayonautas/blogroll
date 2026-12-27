<?php
// Lógica del instalador.
declare(strict_types=1);

class InstallError extends Exception
{
}

/** Comprueba el formulario. Devuelve el mensaje de error o null. */
function install_problem(array $in): ?string
{
    $url = parse_url($in['base_url']);
    if (
        !is_web_url($in['base_url']) || preg_match('/[\s?#]/u', $in['base_url'])
        || isset($url['user']) || isset($url['pass'])
    ) {
        return 'Escribe la dirección completa del sitio, por ejemplo https://ejemplo.com';
    }
    if (!preg_match('/^[A-Za-z0-9._:\[\]-]+$/D', $in['host'])) {
        return 'El servidor de la base de datos no es válido.';
    }
    if (!preg_match('/^\d{1,5}$/D', $in['port']) || (int) $in['port'] < 1 || (int) $in['port'] > 65535) {
        return 'El puerto debe ser un número entre 1 y 65535.';
    }
    if ($in['name'] === '' || preg_match('/[;\x00-\x1F]/', $in['name'])) {
        return 'Escribe el nombre de la base de datos.';
    }
    if ($in['user'] === '') {
        return 'Escribe el usuario de la base de datos.';
    }
    if (!preg_match('/^[a-z][a-z0-9_]{0,19}$/D', $in['prefix'])) {
        return 'El prefijo debe empezar por una letra y llevar solo minúsculas, números y guiones bajos (máximo 20).';
    }
    if ($in['controller'] === '') {
        return 'Escribe quién es responsable de los datos: tu nombre o el de tu empresa.';
    }
    if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL)) {
        return 'Escribe un correo de contacto válido para la página de privacidad.';
    }
    if (($in['client_id'] === '') !== ($in['client_secret'] === '')) {
        return 'Rellena los dos datos de Google, o deja los dos vacíos y añádelos después.';
    }
    return null;
}

function install_connect(array $in): PDO
{
    try {
        return new PDO(
            "mysql:host={$in['host']};port={$in['port']};dbname={$in['name']};charset=utf8mb4",
            $in['user'],
            $in['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
        );
    } catch (PDOException $e) {
        error_log('Blogroll, instalación: ' . $e->getMessage());
        $messages = [
            1044 => 'Ese usuario no tiene permiso para usar esa base de datos.',
            1045 => 'El usuario o la contraseña de la base de datos no son correctos.',
            1049 => 'Esa base de datos no existe. Créala antes en el panel de tu hosting.',
            2002 => 'No se pudo conectar con el servidor de la base de datos. Revisa el servidor y el puerto.',
        ];
        throw new InstallError($messages[(int) $e->getCode()] ?? 'No se pudo conectar con la base de datos (error ' . (int) $e->getCode() . ').');
    }
}

/** Crea las tablas. No toca ninguna que ya exista y, si algo falla, retira solo las que acaba de crear. */
function install_tables(PDO $pdo, string $prefix, string $schema): void
{
    $sql = with_prefix(preg_replace('/^\s*--.*$/m', '', $schema), $prefix);
    preg_match_all('/CREATE TABLE (\w+)/', $sql, $found);
    $tables = $found[1];

    $query = $pdo->prepare(
        'SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('
        . implode(',', array_fill(0, count($tables), '?')) . ')'
    );
    $query->execute($tables);
    $existing = $query->fetchAll(PDO::FETCH_COLUMN);
    if ($existing) {
        throw new InstallError('Ya hay tablas con ese prefijo (' . implode(', ', $existing) . '). No se ha cambiado nada: elige otro.');
    }

    $created = [];
    try {
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $i => $statement) {
            $pdo->exec($statement);
            $created[] = $tables[$i];
        }
    } catch (PDOException $e) {
        error_log('Blogroll, instalación: ' . $e->getMessage());
        install_undo($pdo, $created);
        throw new InstallError('No se pudieron crear las tablas. Comprueba que el usuario tiene permisos CREATE y REFERENCES. Detalle: ' . $e->getMessage());
    }
}

/** Retira las tablas recién creadas, de la última a la primera por las claves ajenas. */
function install_undo(PDO $pdo, array $created): void
{
    foreach (array_reverse($created) as $table) {
        try {
            $pdo->exec("DROP TABLE `$table`");
        } catch (PDOException $e) {
            error_log("Blogroll, instalación: no se pudo retirar $table: " . $e->getMessage());
        }
    }
}

/** Rellena la plantilla de configuración conservando sus comentarios. */
function install_config(string $template, array $in): string
{
    $values = ['port' => (int) $in['port']];
    foreach (['base_url', 'host', 'name', 'user', 'password', 'prefix', 'client_id', 'client_secret', 'controller', 'email', 'hosting'] as $key) {
        $values[$key] = $in[$key];
    }
    foreach ($values as $key => $value) {
        $template = preg_replace_callback(
            "/('$key' => )(?:'[^']*'|\\d+)/",
            static fn($m) => $m[1] . var_export($value, true),
            $template,
            1,
            $count
        );
        if ($count !== 1) {
            throw new RuntimeException("Falta $key en config.example.php");
        }
    }
    return str_replace(
        '// Plantilla de config.php. La rellena install.php; también puedes copiarla y hacerlo a mano.',
        '// Configuración creada por install.php. Contiene contraseñas: no la publiques.',
        $template
    );
}

/** Guarda la configuración sin pisar una que exista. Devuelve false si no hay permiso de escritura. */
function install_save(string $file, string $config): bool
{
    $handle = @fopen($file, 'x');
    if (!$handle) {
        return false;
    }
    $written = fwrite($handle, $config) === strlen($config);
    fclose($handle);
    if (!$written) {
        unlink($file);
        return false;
    }
    // Solo si PHP corre con el usuario del hosting; si no, este no podría editarla por FTP.
    if (fileowner($file) === fileowner(__FILE__)) {
        chmod($file, 0600);
    }
    return true;
}
