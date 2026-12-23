<?php
/**
 * Antibots en los registros, en el de WordPress y en los de WooCommerce (Mi
 * cuenta y al comprar):
 *
 * - Campo trampa: invisible para las personas; quien lo rellena es un robot.
 * - Límite de altas por IP: 5 por hora (filtro fcc_signup_limit).
 * - Emails temporales: no se admiten los dominios de dominios-temporales.txt
 *   (lista de disposable-email-domains, CC0) ni los que se añadan en la ficha.
 *
 * No afecta a las cuentas que crea quien tiene permiso para crear usuarios.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

const FC_CORE_SIGNUP_FIELD = 'fcc_confirma';

/**
 * ¿Se comprueba esta petición? No, si la hace quien puede crear usuarios, cron o WP-CLI.
 *
 * @return bool
 */
function fcc_signup_applies() {
	return ! current_user_can( 'create_users' ) && ! in_array( fcc_request_context(), array( 'cli', 'cron' ), true );
}

/**
 * Campo trampa.
 */
function fcc_signup_field() {
	?>
	<div style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden" aria-hidden="true">
		<label><?php esc_html_e( 'Deja este campo vacío', 'fc-core' ); ?>
			<input type="text" name="<?php echo esc_attr( FC_CORE_SIGNUP_FIELD ); ?>" value="" tabindex="-1" autocomplete="off">
		</label>
	</div>
	<?php
}

/**
 * ¿Ha caído en la trampa?
 *
 * @param bool $required Si el campo tiene que venir (robots que envían sin cargar el formulario).
 * @return bool
 */
function fcc_signup_trapped( $required ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- solo se mira si está vacío.
	if ( ! isset( $_POST[ FC_CORE_SIGNUP_FIELD ] ) ) {
		return $required;
	}

	return '' !== $_POST[ FC_CORE_SIGNUP_FIELD ];
	// phpcs:enable
}

/**
 * Altas por hora que admite una IP.
 *
 * @return int
 */
function fcc_signup_limit() {
	/**
	 * Altas por hora desde la misma IP (0, sin límite).
	 *
	 * @param int $limit 5 por defecto.
	 */
	return max( 0, (int) apply_filters( 'fcc_signup_limit', 5 ) );
}

/**
 * Altas de la última hora desde la IP del visitante.
 *
 * @return int[] Marcas de tiempo.
 */
function fcc_signup_recent() {
	$times = get_transient( 'fcc_signup_' . md5( fcc_ip_group( fcc_client_ip() ) ) );

	return array_values(
		array_filter(
			is_array( $times ) ? $times : array(),
			function ( $time ) {
				return (int) $time > time() - HOUR_IN_SECONDS;
			}
		)
	);
}

/**
 * Apunta un alta. Con una IP privada (proxy sin configurar) no se cuenta: todos
 * los visitantes parecerían el mismo.
 */
function fcc_signup_count() {
	if ( ! fcc_signup_applies() || ! fcc_ip_is_public( fcc_client_ip() ) ) {
		return;
	}

	$times   = fcc_signup_recent();
	$times[] = time();

	set_transient( 'fcc_signup_' . md5( fcc_ip_group( fcc_client_ip() ) ), $times, HOUR_IN_SECONDS );
}

/**
 * Dominios añadidos en la ficha.
 *
 * @return string[]
 */
function fcc_signup_own_domains() {
	$value = get_option( 'fcc_signup_antibot', array() );

	return is_array( $value ) && isset( $value['domains'] ) ? array_filter( explode( "\n", (string) $value['domains'] ) ) : array();
}

/**
 * ¿Es un email temporal o de un dominio bloqueado? También mira los subdominios.
 *
 * @param string $email Email.
 * @return bool
 */
