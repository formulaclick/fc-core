# FC Core by Formula Click

Plugin con la funcionalidad común de las webs WordPress de Formula Click (método FC Pencilino).
Lo que todas las webs llevan vive aquí y se actualiza en todas a la vez; lo propio de cada cliente
va en su tema o en un snippet de WPCode.

El menú «FC Core» del escritorio tiene siempre cuatro entradas:

- **Inicio**: ¿va todo bien? Estado de la web, cifras (seguridad, emails con error, accesos bloqueados), lo que hay
  que revisar, los módulos encendidos por área y la última actividad.
- **Módulos**: catálogo con buscador, filtros por área y «Con avisos». Cada función es un **módulo** con su
  tarjeta (interruptor y estado) y su ficha (ajustes, estado, «Qué hace» y su actividad).
- **Registros**: actividad, emails y accesos, una pestaña por registro encendido.
- **Permisos**: qué áreas y registros puede abrir cada rol.

Además, cada **herramienta** encendida con pantalla propia (Diagnóstico hosting, Snapshots, Reset) tiene su entrada
en el menú, justo después de Módulos; se enciende y apaga desde su tarjeta. El resto de funciones no añaden entradas al menú: son una tarjeta más. Los módulos que sustituyen a un snippet de WPCode no se cargan mientras el snippet siga activo,
y el escritorio avisa para desactivarlo.

