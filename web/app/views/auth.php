<div class="narrow">
  <h1>Entrar</h1>
  <p class="lead">Usa tu cuenta de Google para guardar y organizar tus enlaces.</p>
<?php if ($error !== ''): ?>
  <p class="error" role="alert"><?= e($error) ?></p>
<?php endif ?>
  <div class="gap"><?= view('google-button', ['next' => $next]) ?></div>
</div>