function fcc_signup_is_disposable( $email ) {
	$domain = strtolower( (string) substr( (string) strrchr( (string) $email, '@' ), 1 ) );

	if ( '' === $domain ) {
		return false;
	}

	$file = __DIR__ . '/dominios-temporales.txt';
	$list = is_readable( $file ) ? file( $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) : array();

	/**
	 * Dominios de email que no se admiten en los registros.
	 *
	 * @param string[] $domains Lista incluida más los de la ficha.
	 */
	$list = array_flip( (array) apply_filters( 'fcc_signup_blocked_domains', array_merge( (array) $list, fcc_signup_own_domains() ) ) );

	// ejemplo.co.uk se busca entero, y luego co.uk y uk (que no están en la lista).
	while ( '' !== $domain ) {
		if ( isset( $list[ $domain ] ) ) {
			return true;
		}

		$domain = (string) substr( (string) strstr( $domain, '.' ), 1 );
	}

	return false;
}

/**
 * Cuenta un registro frenado (por día, 30 días).
 */
function fcc_signup_blocked() {
	$days  = get_option( 'fcc_signup_blocked', array() );
	$days  = is_array( $days ) ? $days : array();
	$today = wp_date( 'Y-m-d' );

	$days[ $today ] = ( isset( $days[ $today ] ) ? (int) $days[ $today ] : 0 ) + 1;
	ksort( $days );

	update_option( 'fcc_signup_blocked', array_slice( $days, -30, null, true ), false );
}

/**
 * Añade un error y cuenta el registro frenado.
 *
 * @param WP_Error $errors  Errores.
 * @param string   $code    Código.
 * @param string   $message Mensaje.
 */
function fcc_signup_reject( $errors, $code, $message ) {
	$errors->add( $code, $message );
	fcc_signup_blocked();
}

/**
 * Límite por IP y emails temporales.
 *
 * @param WP_Error $errors Errores.
 * @param string   $email  Email.
 */
function fcc_signup_check( $errors, $email ) {
	$limit = fcc_signup_limit();

	if ( $limit && count( fcc_signup_recent() ) >= $limit ) {
		fcc_signup_reject( $errors, 'fcc_signup_limit', esc_html__( 'Se han creado demasiadas cuentas desde tu conexión. Vuelve a intentarlo dentro de una hora.', 'fc-core' ) );
	} elseif ( fcc_signup_is_disposable( $email ) ) {
		fcc_signup_reject( $errors, 'fcc_signup_disposable', esc_html__( 'No se admiten emails temporales. Usa tu email habitual.', 'fc-core' ) );
	}
}

/**
 * Error de la trampa.
 *
 * @return string
 */
function fcc_signup_trap_message() {
	return esc_html__( 'No se ha podido crear la cuenta. Recarga la página y vuelve a intentarlo.', 'fc-core' );
}

/**
 * Registro de WordPress.
 *
 * @param WP_Error $errors Errores.
 * @param string   $login  Nombre de usuario.
 * @param string   $email  Email.
 * @return WP_Error
 */
function fcc_signup_wp( $errors, $login, $email ) {
	if ( ! fcc_signup_applies() || $errors->has_errors() ) {
		return $errors;
	}

	// Otros formularios pueden usar register_new_user() sin el campo: solo se exige en wp-login.php.
	if ( fcc_signup_trapped( (bool) did_action( 'login_form_register' ) ) ) {
		fcc_signup_reject( $errors, 'fcc_signup_trap', fcc_signup_trap_message() );
	} else {
		fcc_signup_check( $errors, $email );
	}

	return $errors;
}

/**
 * WooCommerce > Mi cuenta: la trampa.
 *
 * @param WP_Error $errors Errores.
 * @return WP_Error
 */
function fcc_signup_woo_form( $errors ) {
	if ( fcc_signup_applies() && fcc_signup_trapped( false ) ) {
		fcc_signup_reject( $errors, 'fcc_signup_trap', fcc_signup_trap_message() );
	}

	return $errors;
}

/**
 * WooCommerce: cualquier alta de cliente, también al comprar.
 *
 * @param WP_Error $errors Errores.
 * @param string   $login  Nombre de usuario.
 * @param string   $email  Email.
 * @return WP_Error
 */
function fcc_signup_woo( $errors, $login, $email ) {
	if ( fcc_signup_applies() && ! $errors->has_errors() ) {
		fcc_signup_check( $errors, $email );
	}

	return $errors;
}

