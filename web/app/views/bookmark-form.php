<?php // $id (prefijo), $values, $error, $submit, $hidden (campos ocultos), $cancel (dirección o null), $suggestFor (id o null) ?>
<form method="post" class="stack"<?= $suggestFor ? ' data-suggest="' . e(url('/links/suggest')) . '"' : '' ?>>
  <?= csrf_field() ?>
<?php foreach ($hidden as $name => $value): ?>
  <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
<?php endforeach ?>
  <div class="field">
    <label for="<?= e($id) ?>-url">Dirección</label>
    <input id="<?= e($id) ?>-url" name="url" inputmode="url" placeholder="https://…" value="<?= e($values['url']) ?>" maxlength="2048" required>
  </div>
  <div class="field">
    <label for="<?= e($id) ?>-title">Título</label>
    <input id="<?= e($id) ?>-title" name="title" value="<?= e($values['title']) ?>" maxlength="300">
  </div>
  <div class="field">
    <label for="<?= e($id) ?>-description">Descripción</label>
    <textarea id="<?= e($id) ?>-description" name="description" rows="3" maxlength="2000">
<?= e($values['description']) ?></textarea>
  </div>
  <div class="field">
    <label for="<?= e($id) ?>-tags">Etiquetas</label>
    <input id="<?= e($id) ?>-tags" name="tags" class="mono" placeholder="diseño lectura herramientas" value="<?= e($values['tags']) ?>">
    <p class="hint">Sepáralas con espacios o comas.</p>
<?php if ($suggestFor): ?>
    <div class="suggestions hint" aria-live="polite"></div>
<?php endif ?>
  </div>
  <label class="check"><input type="checkbox" name="is_public" value="1"<?= $values['is_public'] ? ' checked' : '' ?>> Mostrar en mi página pública y en el blogroll</label>
<?php if ($error): ?>
  <p class="error" role="alert"><?= e($error) ?></p>
<?php endif ?>
  <div class="buttons">
    <button class="button"><?= e($submit) ?></button>
<?php if ($cancel !== null): ?>
    <a class="button ghost" href="<?= e($cancel) ?>">Cancelar</a>
<?php endif ?>
  </div>
</form>
