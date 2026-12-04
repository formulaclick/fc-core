<?php
/**
 * Módulos de FC Core: cuáles hay, cuáles están activos en esta web y la
 * pestaña «Módulos» de «Ajustes de la web» para encenderlos y apagarlos.
 *
 * Cada módulo es una carpeta de modules/ con un archivo principal. Un módulo
 * apagado no carga ningún archivo. Los activos se guardan en la opción
 * fcc_modules (lista de claves); si la opción no existe (instalación nueva),
 * están encendidos los que tienen 'default' => true.
 *
 * Si el tema activo es FC Origin (o un hijo suyo), los módulos que el tema ya
 * trae (mantenimiento y legales) no se cargan, para que nunca haya dos haciendo
 * lo mismo, y se avisa en el escritorio. Usan las mismas opciones, así que al
 * pasar una web de FC Origin a FC Core los ajustes se conservan.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Categorías de módulos. Cada una es una pestaña de «Ajustes de la web».
 *
 * @return array Clave => nombre, en el orden de las pestañas.
 */
function fcc_module_categories() {
	return array(
		'seguridad'    => __( 'Seguridad', 'fc-core' ),
		'escritorio'   => __( 'Escritorio', 'fc-core' ),
		'contenido'    => __( 'Contenido', 'fc-core' ),
		'medios'       => __( 'Medios', 'fc-core' ),
		'herramientas' => __( 'Herramientas', 'fc-core' ),
	);
}

/**
 * Grupos de módulos dentro de una pestaña, en el orden en que se muestran. Un
 * módulo sin grupo va en «Módulos», al final.
 *
 * @return array Clave => nombre.
 */
function fcc_module_groups() {
	return array(
		'entrada'    => __( 'Entrada a la web', 'fc-core' ),
		'proteccion' => __( 'Protección de la instalación', 'fc-core' ),
		'registros'  => __( 'Registros', 'fc-core' ),
		'acceso'    => __( 'Pantalla de acceso', 'fc-core' ),
		'cliente'   => __( 'Escritorio del cliente', 'fc-core' ),
		'edicion'   => __( 'Edición de contenido', 'fc-core' ),
		'wordpress' => __( 'Actualizaciones y extras de WordPress', 'fc-core' ),
	);
}

/**
 * Módulos de una categoría repartidos por grupos, en el orden de los grupos.
 *
 * @param string $category Categoría.
 * @return array Clave del grupo ('' sin grupo) => módulos.
 */
function fcc_category_groups( $category ) {
	$out = array_fill_keys( array_keys( fcc_module_groups() ), array() );

	foreach ( fcc_category_modules( $category ) as $key => $module ) {
		$group = isset( $module['group'] ) && isset( $out[ $module['group'] ] ) ? $module['group'] : '';

		$out[ $group ][ $key ] = $module;
	}

	return array_filter( $out );
}

/**
 * Módulos disponibles.
 *
 * Campos de cada módulo:
 * - label, description: lo que se ve en su pestaña.
 * - file: archivo principal.
 * - category: clave de fcc_module_categories().
 * - group: clave de fcc_module_groups(); agrupa los módulos dentro de su pestaña.
 * - origin: true si FC Origin ya lo trae (con ese tema no se carga).
 * - default: si viene encendido en una instalación nueva (por defecto, sí).
 * - snippet: funciones, clases o constantes del snippet de WPCode al que sustituye.
 *   Si alguna existe, el módulo no se carga y se avisa para desactivar el snippet.
 * - always: siempre cargado; no sale en las pestañas de módulos (se maneja desde
 *   su propia pestaña, como el modo mantenimiento).
 * - details: lista de frases con lo que hace, en un desplegable «Qué hace».
 * - status: función opcional que devuelve una línea de estado para su pestaña
 *   (HTML sencillo: puede llevar un enlace).
 * - settings: pestaña con sus opciones, si la tiene.
 *
 * @return array Clave => campos.
 */
