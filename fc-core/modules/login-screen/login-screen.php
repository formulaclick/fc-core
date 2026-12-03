<?php
/**
 * La pantalla de acceso (wp-login.php) sin aspecto de WordPress. Dos módulos
 * comparten este archivo:
 *
 * - login-design: pantalla partida. A la izquierda, el panel de Formula Click
 *   (logo y email de soporte); a la derecha, el formulario con el nombre de la
 *   web. En el móvil, el logo va en una franja arriba y el soporte abajo. La
 *   pestaña del navegador dice «Acceder · Nombre de la web», sin «WordPress».
 * - login-language: sin el selector de idioma.
 *
 * Sustituye a los snippets de WPCode «Mostrar favicon como imagen en
 * wp-login.php» y «Deshabilitar selector de idiomas en wp-login.php».
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Email de soporte que sale en la pantalla de acceso.
 *
 * @return string Email válido o cadena vacía (sin email no sale el aviso).
 */
function fcc_login_support_email() {
	/**
	 * Email de soporte de la pantalla de acceso.
	 *
	 * @param string $email Por defecto, info@formulaclick.com.
	 */
	$email = (string) apply_filters( 'fcc_login_support_email', 'info@formulaclick.com' );

	return is_email( $email ) ? $email : '';
}

/**
 * ¿Es la ventana de acceso que se abre dentro del escritorio cuando caduca la
 * sesión? Ahí no se pinta el panel.
 *
 * @return bool
 */
function fcc_login_is_interim() {
	return ! empty( $GLOBALS['interim_login'] );
}

/**
 * Hoja de estilos.
 */
function fcc_login_design_styles() {
	wp_enqueue_style(
		'fcc-login-screen',
		FC_CORE_URL . 'modules/login-screen/login-screen.css',
		array( 'login' ),
		FC_CORE_VERSION
	);
}

/**
 * Aviso de soporte.
 *
 * @param string $css_class Clase del bloque.
 */
function fcc_login_support_html( $css_class ) {
	$email = fcc_login_support_email();

	if ( '' === $email ) {
		return;
	}

	printf(
		'<p class="%1$s">%2$s <a href="mailto:%3$s">%4$s</a></p>',
		esc_attr( $css_class ),
		esc_html__( '¿Necesitas soporte para entrar?', 'fc-core' ),
		esc_attr( antispambot( $email ) ),
		esc_html( antispambot( $email ) )
	);
}

/**
 * Panel de Formula Click (va antes del formulario).
 */
function fcc_login_design_panel() {
	if ( fcc_login_is_interim() ) {
		return;
	}
	?>
	<aside class="fcc-login-brand">
		<img class="fcc-login-logo" src="<?php echo esc_url( FC_CORE_URL . 'modules/login-screen/logo-formula-click.svg' ); ?>" alt="<?php esc_attr_e( 'Formula Click', 'fc-core' ); ?>" width="218" height="28">
		<?php fcc_login_support_html( 'fcc-login-support' ); ?>
	</aside>
	<?php
}

/**
 * Aviso de soporte al pie, para el móvil.
 */
function fcc_login_design_footer() {
	if ( ! fcc_login_is_interim() ) {
		fcc_login_support_html( 'fcc-login-support fcc-login-support-mobile' );
	}
}

/**
 * Título «Accede a tu web» encima del formulario de acceso.
 *
 * @param string $message Mensajes de wp-login.
 * @return string
 */
function fcc_login_design_title( $message ) {
	$action = isset( $GLOBALS['action'] ) ? (string) $GLOBALS['action'] : 'login';

	if ( 'login' !== $action || fcc_login_is_interim() ) {
		return $message;
	}

	return '<p class="fcc-login-title">' . esc_html__( 'Accede a tu web', 'fc-core' ) . '</p>' . $message;
}

/**
 * Pestaña del navegador sin «WordPress»: «Acceder · Nombre de la web».
 *
 * @param string $login_title Título completo.
 * @param string $title       Título de la acción (Acceder, Contraseña olvidada…).
 * @return string
 */
function fcc_login_design_document_title( $login_title, $title ) {
	$site = get_bloginfo( 'name', 'display' );

	return '' !== (string) $title ? $title . ' &middot; ' . $site : $site;
}

/**
 * El nombre de la web, encima del título, enlaza a la portada.
 *
 * @return string
 */
function fcc_login_screen_url() {
	return home_url( '/' );
}

/**
 * Texto del enlace: el nombre de la web.
 *
 * @return string
 */
function fcc_login_screen_text() {
	return get_bloginfo( 'name', 'display' );
}

if ( fcc_module_active( 'login-design' ) ) {
	add_action( 'login_enqueue_scripts', 'fcc_login_design_styles' );
	add_action( 'login_header', 'fcc_login_design_panel' );
	add_action( 'login_footer', 'fcc_login_design_footer' );
	add_filter( 'login_message', 'fcc_login_design_title' );
	add_filter( 'login_title', 'fcc_login_design_document_title', 10, 2 );
	add_filter( 'login_headerurl', 'fcc_login_screen_url' );
	add_filter( 'login_headertext', 'fcc_login_screen_text' );
}

if ( fcc_module_active( 'login-language' ) ) {
	add_filter( 'login_display_language_dropdown', '__return_false' );
}
