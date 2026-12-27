<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($meta['title']) ?></title>
<?php if (isset($meta['description'])): ?>
  <meta name="description" content="<?= e($meta['description']) ?>">
  <meta property="og:title" content="<?= e($meta['title']) ?>">
  <meta property="og:description" content="<?= e($meta['description']) ?>">
  <meta property="og:type" content="<?= e($meta['type'] ?? 'website') ?>">
  <meta name="twitter:card" content="summary">
<?php endif ?>
<?php if (!empty($meta['noindex'])): ?>
  <meta name="robots" content="noindex">
<?php endif ?>
  <link rel="icon" href="<?= e(url('/favicon.ico')) ?>">
  <link rel="stylesheet" href="<?= e(asset('fonts.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
  <script src="<?= e(asset('app.js')) ?>" defer></script>
</head>
<body>
  <header class="site-header">
    <div class="wrap">
      <a class="brand" href="<?= e(url($user ? '/links' : '/')) ?>">Blogroll</a>
      <nav aria-label="Principal">
<?php if ($user): ?>
        <a href="<?= e(url('/links')) ?>">mis enlaces</a>
        <a href="<?= e(url('/blogroll')) ?>">blogroll</a>
        <a href="<?= e(url('/add')) ?>">añadir enlace</a>
        <a href="<?= e(url('/bookmarklet')) ?>">botón de guardar</a>
        <a href="<?= e(url('/settings')) ?>">ajustes</a>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="link">salir</button></form>
<?php else: ?>
        <a href="<?= e(url('/blogroll')) ?>">blogroll</a>
        <a href="<?= e(url('/bookmarklet')) ?>">botón de guardar</a>
        <a href="<?= e(url('/auth')) ?>">entrar</a>
<?php endif ?>
      </nav>
    </div>
  </header>
  <main class="wrap">
<?= $content ?>
  </main>
  <footer class="site-footer">
    <div class="wrap">
      <p>Blogroll · tus enlaces, privados o públicos, sin ruido.</p>
      <a href="<?= e(url('/privacidad')) ?>">privacidad y cookies</a>
    </div>
  </footer>
  <div id="toast" class="toast" role="status"<?= $flash === '' ? ' hidden' : '' ?>><?= e($flash) ?></div>
</body>
</html>