function fcc_modules() {
	$dir     = FC_CORE_DIR . 'modules/';
	$modules = array(
		// Seguridad.
		'hardening'        => array(
			'label'       => __( 'Endurecimiento básico', 'fc-core' ),
			'description' => __( 'Oculta la versión de WordPress, quita enlaces que sobran de la cabecera, impide sacar los nombres de usuario (archivos de autor, API REST, sitemap, oEmbed), da el mismo error de acceso falle el usuario o la contraseña y desactiva XML-RPC.', 'fc-core' ),
			'details'     => array(
				__( 'Oculta la versión de WordPress: quita la etiqueta «generator» de la web y de los feeds y cambia el «?ver=» de los CSS y JS del núcleo por un código propio (sigue renovando la caché al actualizar).', 'fc-core' ),
				__( 'Quita los emojis de WordPress (los navegadores ya los muestran solos) y los enlaces RSD, wlwmanifest y shortlink de la cabecera.', 'fc-core' ),
				__( 'Impide sacar los nombres de usuario: /author/… y ?author=N dan 404, /wp-json/wp/v2/users pide sesión, no hay sitemap de usuarios y ni oEmbed ni Rank Math publican el autor.', 'fc-core' ),
				__( 'Acceso: el error es el mismo falle el usuario o la contraseña, y «He olvidado mi contraseña» responde igual exista o no el usuario.', 'fc-core' ),
				__( 'Desactiva XML-RPC y los pingbacks (los conectores y MCP van por la API REST).', 'fc-core' ),
				__( 'Los administradores con sesión iniciada lo ven todo como siempre.', 'fc-core' ),
			),
			'file'        => $dir . 'hardening/hardening.php',
			'category'    => 'seguridad',
			'group'       => 'proteccion',
			'snippet'     => array( 'fc_hardening_asset_version' ),
		),
		'login-url'        => array(
			'label'       => __( 'URL de acceso propia', 'fc-core' ),
			'description' => __( 'Cambia wp-login.php por la dirección que diga FC_CORE_LOGIN_SLUG en wp-config.php. wp-login.php y /wp-admin/ sin sesión dan la página 404. Installatron, la API REST, AJAX y cron siguen funcionando.', 'fc-core' ),
			'details'     => array(
				__( 'Con define( \'FC_CORE_LOGIN_SLUG\', \'mi-acceso\' ) en wp-config.php, el acceso pasa a /mi-acceso/. Sin esa línea no hace nada.', 'fc-core' ),
				__( 'wp-login.php y /wp-admin/ sin sesión llevan a la página 404, y /login y /admin dejan de llevar al acceso.', 'fc-core' ),
				__( 'Los enlaces de cerrar sesión, recuperar contraseña y los emails se cambian solos a la dirección nueva.', 'fc-core' ),
				__( 'Siguen funcionando formularios (admin-ajax, admin-post), API REST y MCP, cron, entradas con contraseña e Installatron.', 'fc-core' ),
				__( 'Si algo falla, se entra quitando la línea de wp-config.php.', 'fc-core' ),
			),
			'file'        => $dir . 'login-url/login-url.php',
			'category'    => 'seguridad',
			'group'       => 'entrada',
			'snippet'     => array( 'fc_login_slug' ),
			'status'      => 'fcc_login_url_status',
		),
		'two-factor'       => array(
			'label'       => __( 'Doble autenticación', 'fc-core' ),
			'description' => __( 'Cada usuario puede activar en su perfil un segundo paso al entrar: el código de una app de autenticación o un código por email.', 'fc-core' ),
			'details'     => array(
				__( 'App de autenticación (Google Authenticator, Authy, 1Password…): se escanea un código QR en el perfil y al entrar se escribe el código de 6 cifras. Incluye 8 códigos de recuperación de un solo uso.', 'fc-core' ),
				__( 'Código por email: al entrar llega un código de 6 cifras que caduca a los 10 minutos.', 'fc-core' ),
				__( 'Tras 5 códigos incorrectos hay que volver a poner la contraseña.', 'fc-core' ),
				__( 'Un administrador puede quitársela a otro usuario desde su perfil, por ejemplo si ha perdido el móvil.', 'fc-core' ),
				__( 'Los administradores que no la tienen activada ven un aviso en el escritorio.', 'fc-core' ),
				__( 'No afecta a la API REST, al MCP ni a las contraseñas de aplicación.', 'fc-core' ),
			),
			'file'        => $dir . 'two-factor/two-factor.php',
			'category'    => 'seguridad',
			'group'       => 'entrada',
			'default'     => false,
		),
		'login-session'    => array(
			'label'       => __( 'Sesión de un año con «Recuérdame»', 'fc-core' ),
			'description' => __( 'Al entrar con «Recuérdame», la sesión dura un año en lugar de 14 días. Solo para webs en las que entra Formula Click, no el cliente.', 'fc-core' ),
			'details'     => array(
				__( 'La casilla «Recuérdame» sale marcada de serie en la pantalla de acceso; se puede desmarcar.', 'fc-core' ),
				__( 'Sin «Recuérdame», la sesión termina al cerrar el navegador, como siempre.', 'fc-core' ),
				__( 'Afecta a todos los usuarios de la web. Una sesión larga en un ordenador compartido es un riesgo: no lo enciendas si el cliente entra a la web.', 'fc-core' ),
			),
			'file'        => $dir . 'login-session/login-session.php',
			'category'    => 'seguridad',
			'group'       => 'entrada',
			'default'     => false,
		),
		'login-limit'      => array(
			'label'       => __( 'Límite de intentos de acceso', 'fc-core' ),
			'description' => __( 'Tras 5 contraseñas fallidas en 15 minutos desde una IP, esa IP no puede entrar durante 15 minutos. Si insiste, cada bloqueo dura el doble, hasta un día.', 'fc-core' ),
			'details'     => array(
				__( 'Cuenta los fallos de la pantalla de acceso y de cualquier formulario de acceso que use WordPress.', 'fc-core' ),
				__( 'Mientras dura el bloqueo no se puede entrar desde esa IP aunque la contraseña sea buena; el mensaje dice cuánto falta.', 'fc-core' ),
				__( 'Un acceso correcto borra los fallos de esa IP.', 'fc-core' ),
				__( 'Detrás de Cloudflare usa la IP real del visitante. Con otro proxy delante, se indica la cabecera con FC_CORE_IP_HEADER en wp-config.php.', 'fc-core' ),
				__( 'No afecta a la API REST, al MCP ni a las contraseñas de aplicación.', 'fc-core' ),
				__( 'Desde esta pestaña se ve cuántas IP hay bloqueadas y se pueden desbloquear todas.', 'fc-core' ),
			),
			'file'        => $dir . 'login-limit/login-limit.php',
			'category'    => 'seguridad',
			'group'       => 'entrada',
			'status'      => 'fcc_login_limit_status',
		),
		'no-file-edit'     => array(
			'label'       => __( 'Sin editor de archivos', 'fc-core' ),
			'description' => __( 'Quita «Editor de archivos de temas» y «Editor de archivos de plugins» del escritorio, la vía típica para meter código si alguien consigue una contraseña.', 'fc-core' ),
			'file'        => $dir . 'protection/protection.php',
			'category'    => 'seguridad',
			'group'       => 'proteccion',
		),
		'security-headers' => array(
			'label'       => __( 'Cabeceras de seguridad', 'fc-core' ),
			'description' => __( 'Indica al navegador que no deje meter la web dentro de otra, que no adivine tipos de archivo, qué datos manda a otras webs y que no pida cámara ni micrófono.', 'fc-core' ),
			'details'     => array(
				__( 'X-Frame-Options: SAMEORIGIN (la web no se puede cargar dentro de otra; el editor y el personalizador siguen funcionando).', 'fc-core' ),
				__( 'X-Content-Type-Options: nosniff.', 'fc-core' ),
				__( 'Referrer-Policy: strict-origin-when-cross-origin (a otras webs solo llega el dominio, no la página).', 'fc-core' ),
				__( 'Permissions-Policy: sin cámara ni micrófono; la ubicación, solo la propia web.', 'fc-core' ),
				__( 'Una web que necesite otra cosa la cambia con el filtro fcc_security_headers.', 'fc-core' ),
			),
			'file'        => $dir . 'protection/protection.php',
			'category'    => 'seguridad',
			'group'       => 'proteccion',
		),
		'block-files'      => array(
			'label'       => __( 'Archivos sensibles bloqueados', 'fc-core' ),
			'description' => __( 'Nadie puede descargar debug.log, readme.html, license.txt, copias de wp-config, archivos .sql, .bak o .log, ni carpetas ocultas como .git o .env.', 'fc-core' ),
			'details'     => array(
				__( 'Escribe las reglas en el .htaccess de la raíz, entre las marcas «BEGIN FC Core» y «END FC Core», sin tocar el resto.', 'fc-core' ),
				__( 'Al apagar el módulo o desactivar el plugin, las reglas se quitan solas.', 'fc-core' ),
				__( 'Deja pasar /.well-known/ (certificados y verificaciones).', 'fc-core' ),
				__( 'Solo en Apache o LiteSpeed. En Nginx avisa de que no aplica.', 'fc-core' ),
			),
			'file'        => $dir . 'protection/protection.php',
			'category'    => 'seguridad',
			'group'       => 'proteccion',
			'status'      => 'fcc_htaccess_status',
		),
		'uploads-no-php'   => array(
			'label'       => __( 'Sin PHP en la carpeta de subidas', 'fc-core' ),
			'description' => __( 'Aunque alguien consiga subir un archivo .php disfrazado, no se puede ejecutar desde la carpeta de subidas.', 'fc-core' ),
			'details'     => array(
				__( 'Escribe la regla en wp-content/uploads/.htaccess, entre las marcas de FC Core.', 'fc-core' ),
				__( 'Al apagar el módulo o desactivar el plugin, la regla se quita sola.', 'fc-core' ),
				__( 'Solo en Apache o LiteSpeed. En Nginx avisa de que no aplica.', 'fc-core' ),
			),
			'file'        => $dir . 'protection/protection.php',
			'category'    => 'seguridad',
			'group'       => 'proteccion',
			'status'      => 'fcc_htaccess_status',
		),
		'activity-log'     => array(
			'label'       => __( 'Registro de actividad', 'fc-core' ),
			'description' => __( 'Quién ha hecho qué y cuándo: accesos, contenido, usuarios, plugins, temas, actualizaciones y ajustes principales. Se ve en FC Core > Registro de actividad.', 'fc-core' ),
			'details'     => array(
				__( 'Accesos correctos y fallidos, salidas e IP bloqueadas.', 'fc-core' ),
				__( 'Crear, publicar, modificar, despublicar, enviar a la papelera y borrar contenido; subir y borrar archivos; guardar menús.', 'fc-core' ),
				__( 'Altas y bajas de usuarios, cambios de rol y de contraseña.', 'fc-core' ),
				__( 'Instalar, actualizar, activar, desactivar y borrar plugins y temas, y actualizar WordPress.', 'fc-core' ),
				__( 'Cambios en los ajustes principales (título, direcciones, email, registro, enlaces permanentes, visibilidad…) y en los módulos de FC Core.', 'fc-core' ),
				__( 'Cada línea dice el usuario, la IP y si llegó por la API (MCP, Modular), de forma automática o por WP-CLI.', 'fc-core' ),
				__( 'Se guardan los últimos 90 días. Solo lo ven los administradores.', 'fc-core' ),
			),
			'file'        => $dir . 'activity-log/activity-log.php',
			'category'    => 'seguridad',
			'group'       => 'registros',
			'status'      => 'fcc_activity_status',
		),
		// Escritorio.
		'footer-credit'    => array(
			'label'       => __( 'Mensaje de mantenimiento Formula Click en el pie', 'fc-core' ),
			'description' => __( 'El pie del escritorio dice que la web la gestiona Formula Click, con enlace a la página de mantenimiento técnico.', 'fc-core' ),
			'file'        => $dir . 'admin-branding/admin-branding.php',
			'category'    => 'escritorio',
			'group'       => 'cliente',
		),
		'hide-wp-logo'     => array(
			'label'       => __( 'Quitar el logo de WordPress de la barra', 'fc-core' ),
			'description' => __( 'Quita el logo de WordPress y su menú (Acerca de, documentación, foros…) de la barra de administración.', 'fc-core' ),
			'file'        => $dir . 'admin-branding/admin-branding.php',
			'category'    => 'escritorio',
			'group'       => 'cliente',
		),
		'hide-wp-news'     => array(
			'label'       => __( 'Quitar las noticias de WordPress del escritorio', 'fc-core' ),
			'description' => __( 'Quita la caja «Eventos y noticias de WordPress» de la portada del escritorio.', 'fc-core' ),
			'file'        => $dir . 'admin-branding/admin-branding.php',
			'category'    => 'escritorio',
			'group'       => 'cliente',
		),
		'login-design'     => array(
			'label'       => __( 'Pantalla de acceso con el diseño de Formula Click', 'fc-core' ),
			'description' => __( 'La pantalla de acceso deja de parecer de WordPress: el formulario con el nombre de la web y, a un lado, el aviso discreto de que Formula Click lleva el mantenimiento técnico.', 'fc-core' ),
			'file'        => $dir . 'login-screen/login-screen.php',
			'category'    => 'escritorio',
			'group'       => 'acceso',
			'details'     => array(
				__( 'En el ordenador, la pantalla se parte en dos: a la derecha, el nombre de la web (con su icono si está encendido «Icono de la web en la pantalla de acceso»), el título «Accede a tu web» y el formulario; a la izquierda, un panel discreto con «Sitio web mantenido por» y el logo de Formula Click (enlazado a formulaclick.com).', 'fc-core' ),
				__( 'En el móvil, el aviso de mantenimiento va al pie.', 'fc-core' ),
				__( 'La pestaña del navegador dice «Acceder · Nombre de la web» en lugar de terminar en «WordPress».', 'fc-core' ),
				__( 'El nombre de la web enlaza a su portada. Funciona igual con la URL de acceso propia.', 'fc-core' ),
			),
		),
		'login-logo'       => array(
			'label'       => __( 'Icono de la web en la pantalla de acceso', 'fc-core' ),
			'description' => __( 'En la pantalla de acceso sale el icono de la web (o su logo), enlazado a la web.', 'fc-core' ),
			'file'        => $dir . 'login-screen/login-screen.php',
			'category'    => 'escritorio',
			'group'       => 'acceso',
		),
		'login-language'   => array(
			'label'       => __( 'Quitar el selector de idioma de la pantalla de acceso', 'fc-core' ),
			'description' => __( 'Quita el desplegable de idioma que sale debajo del formulario de wp-login.', 'fc-core' ),
			'file'        => $dir . 'login-screen/login-screen.php',
			'category'    => 'escritorio',
			'group'       => 'acceso',
		),
		'hide-updates'     => array(
			'label'       => __( 'Actualizaciones solo para Formula Click', 'fc-core' ),
			'description' => __( 'Solo el usuario 1 ve y hace actualizaciones e instala plugins o temas. Al resto no le salen avisos ni contadores. No afecta a la API REST (MCP, Modular).', 'fc-core' ),
			'details'     => array(
				__( 'El usuario 1 lo ve y lo hace todo como siempre.', 'fc-core' ),
				__( 'El resto de usuarios no ve avisos ni contadores de actualizaciones, ni el menú Escritorio > Actualizaciones, ni el pie con la versión.', 'fc-core' ),
				__( 'Tampoco pueden actualizar, instalar ni subir plugins o temas desde el escritorio.', 'fc-core' ),
				__( 'No cambia nada en la API REST, cron ni conectores (MCP, Modular), que siguen actualizando.', 'fc-core' ),
			),
			'file'        => $dir . 'hide-updates/hide-updates.php',
			'category'    => 'escritorio',
			'group'       => 'wordpress',
			'snippet'     => array( 'FC_HideUpdates_WPCode' ),
		),
		'duplicate'        => array(
			'label'       => __( 'Duplicar contenido', 'fc-core' ),
			'description' => __( 'Enlace «Duplicar» en la lista de páginas, entradas y tipos propios: crea un borrador con el mismo contenido, campos y taxonomías.', 'fc-core' ),
			'details'     => array(
				__( 'Añade «Duplicar» al pasar el ratón por cada página, entrada o tipo de contenido propio de las listas.', 'fc-core' ),
				__( 'Crea un borrador «(copia)» con el mismo contenido, extracto, página madre, orden, taxonomías y campos (ACF, Pencilino, Elementor…), y abre su edición.', 'fc-core' ),
				__( 'Solo aparece a quien puede editar el original y crear contenido de ese tipo.', 'fc-core' ),
			),
			'file'        => $dir . 'duplicate/duplicate.php',
			'category'    => 'escritorio',
			'group'       => 'edicion',
			'snippet'     => array( 'fc_duplicate_post_link' ),
		),
		'hide-admin-bar'   => array(
			'label'       => __( 'Quitar la barra de administración en la web', 'fc-core' ),
			'description' => __( 'La barra negra de arriba solo sale en el escritorio, no al ver la web con la sesión iniciada.', 'fc-core' ),
			'file'        => $dir . 'wp-tweaks/wp-tweaks.php',
			'category'    => 'escritorio',
			'group'       => 'cliente',
		),
		'no-font-library'  => array(
			'label'       => __( 'Quitar la librería de fuentes del editor', 'fc-core' ),
			'description' => __( 'El editor de bloques no deja instalar fuentes: las fuentes las pone el tema.', 'fc-core' ),
			'file'        => $dir . 'wp-tweaks/wp-tweaks.php',
			'category'    => 'escritorio',
			'group'       => 'wordpress',
		),
		'no-bundled-themes' => array(
			'label'       => __( 'No instalar los temas nuevos de WordPress al actualizar', 'fc-core' ),
			'description' => __( 'Al actualizar WordPress no se añaden sus temas por defecto (Twenty…).', 'fc-core' ),
			'file'        => $dir . 'wp-tweaks/wp-tweaks.php',
			'category'    => 'escritorio',
			'group'       => 'wordpress',
		),
		'no-link-manager'  => array(
			'label'       => __( 'Quitar el gestor de enlaces', 'fc-core' ),
			'description' => __( 'Quita el menú «Enlaces» del escritorio, el gestor de enlaces antiguo de WordPress.', 'fc-core' ),
			'file'        => $dir . 'wp-tweaks/wp-tweaks.php',
			'category'    => 'escritorio',
			'group'       => 'wordpress',
		),
		// Contenido.
		'maintenance'      => array(
			'label'       => __( 'Modo mantenimiento', 'fc-core' ),
			'description' => __( 'Páginas «Próximamente» y «Mantenimiento» para los visitantes mientras se trabaja en la web.', 'fc-core' ),
			'file'        => $dir . 'maintenance/maintenance.php',
			'category'    => 'contenido',
			'origin'      => true,
			'always'      => true,
		),
		'legal'            => array(
			'label'       => __( 'Páginas legales', 'fc-core' ),
			'description' => __( 'Aviso legal, política de privacidad y política de cookies a partir de los datos del titular.', 'fc-core' ),
			'file'        => $dir . 'legal/legal.php',
			'category'    => 'contenido',
			'origin'      => true,
			'settings'    => 'legal',
		),
		'disable-blog'     => array(
			'label'       => __( 'Desactivar blog', 'fc-core' ),
			'description' => __( 'Para webs sin noticias: quita Entradas del escritorio, lleva los archivos del blog a la portada y desactiva su feed. No toca robots.txt, llms.txt, sitemaps ni la API REST.', 'fc-core' ),
			'details'     => array(
				__( 'Quita Entradas del menú, de «+ Añadir» y del escritorio (Borrador rápido), y las categorías y etiquetas de las entradas.', 'fc-core' ),
				__( 'La página de entradas, las categorías, etiquetas, fechas y autores llevan a la portada, y el feed de entradas también.', 'fc-core' ),
				__( 'No deja elegir «Página de entradas» en Ajustes > Lectura.', 'fc-core' ),
				__( 'No toca robots.txt, llms.txt, sitemaps, la API REST ni el escritorio. Las entradas que ya existen no se borran.', 'fc-core' ),
			),
			'file'        => $dir . 'disable-blog/disable-blog.php',
			'category'    => 'contenido',
			'default'     => false,
			'snippet'     => array( 'fc_is_protected_system_request' ),
		),
		'disable-comments' => array(
			'label'       => __( 'Desactivar comentarios', 'fc-core' ),
			'description' => __( 'Cierra y oculta los comentarios y pingbacks en toda la web y quita Comentarios del escritorio.', 'fc-core' ),
			'details'     => array(
				__( 'Cierra comentarios y pingbacks en todos los tipos de contenido y oculta los que ya hubiera (no se borran).', 'fc-core' ),
				__( 'Quita Comentarios del menú, de la barra y del escritorio, y Ajustes > Comentarios.', 'fc-core' ),
				__( 'Quita el feed de comentarios.', 'fc-core' ),
			),
			'file'        => $dir . 'disable-comments/disable-comments.php',
			'category'    => 'contenido',
			'default'     => false,
		),
		// Medios.
		'images'           => array(
			'label'       => __( 'Imágenes optimizadas al subir', 'fc-core' ),
			'description' => __( 'Los JPG y PNG que se suben se guardan en WebP, como mucho a 1920 px y con calidad 82. El original se conserva. Solo afecta a lo que se sube a partir de ahora.', 'fc-core' ),
			'details'     => array(
				__( 'Los JPG y PNG que se suben se guardan como WebP, también sus tamaños. Los GIF no se tocan.', 'fc-core' ),
				__( 'Las imágenes de más de 1920 px se reducen a 1920 px de lado mayor. El original se guarda sin tocar.', 'fc-core' ),
				__( 'Calidad de compresión 82. Si el servidor no sabe hacer WebP, se guardan como siempre.', 'fc-core' ),
				__( 'Solo afecta a lo que se sube a partir de ahora.', 'fc-core' ),
			),
			'file'        => $dir . 'images/images.php',
			'category'    => 'medios',
			'snippet'     => array( 'fc_images_output_format' ),
		),
		'clean-filenames'  => array(
			'label'       => __( 'Nombres de archivo limpios', 'fc-core' ),
			'description' => __( 'Al subir un archivo, su nombre pasa a minúsculas, sin tildes ni símbolos y con guiones: «Foto Terraza_Ñandú (1).JPG» queda «foto-terraza-nandu-1.jpg».', 'fc-core' ),
			'details'     => array(
				__( 'Vale para todo lo que se sube: biblioteca, campos de ACF, API REST, MCP e importadores.', 'fc-core' ),
				__( 'Conserva el nombre original (mejor para el SEO de imágenes) y no añade marca de tiempo: si el nombre ya existe, WordPress añade -1, -2…', 'fc-core' ),
				__( 'No cambia los títulos ni los archivos que ya están subidos.', 'fc-core' ),
			),
			'file'        => $dir . 'clean-filenames/clean-filenames.php',
			'category'    => 'medios',
			'snippet'     => array( 'fc_upload_rename_prefilter' ),
		),
		'clean-filenames-context' => array(
			'label'       => __( 'Nombre del contenido delante del archivo', 'fc-core' ),
			'description' => __( 'Con «Nombres de archivo limpios», delante del nombre va dónde se ha subido: «post-mi-entrada-foto.jpg», la categoría si se sube desde su pantalla o el campo de ACF. Las páginas no lo ponen.', 'fc-core' ),
			'file'        => $dir . 'clean-filenames/clean-filenames.php',
			'category'    => 'medios',
			'default'     => false,
			'snippet'     => array( 'fc_upload_rename_prefilter' ),
		),
		'image-sizes'      => array(
			'label'       => __( 'Tamaños de imagen a la vista', 'fc-core' ),
			'description' => __( 'Lista de tamaños registrados en el escritorio (solo administradores) y miniaturas generadas, con su peso, en la ficha de cada imagen.', 'fc-core' ),
			'file'        => $dir . 'image-sizes/image-sizes.php',
			'category'    => 'medios',
			'snippet'     => array( 'fc_wpcode_imagesizes_dashboard_widget_display' ),
		),
		// Herramientas.
		'email-template'   => array(
			'label'       => __( 'Plantilla para los emails de la web', 'fc-core' ),
			'description' => __( 'Los emails que manda la web salen con logo, el mensaje en una tarjeta y un pie con los datos de la web. Logo, color y pie se cambian en la pestaña «Emails».', 'fc-core' ),
			'details'     => array(
				__( 'Los emails de texto de WordPress (contraseñas, avisos…) pasan a HTML, con los enlaces clicables.', 'fc-core' ),
				__( 'Los que ya son HTML, como los de Gravity Forms, se meten dentro de la plantilla tal cual.', 'fc-core' ),
				__( 'Los que traen su propio diseño completo (WooCommerce, boletines…) no se tocan.', 'fc-core' ),
				__( 'Cada email lleva también su versión en texto, para que no se marque como spam.', 'fc-core' ),
				__( 'En la pestaña «Emails» hay una vista previa y un botón para mandarte un email de prueba.', 'fc-core' ),
			),
			'file'        => $dir . 'email-template/email-template.php',
			'category'    => 'herramientas',
			'settings'    => 'emails',
			'default'     => false,
		),
		'decode-subject'   => array(
			'label'       => __( 'Asunto de los emails sin caracteres raros', 'fc-core' ),
			'description' => __( 'Quita del asunto de los emails que manda la web códigos como «&#8211;» o «&amp;», que salen en lugar de «–» o «&».', 'fc-core' ),
			'file'        => $dir . 'emails/emails.php',
			'category'    => 'herramientas',
			'default'     => false,
		),
		'mail-log'         => array(
			'label'       => __( 'Registro de emails', 'fc-core' ),
			'description' => __( 'Cada email que manda la web, con destinatario, asunto, contenido y si salió bien o dio error. Se ve en FC Core > Registro de emails.', 'fc-core' ),
			'details'     => array(
				__( 'Apunta el email tal como sale, con la plantilla si está encendida, y sus adjuntos (solo el nombre).', 'fc-core' ),
				__( 'Estado: Enviado, Error (con el motivo) o Sin confirmar, si otro plugin se encarga del envío y no avisa.', 'fc-core' ),
				__( 'Se guardan 30 días: el contenido puede llevar datos personales de los formularios. Solo lo ven los administradores.', 'fc-core' ),
			),
			'file'        => $dir . 'mail-log/mail-log.php',
			'category'    => 'herramientas',
			'status'      => 'fcc_mail_log_status',
		),
		'host-probe'       => array(
			'label'       => __( 'Diagnóstico hosting', 'fc-core' ),
			'description' => __( 'Herramientas > Diagnóstico hosting: mide CPU, disco, MySQL, load y tiempos de respuesta para saber si la lentitud es del servidor o de WordPress.', 'fc-core' ),
			'details'     => array(
				__( 'Herramientas > Diagnóstico hosting y enlace en la barra, solo para administradores.', 'fc-core' ),
				__( 'Mide load y CPUs del servidor, CPU de PHP, disco, MySQL (y tamaño del autoload), un archivo estático, la API REST y la portada.', 'fc-core' ),
				__( 'Da un veredicto (servidor, WordPress, red o mixto) y prepara un texto para el ticket del hosting.', 'fc-core' ),
				__( 'No crea archivos en el servidor.', 'fc-core' ),
			),
			'file'        => $dir . 'host-probe/host-probe.php',
			'category'    => 'herramientas',
			'default'     => false,
		),
	);

	// Herramientas solo para webs de pruebas.
	if ( defined( 'FC_CORE_DEV_TOOLS' ) && FC_CORE_DEV_TOOLS ) {
		$modules['dev-snapshot'] = array(
			'label'       => __( 'Punto de partida (webs de pruebas)', 'fc-core' ),
			'description' => __( 'Guarda una foto de la web (base de datos, temas, plugins y archivos subidos) y vuelve a ella cuando quieras, por ejemplo entre dos pruebas de importación de diseño. Solo sale con FC_CORE_DEV_TOOLS en wp-config.php.', 'fc-core' ),
			'details'     => array(
				__( 'FC Core > Punto de partida: «Guardar punto de partida» y «Volver al punto de partida» (hay que escribir el dominio para confirmar).', 'fc-core' ),
				__( 'Al volver se borra lo creado después: tablas, temas (el tema de la importación), plugins instalados y archivos; y se restaura lo que había, con el tema y los plugins activos de la foto.', 'fc-core' ),
				__( 'No toca FC Core, Novamira ni su conexión MCP, los usuarios ni los registros de actividad y de emails.', 'fc-core' ),
				__( 'También con WP-CLI: wp fcc punto-de-partida guardar | volver --dominio=…', 'fc-core' ),
				__( 'Si actualizas plugins o el tema base, vuelve a guardar el punto de partida.', 'fc-core' ),
			),
			'file'        => $dir . 'dev-snapshot/dev-snapshot.php',
			'category'    => 'herramientas',
			'status'      => 'fcc_snapshot_status',
		);
	}

	/**
	 * Módulos de FC Core.
	 *
	 * @param array $modules Clave => campos (ver fcc_modules()).
	 */
	return (array) apply_filters( 'fcc_modules', $modules );
}

