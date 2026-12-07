<?php
/**
 * Módulo «Actualizaciones solo para Formula Click»: en el escritorio, solo el
 * administrador principal de FC Core > Permisos, el usuario 1 si no se ha elegido (o los del filtro fcc_updates_owner_ids) ve y hace actualizaciones
 * e instala plugins o temas. Al resto no le salen avisos, contadores ni el menú
 * Actualizaciones.
 *
 * Solo actúa en el escritorio (y en la barra de administración de la web): la
 * API REST, cron y los conectores (MCP, Modular) siguen como siempre.
 *
 * Sustituye al snippet de WPCode «Deshabilitar actualizaciones y notices
 * excepto user #1».
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿Es el usuario actual de los que gestionan las actualizaciones?
 *
 * @param int $user_id Usuario (por defecto, el actual).
 * @return bool
 */
function fcc_updates_is_owner( $user_id = 0 ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();

	/**
	 * Usuarios que ven y hacen las actualizaciones.
	 *
	 * @param int[] $ids Por defecto, el usuario 1.
	 */
	$owners = array_map( 'intval', (array) apply_filters( 'fcc_updates_owner_ids', array( function_exists( 'fcc_access_owner_id' ) ? fcc_access_owner_id() : 1 ) ) );

	return in_array( $user_id, $owners, true );
}

/**
 * Quita los permisos de actualizar e instalar a los demás usuarios.
 *
 * @param array   $allcaps Permisos del usuario.
 * @param array   $caps    Permisos pedidos.
 * @param array   $args    Argumentos.
 * @param WP_User $user    Usuario.
 * @return array
 */
function fcc_updates_strip_caps( $allcaps, $caps, $args, $user ) {
	if ( ! $user instanceof WP_User || fcc_updates_is_owner( $user->ID ) ) {
		return $allcaps;
	}

	foreach ( array( 'update_core', 'update_plugins', 'update_themes', 'install_plugins', 'install_themes', 'upload_plugins', 'upload_themes', 'manage_network_updates' ) as $cap ) {
		if ( isset( $allcaps[ $cap ] ) ) {
			$allcaps[ $cap ] = false;
		}
	}

	return $allcaps;
}

/**
 * Contadores de actualizaciones a cero.
 *
 * @param array $data Datos de actualizaciones.
 * @return array
 */
function fcc_updates_zero_counts( $data ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}

	$data['counts'] = array(
		'plugins'   => 0,
		'themes'    => 0,
		'wordpress' => 0,
		'translations' => 0,
		'total'     => 0,
	);
	$data['title']  = '';

	return $data;
}

/**
 * Sin el botón de actualizaciones en la barra de administración.
 *
 * @param WP_Admin_Bar $bar Barra.
 */
function fcc_updates_admin_bar( $bar ) {
	if ( is_object( $bar ) ) {
		$bar->remove_node( 'updates' );
	}
}

/**
 * Sin Escritorio > Actualizaciones.
 */
function fcc_updates_submenu() {
	remove_submenu_page( 'index.php', 'update-core.php' );
}

/**
 * «Sin actualizaciones» en esta petición: lee los transients vacíos.
 *
 * @param mixed $value Valor del transient.
 * @return mixed
 */
function fcc_updates_empty( $value ) {
	$filter = current_filter();
	$obj    = is_object( $value ) ? clone $value : new stdClass();

	if ( false !== strpos( $filter, 'core' ) ) {
		$obj->updates = array();
		return $obj;
	}

	$obj->response     = array();
	$obj->translations = array();

	return $obj;
}

/**
 * Sin acceso directo a update-core.php.
 */
function fcc_updates_block_page() {
	if ( ! fcc_updates_is_owner() ) {
		wp_die( esc_html__( 'No tienes permisos para ver esta página.', 'fc-core' ), 403 );
	}
}

/**
 * Engancha todo para los usuarios que no gestionan actualizaciones.
 */
function fcc_updates_init() {
	if ( ! is_user_logged_in() || fcc_updates_is_owner() ) {
		return;
	}

	// Barra de administración, también en la web.
	add_action( 'admin_bar_menu', 'fcc_updates_admin_bar', 100 );

	if ( ! is_admin() ) {
		return;
	}

	add_filter( 'user_has_cap', 'fcc_updates_strip_caps', 999, 4 );
	remove_action( 'admin_notices', 'update_nag', 3 );
	remove_action( 'network_admin_notices', 'update_nag', 3 );
	add_filter( 'wp_get_update_data', 'fcc_updates_zero_counts', 0 );
	add_action( 'admin_menu', 'fcc_updates_submenu', 1 );
	add_action( 'network_admin_menu', 'fcc_updates_submenu', 1 );
	add_action( 'load-update-core.php', 'fcc_updates_block_page' );
	add_filter( 'update_footer', '__return_empty_string', 999 );

	foreach ( array( 'update_plugins', 'update_themes', 'update_core' ) as $transient ) {
		add_filter( 'site_transient_' . $transient, 'fcc_updates_empty', 999 );
	}
}
add_action( 'init', 'fcc_updates_init', 0 );
