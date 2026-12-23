<?php
/**
 * Módulo «Endurecimiento básico»: quita de la web lo que da pistas a quien
 * busca atacarla, sin cambiar nada de lo que ven los visitantes.
 *
 * - Versión de WordPress: fuera la meta generator (web y feeds) y el
 *   «?ver=X.Y.Z» de los CSS y JS del núcleo (se cambia por un código que se
 *   renueva al actualizar). También fuera los emojis de WordPress.
 * - Enlaces de la cabecera que sobran: RSD, wlwmanifest y shortlink.
 * - Nombres de usuario: los archivos de autor (/author/…, ?author=N) dan 404,
 *   /wp-json/wp/v2/users pide sesión, sin sitemap de usuarios, oEmbed y Rank
 *   Math no publican el autor y los comentarios no lo llevan en sus clases CSS. Avisa
 *   si alguien que publica tiene como nombre visible su nombre de usuario.
 * - Acceso: el mismo error falle el usuario o la contraseña, y «He olvidado mi
 *   contraseña» responde igual exista o no el usuario.
 * - XML-RPC y pingbacks desactivados (los conectores van por la API REST).
 *
 * Quien tiene sesión y puede ver usuarios (list_users) no se ve afectado por
 * los bloqueos de usuarios. Los archivos de autor se reactivan en una web con
 * el filtro fcc_hardening_author_archives.
 *
 * Sustituye a los snippets de WPCode «FC - [*] - Endurecimiento básico» y
 * «FC - Bloquear enumeración de usuarios».
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿Se mantienen los archivos de autor? Por defecto, no.
 *
 * @return bool
 */
function fcc_hardening_keep_author_archives() {
	$keep = defined( 'FC_BLOQUEAR_ARCHIVOS_AUTOR' ) && ! FC_BLOQUEAR_ARCHIVOS_AUTOR;

	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro del snippet antiguo, se respeta.
	$keep = (bool) apply_filters( 'fc_hardening_author_archives', $keep );

	/**
	 * ¿Se mantienen los archivos de autor (/author/nombre/)?
	 *
	 * @param bool $keep false salvo que la web diga otra cosa.
	 */
	return (bool) apply_filters( 'fcc_hardening_author_archives', $keep );
}

/**
 * ¿Puede el usuario actual ver la lista de usuarios?
 *
 * @return bool
 */
function fcc_hardening_can_list_users() {
	return is_user_logged_in() && current_user_can( 'list_users' );
}

/**
 * Cambia «ver=X.Y.Z» (la versión de WordPress) por un código propio de la web
 * que también cambia al actualizar, para no perder la caché del navegador.
 *
 * @param string $src URL del CSS o JS.
 * @return string
 */
function fcc_hardening_asset_version( $src ) {
	if ( ! is_string( $src ) || false === strpos( $src, 'ver=' ) ) {
		return $src;
	}

	parse_str( (string) wp_parse_url( $src, PHP_URL_QUERY ), $args );
	$wp_version = get_bloginfo( 'version' );

	if ( isset( $args['ver'] ) && $args['ver'] === $wp_version ) {
		$src = add_query_arg( 'ver', substr( wp_hash( 'fc-ver-' . $wp_version ), 0, 8 ), $src );
	}

	return $src;
}

/**
 * Archivos de autor (/author/nombre/ y ?author=N): 404, porque la URL muestra
 * el nombre de usuario. Va antes de la redirección canónica, que lo revelaría.
 */
function fcc_hardening_author_archives() {
	if ( fcc_hardening_keep_author_archives() || fcc_hardening_can_list_users() ) {
		return;
	}

	if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}

/**
 * Sin enlaces a archivos de autor mientras estén desactivados.
 *
 * @param string $link Enlace al autor.
 * @return string
 */
function fcc_hardening_author_link( $link ) {
	return fcc_hardening_keep_author_archives() ? $link : home_url( '/' );
}

/**
 * La API REST de usuarios solo responde a quien tiene sesión.
 *
 * @param mixed           $result  Respuesta previa.
 * @param WP_REST_Server  $server  Servidor.
 * @param WP_REST_Request $request Petición.
 * @return mixed
 */
function fcc_hardening_rest_users( $result, $server, $request ) {
	if ( null !== $result || is_user_logged_in() ) {
		return $result;
	}

	if ( preg_match( '#^/wp/v2/users(/|$)#i', (string) $request->get_route() ) ) {
		return new WP_Error( 'rest_user_cannot_view', __( 'No tienes permiso para ver usuarios.', 'fc-core' ), array( 'status' => 401 ) );
	}

	return $result;
}

/**
 * Sin sitemap de usuarios.
 *
 * @param WP_Sitemaps_Provider|false $provider Proveedor.
 * @param string                     $name     Nombre del proveedor.
 * @return WP_Sitemaps_Provider|false
 */
function fcc_hardening_sitemap_users( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}

