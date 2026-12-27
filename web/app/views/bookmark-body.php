<?php // $b (enlace) y $tagUrl (función: etiqueta => dirección); lo de después de la fecha va en $extra ?>
<h2 class="item-title">
  <a href="<?= e($b['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($b['title']) ?></a>
  <span class="host"><?= e(host_of($b['url'])) ?></span>
</h2>
<?php if ($b['description'] !== ''): ?>
<p class="item-note"><?= e($b['description']) ?></p>
<?php endif ?>
<div class="item-meta">
  <?= view('tags', ['tags' => $b['tags'], 'tagUrl' => $tagUrl]) ?>
  <time datetime="<?= e(iso_date($b['created_at'])) ?>"><?= e(short_date($b['created_at'], config('timezone'))) ?></time>
  <?= $extra ?? '' ?>
</div>
