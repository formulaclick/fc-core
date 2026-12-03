<?php
/**
 * Módulo «Desactivar comentarios»: cierra y oculta los comentarios y pingbacks en
 * toda la web y quita Comentarios del escritorio y de la barra.
 *
 * Los comentarios que ya existan no se borran, solo dejan de verse.
 *
 * Sustituye al snippet de WPCode «FC - Deshabilitar comentarios».
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ningún tipo de contenido admite comentarios ni trackbacks.
 */
function fcc_comments_supports() {
	foreach ( get_post_types() as $type ) {
		if ( post_type_supports( $type, 'comments' ) ) {
			remove_post_type_support( $type, 'comments' );
			remove_post_type_support( $type, 'trackbacks' );
		}
	}
}

/**
 * La página de comentarios lleva al escritorio.
 */
function fcc_comments_block_screen() {
	wp_safe_redirect( admin_url() );
	exit;
}

/**
 * Sin Comentarios en el menú ni en el escritorio de inicio.
 */
function fcc_comments_menu() {
	remove_menu_page( 'edit-comments.php' );
	remove_submenu_page( 'options-general.php', 'options-discussion.php' );
}

/**
 * Sin el widget de comentarios recientes del escritorio.
 */
function fcc_comments_dashboard() {
	remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
}

/**
 * Sin comentarios en la barra de administración.
 *
 * @param WP_Admin_Bar $bar Barra.
 */
function fcc_comments_admin_bar( $bar ) {
	if ( is_object( $bar ) ) {
		$bar->remove_node( 'comments' );
	}
}

add_action( 'init', 'fcc_comments_supports', 100 );
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );
add_filter( 'comments_array', '__return_empty_array', 10 );
add_filter( 'feed_links_show_comments_feed', '__return_false' );
add_action( 'load-edit-comments.php', 'fcc_comments_block_screen' );
add_action( 'load-options-discussion.php', 'fcc_comments_block_screen' );
add_action( 'admin_menu', 'fcc_comments_menu', 999 );
add_action( 'wp_dashboard_setup', 'fcc_comments_dashboard' );
add_action( 'admin_bar_menu', 'fcc_comments_admin_bar', 999 );
