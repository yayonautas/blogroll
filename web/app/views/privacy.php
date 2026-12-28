<?php $ai = ai_enabled() ? (config('ai')['provider'] ?: 'nuestro proveedor') : null ?>
<article class="medium sections prose">
  <h1>Privacidad y cookies</h1>
  <p class="note">Última actualización: <?= e($legal['updated']) ?></p>
  <p>
    Esta página explica qué datos personales trata Blogroll, con qué finalidad y qué puedes hacer con ellos,
    conforme al Reglamento General de Protección de Datos (RGPD).
  </p>

  <section>
    <h2>Quién es el responsable</h2>
    <p>
      El responsable del tratamiento de tus datos es <?= e($legal['controller'] ?: 'la persona titular de este sitio') ?>.
<?php if ($legal['email'] !== ''): ?>
      Para cualquier consulta o petición sobre tus datos escribe a <a href="mailto:<?= e($legal['email']) ?>"><?= e($legal['email']) ?></a>.
<?php endif ?>
    </p>
  </section>

  <section>
    <h2>Qué datos guardamos</h2>
    <ul>
      <li><strong>Tu cuenta.</strong> Al entrar con Google recibimos tu dirección de correo, tu nombre y tu foto de perfil. Guardamos el correo, el nombre y el identificador de tu cuenta de Google; la foto no. No recibimos tu contraseña.</li>
      <li><strong>Tu perfil.</strong> El nombre público que identifica tu página, el nombre para mostrar y tu preferencia de filtrado por etiquetas.</li>
      <li><strong>Tus enlaces.</strong> La dirección, el título, la nota, las etiquetas, si es público o privado y las fechas en que lo guardaste y lo cambiaste<?= $ai ? ', además de las etiquetas que te sugerimos para él' : '' ?>.</li>
    </ul>
    <p>No pedimos ni guardamos datos de pago, ubicación ni contactos.</p>
  </section>

  <section>
    <h2>Para qué los usamos</h2>
    <p>
      Para ofrecerte el servicio: identificarte, guardar tus enlaces y mostrarlos y sugerirte etiquetas.
      La base legal es la prestación del servicio que has pedido al crear tu cuenta (art. 6.1.b del RGPD).
    </p>
    <p>No vendemos tus datos, no los usamos para publicidad y no tomamos decisiones automatizadas que te afecten.</p>
  </section>

  <section>
    <h2>Qué es público</h2>
    <p>
      Tus enlaces son privados salvo que los marques como públicos. Los enlaces públicos se ven, junto con tu
      nombre público y tu nombre para mostrar, en tu página <code>/u/tu-nombre</code>, y cada una de sus etiquetas tiene
      la suya, <code>/u/tu-nombre/etiqueta</code>. También aparecen, con tu
      nombre público, en el <a href="<?= e(url('/blogroll')) ?>">blogroll</a>, que reúne los enlaces públicos de todas
      las personas. Todas estas páginas las puede visitar cualquiera y las pueden encontrar los buscadores. Además, cualquiera puede ver quiénes guardan
      en público una misma dirección, con las etiquetas y la nota que le puso cada persona, y esas etiquetas se sugieren a quien guarde la misma dirección. Puedes volver a hacer privado un enlace en cualquier momento.
    </p>
  </section>

  <section>
    <h2>Quién recibe tus datos</h2>
    <ul>
      <li><strong><?= e($legal['hosting'] ?: 'Nuestro proveedor de alojamiento') ?></strong> aloja el sitio y la base de datos donde se guardan tu cuenta y tus enlaces.</li>
      <li><strong>Google</strong> comprueba tu identidad cuando entras. Durante ese paso estás en una página de Google, que aplica su propia <a href="https://policies.google.com/privacy" rel="noreferrer">política de privacidad</a>.</li>
<?php if ($ai): ?>
      <li><strong>Sugerencias de etiquetas.</strong> Primero las buscamos entre los enlaces guardados en Blogroll. Si al editar un enlace no encontramos ninguna nueva, su dirección, su título, su nota y las etiquetas que ya usas se envían a un modelo de inteligencia artificial de <?= e($ai) ?> para proponerte etiquetas. No se envía tu correo ni tu nombre.</li>
<?php endif ?>
    </ul>
    <p>Las tipografías se sirven desde este mismo sitio, sin llamadas a otros servicios.</p>
  </section>

  <section>
    <h2>Cuánto tiempo los conservamos</h2>
    <p>Guardamos tu cuenta y tus enlaces mientras tu cuenta exista. Si la eliminas, se borran tu cuenta, tu perfil y todos tus enlaces.</p>
  </section>

  <section>
    <h2>Tus derechos</h2>
    <ul>
      <li><strong>Acceso y portabilidad.</strong> Descarga una copia de todos tus enlaces en <a href="<?= e(url('/settings')) ?>">Ajustes</a> → «Tus datos».</li>
      <li><strong>Rectificación.</strong> Edita cualquier enlace desde tu lista y cambia tu nombre en Ajustes.</li>
      <li><strong>Supresión.</strong> Borra enlaces sueltos desde tu lista o toda tu cuenta en Ajustes → «Eliminar cuenta».</li>
      <li><strong>Oposición y limitación.</strong> Puedes oponerte a un tratamiento o pedir que se limite<?= $legal['email'] !== '' ? ' escribiendo a la dirección de contacto de arriba' : '' ?>.</li>
    </ul>
    <p>
      Si crees que no hemos atendido bien tus derechos, puedes reclamar ante la Agencia Española de Protección de Datos
      (<a href="https://www.aepd.es" rel="noreferrer">www.aepd.es</a>) o ante la autoridad de protección de datos de tu país.
    </p>
  </section>

  <section>
    <h2>Cookies</h2>
    <p>Blogroll no usa cookies de publicidad, de seguimiento ni de estadísticas. Solo estas, estrictamente necesarias:</p>
    <ul>
      <li><strong>blogroll_session.</strong> Te mantiene identificado. Caduca a los <?= SESSION_DAYS ?> días sin uso y se borra al pulsar «salir».</li>
      <li><strong>blogroll_login.</strong> Protege la entrada con Google mientras se completa. Dura 10 minutos como máximo.</li>
      <li><strong>blogroll_flash.</strong> Lleva un aviso, como «Enlace guardado», a la página siguiente. Dura un minuto como máximo.</li>
    </ul>
  </section>

  <section>
    <h2>Cambios en esta política</h2>
    <p>Si cambiamos la forma de tratar tus datos, actualizaremos esta página y la fecha de arriba.</p>
  </section>
</article>
