<?php
/**
 * Doble autenticación obligatoria para administradores. Necesita el módulo
 * «Doble autenticación».
 *
 * Un administrador que no la tiene entra, pero el escritorio le lleva siempre a su
 * perfil hasta que la activa, y después no se la puede quitar él mismo (otro
 * administrador sí, si pierde el móvil). No afecta a la API REST, el MCP, AJAX,
 * cron ni a las contraseñas de aplicación.
 *
 * Emergencia: define( 'FC_CORE_2FA_OPTIONAL', true ) en wp-config.php la deja en
 * voluntaria.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿Tiene que tener este usuario la doble autenticación?
 *
 * @param int $user_id Usuario.
 * @return bool
 */
function fcc_2fa_is_required( $user_id ) {
	if ( ! function_exists( 'fcc_2fa_method' ) || ( defined( 'FC_CORE_2FA_OPTIONAL' ) && FC_CORE_2FA_OPTIONAL ) ) {
		return false;
	}

	/**
	 * Permiso que obliga a tener la doble autenticación.
	 *
	 * @param string $capability Administradores por defecto.
	 */
	$capability = (string) apply_filters( 'fcc_2fa_required_capability', 'manage_options' );

	return $user_id && user_can( $user_id, $capability );
}

/**
 * Lleva al perfil a quien le falta. Solo al abrir pantallas (GET), para no perder
 * un formulario a medias.
 */
function fcc_2fa_required_redirect() {
	global $pagenow;

	$method  = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'get';
	$user_id = get_current_user_id();

	if ( wp_doing_ajax() || 'get' !== $method || in_array( $pagenow, array( 'profile.php', 'admin-post.php' ), true ) ) {
		return;
	}

	if ( ! fcc_2fa_is_required( $user_id ) || '' !== fcc_2fa_method( $user_id ) ) {
		return;
	}

	wp_safe_redirect( admin_url( 'profile.php#fcc-2fa' ) );
	exit;
}

/**
 * Aviso en el perfil mientras falta.
 */
function fcc_2fa_required_notice() {
	global $pagenow;

	$user_id = get_current_user_id();

	if ( 'profile.php' !== $pagenow || ! fcc_2fa_is_required( $user_id ) || '' !== fcc_2fa_method( $user_id ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p>%s <a href="#fcc-2fa">%s</a></p></div>',
		esc_html__( 'En esta web los administradores tienen que usar la doble autenticación. Actívala para seguir usando el escritorio.', 'fc-core' ),
		esc_html__( 'Ir a la doble autenticación', 'fc-core' )
	);
}

/**
 * Nadie obligado se la puede quitar a sí mismo. Va antes de fcc_2fa_profile_save().
 *
 * @param WP_Error $errors Errores del perfil.
 * @param bool     $update Si es una actualización.
 * @param stdClass $user   Datos del usuario.
 */
function fcc_2fa_required_save( $errors, $update, $user ) {
	if ( ! $update || empty( $user->ID ) || get_current_user_id() !== (int) $user->ID || ! isset( $_POST['fcc_2fa_method'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WordPress ya ha comprobado el del perfil.
		return;
	}

	if ( '' !== sanitize_key( wp_unslash( $_POST['fcc_2fa_method'] ) ) || '' === fcc_2fa_method( (int) $user->ID ) || ! fcc_2fa_is_required( (int) $user->ID ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}

	remove_action( 'user_profile_update_errors', 'fcc_2fa_profile_save', 10 );
	$errors->add( 'fcc_2fa_required', __( '<strong>Doble autenticación</strong>: es obligatoria para los administradores de esta web. Puedes cambiar de método, pero no quitarla.', 'fc-core' ) );
}

/**
 * Administradores que no la tienen.
 *
 * @return int
 */
function fcc_2fa_required_missing() {
	$missing = 0;

	foreach ( get_users( array( 'role' => 'administrator', 'fields' => 'ID' ) ) as $id ) {
		$missing += '' === fcc_2fa_method( (int) $id ) ? 1 : 0;
	}

	return $missing;
}

/**
 * Línea de estado.
 *
 * @return string
 */
function fcc_2fa_required_status() {
	if ( ! function_exists( 'fcc_2fa_method' ) ) {
		return '';
	}

	$missing = fcc_2fa_required_missing();

	return $missing
		/* translators: %d: número de administradores. */
		? sprintf( _n( '%d administrador aún no la tiene.', '%d administradores aún no la tienen.', $missing, 'fc-core' ), $missing )
		: __( 'Todos los administradores la tienen.', 'fc-core' );
}

/**
 * Avisos: falta el módulo principal o está anulado en wp-config.php.
 *
 * @return string
 */
function fcc_2fa_required_alert() {
	if ( ! function_exists( 'fcc_2fa_method' ) ) {
		return esc_html__( 'No hace nada hasta que enciendas también «Doble autenticación».', 'fc-core' );
	}

	return defined( 'FC_CORE_2FA_OPTIONAL' ) && FC_CORE_2FA_OPTIONAL ? esc_html__( 'Anulado por FC_CORE_2FA_OPTIONAL en wp-config.php.', 'fc-core' ) : '';
}

add_action( 'admin_init', 'fcc_2fa_required_redirect', 1 );
add_action( 'admin_notices', 'fcc_2fa_required_notice' );
add_action( 'user_profile_update_errors', 'fcc_2fa_required_save', 5, 3 );
