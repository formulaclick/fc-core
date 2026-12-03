<?php
/**
 * Módulo «Escritorio Formula Click»: el escritorio que ve el cliente.
 *
 * - Pie del escritorio con el aviso de mantenimiento técnico de Formula Click.
 * - Sin el logo de WordPress en la barra de administración.
 * - Sin las noticias y eventos de WordPress en el escritorio.
 * - Menú de WPCode con un nombre más corto.
 *
 * Sustituye a los snippets de WPCode «Mensaje de mantenimiento técnico FC en el
 * footer del admin», «Cambiar label menu WPCode» y a parte de «Optimizaciones
 * varias».
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Texto del pie del escritorio.
 *
 * @return string
 */
function fcc_branding_footer_text() {
	/**
	 * URL del enlace del pie del escritorio.
	 *
	 * @param string $url Página de mantenimiento técnico de Formula Click.
	 */
	$url = (string) apply_filters( 'fcc_branding_footer_url', 'https://www.formulaclick.com/mantenimiento-wordpress/' );

	return sprintf(
		'<span id="fcc-footer-thankyou">%s <a href="%s" target="_blank" rel="noopener">%s</a></span>',
		esc_html__( 'Este sitio web está gestionado por Formula Click.', 'fc-core' ),
		esc_url( $url ),
		esc_html__( 'Mantenimiento técnico Formula Click', 'fc-core' )
	);
}

/**
 * Sin el logo de WordPress en la barra de administración.
 *
 * @param WP_Admin_Bar $bar Barra.
 */
function fcc_branding_admin_bar( $bar ) {
	if ( is_object( $bar ) ) {
		$bar->remove_node( 'wp-logo' );
	}
}

/**
 * Sin noticias y eventos de WordPress en el escritorio.
 */
function fcc_branding_dashboard() {
	remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
	remove_meta_box( 'dashboard_secondary', 'dashboard', 'side' );
}

/**
 * Menú de WPCode más corto («Code Snippets» ocupa dos líneas).
 */
function fcc_branding_wpcode_menu() {
	global $menu;

	if ( ! is_array( $menu ) ) {
		return;
	}

	foreach ( $menu as $position => $item ) {
		if ( isset( $item[2] ) && 'wpcode' === $item[2] ) {
			$menu[ $position ][0] = 'WPCode'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			break;
		}
	}
}

add_filter( 'admin_footer_text', 'fcc_branding_footer_text' );
add_action( 'admin_bar_menu', 'fcc_branding_admin_bar', 999 );
add_action( 'wp_dashboard_setup', 'fcc_branding_dashboard' );
add_action( 'admin_menu', 'fcc_branding_wpcode_menu', 999 );
