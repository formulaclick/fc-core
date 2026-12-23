<?php
/**
 * Módulos de FC Core: cuáles hay, cuáles están activos en esta web y cómo se
 * guardan al encenderlos o apagarlos (en FC Core > Módulos o en su ficha).
 *
 * Cada módulo es una carpeta de modules/ con un archivo principal. Un módulo
 * apagado no carga ningún archivo. Los activos se guardan en la opción
 * fcc_modules (lista de claves). En una instalación nueva vienen encendidos los
 * de fcc_default_modules(), y «Restablecer los de serie» vuelve a esa lista.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Áreas de módulos (antes, categorías), de un solo nivel. Ordenan el catálogo
 * de FC Core > Módulos.
 *
 * @return array Clave => nombre, en el orden del catálogo.
 */
function fcc_module_categories() {
	return array(
		'web'          => __( 'Web', 'fc-core' ),
		'acceso'       => __( 'Acceso', 'fc-core' ),
		'seguridad'    => __( 'Seguridad', 'fc-core' ),
		'usuarios'     => __( 'Usuarios', 'fc-core' ),
		'escritorio'   => __( 'Escritorio', 'fc-core' ),
		'contenido'    => __( 'Contenido', 'fc-core' ),
		'medios'       => __( 'Medios', 'fc-core' ),
		'emails'       => __( 'Emails', 'fc-core' ),
		'wordpress'    => __( 'WordPress', 'fc-core' ),
		'herramientas' => __( 'Herramientas', 'fc-core' ),
	);
}

