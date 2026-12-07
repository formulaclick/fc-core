<?php
/**
 * Permisos: quién ve FC Core. Se elige en FC Core > Permisos, con tres niveles
 * (opción fcc_access_level):
 *
 * - owner: solo el administrador principal (opción fcc_access_owner, el
 *   usuario 1 si no se ha elegido; en multisitio, también los superadministradores).
 *   Si ese usuario ya no es administrador, vale como «admins» para no dejar
 *   la web sin nadie que entre.
 * - admins (de serie): todos los administradores.
 * - editors: los administradores y los editores.
 *
 * Quien ve FC Core lo ve entero: áreas de módulos, registros y ajustes. La
 * pantalla Permisos y «Restablecer los de serie» son solo para administradores
 * con acceso (permiso virtual fcc_manage): un editor nunca cambia quién entra.
 *
 * Se mantienen los permisos virtuales de siempre para que el resto del plugin
 * no cambie: fcc_section_{clave} (un área, registro, pestaña o módulo),
 * fcc_menu, fcc_areas_any, fcc_settings_any y fcc_logs_any. Con este modelo
 * todos dicen lo mismo: si el usuario ve FC Core.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Grupo de opciones de FC Core > Permisos.
 */
const FC_CORE_ACCESS_TAB = 'permisos';

/**
 * Niveles de acceso.
 *
 * @return array Clave => nombre.
 */
function fcc_access_levels() {
	return array(
		'owner'   => __( 'Solo el administrador principal', 'fc-core' ),
		'admins'  => __( 'Todos los administradores', 'fc-core' ),
		'editors' => __( 'Administradores y editores', 'fc-core' ),
	);
}

/**
 * Nivel de acceso elegido.
 *
 * @return string owner, admins o editors.
 */
function fcc_access_level() {
	$level = (string) get_option( 'fcc_access_level', 'admins' );

	return isset( fcc_access_levels()[ $level ] ) ? $level : 'admins';
}

/**
 * ID del administrador principal: el elegido o, si no hay, el usuario 1.
 *
 * @return int
 */
function fcc_access_owner_id() {
	$id = (int) get_option( 'fcc_access_owner', 0 );

	return $id > 0 ? $id : 1;
}

/**
 * ¿El administrador principal sigue siendo administrador?
 *
 * @return bool
 */
function fcc_access_owner_valid() {
	return user_can( fcc_access_owner_id(), fcc_settings_capability() );
}

/**
 * ¿Ve este usuario FC Core?
 *
 * @param array   $allcaps Permisos del usuario.
 * @param WP_User $user    Usuario.
 * @return bool
 */
function fcc_access_user_allowed( $allcaps, $user ) {
	$admin = ! empty( $allcaps[ fcc_settings_capability() ] );

	switch ( fcc_access_level() ) {
		case 'owner':
			if ( ! $admin ) {
				return false;
			}

			// Comprobar el usuario principal desde aquí llamaría otra vez a este filtro: se mira su rol.
			$owner = get_userdata( fcc_access_owner_id() );
			$valid = $owner && ( in_array( 'administrator', (array) $owner->roles, true ) || ( is_multisite() && is_super_admin( $owner->ID ) ) );

			return ! $valid || (int) $user->ID === (int) $owner->ID || ( is_multisite() && is_super_admin( $user->ID ) );

		case 'editors':
			return $admin || in_array( 'editor', (array) $user->roles, true );

		default:
			return $admin;
	}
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
	if ( ! fcc_access_user_allowed( $allcaps, $user ) ) {
		return false;
	}

	// La pantalla Permisos, solo para administradores.
	if ( FC_CORE_ACCESS_TAB === fcc_access_resolve( $section ) ) {
		return ! empty( $allcaps[ fcc_settings_capability() ] );
	}

	return true;
}

/**
 * Sección a la que pertenece una clave (se conserva para quien la use).
 *
 * @param string $key Clave.
 * @return string
 */
