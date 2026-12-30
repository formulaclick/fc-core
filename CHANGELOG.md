# Cambios

Formato: una sección `## [X.Y.Z] - AAAA-MM-DD` por versión, la más reciente arriba. El texto de cada
sección es el de su release en GitHub.

## [Sin publicar]

## [2.6.1] - 2026-12-30

- «Doble autenticación»: el aviso a los administradores que no la tienen activada sale solo en las pantallas de FC Core,
  no en todo el escritorio.

## [2.6.0] - 2026-12-24

- Se quita el módulo «Sesión de un año con Recuérdame»: las sesiones vuelven a durar 14 días como mucho. En las webs que lo
  tenían encendido, las sesiones largas abiertas se cierran solas al actualizar y hay que volver a entrar una vez.
- Módulo nuevo «Confirmar el email al registrarse» (Seguridad): quien se crea una cuenta no entra hasta confirmar su
  email. Las cuentas sin confirmar se ven en Usuarios y se borran solas a los 7 días. No afecta a las que ya había, a las
  que crea un administrador ni a las compras de WooCommerce en curso.
- Módulo nuevo «Antibots en los registros» (Seguridad): campo trampa, 5 altas por hora desde la misma IP y sin emails
  temporales, en WordPress y WooCommerce.
- Módulo nuevo «Contraseñas seguras» (Seguridad): rechaza las débiles y las que salen en filtraciones conocidas.
- Módulo nuevo «Doble autenticación obligatoria para administradores» (Acceso).
- Módulo nuevo «Avisos de seguridad por email» (Seguridad): administrador nuevo, usuario que pasa a serlo y acceso de un
  administrador desde una IP nueva.
- «Endurecimiento básico» quita el nombre de usuario de las clases CSS de los comentarios y avisa si alguien que publica
  lo tiene como nombre visible.

- Las áreas de módulos son ahora de un solo nivel, sin grupos dentro: Web, Acceso, Seguridad, Usuarios, Escritorio,
  Contenido, Medios, Emails, WordPress y Herramientas. Lo de la pantalla de acceso y la entrada a la web pasa a
  «Acceso»; el registro de actividad, a «Usuarios»; duplicar, editor clásico, orden manual y librería de fuentes, a
  «Contenido», y lo de actualizaciones y extras de WordPress, a «WordPress».

- Módulo nuevo «Menú del escritorio por rol» (Escritorio): en su ficha se elige el rol (o «Para todos») y se ordena
  arrastrando, se renombra y se oculta cada elemento del menú lateral y de sus submenús. «Bloquear también el acceso»
  hace que entrar por la dirección a lo oculto dé «Sin acceso». A los administradores nunca se les bloquea nada ni se
  les oculta FC Core.

- Inicio y Módulos son ahora una sola página, la portada de FC Core: arriba, la franja de estado (estado de la web,
  emails con error, accesos bloqueados y actualizaciones de FC Core) y debajo el catálogo. Fuera «Revisar», «Funciones
  por área» y «Última actividad» (los avisos de los módulos siguen en «Con avisos»). Las direcciones antiguas de
  Módulos llevan a la nueva.

- Pantalla «Módulos» nueva: a la izquierda las áreas (con buscador y «Con avisos»); a la derecha, tarjetas
  con una ilustración y el icono de cada módulo. El interruptor de cada tarjeta guarda al momento, sin botón de guardar.
- Módulo nuevo «Subidas SVG» (Medios): solo los roles elegidos (de serie, administradores) pueden subir SVG; cada
  archivo se limpia de scripts, eventos, enlaces javascript: y referencias externas al subirlo, también por la API REST.
- Módulo nuevo «Orden manual» (Contenido): ordenar arrastrando las filas los tipos de contenido y las taxonomías que
  se elijan; el orden se usa también en la web salvo con «Solo en el escritorio».
- Módulo nuevo «Avisos agrupados» (Escritorio): los avisos de WordPress y de los plugins en una caja plegable
  «Avisos (N)»; los errores y los mensajes de «guardado» quedan fuera.

## [2.5.1] - 2026-12-23

- «Doble autenticación»: mejoras de seguridad en el segundo paso. Actualización recomendada.

## [2.5.0] - 2026-12-11