/**
 * Módulos disponibles.
 *
 * Campos de cada módulo:
 * - label, description: lo que se ve en su tarjeta del catálogo y en su ficha.
 * - file: archivo principal.
 * - category: área, clave de fcc_module_categories().
 * - snippet: funciones, clases o constantes del snippet de WPCode al que sustituye.
 *   Si alguna existe, el módulo no se carga y se avisa para desactivar el snippet.
 * - always: siempre cargado; su tarjeta no tiene interruptor (se maneja desde
 *   sus ajustes, como el modo mantenimiento).
 * - details: lista de frases con lo que hace («Qué hace», en su ficha).
 * - status: función opcional que devuelve una línea de estado para su tarjeta
 *   y su ficha (HTML sencillo: puede llevar un enlace).
 * - alert: función opcional que devuelve un aviso ('' si no hay): marca la
 *   tarjeta «Con avisos» y sale en «Revisar» de la portada.
 * - settings: pestaña con sus opciones, si la tiene (se ve en su ficha).
 * - screen: función opcional que pinta una pantalla propia: dentro de su ficha
 *   o, si tiene menu, en su propia entrada del menú FC Core.
 * - menu: nombre corto para una entrada propia en el menú FC Core mientras
 *   está encendido (herramientas con pantalla, como el diagnóstico).
 * - link: array( url, texto ) si tiene una pantalla fuera de FC Core.
 * - art: array( escena, dashicon ) de la ilustración de su tarjeta (fcc_module_art()).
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
				__( 'Quita el nombre de usuario de las clases CSS de los comentarios y avisa si alguien que publica lo tiene también como nombre visible.', 'fc-core' ),
				__( 'Acceso: el error es el mismo falle el usuario o la contraseña, y «He olvidado mi contraseña» responde igual exista o no el usuario.', 'fc-core' ),
				__( 'Desactiva XML-RPC y los pingbacks (los conectores y MCP van por la API REST).', 'fc-core' ),
				__( 'Los administradores con sesión iniciada lo ven todo como siempre.', 'fc-core' ),
			),
			'art'         => array( 'shield', 'shield' ),
			'file'        => $dir . 'hardening/hardening.php',
			'category'    => 'seguridad',
			'snippet'     => array( 'fc_hardening_asset_version' ),
			'alert'       => 'fcc_hardening_alert',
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
			'art'         => array( 'login', 'admin-links' ),
			'file'        => $dir . 'login-url/login-url.php',
			'category'    => 'acceso',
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
			'art'         => array( 'login', 'smartphone' ),
			'file'        => $dir . 'two-factor/two-factor.php',
			'category'    => 'acceso',
		),
		'two-factor-required' => array(
			'label'       => __( 'Doble autenticación obligatoria para administradores', 'fc-core' ),
			'description' => __( 'Los administradores que no tienen la doble autenticación van a su perfil hasta que la activan. Necesita el módulo «Doble autenticación».', 'fc-core' ),
			'details'     => array(
				__( 'Al entrar sin ella, el escritorio lleva siempre al perfil para elegir app de autenticación o código por email.', 'fc-core' ),
				__( 'Después se puede cambiar de método, pero no quitársela uno mismo. Otro administrador sí puede quitársela a quien pierda el móvil.', 'fc-core' ),
				__( 'Avisa antes al cliente: le afecta la próxima vez que entre.', 'fc-core' ),
				__( 'No afecta a la API REST, al MCP ni a las contraseñas de aplicación.', 'fc-core' ),
				__( 'Emergencia: define( \'FC_CORE_2FA_OPTIONAL\', true ) en wp-config.php la deja en voluntaria.', 'fc-core' ),
			),
			'art'         => array( 'login', 'privacy' ),
			'file'        => $dir . 'two-factor/two-factor-required.php',
			'category'    => 'acceso',
			'status'      => 'fcc_2fa_required_status',
			'alert'       => 'fcc_2fa_required_alert',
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
				__( 'En FC Core > Registros > Accesos se ven las IP con fallos y bloqueadas, y se pueden desbloquear.', 'fc-core' ),
			),
			'art'         => array( 'login', 'lock' ),
			'file'        => $dir . 'login-limit/login-limit.php',
			'category'    => 'acceso',
			'status'      => 'fcc_login_limit_status',
			'alert'       => 'fcc_login_limit_alert',
		),
		'no-file-edit'     => array(
			'label'       => __( 'Sin editor de archivos', 'fc-core' ),
			'description' => __( 'Quita «Editor de archivos de temas» y «Editor de archivos de plugins» del escritorio, la vía típica para meter código si alguien consigue una contraseña.', 'fc-core' ),
			'art'         => array( 'admin', 'editor-code' ),
			'file'        => $dir . 'protection/protection.php',
			'category'    => 'seguridad',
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
			'art'         => array( 'browser', 'shield-alt' ),
			'file'        => $dir . 'protection/protection.php',
			'category'    => 'seguridad',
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
			'art'         => array( 'shield', 'media-text' ),
			'file'        => $dir . 'protection/protection.php',
			'category'    => 'seguridad',
			'status'      => 'fcc_htaccess_status',
			'alert'       => 'fcc_htaccess_alert',
		),
		'uploads-no-php'   => array(
			'label'       => __( 'Sin PHP en la carpeta de subidas', 'fc-core' ),
			'description' => __( 'Aunque alguien consiga subir un archivo .php disfrazado, no se puede ejecutar desde la carpeta de subidas.', 'fc-core' ),
			'details'     => array(
				__( 'Escribe la regla en wp-content/uploads/.htaccess, entre las marcas de FC Core.', 'fc-core' ),
				__( 'Al apagar el módulo o desactivar el plugin, la regla se quita sola.', 'fc-core' ),
				__( 'Solo en Apache o LiteSpeed. En Nginx avisa de que no aplica.', 'fc-core' ),
			),
			'art'         => array( 'media', 'dismiss' ),
			'file'        => $dir . 'protection/protection.php',
			'category'    => 'seguridad',
			'status'      => 'fcc_htaccess_status',
			'alert'       => 'fcc_htaccess_alert',
		),
		'email-verify'     => array(
			'label'       => __( 'Confirmar el email al registrarse', 'fc-core' ),
			'description' => __( 'Quien se crea una cuenta no puede entrar hasta confirmar su email con un enlace. Las cuentas sin confirmar se borran solas a los 7 días.', 'fc-core' ),
			'details'     => array(
				__( 'Vale para el registro de WordPress, el de WooCommerce y los formularios que crean usuarios.', 'fc-core' ),
				__( 'No afecta a las cuentas que ya había ni a las que crea un administrador.', 'fc-core' ),
				__( 'En el registro de WordPress no se manda otro email: elegir la contraseña con el enlace que ya envía confirma la dirección.', 'fc-core' ),
				__( 'Al comprar en WooCommerce la compra no se corta: la confirmación se pide la próxima vez que el cliente entre.', 'fc-core' ),
				__( 'En Usuarios, «Email sin confirmar» enseña las pendientes, con «Dar por confirmado» y «Reenviar».', 'fc-core' ),
				__( 'Nunca se borra una cuenta con contenido, pedidos, algún acceso o permiso para editar. Al apagar el módulo, las pendientes ya pueden entrar.', 'fc-core' ),
				__( 'La web tiene que mandar bien los emails: pruébalo antes de encenderlo.', 'fc-core' ),
			),
			'art'         => array( 'email', 'yes-alt' ),
			'file'        => $dir . 'email-verify/email-verify.php',
			'category'    => 'seguridad',
			'settings'    => 'confirmar-email',
			'status'      => 'fcc_verify_status',
		),
		'signup-antibot'   => array(
			'label'       => __( 'Antibots en los registros', 'fc-core' ),
			'description' => __( 'Frena las altas automáticas: campo trampa, 5 cuentas por hora desde la misma IP y sin emails temporales.', 'fc-core' ),
			'details'     => array(
				__( 'Vale para el registro de WordPress y los de WooCommerce (Mi cuenta y al comprar).', 'fc-core' ),
				__( 'El campo trampa no lo ven las personas ni los lectores de pantalla; si llega relleno, no se crea la cuenta.', 'fc-core' ),
				__( 'Trae una lista de más de 12.000 dominios de email temporal y en la ficha se añaden otros.', 'fc-core' ),
				__( 'El límite por IP se cambia con el filtro fcc_signup_limit (por ejemplo, para un evento con muchas altas desde la misma wifi).', 'fc-core' ),
				__( 'No afecta a las cuentas que crea un administrador.', 'fc-core' ),
			),
			'art'         => array( 'shield', 'groups' ),
			'file'        => $dir . 'signup-antibot/signup-antibot.php',
			'category'    => 'seguridad',
			'settings'    => 'antibots',
			'status'      => 'fcc_signup_status',
			'alert'       => 'fcc_signup_alert',
		),
		'strong-passwords' => array(
			'label'       => __( 'Contraseñas seguras', 'fc-core' ),
			'description' => __( 'No deja poner contraseñas débiles ni las que aparecen en filtraciones conocidas. Las que ya hay siguen valiendo hasta que se cambien.', 'fc-core' ),
			'details'     => array(
				__( 'Mínimo 12 caracteres para quien edita la web y 8 para el resto, sin el nombre de usuario ni el email dentro.', 'fc-core' ),
				__( 'Las filtraciones se consultan en Pwned Passwords mandando solo 5 caracteres de su huella, nunca la contraseña. Si no responde, no bloquea.', 'fc-core' ),
				__( 'Se comprueba en el perfil, al crear usuarios, al recuperar la contraseña y en WooCommerce (registro, compra clásica y datos de la cuenta). La compra por bloques aún no.', 'fc-core' ),
			),
			'art'         => array( 'login', 'admin-network' ),
			'file'        => $dir . 'strong-passwords/strong-passwords.php',
			'category'    => 'seguridad',
		),
		'security-alerts'  => array(
			'label'       => __( 'Avisos de seguridad por email', 'fc-core' ),
			'description' => __( 'Email cuando se crea un administrador, cuando un usuario pasa a serlo o cuando un administrador entra desde una IP nueva.', 'fc-core' ),
			'details'     => array(
				__( 'Van al email de administración de la web o a los que se pongan en la ficha.', 'fc-core' ),
				__( 'El primer acceso de cada administrador con el módulo encendido no avisa: sirve para aprender su IP. Se recuerdan las 20 últimas.', 'fc-core' ),
				__( 'Con conexiones móviles o sin IP fija habrá avisos de accesos normales.', 'fc-core' ),
				__( 'No avisa de los accesos por la API REST o el MCP, pero sí de los administradores creados por ahí.', 'fc-core' ),
			),
			'art'         => array( 'email', 'warning' ),
			'file'        => $dir . 'security-alerts/security-alerts.php',
			'category'    => 'seguridad',
			'settings'    => 'avisos-seguridad',
			'status'      => 'fcc_alerts_status',
		),
		'activity-log'     => array(
			'label'       => __( 'Registro de actividad', 'fc-core' ),
			'description' => __( 'Quién ha hecho qué y cuándo: accesos, contenido, usuarios, plugins, temas, actualizaciones y ajustes principales. Se ve en FC Core > Registros > Actividad.', 'fc-core' ),
			'details'     => array(
				__( 'Accesos correctos y fallidos, salidas e IP bloqueadas.', 'fc-core' ),
				__( 'Crear, publicar, modificar, despublicar, enviar a la papelera y borrar contenido; subir y borrar archivos; guardar menús.', 'fc-core' ),
				__( 'Altas y bajas de usuarios, cambios de rol y de contraseña.', 'fc-core' ),
				__( 'Instalar, actualizar, activar, desactivar y borrar plugins y temas, y actualizar WordPress.', 'fc-core' ),
				__( 'Cambios en los ajustes principales (título, direcciones, email, registro, enlaces permanentes, visibilidad…) y en los módulos de FC Core.', 'fc-core' ),
				__( 'Cada línea dice el usuario, la IP y si llegó por la API (MCP, Modular), de forma automática o por WP-CLI.', 'fc-core' ),
				__( 'Se guarda un año y se puede borrar entero con un botón. Solo lo ven los administradores.', 'fc-core' ),
			),
			'art'         => array( 'list', 'list-view' ),
			'file'        => $dir . 'activity-log/activity-log.php',
			'category'    => 'usuarios',
			'status'      => 'fcc_activity_status',
		),
		// Escritorio.
		'footer-credit'    => array(
			'label'       => __( 'Mensaje de mantenimiento Formula Click en el pie', 'fc-core' ),
			'description' => __( 'El pie del escritorio dice que la web la gestiona Formula Click, con enlace a la página de mantenimiento técnico.', 'fc-core' ),
			'art'         => array( 'admin', 'editor-insertmore' ),
			'file'        => $dir . 'admin-branding/admin-branding.php',
			'category'    => 'escritorio',
		),
		'hide-wp-logo'     => array(
			'label'       => __( 'Quitar el logo de WordPress de la barra', 'fc-core' ),
			'description' => __( 'Quita el logo de WordPress y su menú (Acerca de, documentación, foros…) de la barra de administración.', 'fc-core' ),
			'art'         => array( 'admin', 'wordpress' ),
			'file'        => $dir . 'admin-branding/admin-branding.php',
			'category'    => 'escritorio',
		),
		'hide-wp-news'     => array(
			'label'       => __( 'Quitar las noticias de WordPress del escritorio', 'fc-core' ),
			'description' => __( 'Quita la caja «Eventos y noticias de WordPress» de la portada del escritorio.', 'fc-core' ),
			'art'         => array( 'admin', 'megaphone' ),
			'file'        => $dir . 'admin-branding/admin-branding.php',
			'category'    => 'escritorio',
		),
		'login-design'     => array(
			'label'       => __( 'Pantalla de acceso con el diseño de Formula Click', 'fc-core' ),
			'description' => __( 'La pantalla de acceso deja de parecer de WordPress: el formulario con el nombre de la web y, a un lado, un panel con textura y el aviso discreto de que Formula Click lleva el mantenimiento técnico.', 'fc-core' ),
			'art'         => array( 'login', 'art' ),
			'file'        => $dir . 'login-screen/login-screen.php',
			'category'    => 'acceso',
			'details'     => array(
				__( 'En el ordenador, la pantalla se parte en dos: a la derecha, el nombre de la web (con su icono si está encendido «Icono de la web en la pantalla de acceso»), el título «Accede a tu web» y el formulario; a la izquierda, un panel claro con textura y el nombre de la web en grande (con su icono si está encendido «Icono de la web en la pantalla de acceso») y, abajo, «Sitio web mantenido por» y el logo de Formula Click (enlazado a formulaclick.com). Cada mitad ocupa el 50 %.', 'fc-core' ),
				__( 'En el móvil, el aviso de mantenimiento va al pie.', 'fc-core' ),
				__( 'La pestaña del navegador dice «Acceder · Nombre de la web» en lugar de terminar en «WordPress».', 'fc-core' ),
				__( 'El nombre de la web enlaza a su portada. Funciona igual con la URL de acceso propia.', 'fc-core' ),
			),
		),
		'login-logo'       => array(
			'label'       => __( 'Icono de la web en la pantalla de acceso', 'fc-core' ),
			'description' => __( 'En la pantalla de acceso sale el icono de la web (o su logo), enlazado a la web.', 'fc-core' ),
			'art'         => array( 'login', 'format-image' ),
			'file'        => $dir . 'login-screen/login-screen.php',
			'category'    => 'acceso',
		),
		'login-language'   => array(
			'label'       => __( 'Quitar el selector de idioma de la pantalla de acceso', 'fc-core' ),
			'description' => __( 'Quita el desplegable de idioma que sale debajo del formulario de wp-login.', 'fc-core' ),
			'art'         => array( 'login', 'translation' ),
			'file'        => $dir . 'login-screen/login-screen.php',
			'category'    => 'acceso',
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
			'art'         => array( 'admin', 'update' ),
			'file'        => $dir . 'hide-updates/hide-updates.php',
			'category'    => 'wordpress',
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
			'art'         => array( 'list', 'admin-page' ),
			'file'        => $dir . 'duplicate/duplicate.php',
			'category'    => 'contenido',
			'snippet'     => array( 'fc_duplicate_post_link' ),
		),
		'classic-editor'   => array(
			'label'       => __( 'Editor clásico', 'fc-core' ),
			'description' => __( 'Cambia el editor de bloques (Gutenberg) por el clásico en todos los tipos de contenido o solo en los que elijas en su ficha.', 'fc-core' ),
			'details'     => array(
				__( 'En su ficha se elige: todos los tipos de contenido (entradas, páginas y tipos propios) o solo los que se marquen.', 'fc-core' ),
				__( 'Lo que ya está hecho con bloques no se pierde: en el editor clásico se ve como HTML con comentarios <!-- wp:… -->.', 'fc-core' ),
				__( 'Solo cambia el editor de contenido: los widgets y el editor del sitio siguen igual.', 'fc-core' ),
				__( 'Sustituye al plugin «Classic Editor»: si sigue activo, sale un aviso para desactivarlo.', 'fc-core' ),
			),
			'art'         => array( 'doc', 'edit' ),
			'file'        => $dir . 'classic-editor/classic-editor.php',
			'category'    => 'contenido',
			'settings'    => 'editor-clasico',
			'status'      => 'fcc_classic_editor_status',
			'alert'       => 'fcc_classic_editor_alert',
		),
		'post-order'       => array(
			'label'       => __( 'Orden manual', 'fc-core' ),
			'description' => __( 'Ordena arrastrando las filas los tipos de contenido y las taxonomías que elijas (servicios, equipo, categorías…). El orden se usa también en la web.', 'fc-core' ),
			'details'     => array(
				__( 'En su ficha se marcan los tipos de contenido y las taxonomías que se ordenan a mano.', 'fc-core' ),
				__( 'En su listado del escritorio, las filas se arrastran y el orden se guarda solo. Con otra columna de orden o con una búsqueda no se puede arrastrar.', 'fc-core' ),
				__( 'En la web se usa en los listados que no piden otro orden (archivos, bucles sin «orderby», listas de categorías), salvo que marques «Solo en el escritorio».', 'fc-core' ),
				__( 'Los contenidos guardan el orden en el campo «Orden» de WordPress (menu_order); los términos, en el metadato fcc_order.', 'fc-core' ),
				__( 'Sustituye a Simple Custom Post Order, Post Types Order y al orden de Adminino: si siguen activos, sale un aviso.', 'fc-core' ),
			),
			'art'         => array( 'list', 'sort' ),
			'file'        => $dir . 'post-order/post-order.php',
			'category'    => 'contenido',
			'settings'    => 'orden',
			'status'      => 'fcc_post_order_status',
			'alert'       => 'fcc_post_order_alert',
		),
		'username-change'  => array(
			'label'       => __( 'Cambiar el nombre de usuario', 'fc-core' ),
			'description' => __( 'En el perfil de cada usuario aparece «Nuevo nombre de usuario», que WordPress no deja cambiar. Solo para administradores.', 'fc-core' ),
			'details'     => array(
				__( 'Usuarios > editar: el campo va debajo del nombre de usuario actual. Vacío, no cambia nada.', 'fc-core' ),
				__( 'Comprueba que el nombre nuevo sea válido y que no lo tenga otra persona (ni como nombre ni como email).', 'fc-core' ),
				__( 'Si la URL de autor o el nombre público eran el nombre anterior, cambian con él.', 'fc-core' ),
				__( 'La contraseña no cambia. Si te lo cambias a ti, sigues dentro.', 'fc-core' ),
				__( 'Con el registro de actividad encendido, queda apuntado quién lo cambió y de qué a qué.', 'fc-core' ),
			),
			'art'         => array( 'admin', 'admin-users' ),
			'file'        => $dir . 'users/users.php',
			'category'    => 'usuarios',
		),
		'last-login'       => array(
			'label'       => __( 'Último acceso en la lista de usuarios', 'fc-core' ),
			'description' => __( 'Añade a Usuarios la columna «Último acceso», con cuándo entró cada usuario por última vez. Se puede ordenar.', 'fc-core' ),
			'details'     => array(
				__( 'Apunta la fecha cada vez que alguien entra, también con doble autenticación.', 'fc-core' ),
				__( 'Al encenderlo, toma los accesos que ya haya en el registro de actividad; los anteriores no se conocen.', 'fc-core' ),
				__( 'Pasando el ratón por encima se ve la fecha y hora exactas.', 'fc-core' ),
			),
			'art'         => array( 'list', 'clock' ),
			'file'        => $dir . 'users/users.php',
			'category'    => 'usuarios',
		),
		'hide-admin-bar'   => array(
			'label'       => __( 'Quitar la barra de administración en la web', 'fc-core' ),
			'description' => __( 'La barra negra de arriba solo sale en el escritorio, no al ver la web con la sesión iniciada.', 'fc-core' ),
			'art'         => array( 'browser', 'hidden' ),
			'file'        => $dir . 'wp-tweaks/wp-tweaks.php',
			'category'    => 'escritorio',
		),
		'admin-menu'       => array(
			'label'       => __( 'Menú del escritorio por rol', 'fc-core' ),
			'description' => __( 'Elige, para cada rol, el orden, los nombres y qué se ve del menú lateral y de sus submenús. Puede bloquear también el acceso a lo oculto.', 'fc-core' ),
			'details'     => array(
				__( 'En su ficha se elige el rol y se arrastran los elementos para ordenarlos, se cambian sus nombres y se ocultan con el ojo. Cada elemento abre su submenú, que se ordena, renombra y oculta igual.', 'fc-core' ),
				__( '«Para todos» se usa en los roles que no tienen menú propio. Un usuario con varios roles usa el primero que tenga menú propio.', 'fc-core' ),
				__( 'Ocultar no quita permisos: solo deja de verse. Con «Bloquear también el acceso», entrar por la dirección a una pantalla oculta da «Sin acceso» (también crear o editar un tipo de contenido cuya lista está oculta).', 'fc-core' ),
				__( 'A los administradores nunca se les bloquea nada y no se les puede ocultar FC Core, para poder deshacerlo siempre.', 'fc-core' ),
				__( 'Los elementos que añada después un plugin salen en su sitio, detrás del que tenían delante.', 'fc-core' ),
			),
			'art'         => array( 'admin', 'menu-alt' ),
			'file'        => $dir . 'admin-menu/admin-menu.php',
			'category'    => 'escritorio',
			'screen'      => 'fcc_admin_menu_screen',
			'status'      => 'fcc_admin_menu_status',
			'alert'       => 'fcc_admin_menu_alert',
		),
		'notices'          => array(
			'label'       => __( 'Avisos agrupados', 'fc-core' ),
			'description' => __( 'Los avisos de WordPress y de los plugins se recogen en una sola caja plegable «Avisos (N)» en lugar de salir uno debajo de otro.', 'fc-core' ),
			'details'     => array(
				__( 'La caja sale cerrada y recuerda si la abres o la cierras.', 'fc-core' ),
				__( 'Se quedan fuera los errores y los mensajes de lo que acabas de hacer («Ajustes guardados», «Entrada actualizada»…).', 'fc-core' ),
				__( 'Con un solo aviso no hay caja. Al descartar un aviso, el contador baja.', 'fc-core' ),
			),
			'art'         => array( 'admin', 'bell' ),
			'file'        => $dir . 'notices/notices.php',
			'category'    => 'escritorio',
		),
		'no-font-library'  => array(
			'label'       => __( 'Quitar la librería de fuentes del editor', 'fc-core' ),
			'description' => __( 'El editor de bloques no deja instalar fuentes: las fuentes las pone el tema.', 'fc-core' ),
			'art'         => array( 'doc', 'editor-textcolor' ),
			'file'        => $dir . 'wp-tweaks/wp-tweaks.php',
			'category'    => 'contenido',
		),
		'no-bundled-themes' => array(
			'label'       => __( 'No instalar los temas nuevos de WordPress al actualizar', 'fc-core' ),
			'description' => __( 'Al actualizar WordPress no se añaden sus temas por defecto (Twenty…).', 'fc-core' ),
			'art'         => array( 'admin', 'admin-appearance' ),
			'file'        => $dir . 'wp-tweaks/wp-tweaks.php',
			'category'    => 'wordpress',
		),
		'no-link-manager'  => array(
			'label'       => __( 'Quitar el gestor de enlaces', 'fc-core' ),
			'description' => __( 'Quita el menú «Enlaces» del escritorio, el gestor de enlaces antiguo de WordPress.', 'fc-core' ),
			'art'         => array( 'admin', 'admin-links' ),
			'file'        => $dir . 'wp-tweaks/wp-tweaks.php',
			'category'    => 'wordpress',
		),
		// Contenido.
		'maintenance'      => array(
			'label'       => __( 'Modo mantenimiento', 'fc-core' ),
			'description' => __( 'Páginas «Próximamente» y «Mantenimiento» para los visitantes mientras se trabaja en la web.', 'fc-core' ),
			'details'     => array(
				__( '«Próximamente» responde con código 200 y «Mantenimiento» con 503 y Retry-After; las dos con noindex.', 'fc-core' ),
				__( 'Quien tenga sesión y uno de los roles elegidos ve la web normal; la barra de administración avisa de que está activo.', 'fc-core' ),
				__( 'No bloquea el escritorio, la API REST (MCP), AJAX ni cron.', 'fc-core' ),
				__( 'El tema puede poner su propia página con fc-core/mantenimiento.php.', 'fc-core' ),
			),
			'art'         => array( 'maintenance', 'hammer' ),
			'file'        => $dir . 'maintenance/maintenance.php',
			'category'    => 'web',
			'always'      => true,
			'settings'    => 'mantenimiento',
			'status'      => 'fcc_maintenance_status',
		),
		'legal'            => array(
			'label'       => __( 'Páginas legales', 'fc-core' ),
			'description' => __( 'Aviso legal, política de privacidad y política de cookies a partir de los datos del titular.', 'fc-core' ),
			'details'     => array(
				__( 'Crea las páginas con el texto de la casa y pone los datos del titular al mostrarlas.', 'fc-core' ),
				__( 'Shortcode [fcc_rgpd] para debajo de los formularios: responsable, finalidad, legitimación, destinatarios, derechos y enlace a la política de privacidad. La finalidad se cambia con [fcc_rgpd finalidad="…"].', 'fc-core' ),
			),
			'art'         => array( 'doc', 'media-document' ),
			'file'        => $dir . 'legal/legal.php',
			'category'    => 'web',
			'settings'    => 'legal',
		),
		'cookies'          => array(
			'label'       => __( 'Cookies', 'fc-core' ),
			'description' => __( 'Aviso de cookies propio: se pega el ID de Google Analytics, Meta Pixel u otros servicios y no se cargan hasta que el visitante los acepta. Sustituye a GDPR Cookie Compliance.', 'fc-core' ),
			'details'     => array(
				__( 'Aviso abajo a la izquierda con Aceptar y Rechazar al mismo nivel y Configurar por categorías (Analítica y Marketing), según la guía de la AEPD. Vuelve a preguntar a los 12 meses o al cambiar los servicios.', 'fc-core' ),
				__( 'Integraciones con solo el ID: Google Analytics 4, Tag Manager, Google Ads, Meta Pixel, Microsoft Clarity, Microsoft Ads, LinkedIn y TikTok. Google, con Consent Mode v2 en modo básico.', 'fc-core' ),
				__( 'Dos cajas de scripts propios que se cargan al aceptar Analítica o Marketing.', 'fc-core' ),
				__( 'Rellena «Herramientas de terceros» y la tabla de cookies de la política de cookies de Páginas legales.', 'fc-core' ),
				__( 'Toma la tipografía del tema y su color de marca (o el que se elija), funciona con caché de páginas y lo traduce TranslatePress. Para reabrirlo: un enlace a #fcc-cookies-consent (también en el menú) o el shortcode [fcc_cookies_link].', 'fc-core' ),
			),
			'art'         => array( 'cookie', 'privacy' ),
			'file'        => $dir . 'cookies/cookies.php',
			'category'    => 'web',
			'settings'    => 'cookies',
			'status'      => 'fcc_cookies_status',
			'alert'       => 'fcc_cookies_alert',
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
			'art'         => array( 'browser', 'welcome-write-blog' ),
			'file'        => $dir . 'disable-blog/disable-blog.php',
			'category'    => 'contenido',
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
			'art'         => array( 'list', 'admin-comments' ),
			'file'        => $dir . 'disable-comments/disable-comments.php',
			'category'    => 'contenido',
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
			'art'         => array( 'media', 'images-alt2' ),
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
			'art'         => array( 'media', 'editor-spellcheck' ),
			'file'        => $dir . 'clean-filenames/clean-filenames.php',
			'category'    => 'medios',
			'snippet'     => array( 'fc_upload_rename_prefilter' ),
		),
		'clean-filenames-context' => array(
			'label'       => __( 'Nombre del contenido delante del archivo', 'fc-core' ),
			'description' => __( 'Con «Nombres de archivo limpios», delante del nombre va dónde se ha subido: «post-mi-entrada-foto.jpg», la categoría si se sube desde su pantalla o el campo de ACF. Las páginas no lo ponen.', 'fc-core' ),
			'art'         => array( 'media', 'tag' ),
			'file'        => $dir . 'clean-filenames/clean-filenames.php',
			'category'    => 'medios',
			'snippet'     => array( 'fc_upload_rename_prefilter' ),
		),
		'image-sizes'      => array(
			'label'       => __( 'Tamaños de imagen a la vista', 'fc-core' ),
			'description' => __( 'Lista de tamaños registrados en el escritorio (solo administradores) y miniaturas generadas, con su peso, en la ficha de cada imagen.', 'fc-core' ),
			'art'         => array( 'media', 'image-crop' ),
			'file'        => $dir . 'image-sizes/image-sizes.php',
			'category'    => 'medios',
			'snippet'     => array( 'fc_wpcode_imagesizes_dashboard_widget_display' ),
		),
		'svg-uploads'      => array(
			'label'       => __( 'Subidas SVG', 'fc-core' ),
			'description' => __( 'Deja subir archivos SVG a los medios solo a los roles que elijas (de serie, administradores). Cada SVG se limpia de scripts al subirlo.', 'fc-core' ),
			'details'     => array(
				__( 'En su ficha se marcan los roles que pueden subir SVG. Los demás no pueden, aunque otro plugin los permita.', 'fc-core' ),
				__( 'Al subirlo se quitan scripts, eventos (onclick…), enlaces javascript:, contenido incrustado y referencias a otras webs. Un archivo que no sea un SVG válido no se sube.', 'fc-core' ),
				__( 'Los SVG se ven en la biblioteca de medios con su tamaño.', 'fc-core' ),
				__( 'Sustituye a Safe SVG y SVG Support: si siguen activos, sale un aviso.', 'fc-core' ),
			),
			'art'         => array( 'media', 'media-code' ),
			'file'        => $dir . 'svg-uploads/svg-uploads.php',
			'category'    => 'medios',
			'settings'    => 'svg',
			'status'      => 'fcc_svg_status',
			'alert'       => 'fcc_svg_alert',
		),
		// Emails.
		'email-template'   => array(
			'label'       => __( 'Plantilla para los emails de la web', 'fc-core' ),
			'description' => __( 'Los emails que manda la web salen con logo, el mensaje en una tarjeta y un pie con los datos de la web. Logo, color y pie se cambian en su ficha.', 'fc-core' ),
			'details'     => array(
				__( 'Los emails de texto de WordPress (contraseñas, avisos…) pasan a HTML, con los enlaces clicables.', 'fc-core' ),
				__( 'Los que ya son HTML, como los de Gravity Forms, se meten dentro de la plantilla tal cual.', 'fc-core' ),
				__( 'Los que traen su propio diseño completo (WooCommerce, boletines…) no se tocan.', 'fc-core' ),
				__( 'Cada email lleva también su versión en texto, para que no se marque como spam.', 'fc-core' ),
				__( 'En su ficha hay una vista previa y un botón para mandarte un email de prueba.', 'fc-core' ),
			),
			'art'         => array( 'email', 'email-alt' ),
			'file'        => $dir . 'email-template/email-template.php',
			'category'    => 'emails',
			'settings'    => 'emails',
		),
		'decode-subject'   => array(
			'label'       => __( 'Asunto de los emails sin caracteres raros', 'fc-core' ),
			'description' => __( 'Quita del asunto de los emails que manda la web códigos como «&#8211;» o «&amp;», que salen en lugar de «–» o «&».', 'fc-core' ),
			'art'         => array( 'email', 'editor-removeformatting' ),
			'file'        => $dir . 'emails/emails.php',
			'category'    => 'emails',
		),
		'mail-log'         => array(
			'label'       => __( 'Registro de emails', 'fc-core' ),
			'description' => __( 'Cada email que manda la web, con destinatario, asunto, contenido y si salió bien o dio error. Se ve en FC Core > Registros > Emails.', 'fc-core' ),
			'details'     => array(
				__( 'Apunta el email tal como sale, con la plantilla si está encendida, y sus adjuntos (solo el nombre).', 'fc-core' ),
				__( 'Estado: Enviado, Error (con el motivo) o Sin confirmar, si otro plugin se encarga del envío y no avisa.', 'fc-core' ),
				__( 'Se guardan 30 días: el contenido puede llevar datos personales de los formularios. Se puede borrar entero con un botón. Solo lo ven los administradores.', 'fc-core' ),
			),
			'art'         => array( 'list', 'email' ),
			'file'        => $dir . 'mail-log/mail-log.php',
			'category'    => 'emails',
			'status'      => 'fcc_mail_log_status',
			'alert'       => 'fcc_mail_log_alert',
		),
		// Herramientas.
		'host-probe'       => array(
			'label'       => __( 'Diagnóstico hosting', 'fc-core' ),
			'description' => __( 'FC Core > Diagnóstico hosting: mide CPU, disco, MySQL, load y tiempos de respuesta para saber si la lentitud es del servidor o de WordPress.', 'fc-core' ),
			'details'     => array(
				__( 'Entrada propia en el menú FC Core y enlace en la barra, solo para administradores.', 'fc-core' ),
				__( 'Mide load y CPUs del servidor, CPU de PHP, disco, MySQL (y tamaño del autoload), un archivo estático, la API REST y la portada.', 'fc-core' ),
				__( 'Da un veredicto (servidor, WordPress, red o mixto) y prepara un texto para el ticket del hosting.', 'fc-core' ),
				__( 'No crea archivos en el servidor.', 'fc-core' ),
			),
			'art'         => array( 'chart', 'performance' ),
			'file'        => $dir . 'host-probe/host-probe.php',
			'category'    => 'herramientas',
			'screen'      => 'fcc_host_probe_render',
			'menu'        => __( 'Diagnóstico hosting', 'fc-core' ),
		),
	);

	/**
	 * Módulos de FC Core.
	 *
	 * @param array $modules Clave => campos (ver fcc_modules()).
	 */
	return (array) apply_filters( 'fcc_modules', $modules );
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
 * Módulos que vienen encendidos en una instalación nueva (los «de serie»).
 *
 * @return string[]
 */
