<?php
/**
 * Avisos de seguridad por email: administrador nuevo, usuario que pasa a ser
 * administrador y acceso de un administrador desde una IP nueva.
 *
 * - Van al email de administración de la web o a los que diga la ficha.
 * - Por cada administrador se recuerdan sus 20 últimas IP (metadato
 *   fcc_known_ips, cifradas con wp_hash). Su primer acceso con el módulo
 *   encendido no avisa: no hay con qué comparar. En IPv6 cuenta la red (/64).
 * - No avisa de los accesos por la API REST o el MCP.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * A quién se manda.
 *
 * @return string[]
 */
function fcc_alerts_recipients() {
	$value = get_option( 'fcc_security_alerts', array() );
	$to    = is_array( $value ) && ! empty( $value['to'] ) ? explode( ', ', (string) $value['to'] ) : array();

	return $to ? $to : array( (string) get_option( 'admin_email' ) );
}

/**
 * Manda un aviso.
 *
 * @param string   $subject Asunto (sin el nombre de la web).
 * @param string[] $lines   Líneas del mensaje.
 * @return bool
 */
function fcc_alerts_send( $subject, $lines ) {
	$name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

	return wp_mail( fcc_alerts_recipients(), '[' . $name . '] ' . $subject, implode( "\n", $lines ) );
}

/**
 * Datos comunes de la petición: fecha, IP y origen.
 *
 * @return string[]
 */
function fcc_alerts_request_lines() {
	$ip      = fcc_client_ip();
	$context = array(
		'cli'  => 'WP-CLI',
		'cron' => __( 'tarea automática', 'fc-core' ),
		'rest' => __( 'API (MCP u otra conexión)', 'fc-core' ),
	);
	$from    = fcc_request_context();
	$lines   = array(
		/* translators: %s: fecha y hora. */
		sprintf( __( 'Fecha: %s', 'fc-core' ), wp_date( 'd/m/Y H:i' ) ),
	);

	if ( '' !== $ip ) {
		/* translators: %s: IP. */
		$lines[] = sprintf( __( 'IP: %s', 'fc-core' ), $ip );
	}

	if ( isset( $context[ $from ] ) ) {
		/* translators: %s: origen. */
		$lines[] = sprintf( __( 'Origen: %s', 'fc-core' ), $context[ $from ] );
	}

	return $lines;
}

/**
 * Cuentas que se han hecho administradoras en esta petición. El aviso sale al
 * final, una sola vez por cuenta aunque WordPress avise varias veces.
 *
 * @param int $user_id Usuario (0, vaciar la lista y devolverla).
 * @return int[]
 */
function fcc_alerts_new_admins( $user_id = 0 ) {
	static $list = array();

	if ( $user_id ) {
		$list[ $user_id ] = (int) $user_id;
		return $list;
	}

	$out  = $list;
	$list = array();

	return $out;
}

/**
 * Cuentas creadas en esta petición.
 *
 * @param int $user_id Usuario (0, solo consultar).
 * @return int[]
 */
function fcc_alerts_created( $user_id = 0 ) {
	static $list = array();

	if ( $user_id ) {
		$list[ $user_id ] = (int) $user_id;
	}

	return $list;
}

/**
 * Apunta una cuenta recién creada.
 *
 * @param int $user_id Usuario.
 */
function fcc_alerts_user_created( $user_id ) {
	fcc_alerts_created( (int) $user_id );
}

/**
 * Rol nuevo. WordPress avisa aquí tanto al crear la cuenta como al cambiarle el rol o añadirle otro.
 *
 * @param int    $user_id Usuario.
 * @param string $role    Rol.
 */
function fcc_alerts_add_role( $user_id, $role ) {
	if ( 'administrator' === $role ) {
		fcc_alerts_new_admins( (int) $user_id );
	}
}

/**
 * Manda los avisos de administradores nuevos.
 */
function fcc_alerts_send_new_admins() {
	foreach ( fcc_alerts_new_admins() as $user_id ) {
		$user = get_userdata( $user_id );

		if ( ! $user || ! in_array( 'administrator', (array) $user->roles, true ) ) {
			continue;
		}

		$new   = in_array( $user_id, fcc_alerts_created(), true );
		$actor = wp_get_current_user();
		$lines = array(
			$new ? __( 'Se ha creado una cuenta de administrador:', 'fc-core' ) : __( 'Un usuario ha pasado a ser administrador:', 'fc-core' ),
			'',
			/* translators: 1: nombre de usuario, 2: email. */
			sprintf( __( 'Cuenta: %1$s (%2$s)', 'fc-core' ), $user->user_login, $user->user_email ),
			/* translators: %s: nombre de usuario. */
			sprintf( __( 'Lo ha hecho: %s', 'fc-core' ), $actor->exists() ? $actor->user_login : __( 'nadie con sesión iniciada', 'fc-core' ) ),
		);
		$lines = array_merge( $lines, fcc_alerts_request_lines() );

		$lines[] = '';
		$lines[] = __( 'Si no lo esperabas, entra en Usuarios, quítale el rol o borra la cuenta y cambia tu contraseña:', 'fc-core' );
		$lines[] = admin_url( 'users.php?role=administrator' );

		fcc_alerts_send( $new ? __( 'Administrador nuevo', 'fc-core' ) : __( 'Un usuario es ahora administrador', 'fc-core' ), $lines );
	}
}