- Módulo nuevo «Cookies» (Web): aviso de cookies propio para dejar GDPR Cookie Compliance. Se pega solo el ID de
  Google Analytics 4, Tag Manager, Google Ads, Meta Pixel, Microsoft Clarity, Microsoft Ads, LinkedIn o TikTok, y hay
  dos cajas de scripts propios (Analítica y Marketing). Nada se carga hasta aceptar; Google, con Consent Mode v2 en
  modo básico. Tarjeta abajo a la izquierda con Aceptar y Rechazar al mismo nivel y panel por categorías (guía de la
  AEPD), con el color de marca del tema o el que se elija en sus ajustes, accesible y compatible con caché y TranslatePress. Se reabre con cualquier
  enlace a `#fcc-cookies-consent` (por ejemplo, en el menú) o `[fcc_cookies_link]`. Avisa si GDPR Cookie Compliance u otros plugins de medición siguen activos.
- Páginas legales: con el módulo Cookies, la política de cookies lleva la tabla de cookies de los servicios activos,
  «Herramientas de terceros» se completa sola y el enlace para cambiar la elección abre el panel del módulo.

## [2.4.0] - 2026-12-11

- Plantilla de emails: nueva opción «Cabecera» en FC Core > Emails para elegir qué sale encima del mensaje: solo el
  logo (como hasta ahora), solo el nombre de la web, o logo a la izquierda y nombre a la derecha. Si la web no tiene
  logo, sale el nombre.
- Registros: botón «Borrar todo el registro» en FC Core > Registros > Actividad y > Emails, con confirmación.
- El registro de actividad se guarda ahora 1 año (antes 90 días); lo más antiguo se borra solo cada día. El de
  emails sigue en 30 días, porque guarda datos personales de los formularios.

## [2.3.0] - 2026-12-11

- Plantilla de emails: los avisos de Gravity Forms ya salen dentro de la plantilla. Antes llegaban con el
  diseño de Gravity, porque Gravity los envuelve en un documento `<html>` completo y la plantilla los tomaba por
  emails con diseño propio.
- Módulo nuevo «Editor clásico» (Escritorio > Edición de contenido): cambia el editor de bloques por el clásico en
  todos los tipos de contenido o solo en los que se marquen en su ficha. Avisa si el plugin «Classic Editor» sigue
  activo.

## [2.2.0] - 2026-12-07

- Pantalla de acceso con el diseño de Formula Click: el panel de la izquierda deja de ser liso. Ahora es claro y neutro, con
  textura de letras y símbolos sueltos en gris y el nombre de la web en grande en el centro, con su icono si está
  encendido «Icono de la web en la pantalla de acceso». Las dos mitades ocupan justo el 50 % (antes el panel se
  comía algo más por el relleno). En el ordenador, el icono ya no se repite encima del formulario; en el móvil sigue
  ahí.

## [2.1.0] - 2026-12-07

- Permisos más sencillos: FC Core > Permisos ya no va por áreas y roles, solo dice quién ve FC Core: el administrador
  principal (se elige), todos los administradores (de serie) o administradores y editores. Quien entra lo ve entero;
  la pantalla Permisos es solo para administradores. Los permisos por rol guardados antes dejan de usarse.
- «Actualizaciones solo para Formula Click» usa el administrador principal de Permisos (antes, siempre el usuario 1).

## [2.0.0] - 2026-12-07

Cambio grande: FC Core pasa a ser el plugin para cualquier WordPress, también webs que no se han
hecho con el método FC Pencilino. Lo que solo sirve para fabricar webs sale a un plugin aparte.

