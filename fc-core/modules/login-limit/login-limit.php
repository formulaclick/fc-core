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
	// Ni con la IP ya bloqueada ni si la contraseña era buena y solo falta confirmar el email.
	if ( is_wp_error( $error ) && array_intersect( array( 'fcc_login_locked', 'fcc_email_unverified' ), $error->get_error_codes() ) ) {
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
 * Línea de estado en su tarjeta.
 *
 * @return string HTML.
 */
function fcc_login_limit_status() {
	$locked = fcc_login_limit_locked();
	$text   = $locked
		/* translators: %d: número de IP. */
		? sprintf( _n( '%d IP bloqueada ahora.', '%d IP bloqueadas ahora.', count( $locked ), 'fc-core' ), count( $locked ) )
		: __( 'Ninguna IP bloqueada ahora.', 'fc-core' );

	return esc_html( $text ) . ' <a href="' . esc_url( fcc_logs_url( 'registro-accesos' ) ) . '">' . esc_html__( 'Ver', 'fc-core' ) . '</a>';
}

/**
 * Aviso: la web no ve la IP real de los visitantes (detrás de un proxy).
 *
 * @return string
 */
function fcc_login_limit_alert() {
	$ip = fcc_client_ip();

	if ( fcc_ip_is_public( $ip ) ) {
		return '';
	}

	/* translators: %s: IP. */
	return esc_html( sprintf( __( 'La IP que ve la web es %s (privada). Sin la IP real no se bloquea nada; define FC_CORE_IP_HEADER en wp-config.php.', 'fc-core' ), $ip ) );
}

/**
 * Cifra de la portada.
 *
 * @param array $cards Cifras.
 * @return array
 */
function fcc_login_limit_dashboard_card( $cards ) {
	$locked = count( fcc_login_limit_locked() );
	$ips    = count( fcc_login_limit_data() );

	$cards['accesos'] = array(
		'label' => __( 'Accesos bloqueados ahora', 'fc-core' ),
		/* translators: %d: número de IP. */
		'value' => sprintf( _n( '%d IP', '%d IP', $locked, 'fc-core' ), $locked ),
		/* translators: %d: número de IP. */
		'note'  => sprintf( _n( '%d IP con fallos en las últimas 24 horas.', '%d IP con fallos en las últimas 24 horas.', $ips, 'fc-core' ), $ips ),
		'url'   => fcc_logs_url( 'registro-accesos' ),
		'link'  => __( 'Ver', 'fc-core' ),
		'level' => $locked ? 'warn' : 'ok',
		'cap'   => fcc_section_capability( 'registro-accesos' ),
	);

	return $cards;
}
add_filter( 'fcc_dashboard_cards', 'fcc_login_limit_dashboard_card', 30 );

/**
 * Pestaña «Accesos» en FC Core > Registros.
 *
 * @param array $tabs Registros.
 * @return array
 */
function fcc_login_limit_log_tab( $tabs ) {
	$tabs['registro-accesos'] = array(
		'label'  => __( 'Accesos', 'fc-core' ),
		'render' => 'fcc_login_limit_render',
		'badge'  => function () {
			return count( fcc_login_limit_locked() );
		},
	);

	return $tabs;
}
add_filter( 'fcc_log_tabs', 'fcc_login_limit_log_tab', 30 );

/**
 * Enlace para desbloquear una IP (o todas).
 *
 * @param string $ip IP, o cadena vacía para todas.
 * @return string
 */
function fcc_login_limit_unlock_url( $ip = '' ) {
	$args = array( 'action' => 'fcc_login_limit_unlock' );

	if ( '' !== $ip ) {
		$args['ip'] = $ip;
	}

	return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), 'fcc_login_limit_unlock' );
}

/**
 * Pinta la pestaña: IP con fallos en las últimas 24 horas.
 */
function fcc_login_limit_render() {
	if ( ! current_user_can( fcc_section_capability( 'registro-accesos' ) ) ) {
		return;
	}

	$rules = fcc_login_limit_rules();
	$data  = fcc_login_limit_data();
	$now   = time();

	uasort(
		$data,
		function ( $a, $b ) {
			return (int) $b['last'] - (int) $a['last'];
		}
	);
	?>
	<p class="description">
		<?php
		echo esc_html(
			sprintf(
				/* translators: 1: intentos, 2: minutos. */
				__( 'IP con contraseñas fallidas en las últimas 24 horas. Con %1$d fallos en %2$d minutos, la IP no puede entrar durante un rato, que se dobla si insiste.', 'fc-core' ),
				(int) $rules['attempts'],
				(int) round( $rules['window'] / MINUTE_IN_SECONDS )
			)
		);
		?>
	</p>
	<?php if ( fcc_login_limit_locked() ) : ?>
		<p><a class="button" href="<?php echo esc_url( fcc_login_limit_unlock_url() ); ?>"><?php esc_html_e( 'Desbloquear todas', 'fc-core' ); ?></a></p>
	<?php endif; ?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'IP', 'fc-core' ); ?></th>
				<th><?php esc_html_e( 'Último intento', 'fc-core' ); ?></th>
				<th><?php esc_html_e( 'Fallos seguidos', 'fc-core' ); ?></th>
				<th><?php esc_html_e( 'Bloqueos hoy', 'fc-core' ); ?></th>
				<th><?php esc_html_e( 'Estado', 'fc-core' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( ! $data ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'Ningún fallo en las últimas 24 horas.', 'fc-core' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $data as $ip => $row ) : ?>
				<?php $locked = (int) $row['until'] > $now; ?>
				<tr>
					<td><?php echo esc_html( (string) $ip ); ?></td>
					<td><?php echo esc_html( wp_date( 'd/m/Y H:i', (int) $row['last'] ) ); ?></td>
					<td><?php echo esc_html( (string) (int) $row['count'] ); ?></td>
					<td><?php echo esc_html( (string) (int) $row['locks'] ); ?></td>
					<td>
						<?php if ( $locked ) : ?>
							<?php
							/* translators: %s: hora. */
							echo fcc_admin_state( 'error', esc_html( sprintf( __( 'Bloqueada hasta las %s', 'fc-core' ), wp_date( 'H:i', (int) $row['until'] ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado.
							?>
							· <a href="<?php echo esc_url( fcc_login_limit_unlock_url( (string) $ip ) ); ?>"><?php esc_html_e( 'Desbloquear', 'fc-core' ); ?></a>
						<?php else : ?>
							<?php echo fcc_admin_state( 'ok', esc_html__( 'Puede entrar', 'fc-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado. ?>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Desbloquea una IP o todas.
 */
function fcc_login_limit_unlock() {
	if ( ! current_user_can( fcc_section_capability( 'registro-accesos' ) ) && ! current_user_can( fcc_section_capability( 'acceso' ) ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ), 403 );
	}

	check_admin_referer( 'fcc_login_limit_unlock' );

	$ip = isset( $_GET['ip'] ) ? sanitize_text_field( wp_unslash( $_GET['ip'] ) ) : '';

	if ( '' === $ip ) {
		delete_option( FC_CORE_LOGIN_LIMIT_OPTION );
	} else {
		$data = fcc_login_limit_data();
		unset( $data[ $ip ] );
		fcc_login_limit_save( $data );
	}

	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : fcc_logs_url( 'registro-accesos' ) );
	exit;
}
add_action( 'admin_post_fcc_login_limit_unlock', 'fcc_login_limit_unlock' );
