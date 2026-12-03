<?php
/**
 * Módulo «Páginas con contraseña»: formulario de contraseña centrado y con los
 * colores de la web (variables de LWPR si el tema las tiene) en las páginas y
 * entradas protegidas.
 *
 * Sustituye al snippet CSS de WPCode «FC - Estilos para página password».
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Carga el CSS solo donde se pide la contraseña.
 */
function fcc_password_form_styles() {
	if ( ! is_singular() || ! post_password_required() ) {
		return;
	}

	wp_enqueue_style( 'fcc-password-form', FC_CORE_URL . 'modules/password-form/password-form.css', array(), FC_CORE_VERSION );
}
add_action( 'wp_enqueue_scripts', 'fcc_password_form_styles', 20 );
