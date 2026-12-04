<?php
/**
 * Módulo «Desactivar blog»: para webs sin noticias.
 *
 * - Quita Entradas (y sus categorías y etiquetas) del escritorio, de la barra
 *   de administración y del escritorio de inicio («Borrador rápido»).
 * - Los archivos del blog (página de entradas, categorías, etiquetas, fechas,
 *   autores) llevan a la portada, y su feed también.
 * - No se puede elegir «Página de entradas» en Ajustes > Lectura.
 * - No toca rutas técnicas aunque WordPress las tome por el blog: robots.txt,
 *   llms.txt, sitemaps, la API REST, wp-admin, archivos con extensión…
 *
 * Las entradas que ya existan no se borran.
 *
 * Sustituye al snippet de WPCode «FC - Deshabilitar blog».
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿Es una petición que nunca se debe redirigir aunque WordPress la tome por
 * la portada o un archivo?
 *
 * @return bool
 */
function fcc_blog_protected_request() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return true;
	}

	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$path = untrailingslashit( (string) wp_parse_url( $uri, PHP_URL_PATH ) );

	foreach ( array( '/wp-json', '/wp-admin', '/wp-login.php', '/wp-content', '/wp-includes', '/xmlrpc.php' ) as $prefix ) {
		if ( 0 === strpos( $path, $prefix ) ) {
			return true;
		}
	}

	// Sitemaps (sitemap_index.xml, page-sitemap.xml…) y cualquier ruta con
	// extensión (robots.txt, llms.txt, ads.txt, favicon.ico…).
	return (bool) preg_match( '#(sitemap[a-z0-9_-]*\.xml|\.[a-z0-9]{2,10})$#i', $path );
}

/**
 * Sin categorías ni etiquetas en las entradas.
 */
function fcc_blog_taxonomies() {
	unregister_taxonomy_for_object_type( 'category', 'post' );
	unregister_taxonomy_for_object_type( 'post_tag', 'post' );
}

/**
 * Sin Entradas en el menú del escritorio.
 */
function fcc_blog_menu() {
	remove_menu_page( 'edit.php' );
}

/**
 * La lista de entradas y «Añadir entrada» llevan al escritorio.
 */
function fcc_blog_block_screens() {
	$type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( 'post' === $type ) {
		wp_safe_redirect( admin_url() );
		exit;
	}
}

/**
 * Sin «Entrada» en «+ Añadir» de la barra.
 *
 * @param WP_Admin_Bar $bar Barra.
 */
function fcc_blog_admin_bar( $bar ) {
	if ( is_object( $bar ) ) {
		$bar->remove_node( 'new-post' );
	}
}

/**
 * Sin «Borrador rápido» ni «Borradores recientes» en el escritorio.
 */
function fcc_blog_dashboard() {
	remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
	remove_meta_box( 'dashboard_recent_drafts', 'dashboard', 'side' );
}

/**
 * Sin el widget «Entradas recientes».
 */
function fcc_blog_widgets() {
	unregister_widget( 'WP_Widget_Recent_Posts' );
}

/**
 * Archivos del blog a la portada.
 */
function fcc_blog_redirect() {
	if ( fcc_blog_protected_request() || is_front_page() ) {
		return;
	}

	if ( is_home() || is_category() || is_tag() || is_author() || is_date() || ( is_feed() && ! is_comment_feed() && in_array( get_query_var( 'post_type' ), array( '', 'post' ), true ) ) ) {
		wp_safe_redirect( home_url( '/' ), 302 );
		exit;
	}
}

/**
 * Sin enlaces al feed de entradas en la cabecera.
 */
function fcc_blog_head() {
	remove_action( 'wp_head', 'feed_links', 2 );
}

/**
 * Sin «Página de entradas»: no se guarda y no se ve en Ajustes > Lectura.
 *
 * @return int
 */
function fcc_blog_page_for_posts() {
	return 0;
}

/**
 * Oculta el campo «Página de entradas».
 */
function fcc_blog_reading_css() {
	echo '<style>label[for="page_for_posts"],#page_for_posts{display:none!important}</style>';
}

add_action( 'init', 'fcc_blog_taxonomies', 20 );
add_action( 'admin_menu', 'fcc_blog_menu', 999 );
add_action( 'load-edit.php', 'fcc_blog_block_screens' );
add_action( 'load-post-new.php', 'fcc_blog_block_screens' );
add_action( 'admin_bar_menu', 'fcc_blog_admin_bar', 999 );
add_action( 'wp_dashboard_setup', 'fcc_blog_dashboard' );
add_action( 'widgets_init', 'fcc_blog_widgets', 20 );
add_action( 'template_redirect', 'fcc_blog_redirect', 1 );
add_action( 'wp_head', 'fcc_blog_head', 1 );
add_filter( 'pre_update_option_page_for_posts', 'fcc_blog_page_for_posts' );
add_action( 'admin_head-options-reading.php', 'fcc_blog_reading_css' );
