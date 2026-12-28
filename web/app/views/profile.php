<?php $profile = url('/u/' . $owner['username']) ?>
<?php if ($tag === ''): ?>
<h1>@<?= e($owner['username']) ?></h1>
<p class="subtitle"><?= $owner['display_name'] !== null ? e($owner['display_name']) . ' · ' : '' ?>Enlaces públicos</p>
<?php else: ?>
<h1>#<?= e($tag) ?></h1>
<p class="subtitle">Enlaces públicos de <a href="<?= e($profile) ?>">@<?= e($owner['username']) ?></a><?= $owner['display_name'] !== null ? ' · ' . e($owner['display_name']) : '' ?></p>
<?php endif ?>
<?php if (!$bookmarks): ?>
<p class="empty"><?= $tag === '' ? 'Todavía no hay enlaces públicos.' : 'No hay enlaces públicos con esa etiqueta.' ?></p>
<?php else: ?>
<ul class="items">
<?php foreach ($bookmarks as $b): ?>
  <li><?= view('bookmark-body', ['b' => $b, 'tagUrl' => static fn($t) => profile_tag_url($owner['username'], $t)]) ?></li>
<?php endforeach ?>
</ul>
<?php endif ?>
