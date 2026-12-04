<?php
/**
 * Permisos por rol: qué pestañas y registros de FC Core puede abrir cada rol.
 *
 * Los administradores (permiso de fcc_settings_capability()) abren siempre
 * todo. El resto de roles, nada, salvo lo que se marque en la pestaña
 * «Permisos», que solo ven los administradores. Se guarda en la opción
 * fcc_access: sección => roles.
 *
 * Cada sección tiene su permiso virtual, fcc_section_{clave} (las pestañas por
 * su clave; los registros, activity-log y mail-log). fcc_menu es tener alguna
 * sección y fcc_settings_any, alguna pestaña de ajustes. Se usan con
 * current_user_can() como cualquier permiso de WordPress.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pestaña de permisos (solo administradores).
 */
const FC_CORE_ACCESS_TAB = 'permisos';

/**
 * Pantallas de FC Core que no son pestañas (los registros).
 *
 * @return array Clave => nombre.
 */
function fcc_access_pages() {
	$pages = array();

	if ( fcc_module_active( 'activity-log' ) ) {
		$pages['activity-log'] = __( 'Registro de actividad', 'fc-core' );
	}

	if ( fcc_module_active( 'mail-log' ) ) {
		$pages['mail-log'] = __( 'Registro de emails', 'fc-core' );
	}

	return $pages;
}

/**
 * Secciones que se pueden dar a otros roles: las pestañas (menos «Permisos») y los registros.
 *
 * @return array Clave => nombre.
 */
function fcc_access_sections() {
	$tabs = fcc_settings_tabs();

	unset( $tabs[ FC_CORE_ACCESS_TAB ] );

	return $tabs + fcc_access_pages();
}

/**
 * Roles que se pueden configurar (todos menos el administrador).
 *
 * @return array Clave => nombre.
 */
function fcc_access_roles() {
	$roles = wp_roles()->get_names();

	unset( $roles['administrator'] );

	return array_map( 'translate_user_role', $roles );
}

/**
 * Permisos guardados.
 *
 * @return array Sección => roles.
 */
function fcc_access_get() {
	$value = get_option( 'fcc_access', array() );

	return is_array( $value ) ? $value : array();
}

/**
 * ¿Tienen estos permisos acceso a la sección?
 *
 * @param string  $section Clave de la sección.
 * @param array   $allcaps Permisos del usuario.
 * @param WP_User $user    Usuario.
 * @return bool
 */
function fcc_access_allows( $section, $allcaps, $user ) {
	if ( ! empty( $allcaps[ fcc_settings_capability() ] ) ) {
		return true;
	}

	if ( FC_CORE_ACCESS_TAB === $section || '' === $section ) {
		return false;
	}

	$access = fcc_access_get();

	return ! empty( $access[ $section ] ) && array_intersect( (array) $user->roles, (array) $access[ $section ] );
}

/**
 * Da los permisos virtuales de FC Core.
 *
 * @param array   $allcaps Permisos del usuario.
 * @param array   $caps    Permisos que se piden.
 * @param array   $args    Argumentos (el primero, el permiso consultado).
 * @param WP_User $user    Usuario.
 * @return array
 */
function fcc_access_user_has_cap( $allcaps, $caps, $args, $user ) {
	foreach ( (array) $caps as $cap ) {
		if ( ! is_string( $cap ) ) {
			continue;
		}

		if ( 0 === strpos( $cap, 'fcc_section_' ) ) {
			$allcaps[ $cap ] = fcc_access_allows( substr( $cap, 12 ), $allcaps, $user );
		} elseif ( 'fcc_menu' === $cap || 'fcc_settings_any' === $cap ) {
			$keys = 'fcc_menu' === $cap ? array_keys( fcc_access_sections() ) : array_keys( array_diff_key( fcc_settings_tabs(), array( FC_CORE_ACCESS_TAB => '' ) ) );
			$ok   = ! empty( $allcaps[ fcc_settings_capability() ] );

			foreach ( $keys as $key ) {
				if ( $ok ) {
					break;
				}

				$ok = fcc_access_allows( (string) $key, $allcaps, $user );
			}

			$allcaps[ $cap ] = $ok;
		}
	}

	return $allcaps;
}
add_filter( 'user_has_cap', 'fcc_access_user_has_cap', 10, 4 );

