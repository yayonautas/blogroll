<span><?= $b['is_public'] ? 'público' : 'privado' ?></span>
<?php if ($others > 0): ?>
<a href="<?= e(url('/savers', ['url' => $b['url']])) ?>"><?= e(savers_label($others)) ?></a>
<?php endif ?>
<?php $anchor = '#b-' . $b['id'] ?>
<?php if ($confirming): ?>
<form method="post" action="<?= e(url('/links', $here)) ?>" class="actions">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="delete">
  <input type="hidden" name="id" value="<?= e($b['id']) ?>">
  <span>¿Borrar?</span>
  <button class="link danger">sí, borrar</button>
  <a href="<?= e(url('/links', $here) . $anchor) ?>">cancelar</a>
</form>
<?php else: ?>
<form method="post" action="<?= e(url('/links', $here)) ?>" class="actions">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="visibility">
  <input type="hidden" name="id" value="<?= e($b['id']) ?>">
  <button class="link" name="public" value="<?= $b['is_public'] ? '0' : '1' ?>"><?= $b['is_public'] ? 'hacer privado' : 'hacer público' ?></button>
  <a href="<?= e(url('/links', $here + ['edit' => $b['id']]) . $anchor) ?>">editar</a>
  <a href="<?= e(url('/links', $here + ['confirm' => $b['id']]) . $anchor) ?>">borrar</a>
</form>
<?php endif ?>