/**
 * ¿Es FC Origin el tema activo (o el padre del activo)?
 *
 * @return bool
 */
function fcc_origin_theme_active() {
	return 'fc-origin' === get_template();
}

/**
 * Claves de los módulos encendidos en los ajustes.
 *
 * @return string[]
 */
function fcc_enabled_modules() {
	$saved = get_option( 'fcc_modules', null );

	if ( ! is_array( $saved ) ) {
		return fcc_default_modules();
	}

	return array_values( array_intersect( array_map( 'strval', $saved ), array_keys( fcc_modules() ) ) );
}

/**
 * Módulos que vienen encendidos en una instalación nueva.
 *
 * @return string[]
 */
function fcc_default_modules() {
	return array_keys(
		array_filter(
			fcc_modules(),
			function ( $module ) {
				return ! isset( $module['default'] ) || $module['default'];
			}
		)
	);
}

/**
 * ¿Está cargado un módulo? (encendido y sin chocar con FC Origin).
 *
 * @param string $key Clave del módulo.
 * @return bool
 */
function fcc_module_active( $key ) {
	$modules = fcc_modules();

	if ( ! isset( $modules[ $key ] ) ) {
		return false;
	}

	if ( empty( $modules[ $key ]['always'] ) && ! in_array( $key, fcc_enabled_modules(), true ) ) {
		return false;
	}

	return ! ( ! empty( $modules[ $key ]['origin'] ) && fcc_origin_theme_active() );
}