- Fuera los módulos «Snapshots» y «Reset para importaciones» y el tema FC Base (`templates/fc-base/`): ahora son el
  plugin [FC Factory](https://github.com/formulaclick/fc-factory), solo para webs de desarrollo. Los comandos
  `wp fcc snapshots` y `wp fcc reset` pasan a `wp factory snapshots` y `wp factory reset`.
- Las webs que los tenían encendidos ven un aviso para instalar FC Factory, que al activarse recupera los snapshots
  y la receta del reset.

## [1.8.1] - 2026-12-04

- Cada web tiene su propia clave aunque sea un clon: FC Core apunta el dominio junto a la clave y, si la web
  cambia de dominio, crea una clave nueva y vuelve a preguntar al panel. Las webs ya instaladas conservan la suya.

## [1.8.0] - 2026-12-04

- Actualizaciones desde Panel FC activadas: FC Core ya conoce la dirección del panel
  (`https://panel.formulaclick.com/api/fc-core/update`). Para probar contra otro panel, `FC_CORE_LICENSE_SERVER` en
  `wp-config.php`.
- Botón «Quitar el token de wp-config.php» en la tarjeta «Actualizaciones de FC Core», para cuando una web de
  desarrollo pasa a producción: borra la línea de `FC_GITHUB_TOKEN` y, desde entonces, la web depende de Panel FC
  para actualizarse. Si el token está escrito de otra forma o el archivo no se puede escribir, pide hacerlo a mano.

## [1.7.0] - 2026-12-04

- Información básica de protección de datos (`[fcc_rgpd]`): «Más información en la Política de privacidad» va en
  una línea aparte, debajo del resto.
- Actualizaciones solo para las webs con el mantenimiento activo en Panel FC, sin hacer nada en cada web: FC Core
  crea su propia clave y el panel la enlaza con el dominio la primera vez. La web ya no necesita el token de GitHub.
  Estado en FC Core > Inicio. Se activará cuando esté listo el servidor de Panel FC; mientras tanto, las webs con
  `FC_GITHUB_TOKEN` siguen actualizándose desde GitHub como hasta ahora.
- Con `FC_GITHUB_TOKEN` en `wp-config.php` la web se actualiza desde GitHub sin pasar por el panel (webs de
  desarrollo), con un aviso en la tarjeta «Actualizaciones de FC Core» de FC Core > Inicio para quitarlo en
  producción.
- Reset: al acabar deja la guía de marca con el slug `brand-guide`, que es el que pinta FC Base (y el que pide
  Pencilino); si no existe, la crea privada.
- FC Base: la guía de marca enseña cada clase aplicada (fondos, colores de texto, botones, enlaces, etiquetas,
  tarjetas, sombras y esquinas) en vez de una lista de nombres.
- FC Base: la guía de marca ya no enseña el prompt de limpieza de Pencilino (está en Pencilino > AI instructions).

## [1.6.0] - 2026-12-04

- Módulo nuevo «Reset para importaciones» (apagado de serie): deja la web limpia para importar otro diseño, con los
  plugins, las páginas y los snippets de una receta y el tema FC Base recién instalado. Antes guarda un snapshot para
  poder deshacerlo y solo funciona en webs que piden no ser indexadas. Se confirma escribiendo RESET. También `wp fcc reset --confirmar=RESET`.
- Snapshots: para volver a uno se escribe RESTORE en vez del dominio (WP-CLI: `--confirmar=RESTORE`).
- El tema FC Base viaja dentro de FC Core (`templates/fc-base/`).

## [1.5.0] - 2026-12-04

- Snapshots: al volver, los archivos (temas, plugins y uploads) se preparan aparte y se cambian de golpe al final,
  junto con las tablas. Si el proceso se corta antes, la web queda exactamente como estaba.
- Si algo falla al volver, el aviso sale en la pantalla de Snapshots y en todo el escritorio, con el motivo y el
  enlace para seguir.
- Comprobación nueva (`composer check` y CI): ninguna función se declara dos veces.

## [1.4.1] - 2026-12-04

- Snapshots: la lista muestra el tamaño completo de cada uno. Cada snapshot está completo y se puede borrar sin
  afectar a los demás.
- «Punto de partida» pasa a llamarse «Snapshots» (módulo, menú y WP-CLI: `wp fcc snapshots`; `wp fcc punto-de-partida`
  sigue funcionando).

## [1.4.0] - 2026-12-04

- Punto de partida: varios snapshots (hasta 5, con nombre) y se elige a cuál volver. La base de datos se guarda en
  archivos comprimidos dentro de cada snapshot, no en tablas copiadas, así que la base de datos queda limpia para
  clonar la web. Lo que no cambia entre snapshots no ocupa más. Al volver, las tablas se cambian todas de golpe al
  final. Pantalla nueva, con botones para borrar un snapshot, todos (antes de clonar) y el de la versión anterior.
- Punto de partida ya no necesita `FC_CORE_DEV_TOOLS` en wp-config: es un módulo más, apagado de serie. En una web
  clonada, su tarjeta avisa si quedan snapshots de la dirección anterior.

## [1.3.0] - 2026-12-04

- Páginas legales: shortcode `[fcc_rgpd]` con la información básica de protección de datos (responsable,
  finalidad, legitimación, destinatarios, derechos y enlace a la política de privacidad) para debajo de los
  formularios. La finalidad se cambia con `finalidad="…"`.
- Arreglo: la fecha de «Última actualización» de los textos legales no se movía al guardar los datos.

## [1.2.0] - 2026-12-04

- Nueva lista de módulos de serie (21: seguridad básica, escritorio limpio, emails, imágenes, sin blog ni
  comentarios…); el resto viene apagado.
- Botón «Restablecer los de serie» en FC Core > Módulos.

## [1.1.0] - 2026-12-04

Los snippets comunes de WPCode pasan a ser módulos de FC Core.

- El menú «Ajustes de la web» pasa a llamarse «FC Core», con icono propio y cuatro entradas fijas: Inicio (estado de
  la web, cifras, avisos para revisar y última actividad), Módulos (catálogo con buscador y filtros por área, y una
  ficha por módulo con sus ajustes, estado, «Qué hace» y actividad), Registros (actividad, emails y accesos) y
  Permisos, más una entrada (justo después de Módulos) por cada herramienta encendida con pantalla propia (Diagnóstico hosting, que deja
  Herramientas, y Punto de partida). Las áreas son Web, Seguridad, Emails, Escritorio, Contenido, Medios y Herramientas. Los módulos pueden
  venir apagados de serie. El modo mantenimiento siempre está cargado y se activa en su ficha. Las direcciones de
  las pestañas anteriores llevan a su ficha.
- Un módulo que sustituye a un snippet de WPCode no se carga mientras el snippet siga activo, y avisa.
- Textos legales propios: si la web es de un autónomo, se quita la línea de datos registrales y «Razón social»
  y «Domicilio social» pasan a «Titular» y «Domicilio profesional». También se quitan las líneas de nombre
  comercial, teléfono, DPD y otros datos cuando están vacíos.
- Módulos nuevos: Endurecimiento básico (con el bloqueo de enumeración de usuarios), URL de acceso propia,
  mensaje de mantenimiento Formula Click en el pie, quitar el logo y las noticias de WordPress,
  pantalla de acceso con el diseño de Formula Click, icono de la web en el acceso y sin selector de idioma, Actualizaciones solo para Formula Click,
  Duplicar contenido, sin barra de administración en la web, sin librería de fuentes, sin gestor de enlaces, sin temas nuevos al
  actualizar, Desactivar blog, Desactivar comentarios, Imágenes optimizadas al subir,
  Tamaños de imagen a la vista, Diagnóstico hosting, Plantilla para los emails de la web, Asunto de los emails sin caracteres raros, Sesión de un año con «Recuérdame», Doble autenticación
  (app o código por email, a elección de cada usuario), Límite de intentos de acceso, Sin editor de archivos,
  Cabeceras de seguridad, Archivos sensibles bloqueados, Sin PHP en la carpeta de subidas, Registro de
  actividad, Registro de emails y Nombres de archivo limpios.
- Permisos: qué áreas y registros de FC Core puede abrir cada rol (por defecto, solo los administradores).
- Registros > Accesos: IP con contraseñas fallidas en las últimas 24 horas, con desbloqueo de una o de todas.
- Módulos de usuarios: Cambiar el nombre de usuario (perfil, solo administradores) y Último acceso en la lista de
  usuarios.
- «Punto de partida» para webs de pruebas (con `FC_CORE_DEV_TOOLS`): guarda una foto de la web y vuelve a ella,
  por pasos y con barra de progreso.
- El área Seguridad se ordena en «Entrada a la web», «Protección de la instalación» y «Registros».
- Para el tema y los módulos futuros: `fcc_log_tabs`, `fcc_dashboard_cards`, `fcc_dashboard_alerts`,
  `fcc_dashboard_panels`, `fcc_module_detail_side` y los campos `alert`, `screen`, `menu` y `link` de cada módulo.
- Arreglos respecto a los snippets: el feed del blog y la «Página de entradas» de «Deshabilitar blog» no se
  desactivaban; el mismo snippet registraba taxonomías falsas; «Duplicar» perdía barras invertidas en campos
  con JSON y dejaba duplicar contenido que el usuario no podía editar; «Tamaños de imagen» no escapaba
  los nombres; «Optimizaciones varias» escribía una opción en cada carga.
- Las constantes del plugin empiezan por `FC_CORE_` (`FC_CORE_DISABLE_UPDATER`).

## [1.0.0] - 2026-12-03

Primera versión.

- Página «Ajustes de la web» con pestañas y pestaña «Módulos» para encender o apagar cada módulo.
- Módulo **Modo mantenimiento**: modos «Próximamente» (200) y «Mantenimiento» (503 + Retry-After),
  noindex, acceso por permisos o roles, aviso en la barra de administración y vaciado de caché. Página
  propia que funciona con cualquier tema y usa las variables de LWPR si existen.
- Módulo **Páginas legales**: datos del titular, qué tiene la web, asignación y creación de las páginas
  con el texto base, etiquetas `{{...}}` y fecha de última actualización. El texto sale dentro de la
  plantilla de página del tema.
- Actualizaciones desde las releases de GitHub con `FC_GITHUB_TOKEN`.
