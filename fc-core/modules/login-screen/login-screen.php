<?php
/**
 * La pantalla de acceso (wp-login.php) sin aspecto de WordPress. Dos módulos
 * comparten este archivo:
 *
 * - login-design: pantalla partida al 50 %. A la derecha, el formulario con el
 *   nombre de la web; a la izquierda, un panel oscuro con textura, el nombre de la
 *   web (y su icono) en grande y, abajo, el aviso de que Formula Click lleva el
 *   mantenimiento («Sitio web mantenido por» y su logo, enlazado a su web); en el
 *   móvil solo queda el aviso, al pie. La
 *   pestaña del navegador dice «Acceder · Nombre de la web», sin «WordPress».
 * - login-logo: el icono de la web (Ajustes > Generales > Icono del sitio) o, si
 *   no hay, el logo del tema. Con login-design sale encima del nombre de la web;
 *   sin él, sustituye al logo de WordPress. En el ordenador, con login-design,
 *   solo sale en el panel izquierdo. Sin icono ni logo no cambia nada.
 * - login-language: sin el selector de idioma.
 *
 * Sustituye a los snippets de WPCode «Mostrar favicon como imagen en
 * wp-login.php» y «Deshabilitar selector de idiomas en wp-login.php».
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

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
 * Panel de mantenimiento técnico (va antes del formulario; en el móvil, al pie).
 */
function fcc_login_design_panel() {
	if ( fcc_login_is_interim() ) {
		return;
	}
	$image = fcc_module_active( 'login-logo' ) ? fcc_login_screen_image() : '';
	?>
	<aside class="fcc-login-brand">
		<div class="fcc-login-texture" aria-hidden="true"></div>
		<div class="fcc-login-site" aria-hidden="true">
			<?php if ( '' !== $image ) : ?>
				<img class="fcc-login-site-icon" src="<?php echo esc_url( $image ); ?>" alt="" width="96" height="96">
			<?php endif; ?>
			<span class="fcc-login-site-name"><?php echo esc_html( get_bloginfo( 'name', 'display' ) ); ?></span>
		</div>
		<div class="fcc-login-maint">
			<span><?php esc_html_e( 'Sitio web mantenido por', 'fc-core' ); ?></span>
			<a href="https://formulaclick.com/" target="_blank" rel="noopener"><img class="fcc-login-logo" src="<?php echo esc_url( FC_CORE_URL . 'modules/login-screen/logo-formula-click.svg' ); ?>" alt="<?php esc_attr_e( 'Formula Click', 'fc-core' ); ?>" width="218" height="28"></a>
		</div>
	</aside>
	<?php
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
 * Icono o logo de la web para la pantalla de acceso.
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
 * CSS del icono de la web: encima del nombre (con el diseño FC) o en lugar del
 * logo de WordPress.
 */
function fcc_login_screen_styles() {
	$url = fcc_login_screen_image();

	if ( '' === $url ) {
		return;
	}

	if ( fcc_module_active( 'login-design' ) ) {
		$css    = 'body.login:not(.interim-login) h1 a::before{content:"";display:block;width:72px;height:72px;margin-bottom:16px;background:url("%s") left center/contain no-repeat}';
		$handle = 'fcc-login-screen';
	} else {
		$css    = '.login h1 a{background-image:url("%s")!important;background-size:contain!important;background-position:center!important;background-repeat:no-repeat!important;width:100px!important;height:100px!important;display:block}';
		$handle = 'login';
	}

	wp_add_inline_style( $handle, sprintf( $css, esc_url( $url ) ) );
}

/**
 * El logo o el nombre de la web enlaza a la portada.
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
	add_filter( 'login_message', 'fcc_login_design_title' );
	add_filter( 'login_title', 'fcc_login_design_document_title', 10, 2 );
}

if ( fcc_module_active( 'login-design' ) || fcc_module_active( 'login-logo' ) ) {
	add_filter( 'login_headerurl', 'fcc_login_screen_url' );
	add_filter( 'login_headertext', 'fcc_login_screen_text' );
}

if ( fcc_module_active( 'login-logo' ) ) {
	add_action( 'login_enqueue_scripts', 'fcc_login_screen_styles', 20 );
}

if ( fcc_module_active( 'login-language' ) ) {
	add_filter( 'login_display_language_dropdown', '__return_false' );
}
