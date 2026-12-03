<?php
/**
 * Módulo «URL de acceso propia»: cambia la dirección de acceso a WordPress,
 * como WPS Hide Login.
 *
 * - El acceso pasa a https://la-web/{slug}/. El slug se define en wp-config.php,
 *   antes de «That's all, stop editing!»:
 *       define( 'FC_CORE_LOGIN_SLUG', 'mi-acceso' );
 *   Sin esa línea el módulo no hace nada. También vale FC_LOGIN_SLUG, el
 *   nombre que usaba el snippet de WPCode. Está en wp-config.php y no en los
 *   ajustes para que, si algo falla, se pueda entrar quitando la línea.
 * - wp-login.php y /wp-admin/ sin sesión llevan a la página 404 de la web, y los
 *   atajos /login y /admin dejan de llevar al acceso.
 * - Los enlaces que WordPress y los plugins generan hacia wp-login.php (cerrar
 *   sesión, recuperar contraseña, emails, OAuth de los conectores, sesión
 *   caducada…) se cambian solos a la URL nueva.
 * - Siguen funcionando admin-ajax.php y admin-post.php (formularios), la API
 *   REST (conectores MCP), cron y las entradas con contraseña
 *   (wp-login.php?action=postpass).
 * - Installatron entra por las rutas de siempre: a sus peticiones (con su
 *   agente y desde el propio servidor) no se les cambia nada. Otras IPs de
 *   confianza se añaden con el filtro fcc_login_trusted_ips.
 *
 * Sustituye al snippet de WPCode «FC - [*] - URL de acceso propia».
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿Es una petición de Installatron? Tiene que llevar su agente y llegar desde
 * el propio servidor: el agente se puede falsear, la IP no.
 *
 * @return bool
 */
function fcc_login_is_installatron() {
	static $is_installatron = null;

	if ( null !== $is_installatron ) {
		return $is_installatron;
	}

	$agent  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

	if ( false === stripos( $agent, 'installatron' ) || '' === $remote ) {
		$is_installatron = false;
		return false;
	}

	$trusted = array( '127.0.0.1', '::1' );

	if ( ! empty( $_SERVER['SERVER_ADDR'] ) ) {
		$trusted[] = sanitize_text_field( wp_unslash( $_SERVER['SERVER_ADDR'] ) );
	}

	// IP pública de la web, por si el servidor se llama a sí mismo por el dominio.
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$ip   = '' !== $host ? gethostbyname( $host ) : '';

	if ( $ip && $ip !== $host ) {
		$trusted[] = $ip;
	}

	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro del snippet antiguo, se respeta.
	$trusted = (array) apply_filters( 'fc_login_trusted_ips', $trusted );

	/**
	 * IPs desde las que se aceptan las peticiones de Installatron.
	 *
	 * @param string[] $trusted IPs del propio servidor.
	 */
	$trusted = (array) apply_filters( 'fcc_login_trusted_ips', $trusted );

	$is_installatron = in_array( $remote, $trusted, true );

	return $is_installatron;
}

/**
 * Slug tal y como está en wp-config.php: FC_CORE_LOGIN_SLUG o, en las webs que
 * venían del snippet, FC_LOGIN_SLUG.
 *
 * @return string|null Null si no hay ninguna de las dos.
 */
function fcc_login_configured_slug() {
	if ( defined( 'FC_CORE_LOGIN_SLUG' ) ) {
		return (string) FC_CORE_LOGIN_SLUG;
	}

	return defined( 'FC_LOGIN_SLUG' ) ? (string) FC_LOGIN_SLUG : null;
}

/**
 * Slug de acceso de wp-config.php, o cadena vacía si no hay (o no vale).
 *
 * @return string
 */
function fcc_login_slug() {
	$configured = fcc_login_configured_slug();

	if ( null === $configured || fcc_login_is_installatron() ) {
		return '';
	}

	$slug = sanitize_title( $configured );

	if ( in_array( $slug, array( '', 'wp-login', 'wp-login-php', 'wp-admin', 'login', 'admin', 'dashboard', 'wp-json' ), true ) ) {
		return '';
	}

	return $slug;
}