/**
 * El oEmbed va sin nombre ni enlace del autor.
 *
 * @param array $data Datos de oEmbed.
 * @return array
 */
function fcc_hardening_oembed_author( $data ) {
	unset( $data['author_name'], $data['author_url'] );

	return $data;
}

/**
 * Los comentarios de usuarios llevan la clase CSS «comment-author-{usuario}»: fuera.
 *
 * @param string[] $classes Clases.
 * @return string[]
 */
function fcc_hardening_comment_class( $classes ) {
	return array_values(
		array_filter(
			(array) $classes,
			function ( $name ) {
				return 0 !== strpos( (string) $name, 'comment-author-' );
			}
		)
	);
}

/**
 * Aviso: usuarios que publican y tienen como nombre visible su nombre de usuario,
 * que así sale en las entradas y los comentarios.
 *
 * @return string HTML.
 */
function fcc_hardening_alert() {
	$users = get_users(
		array(
			'capability'  => 'edit_posts',
			'number'      => 200,
			'fields'      => array( 'ID', 'user_login', 'display_name' ),
			'count_total' => false,
		)
	);
	$links = array();

	foreach ( $users as $user ) {
		if ( 0 === strcasecmp( $user->display_name, $user->user_login ) ) {
			$links[] = '<a href="' . esc_url( admin_url( 'user-edit.php?user_id=' . (int) $user->ID ) ) . '">' . esc_html( $user->user_login ) . '</a>';
		}
	}

	if ( ! $links ) {
		return '';
	}

	return esc_html__( 'El nombre visible de estos usuarios es su nombre de usuario, y así se publica. Cámbialo en su perfil («Alias» y «Mostrar este nombre públicamente»):', 'fc-core' ) . ' ' . implode( ', ', $links ) . '.';
}

/**
 * Mismo mensaje si falla el usuario, el email o la contraseña.
 *
 * @param WP_Error $errors Errores de la pantalla de acceso.
 * @return WP_Error
 */
function fcc_hardening_login_errors( $errors ) {
	if ( is_wp_error( $errors ) && array_intersect( $errors->get_error_codes(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) {
		return new WP_Error( 'fcc_login_failed', __( '<strong>Error:</strong> el usuario o la contraseña no son correctos.', 'fc-core' ) );
	}

	return $errors;
}

/**
 * «He olvidado mi contraseña» con un usuario que no existe: misma respuesta
 * que si existiera («Comprueba tu correo»), para no confirmar qué usuarios hay.
 *
 * @param WP_Error      $errors    Errores de la petición.
 * @param WP_User|false $user_data Usuario encontrado o false.
 */
function fcc_hardening_lostpassword( $errors, $user_data = false ) {
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';

	if ( $user_data || ( is_wp_error( $errors ) && $errors->has_errors() ) || 'post' !== $method ) {
		return;
	}

	wp_safe_redirect( add_query_arg( 'checkemail', 'confirm', wp_login_url() ) );
	exit;
}

/**
 * Sin la cabecera X-Pingback.
 *
 * @param array $headers Cabeceras.
 * @return array
 */
function fcc_hardening_headers( $headers ) {
	unset( $headers['X-Pingback'] );

	return $headers;
}

/**
 * Engancha todo.
 */
function fcc_hardening_init() {
	// Versión de WordPress.
	remove_action( 'wp_head', 'wp_generator' );
	add_filter( 'the_generator', '__return_empty_string' );
	add_filter( 'style_loader_src', 'fcc_hardening_asset_version', 9999 );
	add_filter( 'script_loader_src', 'fcc_hardening_asset_version', 9999 );

	// Emojis de WordPress (los navegadores actuales ya los muestran).
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'emoji_svg_url', '__return_false' );

	// Enlaces de la cabecera que no usa nadie.
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
	remove_action( 'template_redirect', 'wp_shortlink_header', 11 );

	// Nombres de usuario.
	add_action( 'template_redirect', 'fcc_hardening_author_archives', 1 );
	add_filter( 'author_link', 'fcc_hardening_author_link' );
	add_filter( 'rest_pre_dispatch', 'fcc_hardening_rest_users', 10, 3 );
	add_filter( 'wp_sitemaps_add_provider', 'fcc_hardening_sitemap_users', 10, 2 );
	add_filter( 'oembed_response_data', 'fcc_hardening_oembed_author', 20 );
	add_filter( 'comment_class', 'fcc_hardening_comment_class', 99 );
	add_filter( 'rank_math/opengraph/slack_enhanced_data', '__return_empty_array' );

	// Acceso.
	add_filter( 'wp_login_errors', 'fcc_hardening_login_errors' );
	add_action( 'lostpassword_post', 'fcc_hardening_lostpassword', 10, 2 );

	// XML-RPC y pingbacks.
	add_filter( 'xmlrpc_enabled', '__return_false' );
	add_filter( 'xmlrpc_methods', '__return_empty_array', 9999 );
	add_filter( 'wp_headers', 'fcc_hardening_headers' );
}
fcc_hardening_init();