function fcc_default_modules() {
	$defaults = array(
		'login-limit',
		'security-headers',
		'no-file-edit',
		'hardening',
		'uploads-no-php',
		'activity-log',
		'email-template',
		'login-logo',
		'login-language',
		'footer-credit',
		'hide-wp-logo',
		'hide-wp-news',
		'hide-admin-bar',
		'last-login',
		'duplicate',
		'no-bundled-themes',
		'no-link-manager',
		'disable-comments',
		'disable-blog',
		'clean-filenames',
		'images',
	);

	/**
	 * Módulos que vienen encendidos en una instalación nueva y los que deja
	 * encendidos «Restablecer los de serie».
	 *
	 * @param string[] $defaults Claves de módulo.
	 */
	$defaults = (array) apply_filters( 'fcc_default_modules', $defaults );

	return array_values( array_intersect( $defaults, array_keys( fcc_modules() ) ) );
}

/**
 * ¿Está cargado un módulo? (encendido).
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

	return true;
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
 * Limpia la lista de módulos encendidos.
 *
 * Desde el catálogo o una ficha (options.php con el grupo de FC Core > Módulos)
 * solo se cambian los módulos que venían en el formulario (fcc_modules_scope)
 * y cuya área puede abrir quien guarda; el resto se queda como estaba. Desde
 * código (update_option) se guarda la lista tal cual.
 *
 * @param mixed $value Valor enviado.
 * @return string[]
 */
