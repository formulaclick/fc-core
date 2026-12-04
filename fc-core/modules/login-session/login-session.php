<?php
/**
 * Sesión larga: al entrar con «Recuérdame», la sesión dura un año en lugar de
 * 14 días. Pensado para webs en las que solo entra Formula Click.
 *
 * Sustituye al snippet de WPCode «FC - Establecer expiración de cookie de login
 * a 1 año». El snippet devolvía un año siempre, y eso solo servía a medias:
 *
 * - Con «Recuérdame» marcado funcionaba.
 * - Sin marcarlo, WordPress guarda la cookie solo hasta cerrar el navegador
 *   (eso no lo cambia el filtro), pero la sesión quedaba válida un año en el
 *   servidor sin necesidad.
 *
 * Aquí solo se alarga la sesión con «Recuérdame», y la casilla sale marcada de
 * serie en la pantalla de acceso (se puede desmarcar).
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Duración de la sesión.
 *
 * @param int  $length   Segundos que propone WordPress.
 * @param int  $user_id  Usuario.
 * @param bool $remember Si se marcó «Recuérdame».
 * @return int
 */
function fcc_login_session_length( $length, $user_id, $remember ) {
	if ( ! $remember ) {
		return $length;
	}

	/**
	 * Duración de la sesión con «Recuérdame».
	 *
	 * @param int $seconds Un año.
	 * @param int $user_id Usuario.
	 */
	return (int) apply_filters( 'fcc_login_session_length', YEAR_IN_SECONDS, $user_id );
}

/**
 * «Recuérdame» marcado de serie en la pantalla de acceso.
 */
function fcc_login_session_remember_checked() {
	echo '<script>(function(){var c=document.getElementById("rememberme");if(c){c.checked=true;}})();</script>';
}

if ( fcc_module_active( 'login-session' ) ) {
	add_filter( 'auth_cookie_expiration', 'fcc_login_session_length', 10, 3 );
	add_action( 'login_footer', 'fcc_login_session_remember_checked' );
}
