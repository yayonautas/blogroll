<div class="narrow">
  <h1>Guardar enlace</h1>
  <div class="gap" id="add-form">
    <?= view('bookmark-form', [
        'id' => 'add', 'values' => $values, 'error' => $error, 'submit' => 'Guardar',
        'hidden' => ['popup' => post('popup')], 'cancel' => null, 'suggestFor' => null,
    ]) ?>
  </div>
</div>