function fcc_sanitize_modules( $value ) {
	$modules = fcc_modules();
	$value   = is_array( $value ) ? array_map( 'sanitize_key', $value ) : array();
	$value   = array_values( array_intersect( $value, array_keys( $modules ) ) );

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- options.php ya ha comprobado el nonce.
	$from_form = isset( $_POST['option_page'] ) && fcc_settings_page( 'modulos' ) === sanitize_key( wp_unslash( $_POST['option_page'] ) );
	$scope     = isset( $_POST['fcc_modules_scope'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['fcc_modules_scope'] ) ) : array();
	// phpcs:enable

	if ( ! $from_form ) {
		return $value;
	}

	$out = array();

	foreach ( array_keys( $modules ) as $key ) {
		$editable = in_array( $key, $scope, true ) && current_user_can( fcc_section_capability( fcc_module_category( $key ) ) );
		$on       = $editable ? in_array( $key, $value, true ) : fcc_module_enabled( $key );

		if ( $on ) {
			$out[] = $key;
		}
	}

	return $out;
}

/**
 * Aviso para las webs que tenían encendidos Snapshots o Reset, que desde FC Core 2.0.0
 * están en el plugin FC Factory (solo para webs de desarrollo).
 */
function fcc_factory_moved_notice() {
	if ( ! current_user_can( 'manage_options' ) || defined( 'FC_FACTORY_VERSION' ) ) {
		return;
	}

	$saved = get_option( 'fcc_modules', null );

	if ( ! is_array( $saved ) || ! array_intersect( array( 'dev-snapshot', 'dev-reset' ), $saved ) ) {
		return;
	}

	echo '<div class="notice notice-info"><p>' . esc_html__( 'Snapshots y Reset para importaciones ya no están en FC Core: ahora son el plugin FC Factory, solo para webs de desarrollo. Si esta web es de desarrollo, instala FC Factory: al activarlo recupera los snapshots y la receta del reset.', 'fc-core' ) . '</p></div>';
}
add_action( 'admin_notices', 'fcc_factory_moved_notice' );