/**
 * Línea de estado.
 *
 * @return string
 */
function fcc_signup_status() {
	$since = wp_date( 'Y-m-d', time() - 30 * DAY_IN_SECONDS );
	$total = 0;

	foreach ( (array) get_option( 'fcc_signup_blocked', array() ) as $day => $count ) {
		$total += (string) $day >= $since ? (int) $count : 0;
	}

	/* translators: %d: número de registros. */
	return sprintf( _n( '%d registro frenado en los últimos 30 días.', '%d registros frenados en los últimos 30 días.', $total, 'fc-core' ), $total );
}

/**
 * Aviso: la web no ve la IP real.
 *
 * @return string
 */
function fcc_signup_alert() {
	$ip = fcc_client_ip();

	if ( fcc_ip_is_public( $ip ) ) {
		return '';
	}

	/* translators: %s: IP. */
	return esc_html( sprintf( __( 'La IP que ve la web es %s (privada): el límite de altas por IP no funciona. Define FC_CORE_IP_HEADER en wp-config.php.', 'fc-core' ), $ip ) );
}

/**
 * Pestaña.
 *
 * @param array $tabs Pestañas.
 * @return array
 */
function fcc_signup_settings_tab( $tabs ) {
	$tabs['antibots'] = __( 'Antibots en los registros', 'fc-core' );

	return $tabs;
}

/**
 * Limpia los ajustes: un dominio por línea, sin @ ni direcciones completas.
 *
 * @param mixed $value Datos del formulario.
 * @return array
 */
function fcc_signup_sanitize( $value ) {
	$lines = is_array( $value ) && isset( $value['domains'] ) ? preg_split( '/[\s,;]+/', strtolower( (string) $value['domains'] ) ) : array();
	$out   = array();

	foreach ( (array) $lines as $line ) {
		$line = (string) preg_replace( '/^.*@/', '', $line );

		if ( preg_match( '/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $line ) ) {
			$out[] = $line;
		}
	}

	return array( 'domains' => implode( "\n", array_unique( $out ) ) );
}

/**
 * Registra los ajustes.
 */
function fcc_signup_register_settings() {
	$page = fcc_settings_page( 'antibots' );

	register_setting(
		$page,
		'fcc_signup_antibot',
		array(
			'type'              => 'array',
			'default'           => array( 'domains' => '' ),
			'sanitize_callback' => 'fcc_signup_sanitize',
		)
	);

	add_settings_section( 'fcc_signup_antibot', __( 'Emails que no se admiten', 'fc-core' ), '__return_false', $page );
	add_settings_field( 'fcc_signup_domains', __( 'Otros dominios', 'fc-core' ), 'fcc_signup_field_domains', $page, 'fcc_signup_antibot', array( 'label_for' => 'fcc_signup_domains' ) );
}

/**
 * Campo: dominios.
 */
function fcc_signup_field_domains() {
	?>
	<textarea id="fcc_signup_domains" name="fcc_signup_antibot[domains]" rows="5" class="regular-text code" placeholder="ejemplo.com"><?php echo esc_textarea( implode( "\n", fcc_signup_own_domains() ) ); ?></textarea>
	<p class="description"><?php esc_html_e( 'Uno por línea. Se suman a la lista de emails temporales que trae el módulo.', 'fc-core' ); ?></p>
	<?php
}

add_action( 'register_form', 'fcc_signup_field' );
add_action( 'woocommerce_register_form', 'fcc_signup_field' );
add_filter( 'registration_errors', 'fcc_signup_wp', 20, 3 );
add_filter( 'woocommerce_process_registration_errors', 'fcc_signup_woo_form', 20 );
add_filter( 'woocommerce_registration_errors', 'fcc_signup_woo', 20, 3 );
add_action( 'user_register', 'fcc_signup_count' );
add_filter( 'fcc_settings_tabs', 'fcc_signup_settings_tab', 8 );
add_action( 'fcc_register_settings', 'fcc_signup_register_settings' );
