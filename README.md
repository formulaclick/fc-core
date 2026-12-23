# FC Core by Formula Click

Plugin de WordPress que mejora cualquier web WordPress, nueva o existente, se haya hecho o no con el método FC
Pencilino: seguridad, emails, escritorio, medios, modo mantenimiento, páginas legales… Lo que todas las webs llevan
vive aquí y se actualiza en todas a la vez; lo propio de cada cliente va en su tema o en un snippet de WPCode.

Las herramientas para **fabricar** webs con el método (Snapshots, Reset para importaciones y el tema FC Base) están en
[FC Factory](https://github.com/formulaclick/fc-factory), solo para webs de desarrollo.

El menú «FC Core» del escritorio tiene siempre tres entradas:

- **Módulos** (la portada): arriba, la franja de estado (estado de la web, emails con error, accesos bloqueados y
  actualizaciones de FC Core); debajo, una barra lateral con buscador, áreas (de un solo nivel) y «Con avisos», y las tarjetas.
  Cada función es un **módulo** con su tarjeta (ilustración, interruptor que guarda al momento y estado) y su ficha
  (ajustes, estado, «Qué hace» y su actividad).
- **Registros**: actividad, emails y accesos, una pestaña por registro encendido.
- **Permisos**: quién ve FC Core (el administrador principal, todos los administradores o también los editores).

Además, cada **herramienta** encendida con pantalla propia (Diagnóstico hosting) tiene su entrada
en el menú, justo después de Módulos; se enciende y apaga desde su tarjeta. El resto de funciones no añaden entradas al menú: son una tarjeta más. Los módulos que sustituyen a un snippet de WPCode no se cargan mientras el snippet siga activo,
y el escritorio avisa para desactivarlo.

| Área | Módulo | Qué hace | De serie |
| --- | --- | --- | --- |
| Web | Modo mantenimiento | Siempre cargado; se activa en su ficha. «Próximamente» (200) o «Mantenimiento» (503 + Retry-After), con noindex. No bloquea el escritorio, la API REST (MCP), AJAX ni cron. | No |
| Web | Páginas legales | Aviso legal, privacidad y cookies con los datos del titular y los textos de la casa. Etiquetas `{{titular}}`, `{{nif}}`… Shortcode `[fcc_rgpd finalidad="…"]` con la información básica de protección de datos para debajo de los formularios. | No |
| Acceso | URL de acceso propia | El acceso pasa a `/{FC_CORE_LOGIN_SLUG}/` (constante en wp-config). wp-login.php y /wp-admin/ sin sesión dan 404. Respeta Installatron, REST, AJAX y cron. | No |
| Acceso | Doble autenticación | Cada usuario elige en su perfil: app de autenticación (QR y 8 códigos de recuperación) o código por email. 5 fallos y vuelve a la contraseña. No afecta a REST, MCP ni contraseñas de aplicación. | No |
| Acceso | Doble autenticación obligatoria para administradores | Con «Doble autenticación» encendida: el administrador que no la tiene va a su perfil hasta activarla, y no se la puede quitar él mismo. Emergencia: `FC_CORE_2FA_OPTIONAL` en wp-config. | No |
| Acceso | Límite de intentos de acceso | 5 fallos en 15 min desde una IP: bloqueo de 15 min, que se dobla si insiste (máximo un día). IP real tras Cloudflare; otro proxy, con `FC_CORE_IP_HEADER`. No afecta a REST ni MCP. | Sí |
| Acceso | Sesión de un año con «Recuérdame» | Con «Recuérdame» (marcado de serie) la sesión dura un año. Solo para webs en las que entra Formula Click. | No |
| Acceso | Pantalla de acceso con el diseño de Formula Click | Pantalla partida: el formulario con el nombre de la web y un panel discreto «Sitio web mantenido por» Formula Click. Sin «WordPress» en la pestaña. | No |
| Acceso | Icono de la web en la pantalla de acceso | Icono o logo de la web en el acceso, enlazado a la web. | Sí |
| Acceso | Quitar el selector de idioma de la pantalla de acceso | Sin el desplegable de idioma en wp-login. | Sí |
| Seguridad | Endurecimiento básico | Sin versión de WordPress, sin enlaces sobrantes en la cabecera, sin forma de sacar nombres de usuario (autor, REST, sitemap, oEmbed, Rank Math), mismo error de acceso y XML-RPC apagado. Quita el usuario de las clases de los comentarios y avisa si el nombre visible es el de usuario. | Sí |
| Seguridad | Sin editor de archivos | Sin los editores de temas y plugins del escritorio. | Sí |
| Seguridad | Cabeceras de seguridad | nosniff, SAMEORIGIN, Referrer-Policy y Permissions-Policy (filtro `fcc_security_headers`). | Sí |
| Seguridad | Archivos sensibles bloqueados | Reglas en el .htaccess de la raíz (marcas «FC Core»): debug.log, readme.html, copias de wp-config, .sql, .bak, .git, .env… Solo Apache y LiteSpeed. | No |
| Seguridad | Sin PHP en la carpeta de subidas | Regla en uploads/.htaccess. Solo Apache y LiteSpeed. | Sí |
| Seguridad | Confirmar el email al registrarse | Las cuentas que se crea uno mismo no pueden entrar hasta confirmar el email; sin confirmar se borran a los 7 días (salvo con contenido, pedidos, accesos o permiso para editar). Al comprar en WooCommerce no se corta la sesión. Filtros `fcc_verify_*`, acción `fcc_email_verified`. | No |
| Seguridad | Antibots en los registros | Campo trampa, 5 altas por hora e IP (filtro `fcc_signup_limit`) y sin emails temporales (`dominios-temporales.txt`, de [disposable-email-domains](https://github.com/disposable-email-domains/disposable-email-domains), CC0, más los de la ficha). WordPress y WooCommerce. | No |
| Seguridad | Contraseñas seguras | Mínimo 12 caracteres para quien edita y 8 para el resto (filtro `fcc_password_min_length`), sin usuario ni email dentro y sin las filtradas (Pwned Passwords, solo 5 caracteres del hash; filtro `fcc_password_check_leaks`). | No |
| Seguridad | Avisos de seguridad por email | Administrador nuevo, usuario que pasa a administrador y acceso de un administrador desde una IP nueva. | No |
| Usuarios | Registro de actividad | FC Core > Registros > Actividad: accesos, contenido, usuarios, plugins, temas, actualizaciones y ajustes, con usuario, IP y origen (API, cron). 1 año, con botón para borrarlo entero. | Sí |
| Usuarios | Cambiar el nombre de usuario | Campo «Nuevo nombre de usuario» en el perfil (solo administradores; filtro `fcc_username_capability`). Comprueba que sea válido y libre, cambia con él la URL de autor si era la suya y no cierra la sesión propia. Se apunta en el registro. | No |
| Usuarios | Último acceso en la lista de usuarios | Columna ordenable «Último acceso» en Usuarios. Al encenderlo toma los accesos que ya tenga el registro de actividad. | Sí |
| Escritorio | Mensaje de mantenimiento Formula Click en el pie | Aviso y enlace a mantenimiento técnico en el pie del escritorio. | Sí |
| Escritorio | Quitar el logo de WordPress de la barra | Sin el logo ni su menú en la barra de administración. | Sí |
| Escritorio | Quitar las noticias de WordPress del escritorio | Sin la caja «Eventos y noticias de WordPress». | Sí |
| Escritorio | Quitar la barra de administración en la web | La barra solo sale en el escritorio. | Sí |
| Escritorio | Avisos agrupados | Los avisos del escritorio en una caja plegable «Avisos (N)»; errores y mensajes de guardado, fuera. | No |
| Escritorio | Menú del escritorio por rol | Para cada rol (o «Para todos»): ordenar, renombrar y ocultar elementos del menú lateral y de sus submenús, con bloqueo opcional del acceso a lo oculto. Nunca bloquea a administradores ni les oculta FC Core. | No |
| Contenido | Duplicar contenido | Enlace «Duplicar» en las listas: borrador con contenido, campos y taxonomías. | Sí |
| Contenido | Orden manual | Arrastrar filas para ordenar los tipos de contenido y taxonomías elegidos (menu_order y metadato `fcc_order`). Se usa también en la web, salvo «Solo en el escritorio». | No |
| Contenido | Quitar la librería de fuentes del editor | Las fuentes las pone el tema. | No |
| Contenido | Desactivar blog | Quita Entradas, lleva los archivos del blog a la portada y apaga su feed, sin tocar robots.txt, llms.txt, sitemaps ni REST. | Sí |
| Contenido | Desactivar comentarios | Cierra y oculta comentarios y pingbacks y quita Comentarios del escritorio. | Sí |
| Medios | Imágenes optimizadas al subir | JPG y PNG a WebP, máximo 1920 px, calidad 82. | Sí |
| Medios | Nombres de archivo limpios | Al subir: minúsculas, sin tildes ni símbolos, con guiones. Conserva el nombre y no añade marca de tiempo. | Sí |
| Medios | Nombre del contenido delante del archivo | «post-mi-entrada-foto.jpg», la taxonomía o el campo de ACF delante del nombre. | No |
| Medios | Tamaños de imagen a la vista | Tamaños registrados en el escritorio y miniaturas generadas en la ficha de cada imagen. | No |
| Medios | Subidas SVG | Solo los roles elegidos (de serie, administradores) suben SVG, limpiados de scripts al subir. | No |
| Emails | Plantilla para los emails de la web | Logo, tarjeta y pie en todos los emails (los de texto pasan a HTML). Ficha con vista previa y email de prueba. Los logos WebP o AVIF se mandan como PNG. | Sí |
| Emails | Registro de emails | FC Core > Registros > Emails: destinatario, asunto, contenido y estado (enviado, error o sin confirmar). 30 días, con botón para borrarlo entero. | No |
| Emails | Asunto de los emails sin caracteres raros | Quita entidades HTML («&#8211;», «&amp;») del asunto de los emails. | No |
| WordPress | Actualizaciones solo para Formula Click | Solo el administrador principal de FC Core > Permisos, de serie el usuario 1 (filtro `fcc_updates_owner_ids`) ve y hace actualizaciones e instalaciones en el escritorio. | No |
| WordPress | No instalar los temas nuevos de WordPress al actualizar | Sin temas Twenty… nuevos tras cada actualización. | Sí |
| WordPress | Quitar el gestor de enlaces | Sin el menú «Enlaces» del escritorio. | Sí |
| Herramientas | Diagnóstico hosting | FC Core > Diagnóstico hosting: mide load, CPU, disco, MySQL, estático, REST y portada, y dice si la lentitud es del servidor o de WordPress. | No |

**Permisos.** FC Core > Permisos dice quién ve FC Core: solo el **administrador principal** (se elige; de serie, el
usuario 1, y si deja de ser administrador entran todos), **todos los administradores** (de serie) o **administradores
y editores**. Quien entra lo ve entero; la pantalla Permisos y «Restablecer los de serie» son solo para
administradores con acceso (permiso `fcc_manage`). En código siguen valiendo `fcc_section_{clave}`
(`fcc_section_capability( 'emails' )`), `fcc_menu`, `fcc_areas_any` y `fcc_logs_any`. «Actualizaciones solo para
Formula Click» usa el mismo administrador principal.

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
.github/workflows/          Revisión y publicación de versiones
AGENTS.md                   Reglas para Claude Code, Cursor y cualquier agente que toque el código
```

## Cómo se trabaja

```
develop ─▶ fc-core.fcdev.es (ensayo) ─▶ main ─▶ release vX.Y.Z ─▶ webs de clientes
```

1. **Cambio en `develop`**: commit y push directamente.
2. **Revisión automática** en cada push: sintaxis PHP 7.4 y 8.4, normas de WordPress (PHPCS) y versión.
3. **Web de ensayo**: Claude instala `develop` en fc-core.fcdev.es por MCP (Novamira) cuando hace falta probar. No hay
   despliegue automático ni secretos de SSH en el repositorio (decisión de Igor).
4. **PR de `develop` a `main`** con la versión subida en la cabecera de `fc-core/fc-core.php`, en
   `FC_CORE_VERSION` y en `CHANGELOG.md`. La revisión comprueba que la versión sube.
5. **Igor fusiona la PR**: la Action crea sola la release `vX.Y.Z` con `fc-core.zip` y las webs lo ven
   como «Actualización disponible». Si la versión no cambió, no publica nada.

Nadie edita archivos del plugin directamente en un servidor: la siguiente instalación los pisa.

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
   en Panel FC se pulsa «Olvidar la clave». El estado se ve en la franja de estado de FC Core, tarjeta «Actualizaciones».
   Cómo hablan FC Core y el panel: cabecera de `includes/license.php`. El servidor es
   `https://panel.formulaclick.com/api/fc-core/update`; se cambia (p. ej. al de staging del panel) con
   `FC_CORE_LICENSE_SERVER` o el filtro `fcc_license_server`.

   Webs de desarrollo y de ensayo: con `define( 'FC_GITHUB_TOKEN', 'github_pat_...' );` en `wp-config.php` (token
   de GitHub de solo lectura para este repositorio) se actualizan directamente desde GitHub, sin pasar por el panel.
   La tarjeta «Actualizaciones» de la franja de estado de FC Core lo avisa y tiene un botón para quitarlo de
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
(aviso para «Con avisos»), `settings` (pestaña de ajustes de su ficha), `screen` (pantalla propia en su
ficha), `menu` (con `screen`: entrada propia en el menú mientras está encendido) o `link` (pantalla fuera de FC Core). Además: `fcc_log_tabs` (una pestaña en Registros),
`fcc_dashboard_cards` (cifras de la franja de estado) y la acción `fcc_module_detail_side` (paneles en las fichas).

Varios módulos pequeños pueden compartir archivo (por ejemplo `admin-branding/`): cada parte comprueba
`fcc_module_active( 'clave' )` antes de engancharse.