/**
 * Carga los módulos activos.
 *
 * Los que sustituyen a un snippet de WPCode se cargan en after_setup_theme,
 * cuando WPCode ya ha ejecutado sus snippets, para poder ver si sigue alguno.
 */
function fcc_load_modules() {
	foreach ( fcc_modules() as $key => $module ) {
		if ( ! fcc_module_active( $key ) || ! is_readable( $module['file'] ) ) {
			continue;
		}

		if ( empty( $module['snippet'] ) ) {
			require_once $module['file'];
		}
	}

	add_action( 'after_setup_theme', 'fcc_load_snippet_modules', 1 );

	if ( fcc_origin_theme_active() ) {
		add_action( 'admin_notices', 'fcc_origin_notice' );
	}

	/**
	 * Los módulos de FC Core ya están cargados (salvo los que sustituyen a un
	 * snippet de WPCode, que se cargan en after_setup_theme).
	 */
	do_action( 'fcc_loaded' );
}

/**
 * Carga los módulos que sustituyen a un snippet, si el snippet no está activo.
 */
function fcc_load_snippet_modules() {
	foreach ( fcc_modules() as $key => $module ) {
		if ( empty( $module['snippet'] ) || ! fcc_module_active( $key ) || ! is_readable( $module['file'] ) ) {
			continue;
		}

		if ( fcc_module_snippet( $key ) ) {
			continue;
		}

		require_once $module['file'];
	}

	if ( fcc_active_snippets() ) {
		add_action( 'admin_notices', 'fcc_snippets_notice' );
	}
}