/**
 * Acceso de un administrador: avisa si la IP es nueva.
 *
 * @param string|WP_User $login Usuario (texto) o el usuario, según el gancho.
 * @param WP_User|null   $user  Usuario.
 */
function fcc_alerts_login( $login, $user = null ) {
	$user = $user instanceof WP_User ? $user : $login;
	$ip   = fcc_client_ip();

	if ( ! $user instanceof WP_User || '' === $ip || ! user_can( $user, 'manage_options' ) ) {
		return;
	}

	$known = get_user_meta( $user->ID, 'fcc_known_ips', true );
	$first = ! is_array( $known );
	$known = $first ? array() : $known;
	$hash  = wp_hash( fcc_ip_group( $ip ) );
	$new   = ! isset( $known[ $hash ] );

	$known[ $hash ] = time();
	arsort( $known );
	update_user_meta( $user->ID, 'fcc_known_ips', array_slice( $known, 0, 20, true ) );

	if ( $first || ! $new ) {
		return;
	}

	$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$lines = array_merge(
		array(
			__( 'Un administrador ha entrado desde una conexión que no había usado antes:', 'fc-core' ),
			'',
			/* translators: 1: nombre de usuario, 2: email. */
			sprintf( __( 'Cuenta: %1$s (%2$s)', 'fc-core' ), $user->user_login, $user->user_email ),
		),
		fcc_alerts_request_lines(),
		array(
			/* translators: %s: navegador. */
			sprintf( __( 'Navegador: %s', 'fc-core' ), $agent ),
			'',
			__( 'Si es quien esperas (viaje, móvil, otra oficina), no hagas nada. Si no, cambia ya la contraseña de esa cuenta y cierra sus sesiones:', 'fc-core' ),
			admin_url( 'user-edit.php?user_id=' . $user->ID ),
		)
	);

	fcc_alerts_send( __( 'Acceso de un administrador desde una IP nueva', 'fc-core' ), $lines );
}

/**
 * Línea de estado.
 *
 * @return string
 */
function fcc_alerts_status() {
	/* translators: %s: emails. */
	return esc_html( sprintf( __( 'Avisa a %s.', 'fc-core' ), implode( ', ', fcc_alerts_recipients() ) ) );
}

/**
 * Pestaña.
 *
 * @param array $tabs Pestañas.
 * @return array
 */
function fcc_alerts_settings_tab( $tabs ) {
	$tabs['avisos-seguridad'] = __( 'Avisos de seguridad por email', 'fc-core' );

	return $tabs;
}

/**
 * Limpia los ajustes.
 *
 * @param mixed $value Datos del formulario.
 * @return array
 */
function fcc_alerts_sanitize( $value ) {
	$emails = is_array( $value ) && isset( $value['to'] ) ? preg_split( '/[\s,;]+/', (string) $value['to'] ) : array();
	$emails = array_unique( array_filter( array_map( 'sanitize_email', (array) $emails ), 'is_email' ) );

	return array( 'to' => implode( ', ', $emails ) );
}

/**
 * Registra los ajustes.
 */
function fcc_alerts_register_settings() {
	$page = fcc_settings_page( 'avisos-seguridad' );

	register_setting(
		$page,
		'fcc_security_alerts',
		array(
			'type'              => 'array',
			'default'           => array( 'to' => '' ),
			'sanitize_callback' => 'fcc_alerts_sanitize',
		)
	);

	add_settings_section( 'fcc_security_alerts', __( 'A quién se avisa', 'fc-core' ), '__return_false', $page );
	add_settings_field( 'fcc_security_alerts_to', __( 'Emails', 'fc-core' ), 'fcc_alerts_field_to', $page, 'fcc_security_alerts', array( 'label_for' => 'fcc_security_alerts_to' ) );
}

/**
 * Campo: emails.
 */
function fcc_alerts_field_to() {
	$value = get_option( 'fcc_security_alerts', array() );
	?>
	<input type="text" class="regular-text" id="fcc_security_alerts_to" name="fcc_security_alerts[to]" value="<?php echo esc_attr( is_array( $value ) && isset( $value['to'] ) ? $value['to'] : '' ); ?>" placeholder="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>">
	<p class="description"><?php esc_html_e( 'Separados por comas. Vacío, el email de administración de la web.', 'fc-core' ); ?></p>
	<?php
}

add_action( 'user_register', 'fcc_alerts_user_created' );
add_action( 'add_user_role', 'fcc_alerts_add_role', 10, 2 );
add_action( 'shutdown', 'fcc_alerts_send_new_admins', 5 );
add_action( 'wp_login', 'fcc_alerts_login', 20, 2 );
add_action( 'fcc_2fa_verified', 'fcc_alerts_login', 20 );
add_filter( 'fcc_settings_tabs', 'fcc_alerts_settings_tab', 8 );
add_action( 'fcc_register_settings', 'fcc_alerts_register_settings' );
