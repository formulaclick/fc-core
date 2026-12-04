<?php
/**
 * Módulo «Límite de intentos de acceso»: tras varias contraseñas fallidas
 * desde una IP, esa IP no puede entrar durante un rato. Cada bloqueo nuevo en
 * 24 horas dura el doble, hasta un día.
 *
 * - Cuenta los fallos de wp-login (y de cualquier formulario que use
 *   wp_signon()). No toca la API REST ni XML-RPC (MCP, contraseñas de aplicación).
 * - Un acceso correcto borra los fallos de esa IP.
 * - Las IP se guardan en la opción fcc_login_limit (sin autoload), que se
 *   limpia sola: una IP sin actividad en 24 horas desaparece.
 * - Detrás de Cloudflare o de un proxy, la IP sale de fcc_client_ip().
 *
 * Filtros: fcc_login_limit_rules (intentos, ventana, bloqueo y máximo) y
 * fcc_login_limit_allowlist (IP que nunca se bloquean).
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Opción con los fallos y bloqueos por IP.
 */
const FC_CORE_LOGIN_LIMIT_OPTION = 'fcc_login_limit';

/**
 * Reglas del límite.
 *
 * @return array attempts, window, lockout y max (segundos).
 */
function fcc_login_limit_rules() {
	/**
	 * Reglas del límite de intentos.
	 *
	 * @param array $rules attempts (fallos), window (en cuántos segundos),
	 *                     lockout (primer bloqueo) y max (bloqueo más largo).
	 */
	$rules = (array) apply_filters(
		'fcc_login_limit_rules',
		array(
			'attempts' => 5,
			'window'   => 15 * MINUTE_IN_SECONDS,
			'lockout'  => 15 * MINUTE_IN_SECONDS,
			'max'      => DAY_IN_SECONDS,
		)
	);

	return array(
		'attempts' => max( 1, (int) ( isset( $rules['attempts'] ) ? $rules['attempts'] : 5 ) ),
		'window'   => max( 60, (int) ( isset( $rules['window'] ) ? $rules['window'] : 900 ) ),
		'lockout'  => max( 60, (int) ( isset( $rules['lockout'] ) ? $rules['lockout'] : 900 ) ),
		'max'      => max( 60, (int) ( isset( $rules['max'] ) ? $rules['max'] : DAY_IN_SECONDS ) ),
	);
}

/**
 * Datos guardados: IP => count, first, last, locks, until.
 *
 * @return array
 */
function fcc_login_limit_data() {
	$data = get_option( FC_CORE_LOGIN_LIMIT_OPTION, array() );

	return is_array( $data ) ? $data : array();
}

/**
 * Guarda los datos, sin las IP que llevan un día sin actividad y con 1.000 IP como mucho.
 *
 * @param array $data Datos.
 */
function fcc_login_limit_save( $data ) {
	$now = time();

	foreach ( $data as $ip => $row ) {
		if ( max( (int) $row['until'], (int) $row['last'] ) + DAY_IN_SECONDS < $now ) {
			unset( $data[ $ip ] );
		}
	}

	if ( count( $data ) > 1000 ) {
		uasort(
			$data,
			function ( $a, $b ) {
				return (int) $b['last'] - (int) $a['last'];
			}
		);
		$data = array_slice( $data, 0, 1000, true );
	}

	update_option( FC_CORE_LOGIN_LIMIT_OPTION, $data, false );
}

/**
 * ¿Se aplica el límite a esta IP y a esta petición?
 *
 * @param string $ip IP.
 * @return bool
 */
function fcc_login_limit_applies( $ip ) {
	if ( '' === $ip || ! fcc_ip_is_public( $ip ) ) {
		return false;
	}

	if ( in_array( fcc_request_context(), array( 'rest', 'cli', 'cron' ), true ) ) {
		return false;
	}

	/**
	 * IP que nunca se bloquean (la oficina, por ejemplo).
	 *
	 * @param string[] $ips Lista de IP.
	 */
	$allow = (array) apply_filters( 'fcc_login_limit_allowlist', array() );

	return ! in_array( $ip, $allow, true );
}

/**
 * Hasta cuándo está bloqueada una IP.
 *
 * @param string|null $ip IP (la del visitante si no se da).
 * @return int Marca de tiempo, o 0 si no lo está.
 */
function fcc_login_limit_locked_until( $ip = null ) {
	$ip   = null === $ip ? fcc_client_ip() : $ip;
	$data = fcc_login_limit_data();

	if ( ! isset( $data[ $ip ] ) || (int) $data[ $ip ]['until'] <= time() ) {
		return 0;
	}

	return (int) $data[ $ip ]['until'];
}

/**
 * Corta la entrada mientras la IP esté bloqueada, aunque la contraseña sea buena.
 *
 * @param WP_User|WP_Error|null $user Resultado hasta ahora.
 * @return WP_User|WP_Error|null
 */