/**
 * Línea de estado para la pestaña de módulos.
 *
 * @return string
 */
function fcc_login_url_status() {
	if ( null === fcc_login_configured_slug() ) {
		return __( 'Sin FC_CORE_LOGIN_SLUG en wp-config.php: el acceso sigue en wp-login.php.', 'fc-core' );
	}

	$slug = fcc_login_slug();

	/* translators: %s: URL de acceso. */
	return '' === $slug ? __( 'FC_CORE_LOGIN_SLUG no vale (vacío o reservado): el acceso sigue en wp-login.php.', 'fc-core' ) : sprintf( __( 'Acceso en %s', 'fc-core' ), home_url( '/' . $slug . '/' ) );
}

/**
 * Ruta de la petición actual, sin barra final.
 *
 * @return string
 */
function fcc_login_request_path() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

	return untrailingslashit( rawurldecode( (string) wp_parse_url( $uri, PHP_URL_PATH ) ) );
}

/**
 * URL de acceso nueva, con la consulta que se le pase.
 *
 * @param string      $query  Consulta (sin «?»).
 * @param string|null $scheme Esquema de la URL original.
 * @return string
 */
function fcc_login_new_url( $query = '', $scheme = null ) {
	$url = home_url( '/' . fcc_login_slug() . '/', $scheme );

	return '' !== $query ? $url . '?' . $query : $url;
}

/**
 * Cambia cualquier URL de wp-login.php por la nueva (menos postpass).
 *
 * @param string $url URL.
 * @return string
 */
function fcc_login_filter_url( $url ) {
	if ( ! is_string( $url ) || false === strpos( $url, 'wp-login.php' ) || ! fcc_login_slug() ) {
		return $url;
	}

	$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
	parse_str( $query, $args );

	if ( isset( $args['action'] ) && 'postpass' === $args['action'] ) {
		return $url;
	}

	return fcc_login_new_url( $query, wp_parse_url( $url, PHP_URL_SCHEME ) );
}

/**
 * Lleva a la página 404 de la web.
 */
function fcc_login_not_found() {
	nocache_headers();
	wp_safe_redirect( home_url( '/404/' ) );
	exit;
}

/**
 * Sirve la pantalla de acceso en la URL nueva y cierra las de siempre.
 */
function fcc_login_gate() {
	if ( ! fcc_login_slug() ) {
		return;
	}

	global $pagenow;

	$path = fcc_login_request_path();
	$home = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );

	// La URL nueva: se carga wp-login.php como si se hubiera pedido directamente.
	if ( $path === $home . '/' . fcc_login_slug() ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- constante estándar de los plugins de caché.
		}
		nocache_headers();

		$pagenow = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		global $error, $interim_login, $action, $user_login;
		$error      = ''; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$user_login = ''; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		require_once ABSPATH . 'wp-login.php';
		exit;
	}

	// wp-login.php pedido directamente: 404, salvo el formulario de entradas con contraseña.
	if ( 'wp-login.php' === $pagenow || false !== strpos( $path, 'wp-login.php' ) ) {
		$action_arg = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 'postpass' !== $action_arg ) {
			fcc_login_not_found();
		}
		return;
	}

	// Escritorio sin sesión: 404 en lugar de llevar al acceso.
	if ( is_admin() && ! is_user_logged_in() && ! wp_doing_ajax() && ! wp_doing_cron() && 'admin-post.php' !== $pagenow ) {
		fcc_login_not_found();
	}
}

/**
 * Sin los atajos /login, /admin y /dashboard, que llevarían al acceso.
 */
function fcc_login_remove_shortcuts() {
	if ( fcc_login_slug() ) {
		remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );
	}
}

foreach ( array( 'site_url', 'network_site_url', 'wp_redirect', 'login_url', 'logout_url', 'lostpassword_url', 'register_url' ) as $fcc_login_hook ) {
	add_filter( $fcc_login_hook, 'fcc_login_filter_url', 100 );
}
unset( $fcc_login_hook );

add_action( 'wp_loaded', 'fcc_login_gate', 0 );
add_action( 'init', 'fcc_login_remove_shortcuts' );
