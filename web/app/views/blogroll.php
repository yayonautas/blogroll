<?php $pageUrl = static fn(int $n) => url('/blogroll', ['q' => $q, 'tag' => $tag, 'pagina' => $n > 1 ? (string) $n : '']) ?>
<div class="columns">
  <div class="main-column">
    <h1>Blogroll</h1>
    <p class="subtitle">Los enlaces públicos de todas las personas</p>
    <form role="search" action="<?= e(url('/blogroll')) ?>" class="search">
<?php if ($tag !== ''): ?>
      <input type="hidden" name="tag" value="<?= e($tag) ?>">
<?php endif ?>
      <input name="q" value="<?= e($q) ?>" placeholder="Buscar en el blogroll" aria-label="Buscar en el blogroll">
      <button class="button outline">Buscar</button>
<?php if ($bookmarks || $q !== '' || $tag !== '' || $number > 1): ?>
      <a class="button outline" href="<?= e(url('/random')) ?>" target="_blank" rel="noopener noreferrer nofollow" title="Abrir un enlace público al azar en una pestaña nueva">Random</a>
<?php endif ?>
    </form>
<?php if ($q !== '' || $tag !== ''): ?>
    <p class="note">
<?php if ($tag !== ''): ?>
      Etiqueta <span class="mono strong"><?= e($tag) ?></span><?= $q !== '' ? ' · ' : '' ?>
<?php endif ?>
      <?= $q !== '' ? 'Búsqueda «' . e($q) . '»' : '' ?>
      <a href="<?= e(url('/blogroll')) ?>">ver todos</a>
    </p>
<?php endif ?>
<?php if (!$bookmarks): ?>
    <p class="empty"><?= $number > 1 ? 'No hay más enlaces.' : ($q !== '' ? 'No hay enlaces que coincidan.' : ($tag !== '' ? 'No hay enlaces públicos con esa etiqueta.' : 'Todavía no hay enlaces públicos.')) ?></p>
<?php else: ?>
    <ul class="items">
<?php foreach ($bookmarks as $b): ?>
      <li><?= view('bookmark-body', [
          'b' => $b,
          'tagUrl' => static fn($t) => url('/blogroll', ['tag' => $t]),
          'extra' => $b['savers'] > 1
              ? '<a href="' . e(url('/savers', ['url' => $b['url']])) . '">guardado por ' . e($b['savers']) . ' personas</a>'
              : '<a href="' . e(url('/u/' . $b['username'])) . '">@' . e($b['username']) . '</a>',
      ]) ?></li>
<?php endforeach ?>
    </ul>
<?php endif ?>
<?php if ($number > 1 || $more): ?>
    <nav class="buttons gap" aria-label="Páginas">
<?php if ($number > 1): ?>
      <a class="button outline" href="<?= e($pageUrl($number - 1)) ?>">Más recientes</a>
<?php endif ?>
<?php if ($more): ?>
      <a class="button outline" href="<?= e($pageUrl($number + 1)) ?>">Más antiguos</a>
<?php endif ?>
    </nav>
<?php endif ?>
  </div>

  <aside aria-label="Etiquetas públicas">
    <h2>Etiquetas</h2>
<?php if (!$tagCounts): ?>
    <p class="note">Aún no hay etiquetas públicas.</p>
<?php else: ?>
    <ul class="tag-list">
<?php foreach ($tagCounts as $row): ?>
      <li><a href="<?= e(url('/blogroll', ['tag' => $row['tag']])) ?>"<?= $row['tag'] === $tag ? ' aria-current="true"' : '' ?>><?= e($row['tag']) ?></a> <span>(<?= e($row['total']) ?>)</span></li>
<?php endforeach ?>
    </ul>
<?php endif ?>
  </aside>
</div>
