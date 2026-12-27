<?php
// Instalador: pide los datos, crea las tablas y escribe app/config.php. Con la configuración hecha, no hace nada.
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: private, no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; font-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
ini_set('display_errors', '0');

$missing = array_filter(['pdo_mysql', 'mbstring', 'curl', 'json'], static fn($x) => !extension_loaded($x));
if (PHP_VERSION_ID < 80000 || $missing) {
    http_response_code(503);
    exit('<!doctype html><meta charset="utf-8"><title>Blogroll</title><p>Blogroll necesita PHP 8.0 o posterior'
        . ($missing ? ' y estas extensiones: ' . implode(', ', $missing) : '') . '.');
}
foreach (['http', 'lib', 'store', 'install'] as $file) {
    require __DIR__ . "/app/$file.php";
}

$configFile = __DIR__ . '/app/config.php';
$step = is_file($configFile) ? 'installed' : 'form';
$error = '';
$config = '';
$https = ($_SERVER['HTTPS'] ?? 'off') !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$in = [
    'base_url' => ($https ? 'https://' : 'http://') . clean_text($_SERVER['HTTP_HOST'] ?? 'localhost')
        . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/'),
    'host' => 'localhost', 'port' => '3306', 'name' => '', 'user' => '', 'password' => '', 'prefix' => 'blogroll_',
    'client_id' => '', 'client_secret' => '',
    'controller' => '', 'email' => '', 'hosting' => '',
];

if ($step === 'installed') {
    http_response_code(403);
} elseif (is_post()) {
    foreach ($in as $key => $default) {
        // La contraseña se respeta tal cual: puede llevar espacios.
        $in[$key] = $key === 'password' ? (is_string($_POST[$key] ?? null) ? $_POST[$key] : '') : trim_text(post($key));
    }
    $in['base_url'] = rtrim($in['base_url'], '/');
    $error = install_problem($in) ?? '';
    if ($error === '') {
        try {
            $config = install_config((string) file_get_contents(__DIR__ . '/app/config.example.php'), $in);
            install_tables(install_connect($in), $in['prefix'], (string) file_get_contents(__DIR__ . '/app/schema.sql'));
            $step = install_save($configFile, $config) ? 'done' : 'manual';
        } catch (InstallError $e) {
            $error = $e->getMessage();
        } catch (Throwable $e) {
            error_log('Blogroll, instalación: ' . $e);
            $error = 'Algo ha fallado. Mira el registro de errores de PHP de tu hosting.';
        }
    }
}

$field = static function (string $name, string $label, string $hint = '', string $type = 'text') use ($in): void { ?>
      <div class="field">
        <label for="<?= e($name) ?>"><?= e($label) ?></label>
        <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= $type === 'password' ? '' : e($in[$name]) ?>" autocomplete="<?= $type === 'password' ? 'new-password' : 'off' ?>" autocapitalize="none" spellcheck="false">
<?php if ($hint !== ''): ?>
        <p class="hint"><?= e($hint) ?></p>
<?php endif ?>
      </div>
<?php };
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Instalar Blogroll</title>
  <link rel="stylesheet" href="assets/fonts.css">
  <link rel="stylesheet" href="assets/app.css">
</head>
<body>
  <header class="site-header"><div class="wrap"><span class="brand">Blogroll</span></div></header>
  <main class="wrap"><div class="narrow sections">
<?php if ($step === 'installed'): ?>
    <h1>Blogroll ya está instalado</h1>
    <p class="lead">Para cambiar algo, edita <code>app/config.php</code>. <a href="./">Ir al inicio</a></p>
<?php elseif ($step === 'done' || $step === 'manual'): ?>
    <h1><?= $step === 'done' ? 'Instalación terminada' : 'Falta un paso' ?></h1>
<?php if ($step === 'manual'): ?>
    <p class="lead">
      Las tablas ya están creadas, pero no hay permiso para escribir la configuración. Crea el archivo
      <code>app/config.php</code> con este contenido. No cierres esta página antes de copiarlo.
    </p>
    <div class="field gap"><label for="config">app/config.php</label>
      <textarea id="config" class="mono" rows="16" readonly>
<?= e($config) ?></textarea></div>
<?php else: ?>
    <p class="lead">Las tablas <code><?= e($in['prefix']) ?>…</code> y la configuración están listas.</p>
<?php endif ?>
    <section>
      <h2>Entrada con Google</h2>
      <p class="note">En tu cliente de OAuth de Google Cloud, autoriza este URI de redirección:</p>
      <p class="note break"><code class="strong"><?= e($in['base_url']) ?>/auth/callback</code></p>
<?php if ($in['client_id'] === ''): ?>
      <p class="note">Nadie podrá entrar hasta que escribas <code>client_id</code> y <code>client_secret</code> en <code>app/config.php</code>.</p>
<?php endif ?>
    </section>
    <p class="gap"><a class="button" href="./">Abrir Blogroll</a></p>
<?php else: ?>
    <h1>Instalar Blogroll</h1>
    <p class="lead">Puedes usar una base de datos que ya tengan otras aplicaciones: solo se crean tablas nuevas con el prefijo que elijas.</p>
<?php if ($error !== ''): ?>
    <p class="error" role="alert"><?= e($error) ?></p>
<?php if ($in['password'] !== '' || $in['client_secret'] !== ''): ?>
    <p class="error">Vuelve a escribir la contraseña y el secreto de Google, si lo usas.</p>
<?php endif ?>
<?php endif ?>
    <form method="post">
      <section class="stack">
        <h2>Base de datos</h2>
<?php
$field('name', 'Nombre de la base de datos', 'Debe existir ya.');
$field('user', 'Usuario');
$field('password', 'Contraseña', '', 'password');
$field('host', 'Servidor', 'Casi siempre es localhost. Si no funciona, míralo en el panel de tu hosting.');
$field('port', 'Puerto');
$field('prefix', 'Prefijo de las tablas', 'Distingue estas tablas de las de otras aplicaciones, por ejemplo blogroll_users.');
?>
      </section>
      <section class="stack">
        <h2>Sitio</h2>
<?php
$field('base_url', 'Dirección del sitio', 'Sin barra final. Usa la de https.');
?>
      </section>
      <section class="stack">
        <h2>Privacidad</h2>
        <p class="note">Estos datos se publican en la página de privacidad del sitio.</p>
<?php
$field('controller', 'Responsable de los datos', 'Tu nombre o el de tu empresa.');
$field('email', 'Correo de contacto', 'Para consultas y peticiones sobre datos personales.');
$field('hosting', 'Empresa de hosting', 'Opcional.');
?>
      </section>
      <section class="stack">
        <h2>Entrada con Google</h2>
        <p class="note">Los datos de tu ID de cliente de OAuth. Puedes dejarlos vacíos y añadirlos después en <code>app/config.php</code>.</p>
<?php
$field('client_id', 'ID de cliente');
$field('client_secret', 'Secreto de cliente', '', 'password');
?>
        <div><button class="button">Instalar</button></div>
      </section>
    </form>
<?php endif ?>
  </div></main>
</body>
</html>