/**
 * ¿Sigue activo el snippet de WPCode al que sustituye un módulo?
 *
 * @param string $key Clave del módulo.
 * @return string Nombre de la función, clase o constante encontrada, o cadena vacía.
 */
function fcc_module_snippet( $key ) {
	$modules = fcc_modules();

	if ( empty( $modules[ $key ]['snippet'] ) ) {
		return '';
	}

	foreach ( (array) $modules[ $key ]['snippet'] as $name ) {
		if ( function_exists( $name ) || class_exists( $name, false ) || defined( $name ) ) {
			return $name;
		}
	}

	return '';
}

/**
 * Módulos encendidos que no se cargan porque su snippet sigue activo.
 *
 * @return string[] Nombres de los módulos.
 */
function fcc_active_snippets() {
	$out = array();

	foreach ( fcc_modules() as $key => $module ) {
		if ( fcc_module_active( $key ) && fcc_module_snippet( $key ) ) {
			$out[] = $module['label'];
		}
	}

	return $out;
}

/**
 * Aviso: hay snippets de WPCode que hacen lo mismo que un módulo encendido.
 */
function fcc_snippets_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p>%s <strong>%s</strong></p></div>',
		esc_html__( 'FC Core ya trae estas funciones, pero no las carga porque su snippet de WPCode sigue activo. Desactiva el snippet en WPCode y el módulo se pondrá en marcha solo:', 'fc-core' ),
		esc_html( implode( ', ', fcc_active_snippets() ) )
	);
}

