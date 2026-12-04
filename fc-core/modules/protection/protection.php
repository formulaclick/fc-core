<?php
/**
 * Módulos de protección que no necesitan ajustes:
 *
 * - «Sin editor de archivos» (no-file-edit): quita los editores de temas y de
 *   plugins del escritorio, como DISALLOW_FILE_EDIT.
 * - «Cabeceras de seguridad» (security-headers): nosniff, SAMEORIGIN,
 *   Referrer-Policy y Permissions-Policy en la web, el escritorio y el acceso.
 * - «HSTS» (hsts): obliga al navegador a usar siempre HTTPS durante un año.
 *
 * Este archivo se carga si está encendido cualquiera de los tres; cada parte
 * mira si su módulo lo está.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sin editor de archivos: nadie tiene los permisos edit_themes, edit_plugins ni edit_files.
 *
 * @param string[] $caps Permisos que se piden.
 * @param string   $cap  Permiso consultado.
 * @return string[]
 */
function fcc_no_file_edit_caps( $caps, $cap ) {
	if ( in_array( $cap, array( 'edit_themes', 'edit_plugins', 'edit_files' ), true ) ) {
		return array( 'do_not_allow' );
	}

	return $caps;
}

if ( fcc_module_active( 'no-file-edit' ) ) {
	add_filter( 'map_meta_cap', 'fcc_no_file_edit_caps', 10, 2 );
}

/**
 * Cabeceras de seguridad que se envían.
 *
 * @return array Nombre => valor.
 */
function fcc_security_headers() {
	$headers = array();

	if ( fcc_module_active( 'security-headers' ) ) {
		$headers = array(
			'X-Content-Type-Options' => 'nosniff',
			'X-Frame-Options'        => 'SAMEORIGIN',
			'Referrer-Policy'        => 'strict-origin-when-cross-origin',
			'Permissions-Policy'     => 'camera=(), microphone=(), geolocation=(self)',
		);
	}

	if ( fcc_module_active( 'hsts' ) && is_ssl() ) {
		$headers['Strict-Transport-Security'] = 'max-age=31536000';
	}

	/**
	 * Cabeceras de seguridad. Una web que, por ejemplo, use la cámara, cambia
	 * aquí Permissions-Policy; con un valor vacío, la cabecera no se envía.
	 *
	 * @param array $headers Nombre => valor.
	 */
	return (array) apply_filters( 'fcc_security_headers', $headers );
}

/**
 * Envía las cabeceras.
 */
function fcc_security_headers_send() {
	if ( headers_sent() ) {
		return;
	}

	foreach ( fcc_security_headers() as $name => $value ) {
		if ( '' !== (string) $value ) {
			header( sanitize_text_field( $name ) . ': ' . sanitize_text_field( $value ) );
		}
	}
}

add_action( 'send_headers', 'fcc_security_headers_send' );
add_action( 'admin_init', 'fcc_security_headers_send' );
add_action( 'login_init', 'fcc_security_headers_send' );
