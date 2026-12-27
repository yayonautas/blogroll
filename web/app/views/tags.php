<?php if ($tags): ?>
<span class="tags">
<?php foreach ($tags as $tag): ?>
  <a href="<?= e($tagUrl($tag)) ?>">#<?= e($tag) ?></a>
<?php endforeach ?>
</span>
<?php endif ?>
