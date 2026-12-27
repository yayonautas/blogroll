<div class="medium">
  <h1>Quién guarda este enlace</h1>
<?php if ($url !== ''): ?>
  <p class="note break">
<?php if (is_web_url($url)): ?>
    <a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"><?= e($url) ?></a>
    <span class="host"><?= e(host_of($url)) ?></span>
<?php else: ?>
    <?= e($url) ?>
<?php endif ?>
  </p>
<?php endif ?>
<?php if (!$savers): ?>
  <p class="empty">Nadie más ha guardado este enlace en público todavía.</p>
<?php else: ?>
  <ul class="items">
<?php foreach ($savers as $s): ?>
    <li>
      <h2 class="item-title">
        <a href="<?= e(url('/u/' . $s['username'])) ?>">@<?= e($s['username']) ?></a>
        <span class="host"><?= e($s['display_name'] ?? '') ?></span>
      </h2>
<?php if ($s['description'] !== ''): ?>
      <p class="item-note"><?= e($s['description']) ?></p>
<?php endif ?>
      <div class="item-meta">
        <?= view('tags', ['tags' => $s['tags'], 'tagUrl' => static fn($t) => url('/u/' . $s['username'], ['tag' => $t])]) ?>
        <time datetime="<?= e(iso_date($s['created_at'])) ?>"><?= e(short_date($s['created_at'], config('timezone'))) ?></time>
      </div>
    </li>
<?php endforeach ?>
  </ul>
<?php endif ?>
  <p class="gap"><a href="<?= e(url('/links')) ?>">Volver a mis enlaces</a></p>
</div>