function fcc_login_limit_authenticate( $user ) {
	$ip = fcc_client_ip();

	if ( ! fcc_login_limit_applies( $ip ) ) {
		return $user;
	}

	$until = fcc_login_limit_locked_until( $ip );

	if ( ! $until ) {
		return $user;
	}

	return new WP_Error(
		'fcc_login_locked',
		sprintf(
			/* translators: %s: tiempo que falta, como «15 minutos». */
			__( '<strong>Error:</strong> demasiados intentos fallidos. Vuelve a intentarlo dentro de %s.', 'fc-core' ),
			human_time_diff( time(), $until )
		)
	);
}

/**
 * Cuenta un fallo y bloquea la IP si llega al límite.
 *
 * @param string        $username Usuario escrito.
 * @param WP_Error|null $error    Error del intento.
 */
function fcc_login_limit_failed( $username, $error = null ) {
	if ( is_wp_error( $error ) && in_array( 'fcc_login_locked', $error->get_error_codes(), true ) ) {
		return;
	}

	$ip = fcc_client_ip();

	if ( ! fcc_login_limit_applies( $ip ) ) {
		return;
	}

	$rules = fcc_login_limit_rules();
	$data  = fcc_login_limit_data();
	$now   = time();
	$row   = isset( $data[ $ip ] ) ? $data[ $ip ] : array();
	$row   = wp_parse_args(
		$row,
		array(
			'count'  => 0,
			'first'  => $now,
			'last'   => $now,
			'locks'  => 0,
			'until'  => 0,
			'locked' => 0,
		)
	);

	if ( $now - (int) $row['first'] > $rules['window'] ) {
		$row['count'] = 0;
		$row['first'] = $now;
	}

	++$row['count'];
	$row['last'] = $now;
	$locked      = false;

	if ( $row['count'] >= $rules['attempts'] ) {
		$locked        = true;
		$row['locks']  = $now - (int) $row['locked'] < DAY_IN_SECONDS ? (int) $row['locks'] + 1 : 1;
		$row['until']  = $now + (int) min( $rules['lockout'] * pow( 2, $row['locks'] - 1 ), $rules['max'] );
		$row['locked'] = $now;
		$row['count']  = 0;
		$row['first']  = $now;
	}

	$data[ $ip ] = $row;
	fcc_login_limit_save( $data );

	if ( $locked ) {
		/**
		 * Una IP acaba de quedar bloqueada.
		 *
		 * @param string $ip       IP.
		 * @param int    $until    Hasta cuándo.
		 * @param string $username Último usuario que probó.
		 */
		do_action( 'fcc_login_locked', $ip, (int) $row['until'], (string) $username );
	}
}

/**
 * Un acceso correcto borra los fallos de la IP.
 */
function fcc_login_limit_success() {
	$ip   = fcc_client_ip();
	$data = fcc_login_limit_data();

	if ( isset( $data[ $ip ] ) && (int) $data[ $ip ]['until'] <= time() ) {
		unset( $data[ $ip ] );
		fcc_login_limit_save( $data );
	}
}

add_filter( 'authenticate', 'fcc_login_limit_authenticate', 99 );
add_action( 'wp_login_failed', 'fcc_login_limit_failed', 10, 2 );
add_action( 'wp_login', 'fcc_login_limit_success', 0 );

/**
 * IP bloqueadas ahora.
 *
 * @return array IP => hasta cuándo.
 */
function fcc_login_limit_locked() {
	$out = array();

	foreach ( fcc_login_limit_data() as $ip => $row ) {
		if ( (int) $row['until'] > time() ) {
			$out[ $ip ] = (int) $row['until'];
		}
	}

	return $out;
}

/**
 * Línea de estado en la pestaña Seguridad, con enlace para desbloquear.
 *
 * @return string HTML.
 */
function fcc_login_limit_status() {
	$ip     = fcc_client_ip();
	$locked = fcc_login_limit_locked();
	$text   = $locked
		/* translators: %d: número de IP. */
		? sprintf( _n( '%d IP bloqueada ahora.', '%d IP bloqueadas ahora.', count( $locked ), 'fc-core' ), count( $locked ) )
		: __( 'Ninguna IP bloqueada ahora.', 'fc-core' );

	if ( $locked ) {
		$url  = wp_nonce_url( admin_url( 'admin-post.php?action=fcc_login_limit_unlock' ), 'fcc_login_limit_unlock' );
		$text = esc_html( $text ) . ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Desbloquear todas', 'fc-core' ) . '</a>';
	} else {
		$text = esc_html( $text );
	}

	if ( ! fcc_ip_is_public( $ip ) ) {
		/* translators: %s: IP. */
		$text .= ' ' . esc_html( sprintf( __( 'Aviso: la IP que ve la web es %s (privada). Sin la IP real no se bloquea nada; define FC_CORE_IP_HEADER en wp-config.php.', 'fc-core' ), $ip ) );
	}

	return $text;
}

/**
 * Desbloquea todas las IP.
 */
function fcc_login_limit_unlock() {
	if ( ! current_user_can( fcc_section_capability( fcc_module_tab( 'seguridad' ) ) ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ), 403 );
	}

	check_admin_referer( 'fcc_login_limit_unlock' );
	delete_option( FC_CORE_LOGIN_LIMIT_OPTION );

	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
	exit;
}
add_action( 'admin_post_fcc_login_limit_unlock', 'fcc_login_limit_unlock' );