/**
 * El módulo «Sesión de un año con Recuérdame» ya no existe. En las webs que lo tenían
 * encendido se cierran, una sola vez, las sesiones que duran más que las de WordPress
 * (14 días), y se quita de la lista de módulos.
 */
function fcc_login_session_removed() {
	global $wpdb;

	$saved = get_option( 'fcc_modules', null );

	if ( ! is_array( $saved ) || ! in_array( 'login-session', $saved, true ) ) {
		return;
	}

	update_option( 'fcc_modules', array_values( array_diff( $saved, array( 'login-session' ) ) ) );

	$limit = time() + 15 * DAY_IN_SECONDS;
	$ids   = $wpdb->get_col( "SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'session_tokens'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- una sola vez.

	foreach ( $ids as $id ) {
		$sessions = get_user_meta( (int) $id, 'session_tokens', true );

		if ( ! is_array( $sessions ) ) {
			continue;
		}

		$keep = array_filter(
			$sessions,
			function ( $session ) use ( $limit ) {
				return (int) ( is_array( $session ) && isset( $session['expiration'] ) ? $session['expiration'] : $session ) <= $limit;
			}
		);

		if ( count( $keep ) === count( $sessions ) ) {
			continue;
		}

		if ( $keep ) {
			update_user_meta( (int) $id, 'session_tokens', $keep );
		} else {
			delete_user_meta( (int) $id, 'session_tokens' );
		}
	}
}
add_action( 'init', 'fcc_login_session_removed', 1 );

/**
 * ¿Está encendido un módulo en los ajustes? (aunque no se cargue por un snippet).
 *
 * @param string $key Clave del módulo.
 * @return bool
 */
function fcc_module_enabled( $key ) {
	return in_array( $key, fcc_enabled_modules(), true );
}

/**
 * Guarda la lista de módulos desde el catálogo y las fichas.
 */
function fcc_modules_register_setting() {
	register_setting(
		fcc_settings_page( 'modulos' ),
		'fcc_modules',
		array(
			'type'              => 'array',
			'default'           => fcc_default_modules(),
			'sanitize_callback' => 'fcc_sanitize_modules',
		)
	);

	add_filter(
		'option_page_capability_' . fcc_settings_page( 'modulos' ),
		function () {
			return 'fcc_areas_any';
		}
	);
}
add_action( 'fcc_register_settings', 'fcc_modules_register_setting' );

/**
 * Avisos de un módulo: snippet de WPCode activo y los del propio módulo.
 *
 * @param string $key Clave del módulo.
 * @return string[] Textos (HTML sencillo).
 */
function fcc_module_alerts( $key ) {
	$modules = fcc_modules();
	$module  = isset( $modules[ $key ] ) ? $modules[ $key ] : array();
	$out     = array();

	if ( ! $module ) {
		return $out;
	}

	$on = ! empty( $module['always'] ) || fcc_module_enabled( $key );

	if ( $on && fcc_module_snippet( $key ) ) {
		$out[] = esc_html__( 'No se carga: su snippet de WPCode sigue activo. Desactívalo en WPCode y el módulo se pondrá en marcha solo.', 'fc-core' );
	}

	if ( fcc_module_active( $key ) && ! empty( $module['alert'] ) && function_exists( $module['alert'] ) ) {
		$alert = (string) call_user_func( $module['alert'] );

		if ( '' !== $alert ) {
			$out[] = wp_kses_post( $alert );
		}
	}

	return $out;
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
 * Módulos de un área, incluidos los que están siempre cargados.
 *
 * @param string $category Clave del área.
 * @return array Clave => campos.
 */
function fcc_category_modules( $category ) {
	$categories = fcc_module_categories();
	$keys       = array_keys( $categories );
	$last       = end( $keys );
	$out        = array();

	foreach ( fcc_modules() as $key => $module ) {
		$area = isset( $module['category'], $categories[ $module['category'] ] ) ? $module['category'] : $last;

		if ( $area === $category ) {
			$out[ $key ] = $module;
		}
	}

	return $out;
}
