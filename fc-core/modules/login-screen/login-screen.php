<?php
/**
 * La pantalla de wp-login con la imagen de la web. Dos módulos comparten este
 * archivo:
 *
 * - login-logo: en lugar del logo de WordPress, el icono de la web (Ajustes > Generales >
 *   Icono del sitio) o, si no hay, el logo del tema. Sin ninguno de los dos, se
 *   queda el de WordPress.
 *   El logo enlaza a la web y lleva su nombre.
 * - login-language: sin el selector de idioma.
 *
 * Sustituye a los snippets de WPCode «Mostrar favicon como imagen en
 * wp-login.php» y «Deshabilitar selector de idiomas en wp-login.php».
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Imagen para la pantalla de acceso.
 *
 * @return string URL o cadena vacía.
 */
function fcc_login_screen_image() {
	$url = get_site_icon_url( 256 );

	if ( ! $url ) {
		$logo = (int) get_theme_mod( 'custom_logo' );
		$url  = $logo ? (string) wp_get_attachment_image_url( $logo, 'medium' ) : '';
	}

	/**
	 * Imagen de la pantalla de acceso.
	 *
	 * @param string $url URL del icono del sitio o del logo del tema.
	 */
	return (string) apply_filters( 'fcc_login_screen_image', $url );
}

/**
 * CSS de la imagen.
 */
function fcc_login_screen_styles() {
	$url = fcc_login_screen_image();

	if ( '' === $url ) {
		return;
	}

	wp_add_inline_style(
		'login',
		sprintf(
			'.login h1 a{background-image:url("%s")!important;background-size:contain!important;background-position:center!important;background-repeat:no-repeat!important;width:100px!important;height:100px!important;display:block}',
			esc_url( $url )
		)
	);
}

/**
 * El logo enlaza a la web.
 *
 * @return string
 */
function fcc_login_screen_url() {
	return home_url( '/' );
}

/**
 * Texto del logo: el nombre de la web.
 *
 * @return string
 */
function fcc_login_screen_text() {
	return get_bloginfo( 'name', 'display' );
}

if ( fcc_module_active( 'login-logo' ) ) {
	add_action( 'login_enqueue_scripts', 'fcc_login_screen_styles' );
	add_filter( 'login_headerurl', 'fcc_login_screen_url' );
	add_filter( 'login_headertext', 'fcc_login_screen_text' );
}

if ( fcc_module_active( 'login-language' ) ) {
	add_filter( 'login_display_language_dropdown', '__return_false' );
}
