<h1>@<?= e($owner['username']) ?></h1>
<p class="subtitle"><?= $owner['display_name'] !== null ? e($owner['display_name']) . ' · ' : '' ?>Enlaces públicos</p>
<?php if ($tag !== ''): ?>
<p class="note">Etiqueta <span class="mono strong"><?= e($tag) ?></span> <a href="<?= e(url('/u/' . $owner['username'])) ?>">ver todos</a></p>
<?php endif ?>
<?php if (!$bookmarks): ?>
<p class="empty">No hay enlaces públicos con esa etiqueta.</p>
<?php else: ?>
<ul class="items">
<?php foreach ($bookmarks as $b): ?>
  <li><?= view('bookmark-body', ['b' => $b, 'tagUrl' => static fn($t) => url('/u/' . $owner['username'], ['tag' => $t])]) ?></li>
<?php endforeach ?>
</ul>
<?php endif ?>