function fcc_access_resolve( $key ) {
	if ( 0 === strpos( $key, 'modulos-' ) ) {
		return substr( $key, 8 );
	}

	return $key;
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
		} elseif ( 'fcc_manage' === $cap ) {
			$allcaps[ $cap ] = fcc_access_allows( FC_CORE_ACCESS_TAB, $allcaps, $user );
		} elseif ( in_array( $cap, array( 'fcc_menu', 'fcc_areas_any', 'fcc_settings_any', 'fcc_logs_any' ), true ) ) {
			$allcaps[ $cap ] = fcc_access_user_allowed( $allcaps, $user );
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
 * Administradores, para elegir el principal.
 *
 * @return WP_User[]
 */
function fcc_access_admins() {
	return get_users(
		array(
			'role'    => 'administrator',
			'orderby' => 'ID',
			'fields'  => array( 'ID', 'user_login', 'display_name' ),
		)
	);
}

/**
 * Limpia el nivel.
 *
 * @param mixed $value Valor del formulario.
 * @return string
 */
function fcc_access_sanitize_level( $value ) {
	$value = sanitize_key( (string) $value );

	return isset( fcc_access_levels()[ $value ] ) ? $value : 'admins';
}

/**
 * Limpia el administrador principal: tiene que ser administrador.
 *
 * @param mixed $value ID.
 * @return int
 */
function fcc_access_sanitize_owner( $value ) {
	$id = absint( $value );

	return $id && user_can( $id, fcc_settings_capability() ) ? $id : get_current_user_id();
}

/**
 * Registra las opciones.
 */
function fcc_access_register_settings() {
	$page = fcc_settings_page( FC_CORE_ACCESS_TAB );

	register_setting(
		$page,
		'fcc_access_level',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'fcc_access_sanitize_level',
			'default'           => 'admins',
		)
	);

	register_setting(
		$page,
		'fcc_access_owner',
		array(
			'type'              => 'integer',
			'sanitize_callback' => 'fcc_access_sanitize_owner',
			'default'           => 0,
		)
	);
}
add_action( 'fcc_register_settings', 'fcc_access_register_settings' );

/**
 * Pinta FC Core > Permisos.
 */
function fcc_access_render() {
	if ( ! current_user_can( 'fcc_manage' ) ) {
		return;
	}

	$level = fcc_access_level();
	$owner = fcc_access_owner_id();

	fcc_admin_header( __( 'Permisos', 'fc-core' ), __( 'Quién ve FC Core en esta web. Quien entra lo ve entero; esta pantalla, solo los administradores con acceso.', 'fc-core' ) );
	?>
	<form action="options.php" method="post" class="fcc-panel fcc-access">
		<?php settings_fields( fcc_settings_page( FC_CORE_ACCESS_TAB ) ); ?>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Quién ve FC Core', 'fc-core' ); ?></legend>
			<?php foreach ( fcc_access_levels() as $key => $label ) : ?>
				<p>
					<label>
						<input type="radio" name="fcc_access_level" value="<?php echo esc_attr( $key ); ?>" <?php checked( $level, $key ); ?>>
						<strong><?php echo esc_html( $label ); ?></strong>
					</label>
					<?php if ( 'owner' === $key ) : ?>
						<label class="screen-reader-text" for="fcc-access-owner"><?php esc_html_e( 'Administrador principal', 'fc-core' ); ?></label>
						<select id="fcc-access-owner" name="fcc_access_owner">
							<?php foreach ( fcc_access_admins() as $admin ) : ?>
								<option value="<?php echo esc_attr( (string) $admin->ID ); ?>" <?php selected( $owner, (int) $admin->ID ); ?>><?php echo esc_html( $admin->display_name . ' (' . $admin->user_login . ')' ); ?></option>
							<?php endforeach; ?>
						</select>
						<span class="fcc-muted"><?php esc_html_e( 'Normalmente, el usuario de Formula Click. Los demás administradores no verán FC Core.', 'fc-core' ); ?></span>
					<?php elseif ( 'editors' === $key ) : ?>
						<span class="fcc-muted"><?php esc_html_e( 'Los editores ven y cambian todo FC Core salvo esta pantalla.', 'fc-core' ); ?></span>
					<?php endif; ?>
				</p>
			<?php endforeach; ?>
		</fieldset>
		<?php if ( 'owner' === $level && ! fcc_access_owner_valid() ) : ?>
			<p class="fcc-muted"><?php esc_html_e( 'El administrador principal elegido ya no es administrador: mientras tanto, entran todos los administradores.', 'fc-core' ); ?></p>
		<?php endif; ?>
		<?php submit_button(); ?>
	</form>
	<?php
	fcc_admin_footer();
}

