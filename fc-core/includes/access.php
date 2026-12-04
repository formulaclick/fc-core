<?php
/**
 * Permisos por rol: qué áreas y registros de FC Core puede abrir cada rol.
 *
 * Los administradores (permiso de fcc_settings_capability()) abren siempre
 * todo. El resto de roles, nada, salvo lo que se marque en FC Core > Permisos,
 * que solo ven los administradores. Se guarda en la opción fcc_access:
 * sección => roles.
 *
 * Las secciones son las áreas de módulos (web, seguridad, emails…) y los
 * registros (registro-actividad, registro-emails…). Quien puede abrir un área
 * ve sus módulos en el catálogo, los enciende y apaga y cambia sus ajustes.
 *
 * Cada sección tiene su permiso virtual, fcc_section_{clave}. También vale
 * con la clave de una pestaña de ajustes (fcc_section_emails, fcc_section_legal)
 * o de un módulo (fcc_section_login-limit): se mira el área a la que
 * pertenecen. fcc_menu es tener alguna sección, fcc_areas_any (o
 * fcc_settings_any) alguna área y fcc_logs_any algún registro. Se usan con
 * current_user_can() como cualquier permiso de WordPress.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Grupo de opciones de FC Core > Permisos (solo administradores).
 */
const FC_CORE_ACCESS_TAB = 'permisos';

/**
 * Áreas que se pueden dar a otros roles: las que tienen algún módulo o alguna pestaña del tema.
 *
 * @return array Clave => nombre.
 */
function fcc_access_areas() {
	$out = array();

	foreach ( fcc_module_categories() as $key => $label ) {
		if ( fcc_category_modules( $key ) ) {
			$out[ $key ] = $label;
		}
	}

	return $out;
}

/**
 * Registros que se pueden dar a otros roles.
 *
 * @return array Clave => nombre.
 */
function fcc_access_logs() {
	$out = array();

	foreach ( fcc_log_tabs() as $key => $tab ) {
		$out[ $key ] = $tab['label'];
	}

	return $out;
}

/**
 * Todas las secciones: áreas y registros.
 *
 * @return array Clave => nombre.
 */
function fcc_access_sections() {
	return fcc_access_areas() + fcc_access_logs();
}

/**
 * Sección a la que pertenece una clave: un área, un registro, una pestaña de
 * ajustes (su área) o un módulo (su área).
 *
 * @param string $key Clave.
 * @return string
 */
function fcc_access_resolve( $key ) {
	if ( isset( fcc_module_categories()[ $key ] ) || 0 === strpos( $key, 'registro-' ) || FC_CORE_ACCESS_TAB === $key || '' === $key ) {
		return $key;
	}

	if ( 0 === strpos( $key, 'modulos-' ) ) {
		return substr( $key, 8 );
	}

	if ( FC_CORE_GENERAL_TAB === $key || isset( fcc_settings_tabs()[ $key ] ) ) {
		return fcc_settings_tab_area( $key );
	}

	if ( isset( fcc_modules()[ $key ] ) ) {
		return fcc_module_category( $key );
	}

	return $key;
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

	$section = fcc_access_resolve( $section );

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
		} elseif ( in_array( $cap, array( 'fcc_menu', 'fcc_areas_any', 'fcc_settings_any', 'fcc_logs_any' ), true ) ) {
			if ( 'fcc_menu' === $cap ) {
				$keys = array_keys( fcc_access_sections() );
			} elseif ( 'fcc_logs_any' === $cap ) {
				$keys = array_keys( fcc_access_logs() );
			} else {
				$keys = array_keys( fcc_access_areas() );
			}

			$ok = ! empty( $allcaps[ fcc_settings_capability() ] );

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
 * @param string $section Clave del área, del registro, de una pestaña o de un módulo.
 * @return string
 */
function fcc_section_capability( $section ) {
	return 'fcc_section_' . sanitize_key( $section );
}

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
}
add_action( 'fcc_register_settings', 'fcc_access_register_settings' );

/**
 * Pinta FC Core > Permisos.
 */
function fcc_access_render() {
	if ( ! current_user_can( fcc_settings_capability() ) ) {
		return;
	}

	$access = fcc_access_get();
	$roles  = fcc_access_roles();
	$groups = array(
		__( 'Áreas', 'fc-core' )     => fcc_access_areas(),
		__( 'Registros', 'fc-core' ) => fcc_access_logs(),
	);

	fcc_admin_header( __( 'Permisos', 'fc-core' ), __( 'Los administradores lo ven todo, y solo ellos entran aquí. El resto de roles no ve FC Core salvo lo que marques.', 'fc-core' ) );
	?>
	<form action="options.php" method="post" class="fcc-panel">
		<?php settings_fields( fcc_settings_page( FC_CORE_ACCESS_TAB ) ); ?>
		<input type="hidden" name="fcc_access[_]" value="">
		<div class="fcc-table-wrap">
			<table class="fcc-table fcc-access">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Sección', 'fc-core' ); ?></th>
						<?php foreach ( $roles as $label ) : ?>
							<th class="fcc-c"><?php echo esc_html( $label ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $groups as $group => $sections ) : ?>
						<?php if ( ! $sections ) {
continue; } ?>
						<tr class="fcc-access-group"><th colspan="<?php echo esc_attr( (string) ( count( $roles ) + 1 ) ); ?>"><?php echo esc_html( $group ); ?></th></tr>
						<?php foreach ( $sections as $section => $label ) : ?>
							<tr>
								<td>
									<strong><?php echo esc_html( $label ); ?></strong>
									<span class="fcc-muted"><?php echo esc_html( fcc_access_section_hint( $section ) ); ?></span>
								</td>
								<?php foreach ( array_keys( $roles ) as $role ) : ?>
									<td class="fcc-c">
										<input type="checkbox" name="fcc_access[<?php echo esc_attr( $section ); ?>][]" value="<?php echo esc_attr( $role ); ?>" <?php checked( ! empty( $access[ $section ] ) && in_array( $role, (array) $access[ $section ], true ) ); ?> aria-label="<?php echo esc_attr( sprintf( /* translators: 1: sección, 2: rol. */ __( '%1$s para %2$s', 'fc-core' ), $label, $roles[ $role ] ) ); ?>">
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<p class="fcc-muted"><?php esc_html_e( 'Quien puede abrir un área ve sus módulos, los enciende y apaga y cambia sus ajustes. En Inicio, cada rol ve solo lo de sus áreas y registros.', 'fc-core' ); ?></p>
		<?php submit_button(); ?>
	</form>
	<?php
	fcc_admin_footer();
}

/**
 * Qué incluye una sección, para la tabla de permisos.
 *
 * @param string $section Clave de la sección.
 * @return string
 */
function fcc_access_section_hint( $section ) {
	if ( ! isset( fcc_module_categories()[ $section ] ) ) {
		return '';
	}

	$names = array();

	foreach ( fcc_category_modules( $section ) as $module ) {
		$names[] = $module['label'];
	}

	if ( 'web' === $section ) {
		$names = array_merge( $names, array_values( fcc_settings_theme_tabs() ) );
	}

	return implode( ', ', $names );
}