/**
 * Aviso cuando el tema es FC Origin.
 */
function fcc_origin_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$screen = get_current_screen();

	if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'toplevel_page_' . FC_CORE_SETTINGS_SLUG ), true ) ) {
		return;
	}

	printf(
		'<div class="notice notice-info"><p>%s</p></div>',
		esc_html__( 'El tema activo es FC Origin, que ya trae el modo mantenimiento y las páginas legales. FC Core deja esos módulos apagados para no duplicarlos; los ajustes son los mismos.', 'fc-core' )
	);
}

/**
 * Limpia la lista de módulos encendidos. Cada pestaña de categoría envía solo
 * sus casillas (y su clave en fcc_modules_category): se cambian esos módulos y
 * los de las demás categorías se quedan como estaban.
 *
 * @param mixed $value Valor enviado.
 * @return string[]
 */
function fcc_sanitize_modules( $value ) {
	$modules = fcc_modules();
	$value   = is_array( $value ) ? array_map( 'sanitize_key', $value ) : array();
	$value   = array_values( array_intersect( $value, array_keys( $modules ) ) );

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php ya ha comprobado el nonce.
	$category = isset( $_POST['fcc_modules_category'] ) ? sanitize_key( wp_unslash( $_POST['fcc_modules_category'] ) ) : '';

	if ( '' === $category || ! isset( fcc_module_categories()[ $category ] ) ) {
		return $value;
	}

	$keep = array();

	foreach ( fcc_enabled_modules() as $key ) {
		if ( isset( $modules[ $key ] ) && fcc_module_category( $key ) !== $category ) {
			$keep[] = $key;
		}
	}

	return array_values( array_unique( array_merge( $keep, $value ) ) );
}

