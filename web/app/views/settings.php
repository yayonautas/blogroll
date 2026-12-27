<div class="narrow sections">
  <h1>Ajustes</h1>

  <section>
    <h2>Tu página pública</h2>
    <p class="note">Tus enlaces públicos se ven en
      <a class="mono" href="<?= e(url('/u/' . $user['username'])) ?>">/u/<?= e($user['username']) ?></a>
      y, junto a los de los demás, en el <a href="<?= e(url('/blogroll')) ?>">blogroll</a>.</p>
    <form method="post" class="stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="profile">
      <div class="field">
        <label for="username">Nombre público</label>
        <input id="username" name="username" class="mono" value="<?= e($username) ?>" maxlength="30" autocapitalize="none">
      </div>
      <div class="field">
        <label for="display-name">Nombre para mostrar</label>
        <input id="display-name" name="display_name" value="<?= e($displayName) ?>" maxlength="80">
      </div>
<?php if ($error !== ''): ?>
      <p class="error" role="alert"><?= e($error) ?></p>
<?php endif ?>
      <div><button class="button">Guardar</button></div>
    </form>
  </section>

  <section>
    <h2 id="tag-filter-heading">Filtrado por etiquetas</h2>
    <p class="note">Qué pasa en «mis enlaces» al pulsar una etiqueta.</p>
    <form method="post" class="stack" role="radiogroup" aria-labelledby="tag-filter-heading" data-autosubmit>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="mode">
      <label class="option">
        <input type="radio" name="mode" value="path"<?= $user['tag_filter_mode'] === 'path' ? ' checked' : '' ?>>
        <span><b>Camino de etiquetas</b>
          <small>Cada etiqueta que pulsas se suma a las anteriores y acota más la lista: @<?= e($user['username']) ?> &gt; españa &gt; valencia. La barra lateral muestra solo las etiquetas de los enlaces que quedan.</small></span>
      </label>
      <label class="option">
        <input type="radio" name="mode" value="single"<?= $user['tag_filter_mode'] === 'single' ? ' checked' : '' ?>>
        <span><b>Una sola etiqueta</b>
          <small>Al pulsar una etiqueta se ven solo sus enlaces, y al pulsar otra se cambia de etiqueta. La barra lateral muestra siempre todas tus etiquetas.</small></span>
      </label>
      <noscript><button class="button">Guardar</button></noscript>
    </form>
  </section>

  <section>
    <h2>Tus datos</h2>
    <p class="note">Descarga una copia de todos tus enlaces en un archivo.</p>
    <p class="small-gap"><a class="button outline" href="<?= e(url('/settings/export')) ?>">Descargar mis enlaces</a></p>
  </section>

  <section id="importar">
    <h2>Importar enlaces</h2>
    <p class="note">
      Sube el archivo de marcadores de tu navegador (HTML) o una copia de Blogroll (JSON). Los enlaces del
      navegador entran como privados y los que ya tienes no se repiten.
    </p>
    <form method="post" action="#importar" enctype="multipart/form-data" class="stack" data-autosubmit="Importando…">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="import">
      <div class="field">
        <label for="import-file">Archivo de enlaces</label>
        <input id="import-file" type="file" name="file" accept=".html,.htm,.json,text/html,application/json" required>
      </div>
      <noscript><button class="button">Importar</button></noscript>
      <p role="status" class="status"><?= e($importResult) ?></p>
    </form>
  </section>

  <section>
    <h2>Eliminar cuenta</h2>
    <p class="note">Se borran tu cuenta y todos tus enlaces. No se puede deshacer.</p>
    <details class="confirm">
      <summary class="button destructive">Eliminar mi cuenta</summary>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <p>Se borrarán tu cuenta y todos tus enlaces para siempre. ¿Seguro?</p>
        <button class="button destructive">Sí, eliminar</button>
      </form>
    </details>
  </section>
</div>
