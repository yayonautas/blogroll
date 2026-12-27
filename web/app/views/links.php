<?php
// Dirección de un camino de etiquetas, con o sin la búsqueda actual.
$pathUrl = static fn(array $tags, bool $keepSearch = true) => url('/links', [
    'q' => $keepSearch ? $q : '',
    'tags' => implode(',', $tags),
]);
$chooseUrl = static fn(string $tag) => $pathUrl(tags_after_choosing($mode, $path, $tag), !$single);
$filtered = $q !== '' || $path;
?>
<div class="columns">
  <div class="main-column">
<?php if ($single): ?>
    <h1>Mis enlaces</h1>
<?php else: ?>
    <nav aria-label="Camino de etiquetas">
      <h1 class="crumbs">
<?php if ($path): ?>
        <a href="<?= e(url('/links')) ?>">@<?= e($user['username']) ?></a>
<?php else: ?>
        <span aria-current="page">@<?= e($user['username']) ?></span>
<?php endif ?>
<?php foreach ($path as $i => $step): ?>
        <span class="sep" aria-hidden="true">&gt;</span>
<?php if ($i === count($path) - 1): ?>
        <span aria-current="page"><?= e($step) ?></span>
<?php else: ?>
        <a href="<?= e($pathUrl(array_slice($path, 0, $i + 1))) ?>"><?= e($step) ?></a>
<?php endif ?>
<?php endforeach ?>
      </h1>
    </nav>
<?php endif ?>

    <form role="search" action="<?= e(url('/links')) ?>" class="search">
<?php if ($path): ?>
      <input type="hidden" name="tags" value="<?= e(implode(',', $path)) ?>">
<?php endif ?>
      <input name="q" value="<?= e($q) ?>" placeholder="Buscar en mis enlaces" aria-label="Buscar en mis enlaces">
      <button class="button outline">Buscar</button>
    </form>

<?php if ($single && $filtered): ?>
    <p class="note">
<?php if ($path): ?>
      Etiqueta <span class="mono strong"><?= e($path[0]) ?></span><?= $q !== '' ? ' · ' : '' ?>
<?php endif ?>
      <?= $q !== '' ? 'Búsqueda «' . e($q) . '»' : '' ?>
      <a href="<?= e(url('/links')) ?>">quitar filtros</a>
    </p>
<?php elseif ($q !== ''): ?>
    <p class="note">Búsqueda «<?= e($q) ?>» <a href="<?= e($pathUrl($path, false)) ?>">quitar búsqueda</a></p>
<?php endif ?>

<?php if (!$bookmarks): ?>
    <p class="empty">
<?php if ($filtered): ?>
      No hay enlaces que coincidan.
<?php else: ?>
      Todavía no has guardado nada. <a href="<?= e(url('/add')) ?>">Añade tu primer enlace</a>
<?php endif ?>
    </p>
<?php else: ?>
    <ul class="items">
<?php foreach ($bookmarks as $b): ?>
      <li id="b-<?= e($b['id']) ?>">
<?php if ($editing === (int) $b['id']): ?>
        <?= view('bookmark-form', [
            'id' => 'edit-' . $b['id'],
            'values' => $values ?? ['tags' => implode(' ', $b['tags'])] + $b,
            'error' => $error,
            'submit' => 'Guardar cambios',
            'hidden' => ['action' => 'update', 'id' => $b['id']],
            'cancel' => url('/links', $here) . '#b-' . $b['id'],
            'suggestFor' => suggestions_enabled() ? $b['id'] : null,
        ]) ?>
<?php else: ?>
        <?= view('bookmark-body', ['b' => $b, 'tagUrl' => $chooseUrl, 'extra' => view('link-actions', [
            'b' => $b, 'here' => $here, 'others' => (int) ($savers[$b['url_hash']] ?? 0),
            'confirming' => $confirming === (int) $b['id'],
        ])]) ?>
<?php endif ?>
      </li>
<?php endforeach ?>
    </ul>
<?php endif ?>

<?php if ($more): ?>
    <p class="gap"><a class="button outline" href="<?= e(url('/links', ['show' => $show + PAGE_SIZE] + $here) . '#b-' . end($bookmarks)['id']) ?>">Cargar más</a></p>
<?php endif ?>
  </div>

  <aside aria-label="Etiquetas">
    <h2>Etiquetas</h2>
<?php if (!$tagCounts): ?>
    <p class="note"><?= $filtered && !$single ? 'No hay más etiquetas en estos enlaces.' : 'Aún no has usado etiquetas.' ?></p>
<?php else: ?>
    <ul class="tag-list">
<?php foreach ($tagCounts as $row): ?>
      <li><a href="<?= e($chooseUrl($row['tag'])) ?>"><?= e($row['tag']) ?></a> <span>(<?= e($row['total']) ?>)</span></li>
<?php endforeach ?>
    </ul>
<?php endif ?>
  </aside>
</div>