/**
 * Categoría de un módulo (la última si no dice ninguna).
 *
 * @param string $key Clave del módulo.
 * @return string
 */
function fcc_module_category( $key ) {
	$modules    = fcc_modules();
	$categories = fcc_module_categories();

	if ( isset( $modules[ $key ]['category'], $categories[ $modules[ $key ]['category'] ] ) ) {
		return $modules[ $key ]['category'];
	}

	$keys = array_keys( $categories );

	return end( $keys );
}

/**
 * Clave de la pestaña de una categoría.
 *
 * @param string $category Clave de la categoría.
 * @return string
 */
function fcc_module_tab( $category ) {
	return 'modulos-' . $category;
}

/**
 * Módulos de una categoría.
 *
 * @param string $category Clave de la categoría.
 * @return array Clave => campos.
 */
function fcc_category_modules( $category ) {
	$out = array();

	foreach ( fcc_modules() as $key => $module ) {
		if ( empty( $module['always'] ) && fcc_module_category( $key ) === $category ) {
			$out[ $key ] = $module;
		}
	}

	return $out;
}

/**
 * Una pestaña por categoría de módulos. Van las últimas.
 *
 * @param array $tabs Pestañas.
 * @return array
 */
function fcc_modules_settings_tab( $tabs ) {
	foreach ( fcc_module_categories() as $category => $label ) {
		if ( fcc_category_modules( $category ) ) {
			$tabs[ fcc_module_tab( $category ) ] = $label;
		}
	}

	return $tabs;
}
add_filter( 'fcc_settings_tabs', 'fcc_modules_settings_tab', 99 );

