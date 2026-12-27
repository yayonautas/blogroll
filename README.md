# Blogroll para Apache + PHP + MySQL

Versión de la aplicación sin Lovable, Supabase ni Node. No hay nada que compilar: se sube y funciona.

**Requisitos:** Apache con `mod_rewrite` y `.htaccess`, PHP 8.0 o posterior (`pdo_mysql`, `mbstring`, `curl`),
MySQL 5.7+ o MariaDB 10.3+ y HTTPS.

## Instalación

1. **Base de datos.** Crea una en el panel del hosting o usa una que ya tengas, aunque la compartan otras
   aplicaciones. El usuario necesita permisos `SELECT`, `INSERT`, `UPDATE`, `DELETE`, `CREATE`, `DROP` y `REFERENCES`.
2. **Google.** En [Google Cloud Console](https://console.cloud.google.com/apis/credentials) crea un
   *ID de cliente de OAuth* de tipo *Aplicación web* con este URI de redirección autorizado:
   `https://tu-dominio.com/auth/callback` (con la subcarpeta, si la hay). Publica la pantalla de
   consentimiento; mientras esté «en pruebas» solo entran los usuarios de prueba que añadas.
3. **Archivos.** Sube **el contenido** de `web/` a la carpeta pública (`public_html`, `httpdocs`…) o a una
   subcarpeta. Incluye los archivos ocultos `.htaccess` y `.user.ini`, y **no** subas `app/config.php` si lo tienes.
4. **Protección.** Abre `https://tu-dominio.com/app/schema.sql`: debe dar error 403. Si no, el hosting
   ignora `.htaccess` y la aplicación no debe usarse ahí.
5. **Instalador.** Abre `https://tu-dominio.com/install.php` nada más subir los archivos (hasta que lo completes,
   cualquiera podría hacerlo por ti). Pide los datos de la base de datos, un prefijo y
   los datos de contacto de la página de privacidad; crea las tablas y escribe
   `app/config.php`. Después queda bloqueado.

El instalador solo crea tablas nuevas: si ya hay alguna con ese prefijo, se detiene sin cambiar nada. Los demás
ajustes (zona horaria, IA) se editan en `app/config.php`.

Para mover una instalación, copia sus tablas y su `app/config.php` y corrige los datos de este; no uses el instalador.

Si la portada carga pero las demás páginas dan 404, ajusta `RewriteBase` en `.htaccess`.
Los errores van al registro de errores de PHP del hosting, con el prefijo `Blogroll`.

## Traer los enlaces de la versión anterior

Cada persona descarga su copia en la versión antigua (Ajustes → «Descargar mis enlaces»), entra en la nueva y
la sube en Ajustes → «Importar enlaces». Se conservan etiquetas, fechas y qué es público. El nombre
público se vuelve a elegir en Ajustes.

## Etiquetas sugeridas

Al guardar o editar un enlace se proponen las etiquetas que otras personas ponen en público a esa dirección, las
que sueles usar con ese sitio y las tuyas que aparecen en el título, la descripción o la dirección. No sale nada
del servidor.

**IA (opcional).** Con `ai.api_key` en la configuración, al editar un enlace sin ninguna etiqueta nueva que
proponer se consulta a la IA. Se le envían la dirección, el título, la nota y tus etiquetas recientes, también si
el enlace es privado. La página de privacidad lo explica solo si está activada.

## Estructura

| Ruta | Contenido |
| --- | --- |
| `web/index.php` | Entrada y rutas |
| `web/app/pages.php` | Una función por página |
| `web/app/store.php` | Consultas; filtran siempre por la persona dueña (sustituye a RLS) |
| `web/app/auth.php` | Google y sesiones |
| `web/install.php`, `web/app/install.php` | Instalador |
| `web/app/schema.sql` | Tablas; `{nombre}` recibe el prefijo |
| `web/app/lib.php` | Reglas: etiquetas, direcciones, importación |
| `web/app/views/` | Plantillas |
| `tests/lib-test.php` | Pruebas de las reglas: `php tests/lib-test.php` |

## Probar en local

Con MySQL en marcha y `web/app/config.php` apuntando a `http://localhost:8090`:

```sh
php -d upload_max_filesize=10M -d post_max_size=12M -S localhost:8090 -t web dev-router.php
```

`dev-router.php` hace de `.htaccess`; no se sube. En el hosting usa otro `config.php`, no el local.