| Área | Módulo | Qué hace | De serie |
| --- | --- | --- | --- |
| Seguridad | Endurecimiento básico | Sin versión de WordPress, sin enlaces sobrantes en la cabecera, sin forma de sacar nombres de usuario (autor, REST, sitemap, oEmbed, Rank Math), mismo error de acceso y XML-RPC apagado. | Sí |
| Seguridad | URL de acceso propia | El acceso pasa a `/{FC_CORE_LOGIN_SLUG}/` (constante en wp-config). wp-login.php y /wp-admin/ sin sesión dan 404. Respeta Installatron, REST, AJAX y cron. | No |
| Seguridad | Doble autenticación | Cada usuario elige en su perfil: app de autenticación (QR y 8 códigos de recuperación) o código por email. 5 fallos y vuelve a la contraseña. No afecta a REST, MCP ni contraseñas de aplicación. | No |
| Seguridad | Límite de intentos de acceso | 5 fallos en 15 min desde una IP: bloqueo de 15 min, que se dobla si insiste (máximo un día). IP real tras Cloudflare; otro proxy, con `FC_CORE_IP_HEADER`. No afecta a REST ni MCP. | Sí |
| Seguridad | Sin editor de archivos | Sin los editores de temas y plugins del escritorio. | Sí |
| Seguridad | Cabeceras de seguridad | nosniff, SAMEORIGIN, Referrer-Policy y Permissions-Policy (filtro `fcc_security_headers`). | Sí |
| Seguridad | Archivos sensibles bloqueados | Reglas en el .htaccess de la raíz (marcas «FC Core»): debug.log, readme.html, copias de wp-config, .sql, .bak, .git, .env… Solo Apache y LiteSpeed. | No |
| Seguridad | Sin PHP en la carpeta de subidas | Regla en uploads/.htaccess. Solo Apache y LiteSpeed. | Sí |
| Seguridad | Registro de actividad | FC Core > Registros > Actividad: accesos, contenido, usuarios, plugins, temas, actualizaciones y ajustes, con usuario, IP y origen (API, cron). 90 días. | Sí |
| Seguridad | Sesión de un año con «Recuérdame» | Con «Recuérdame» (marcado de serie) la sesión dura un año. Solo para webs en las que entra Formula Click. | No |
| Escritorio | Mensaje de mantenimiento Formula Click en el pie | Aviso y enlace a mantenimiento técnico en el pie del escritorio. | Sí |
| Escritorio | Quitar el logo de WordPress de la barra | Sin el logo ni su menú en la barra de administración. | Sí |
| Escritorio | Quitar las noticias de WordPress del escritorio | Sin la caja «Eventos y noticias de WordPress». | Sí |
| Escritorio | Pantalla de acceso con el diseño de Formula Click | Pantalla partida: el formulario con el nombre de la web y un panel discreto «Sitio web mantenido por» Formula Click. Sin «WordPress» en la pestaña. | No |
| Escritorio | Icono de la web en la pantalla de acceso | Icono o logo de la web en el acceso, enlazado a la web. | Sí |
| Escritorio | Quitar el selector de idioma de la pantalla de acceso | Sin el desplegable de idioma en wp-login. | Sí |
| Escritorio | Actualizaciones solo para Formula Click | Solo el usuario 1 (filtro `fcc_updates_owner_ids`) ve y hace actualizaciones e instalaciones en el escritorio. | No |
| Escritorio | Cambiar el nombre de usuario | Campo «Nuevo nombre de usuario» en el perfil (solo administradores; filtro `fcc_username_capability`). Comprueba que sea válido y libre, cambia con él la URL de autor si era la suya y no cierra la sesión propia. Se apunta en el registro. | No |
| Escritorio | Último acceso en la lista de usuarios | Columna ordenable «Último acceso» en Usuarios. Al encenderlo toma los accesos que ya tenga el registro de actividad. | Sí |
| Escritorio | Duplicar contenido | Enlace «Duplicar» en las listas: borrador con contenido, campos y taxonomías. | Sí |
| Escritorio | Quitar la barra de administración en la web | La barra solo sale en el escritorio. | Sí |
| Escritorio | Quitar la librería de fuentes del editor | Las fuentes las pone el tema. | No |
| Escritorio | No instalar los temas nuevos de WordPress al actualizar | Sin temas Twenty… nuevos tras cada actualización. | Sí |
| Escritorio | Quitar el gestor de enlaces | Sin el menú «Enlaces» del escritorio. | Sí |
| Web | Modo mantenimiento | Siempre cargado; se activa en su ficha. «Próximamente» (200) o «Mantenimiento» (503 + Retry-After), con noindex. No bloquea el escritorio, la API REST (MCP), AJAX ni cron. | No |
| Web | Páginas legales | Aviso legal, privacidad y cookies con los datos del titular y los textos de la casa. Etiquetas `{{titular}}`, `{{nif}}`… Shortcode `[fcc_rgpd finalidad="…"]` con la información básica de protección de datos para debajo de los formularios. | No |
| Contenido | Desactivar blog | Quita Entradas, lleva los archivos del blog a la portada y apaga su feed, sin tocar robots.txt, llms.txt, sitemaps ni REST. | Sí |
| Contenido | Desactivar comentarios | Cierra y oculta comentarios y pingbacks y quita Comentarios del escritorio. | Sí |
| Medios | Imágenes optimizadas al subir | JPG y PNG a WebP, máximo 1920 px, calidad 82. | Sí |
| Medios | Nombres de archivo limpios | Al subir: minúsculas, sin tildes ni símbolos, con guiones. Conserva el nombre y no añade marca de tiempo. | Sí |
| Medios | Nombre del contenido delante del archivo | «post-mi-entrada-foto.jpg», la taxonomía o el campo de ACF delante del nombre. | No |
| Medios | Tamaños de imagen a la vista | Tamaños registrados en el escritorio y miniaturas generadas en la ficha de cada imagen. | No |
| Herramientas | Diagnóstico hosting | FC Core > Diagnóstico hosting: mide load, CPU, disco, MySQL, estático, REST y portada, y dice si la lentitud es del servidor o de WordPress. | No |
| Herramientas | Snapshots (webs de pruebas) | FC Core > Snapshots: snapshots de la web para volver a ellos entre pruebas de importación (ver abajo). | No |
| Herramientas | Reset para importaciones | FC Core > Reset: deja la web limpia (receta de plugins, páginas y snippets; FC Base recién instalado) para importar otro diseño (ver abajo). | No |
| Emails | Plantilla para los emails de la web | Logo, tarjeta y pie en todos los emails (los de texto pasan a HTML). Ficha con vista previa y email de prueba. Los logos WebP o AVIF se mandan como PNG. | Sí |
| Emails | Registro de emails | FC Core > Registros > Emails: destinatario, asunto, contenido y estado (enviado, error o sin confirmar). 30 días. | No |
| Emails | Asunto de los emails sin caracteres raros | Quita entidades HTML («&#8211;», «&amp;») del asunto de los emails. | No |

**Permisos por rol.** FC Core > Permisos (solo administradores) dice qué **áreas** (Web, Seguridad, Emails…)
y qué **registros** puede abrir cada rol. Los administradores lo ven todo; el resto, nada salvo lo marcado. Quien
abre un área ve sus módulos, los enciende y apaga y cambia sus ajustes; en Inicio, cada rol ve solo lo suyo. En
código, cada sección es el permiso `fcc_section_{clave}` (`fcc_section_capability( 'emails' )`); vale también con
la clave de una pestaña o de un módulo, que se traduce a su área.

**Snapshots (webs de pruebas).** Módulo apagado de serie; encendido, aparece
FC Core > Snapshots: crea hasta 5 snapshots con nombre de la web (filtro `fcc_snapshot_max`) y vuelve al
que se elija. Cada snapshot está en `wp-content/fcc-snapshot/<id>/`: copia comprimida de cada tabla (`db/*.sql.gz`) y
de temas, plugins y uploads (`files/`); lo que no cambia desde el snapshot anterior se enlaza y no ocupa más. La base
de datos de la web no lleva nada de los snapshots. Al volver, las tablas se cargan en tablas temporales y los archivos
se preparan aparte, y todo se cambia de golpe al final; si algo falla, avisa en todo el escritorio. Los dos procesos van por pasos, con barra de progreso y el paso en curso, y si se cortan se
pueden seguir desde donde se quedaron. No toca FC Core, Novamira ni su conexión MCP, los usuarios ni los registros.
Antes de clonar la web (Installatron), «Borrar todos»; si se olvida, en la web clonada salen como «De otra
dirección» y se borran igual. También
`wp fcc snapshots lista | guardar [--nombre=…] | volver --confirmar=RESTORE [--snapshot=…] | borrar --snapshot=… | borrar --todas`,
o `fcc_snapshot_save( $nombre )` y `fcc_snapshot_restore( 'RESTORE', $id )`.

**Reset para importaciones.** Módulo apagado de serie, solo para la web donde se importan los diseños; encendido,
aparece FC Core > Reset. Se guarda una **receta** (plugins activos, páginas y snippets de WPCode que se conservan) y se
lanza escribiendo RESET. Primero guarda el snapshot «Antes del reset» (necesita Snapshots encendido y un hueco
libre); después borra contenido, adjuntos y carpetas de año de uploads, términos, comentarios, formularios de Gravity
Forms, grupos y opciones de ACF, snippets fuera de la receta y lo guardado con Pencilino (`pencil_values`, registro de
campos, comentarios y actividad: un ID repetido enseñaría el texto de la web anterior); desactiva los plugins que no
están en la receta, instala FC Base y borra los demás temas. Solo funciona si la web pide no ser indexada. No toca
usuarios, ajustes, Novamira ni FC Core. También `wp fcc reset --confirmar=RESET` o `fcc_reset_run( 'RESET' )`.

**FC Base** (tema base del método FC Pencilino) viaja en `fc-core/templates/fc-base/` y es lo que instala el reset.
Se cambia solo aquí: lo que se edite en el servidor se pierde en el siguiente reset. Un cambio llega a las webs con
la siguiente versión de FC Core. PHPCS no lo revisa (es otro proyecto, prefijo `fcb_`); sí la sintaxis.

«De serie» son los que vienen encendidos en una instalación nueva; «Restablecer los de serie» (FC Core >
Módulos, solo administradores) vuelve a dejar encendidos solo esos, sin tocar sus ajustes. La lista está en
`fcc_default_modules()` (filtro `fcc_default_modules`). El modo mantenimiento está siempre cargado, pero
desactivado hasta que se elige un modo.

Además, se actualiza desde las releases de este repositorio como cualquier plugin.

Especificación: «FC Core: especificación v1» (Claude Doc del proyecto WP Factory - Pencilino).

## Estructura del repositorio

```
fc-core/                    El plugin (lo que se instala en las webs)
  fc-core.php               Cabecera, constantes y arranque
  includes/                 Menú «FC Core» (ajustes), módulos, actualizaciones, IP del visitante y .htaccess
  modules/maintenance/      Modo mantenimiento (lógica, plantilla y CSS)
  modules/legal/            Páginas legales (lógica y textos de la casa)
  modules/<clave>/          Un módulo por carpeta (seguridad, escritorio, medios, herramientas…)
  vendor/plugin-update-checker/
.github/workflows/          Revisión, despliegue en la web de ensayo y publicación de versiones
AGENTS.md                   Reglas para Claude Code, Cursor y cualquier agente que toque el código
```

## Cómo se trabaja

```
develop ─▶ fc-core.fcdev.es (ensayo) ─▶ main ─▶ release vX.Y.Z ─▶ webs de clientes
```

1. **Cambio en `develop`**: commit y push directamente.
2. **Revisión automática** en cada push: sintaxis PHP 7.4 y 8.4, normas de WordPress (PHPCS) y versión.
3. **Despliegue automático** en fc-core.fcdev.es si todo está en verde (por SSH, con los secretos
   `STAGING_SSH_KEY`, `STAGING_HOST`, `STAGING_PORT`, `STAGING_USER` y `STAGING_PLUGINS_PATH`, que acaba
   en `/wp-content/plugins`). Sin secretos, el paso se salta con un aviso.
4. **PR de `develop` a `main`** con la versión subida en la cabecera de `fc-core/fc-core.php`, en
   `FC_CORE_VERSION` y en `CHANGELOG.md`. La revisión comprueba que la versión sube.
5. **Igor fusiona la PR**: la Action crea sola la release `vX.Y.Z` con `fc-core.zip` y las webs lo ven
   como «Actualización disponible». Si la versión no cambió, no publica nada.

Nadie edita archivos del plugin directamente en un servidor: el siguiente despliegue los pisa.

### En local

```bash
git clone https://github.com/formulaclick/fc-core.git
cd fc-core
git checkout develop
composer install        # solo herramientas de revisión
composer check          # sintaxis + normas, lo mismo que la Action
```

### Versiones

`1.0.1`: arreglos. `1.1.0`: mejoras o módulos nuevos compatibles. `2.0.0`: cambios que pueden romper
algo en las webs (quitar o renombrar funciones, filtros u opciones). Estos últimos se revisan web a web.

## Instalar FC Core en una web

1. Subir `fc-core.zip` (de la última release) en Plugins > Añadir nuevo > Subir plugin, y activarlo.
2. Actualizaciones: no hay que hacer nada. FC Core crea su propia clave secreta y pregunta a Panel FC con su
   dominio y esa clave; el panel solo contesta a las webs con el mantenimiento activo (la primera vez apunta la
   clave de ese dominio y desde entonces solo acepta esa), con un enlace de descarga temporal. La web no guarda
   ningún token de GitHub. Si se da de baja el mantenimiento, la web deja de actualizarse (el plugin sigue
   funcionando con su versión). Si se reinstala o se clona una web y el panel la tiene enlazada con otra clave,
   en Panel FC se pulsa «Olvidar la clave». El estado se ve en FC Core > Inicio, panel «Actualizaciones de FC Core».
   Cómo hablan FC Core y el panel: cabecera de `includes/license.php`. El servidor es
   `https://panel.formulaclick.com/api/fc-core/update`; se cambia (p. ej. al de staging del panel) con
   `FC_CORE_LICENSE_SERVER` o el filtro `fcc_license_server`.

   Webs de desarrollo y de ensayo: con `define( 'FC_GITHUB_TOKEN', 'github_pat_...' );` en `wp-config.php` (token
   de GitHub de solo lectura para este repositorio) se actualizan directamente desde GitHub, sin pasar por el panel.
   La tarjeta «Actualizaciones de FC Core» de FC Core > Inicio lo avisa y tiene un botón para quitarlo de
   `wp-config.php` al pasar la web a producción.

   En la web de ensayo, que se actualiza desde `develop`, se apaga con `define( 'FC_CORE_DISABLE_UPDATER', true );`.
3. Rellenar el menú «FC Core» > Textos legales y pulsar «Crear las páginas que faltan».

## Para el tema de cada web

- `fcc_settings_tabs` (filtro) y `fcc_register_settings` (acción): ajustes propios del tema. Cada pestaña sale
  como una ficha en FC Core > Módulos, área «Web» («Ajustes del tema»); `fcc_settings_url( '', 'pestaña' )` da su
  dirección.
- `fc-core/mantenimiento.php` en el tema: sustituye la página de mantenimiento.
- `fcc_legal_show_updated` (filtro): quita la fecha «Última actualización» si el tema ya la pinta.
- `fcc_legal_url( 'aviso' | 'privacidad' | 'cookies' )`: enlaces del pie a las páginas legales.
- En Pencilino, el texto legal se pinta como región gestionada con `provider: wordpress`; no se copia a Pencilino.

Para crecer sin tocar el menú, cada módulo puede declarar en `fcc_modules()` su `status` (línea de estado), `alert`
(aviso para «Con avisos» y para Inicio), `settings` (pestaña de ajustes de su ficha), `screen` (pantalla propia en su
ficha), `menu` (con `screen`: entrada propia en el menú mientras está encendido) o `link` (pantalla fuera de FC Core). Además: `fcc_log_tabs` (una pestaña en Registros),
`fcc_dashboard_cards` y `fcc_dashboard_alerts` (cifras y avisos de Inicio), y las acciones `fcc_dashboard_panels`
y `fcc_module_detail_side` (paneles en Inicio y en las fichas).

Varios módulos pequeños pueden compartir archivo (por ejemplo `admin-branding/`): cada parte comprueba
`fcc_module_active( 'clave' )` antes de engancharse.