/**
 * Opciones de las pestañas de módulos: todas guardan fcc_modules.
 */
function fcc_modules_settings() {
	foreach ( fcc_module_categories() as $category => $label ) {
		if ( ! fcc_category_modules( $category ) ) {
			continue;
		}

		$page = fcc_settings_page( fcc_module_tab( $category ) );

		register_setting(
			$page,
			'fcc_modules',
			array(
				'type'              => 'array',
				'default'           => fcc_default_modules(),
				'sanitize_callback' => 'fcc_sanitize_modules',
			)
		);

		add_settings_section( 'fcc_modules_' . $category, '', 'fcc_modules_section_intro', $page );

		$groups = fcc_module_groups();
		$first  = true;

		foreach ( array_keys( fcc_category_groups( $category ) ) as $group ) {
			add_settings_field(
				'fcc_modules_' . $category . ( '' !== $group ? '_' . $group : '' ),
				'' !== $group ? $groups[ $group ] : __( 'Módulos', 'fc-core' ),
				'fcc_modules_field',
				$page,
				'fcc_modules_' . $category,
				array(
					'category' => $category,
					'group'    => $group,
					'first'    => $first,
				)
			);
			$first = false;
		}
	}
}
add_action( 'fcc_register_settings', 'fcc_modules_settings' );

/**
 * Texto de las secciones de módulos.
 */
function fcc_modules_section_intro() {
	echo '<p>' . esc_html__( 'Enciende o apaga cada módulo en esta web. Al apagar uno, sus ajustes se conservan por si se vuelve a encender.', 'fc-core' ) . '</p>';
}

/**
 * Campo: casillas de los módulos de un grupo de una categoría.
 *
 * @param array $args Argumentos (category, group y first, que pone los campos ocultos).
 */
function fcc_modules_field( $args ) {
	$category = isset( $args['category'] ) ? $args['category'] : '';
	$group    = isset( $args['group'] ) ? $args['group'] : '';
	$groups   = fcc_category_groups( $category );
	$enabled  = fcc_enabled_modules();

	if ( ! empty( $args['first'] ) ) {
		// Sin ninguna casilla marcada el navegador no envía el campo: este oculto lo deja vacío.
		echo '<input type="hidden" name="fcc_modules[]" value="">';
		printf( '<input type="hidden" name="fcc_modules_category" value="%s">', esc_attr( $category ) );
	}

	echo '<fieldset>';

	foreach ( isset( $groups[ $group ] ) ? $groups[ $group ] : array() as $key => $module ) {
		$notes = array();
		$on    = in_array( $key, $enabled, true );

		if ( ! empty( $module['origin'] ) && fcc_origin_theme_active() ) {
			$notes[] = esc_html__( 'Ahora lo pone el tema FC Origin.', 'fc-core' );
		}

		if ( $on && fcc_module_snippet( $key ) ) {
			$notes[] = esc_html__( 'No se carga: su snippet de WPCode sigue activo.', 'fc-core' );
		}

		if ( $on && fcc_module_active( $key ) && ! empty( $module['status'] ) && function_exists( $module['status'] ) ) {
			// La línea de estado puede traer un enlace (desbloquear, ver el registro…).
			$notes[] = wp_kses_post( (string) call_user_func( $module['status'] ) );
		}

		if ( $on && ! empty( $module['settings'] ) && isset( fcc_settings_tabs()[ $module['settings'] ] ) ) {
			$notes[] = sprintf( '<a href="%s">%s</a>', esc_url( fcc_settings_url( '', $module['settings'] ) ), esc_html__( 'Ajustes', 'fc-core' ) );
		}

		printf(
			'<div style="margin-bottom:14px"><label><input type="checkbox" name="fcc_modules[]" value="%s" %s> <strong>%s</strong></label><span class="description" style="display:block;margin-left:24px">%s</span>%s',
			esc_attr( $key ),
			checked( $on, true, false ),
			esc_html( $module['label'] ),
			esc_html( $module['description'] ),
			$notes ? '<span style="display:block;margin-left:24px"><em>' . implode( ' · ', $notes ) . '</em></span>' : '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cada nota ya va escapada.
		);

		if ( ! empty( $module['details'] ) ) {
			echo '<details style="margin:4px 0 0 24px"><summary style="cursor:pointer;color:#2271b1">' . esc_html__( 'Qué hace', 'fc-core' ) . '</summary><ul style="list-style:disc;margin:6px 0 0 18px">';

			foreach ( (array) $module['details'] as $line ) {
				echo '<li>' . esc_html( $line ) . '</li>';
			}

			echo '</ul></details>';
		}

		echo '</div>';
	}

	echo '</fieldset>';
}