/**
 * Permiso de una sección, para current_user_can().
 *
 * @param string $section Clave de la pestaña o del registro.
 * @return string
 */
function fcc_section_capability( $section ) {
	return 'fcc_section_' . sanitize_key( $section );
}

/**
 * Pestaña «Permisos».
 *
 * @param array $tabs Pestañas.
 * @return array
 */
function fcc_access_settings_tab( $tabs ) {
	$tabs[ FC_CORE_ACCESS_TAB ] = __( 'Permisos', 'fc-core' );

	return $tabs;
}
add_filter( 'fcc_settings_tabs', 'fcc_access_settings_tab', 100 );

/**
 * Limpia los permisos: solo secciones y roles que existen.
 *
 * @param mixed $value Datos del formulario.
 * @return array
 */
function fcc_access_sanitize( $value ) {
	$value    = is_array( $value ) ? $value : array();
	$sections = fcc_access_sections();
	$roles    = fcc_access_roles();
	$out      = array();

	foreach ( $value as $section => $list ) {
		$section = sanitize_key( $section );

		if ( ! isset( $sections[ $section ] ) ) {
			continue;
		}

		$list = array_values( array_intersect( array_map( 'sanitize_key', (array) $list ), array_keys( $roles ) ) );

		if ( $list ) {
			$out[ $section ] = $list;
		}
	}

	return $out;
}

/**
 * Registra la opción y la tabla de la pestaña.
 */
function fcc_access_register_settings() {
	$page = fcc_settings_page( FC_CORE_ACCESS_TAB );

	register_setting(
		$page,
		'fcc_access',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'fcc_access_sanitize',
			'default'           => array(),
		)
	);

	add_settings_section(
		'fcc_access',
		__( 'Qué puede abrir cada rol', 'fc-core' ),
		'fcc_access_section_intro',
		$page
	);

	add_settings_field( 'fcc_access', __( 'Secciones', 'fc-core' ), 'fcc_access_field', $page, 'fcc_access' );
}
add_action( 'fcc_register_settings', 'fcc_access_register_settings' );

/**
 * Explicación de la pestaña.
 */
function fcc_access_section_intro() {
	echo '<p>' . esc_html__( 'Los administradores abren siempre todo, y solo ellos ven esta pestaña. El resto de roles no ve FC Core salvo las secciones que marques aquí. Quien puede abrir una pestaña puede cambiar y guardar lo que hay en ella.', 'fc-core' ) . '</p>';
}

/**
 * Tabla de secciones y roles.
 */
function fcc_access_field() {
	$access   = fcc_access_get();
	$roles    = fcc_access_roles();
	$sections = fcc_access_sections();

	echo '<input type="hidden" name="fcc_access[_]" value="">';
	echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>' . esc_html__( 'Sección', 'fc-core' ) . '</th>';

	foreach ( $roles as $label ) {
		echo '<th style="text-align:center">' . esc_html( $label ) . '</th>';
	}

	echo '</tr></thead><tbody>';

	foreach ( $sections as $section => $label ) {
		echo '<tr><td>' . esc_html( $label ) . '</td>';

		foreach ( array_keys( $roles ) as $role ) {
			$on = ! empty( $access[ $section ] ) && in_array( $role, (array) $access[ $section ], true );

			printf(
				'<td style="text-align:center"><input type="checkbox" name="fcc_access[%1$s][]" value="%2$s" %3$s aria-label="%4$s"></td>',
				esc_attr( $section ),
				esc_attr( $role ),
				checked( $on, true, false ),
				/* translators: 1: sección, 2: rol. */
				esc_attr( sprintf( __( '%1$s para %2$s', 'fc-core' ), $label, $roles[ $role ] ) )
			);
		}

		echo '</tr>';
	}

	echo '</tbody></table>';
}
