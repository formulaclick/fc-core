<?php
/**
 * Doble autenticación (2FA). Cada usuario la activa en su perfil y elige:
 *
 * - App de autenticación (Google Authenticator, Authy, 1Password…): escanea un
 *   código QR y, al entrar, escribe el código de 6 cifras de la app. Recibe 8
 *   códigos de recuperación de un solo uso por si pierde el móvil.
 * - Código por email: al entrar, le llega un código de 6 cifras al email.
 *
 * El segundo paso va después de la contraseña, en la misma pantalla de acceso
 * (con su diseño y su URL propia si están encendidos). Las contraseñas de
 * aplicación, la API REST y el MCP no lo piden: no pasan por la pantalla de
 * acceso.
 *
 * Un administrador puede quitar la doble autenticación a otro usuario desde su
 * perfil (por ejemplo, si ha perdido el móvil). Los administradores que no la
 * tienen activada ven un aviso en el escritorio.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

const FC_CORE_2FA_STEP     = 30;
const FC_CORE_2FA_DIGITS   = 6;
const FC_CORE_2FA_TTL      = 600;
const FC_CORE_2FA_ATTEMPTS = 5;

/*
 * TOTP (RFC 6238).
 */

/**
 * Codifica en base32 (RFC 4648), como lo esperan las apps.
 *
 * @param string $bin Bytes.
 * @return string
 */
function fcc_2fa_base32_encode( $bin ) {
	$alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
	$bits     = '';
	$out      = '';

	foreach ( str_split( $bin ) as $char ) {
		$bits .= str_pad( decbin( ord( $char ) ), 8, '0', STR_PAD_LEFT );
	}

	foreach ( str_split( $bits, 5 ) as $chunk ) {
		$out .= $alphabet[ bindec( str_pad( $chunk, 5, '0' ) ) ];
	}

	return $out;
}

/**
 * Decodifica base32.
 *
 * @param string $text Texto en base32.
 * @return string Bytes.
 */
function fcc_2fa_base32_decode( $text ) {
	$alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
	$text     = strtoupper( preg_replace( '/[^A-Za-z2-7]/', '', (string) $text ) );
	$bits     = '';
	$out      = '';

	foreach ( str_split( $text ) as $char ) {
		$bits .= str_pad( decbin( (int) strpos( $alphabet, $char ) ), 5, '0', STR_PAD_LEFT );
	}

	foreach ( str_split( $bits, 8 ) as $byte ) {
		if ( 8 === strlen( $byte ) ) {
			$out .= chr( bindec( $byte ) );
		}
	}

	return $out;
}

/**
 * Código TOTP de un paso de tiempo.
 *
 * @param string $secret Secreto en base32.
 * @param int    $step   Paso de tiempo (segundos / 30).
 * @return string
 */
function fcc_2fa_totp( $secret, $step ) {
	$hash   = hash_hmac( 'sha1', pack( 'N*', 0, $step ), fcc_2fa_base32_decode( $secret ), true );
	$offset = ord( $hash[19] ) & 0x0f;
	$value  = ( ( ord( $hash[ $offset ] ) & 0x7f ) << 24 ) | ( ( ord( $hash[ $offset + 1 ] ) & 0xff ) << 16 ) | ( ( ord( $hash[ $offset + 2 ] ) & 0xff ) << 8 ) | ( ord( $hash[ $offset + 3 ] ) & 0xff );

	return str_pad( (string) ( $value % ( 10 ** FC_CORE_2FA_DIGITS ) ), FC_CORE_2FA_DIGITS, '0', STR_PAD_LEFT );
}

/**
 * Comprueba un código TOTP (admite un paso de desfase a cada lado) y no deja
 * usar dos veces el mismo.
 *
 * @param string $secret  Secreto en base32.
 * @param string $code    Código escrito.
 * @param int    $user_id Usuario (0 para no guardar el último paso usado).
 * @return bool
 */
function fcc_2fa_check_totp( $secret, $code, $user_id = 0 ) {
	$code = preg_replace( '/\D/', '', (string) $code );

	if ( FC_CORE_2FA_DIGITS !== strlen( $code ) || '' === $secret ) {
		return false;
	}

	$now  = (int) floor( time() / FC_CORE_2FA_STEP );
	$last = $user_id ? (int) get_user_meta( $user_id, 'fcc_2fa_last_step', true ) : 0;

	for ( $i = -1; $i <= 1; $i++ ) {
		$step = $now + $i;

		if ( $step > $last && hash_equals( fcc_2fa_totp( $secret, $step ), $code ) ) {
			if ( $user_id ) {
				update_user_meta( $user_id, 'fcc_2fa_last_step', $step );
			}
			return true;
		}
	}

	return false;
}

/*
 * Datos del usuario.
 */

/**
 * Método activo del usuario.
 *
 * @param int $user_id Usuario.
 * @return string 'totp', 'email' o ''.
 */
function fcc_2fa_method( $user_id ) {
	$method = (string) get_user_meta( $user_id, 'fcc_2fa_method', true );

	if ( 'totp' === $method && '' === (string) get_user_meta( $user_id, 'fcc_2fa_secret', true ) ) {
		return '';
	}

	return in_array( $method, array( 'totp', 'email' ), true ) ? $method : '';
}

/**
 * Crea códigos de recuperación nuevos (borra los anteriores).
 *
 * @param int $user_id Usuario.
 * @return array Códigos en claro (solo se muestran una vez).
 */
function fcc_2fa_new_backup_codes( $user_id ) {
	$codes  = array();
	$hashes = array();

	for ( $i = 0; $i < 8; $i++ ) {
		$code     = strtolower( wp_generate_password( 10, false, false ) );
		$codes[]  = $code;
		$hashes[] = wp_hash_password( $code );
	}

	update_user_meta( $user_id, 'fcc_2fa_backup', $hashes );

	return $codes;
}

/**
 * Usa un código de recuperación (lo gasta si vale).
 *
 * @param int    $user_id Usuario.
 * @param string $code    Código escrito.
 * @return bool
 */
function fcc_2fa_use_backup_code( $user_id, $code ) {
	$code   = strtolower( preg_replace( '/[^A-Za-z0-9]/', '', (string) $code ) );
	$hashes = (array) get_user_meta( $user_id, 'fcc_2fa_backup', true );

	if ( 10 !== strlen( $code ) ) {
		return false;
	}

	foreach ( $hashes as $i => $hash ) {
		if ( wp_check_password( $code, (string) $hash ) ) {
			unset( $hashes[ $i ] );
			update_user_meta( $user_id, 'fcc_2fa_backup', array_values( $hashes ) );
			return true;
		}
	}

	return false;
}

/**
 * Quita la doble autenticación a un usuario.
 *
 * @param int $user_id Usuario.
 */
function fcc_2fa_disable( $user_id ) {
	foreach ( array( 'fcc_2fa_method', 'fcc_2fa_secret', 'fcc_2fa_backup', 'fcc_2fa_last_step', 'fcc_2fa_login', 'fcc_2fa_pending' ) as $key ) {
		delete_user_meta( $user_id, $key );
	}
}

/*
 * Inicio de sesión: segundo paso.
 */

/**
 * Recuerda la sesión abierta en esta petición.
 *
 * @param string $cookie     Cookie.
 * @param int    $expire     Caducidad de la cookie.
 * @param int    $expiration Caducidad de la sesión.
 * @param int    $user_id    Usuario.
 * @param string $scheme     Tipo de cookie.
 * @param string $token      Sesión.
 */
function fcc_2fa_session_opened( $cookie, $expire, $expiration, $user_id, $scheme, $token ) {
	fcc_2fa_session_token( (int) $user_id, (string) $token );
}

/**
 * Guarda o devuelve la sesión abierta en esta petición para un usuario.
 *
 * @param int    $user_id Usuario.
 * @param string $token   Sesión ('' para consultar).
 * @return string
 */
function fcc_2fa_session_token( $user_id, $token = '' ) {
	static $tokens = array();

	if ( '' !== $token ) {
		$tokens[ $user_id ] = $token;
	}

	return isset( $tokens[ $user_id ] ) ? $tokens[ $user_id ] : '';
}

/**
 * Tras la contraseña: si el usuario tiene 2FA, se cierra la sesión recién
 * abierta y se pide el código.
 *
 * @param string  $user_login Nombre de usuario.
 * @param WP_User $user       Usuario.
 */
function fcc_2fa_after_password( $user_login, $user ) {
	$method = fcc_2fa_method( $user->ID );

	if ( '' === $method ) {
		return;
	}

	// Sin sesión hasta que pase el segundo paso: se anula la recién abierta y se borran sus cookies.
	$session = fcc_2fa_session_token( $user->ID );

	if ( '' !== $session ) {
		WP_Session_Tokens::get_instance( $user->ID )->destroy( $session );
	}

	wp_clear_auth_cookie();

	$token = wp_generate_password( 40, false, false );
	$data  = array(
		'hash'     => wp_hash( $token ),
		'expires'  => time() + FC_CORE_2FA_TTL,
		'attempts' => 0,
		'code'     => '',
	);

	if ( 'email' === $method ) {
		$data['code'] = fcc_2fa_send_email_code( $user );
	}

	update_user_meta( $user->ID, 'fcc_2fa_login', $data );

	$redirect = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : admin_url(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- formulario de acceso de WordPress.
	$remember = ! empty( $_REQUEST['rememberme'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- formulario de acceso de WordPress.

	// Fuera de wp-login.php (un formulario de acceso de otro plugin), el
	// segundo paso se pide en la pantalla de acceso.
	if ( ! function_exists( 'login_header' ) ) {
		$args = array(
			'action'        => 'fcc_2fa',
			'fcc_2fa_user'  => (int) $user->ID,
			'fcc_2fa_token' => $token,
			'redirect_to'   => rawurlencode( $redirect ),
		);

		if ( $remember ) {
			$args['rememberme'] = 'forever';
		}

		wp_safe_redirect( add_query_arg( $args, wp_login_url() ) );
		exit;
	}

	fcc_2fa_render_form( $user, $token, $redirect, $remember );
	exit;
}

/**
 * Manda el código por email.
 *
 * @param WP_User $user Usuario.
 * @return string Hash del código (para guardarlo).
 */
function fcc_2fa_send_email_code( $user ) {
	$code = str_pad( (string) wp_rand( 0, 999999 ), 6, '0', STR_PAD_LEFT );

	wp_mail(
		$user->user_email,
		/* translators: %s: nombre de la web. */
		sprintf( __( 'Tu código de acceso a %s', 'fc-core' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
		sprintf(
			/* translators: 1: código, 2: minutos. */
			__( "Tu código para entrar en la web es:\n\n%1\$s\n\nCaduca en %2\$d minutos. Si no has intentado entrar, cambia tu contraseña.", 'fc-core' ),
			$code,
			(int) ( FC_CORE_2FA_TTL / 60 )
		)
	);

	return wp_hash( $code );
}

/**
 * Email con parte oculta: a***@dominio.com.
 *
 * @param string $email Email.
 * @return string
 */
function fcc_2fa_mask_email( $email ) {
	$parts = explode( '@', (string) $email );

	if ( 2 !== count( $parts ) ) {
		return '';
	}

	return substr( $parts[0], 0, 1 ) . str_repeat( '*', max( 2, strlen( $parts[0] ) - 1 ) ) . '@' . $parts[1];
}

/**
 * Formulario del segundo paso.
 *
 * @param WP_User $user     Usuario.
 * @param string  $token    Token del intento de acceso.
 * @param string  $redirect A dónde ir después.
 * @param bool    $remember «Recuérdame».
 * @param string  $error    Mensaje de error.
 */
function fcc_2fa_render_form( $user, $token, $redirect, $remember, $error = '' ) {
	$method = fcc_2fa_method( $user->ID );
	$action = add_query_arg( 'action', 'fcc_2fa', wp_login_url() );
	$errors = new WP_Error();

	if ( '' !== $error ) {
		$errors->add( 'fcc_2fa', $error );
	}

	login_header( __( 'Verificación en dos pasos', 'fc-core' ), '', $errors );

	if ( 'email' === $method ) {
		/* translators: %s: email con parte oculta. */
		$intro = sprintf( __( 'Te hemos enviado un código de 6 cifras a %s. Escríbelo para entrar.', 'fc-core' ), fcc_2fa_mask_email( $user->user_email ) );
		$label = __( 'Código del email', 'fc-core' );
	} else {
		$intro = __( 'Abre tu app de autenticación y escribe el código de 6 cifras de esta web. Si no tienes el móvil, usa uno de tus códigos de recuperación.', 'fc-core' );
		$label = __( 'Código de la app', 'fc-core' );
	}
	?>
	<form name="fcc2faform" id="loginform" action="<?php echo esc_url( $action ); ?>" method="post">
		<p class="message"><?php echo esc_html( $intro ); ?></p>
		<p>
			<label for="fcc_2fa_code"><?php echo esc_html( $label ); ?></label>
			<input type="text" name="fcc_2fa_code" id="fcc_2fa_code" class="input" value="" size="20" autocomplete="one-time-code" inputmode="<?php echo 'email' === $method ? 'numeric' : 'text'; ?>" autocapitalize="off" spellcheck="false" required>
		</p>
		<input type="hidden" name="fcc_2fa_user" value="<?php echo (int) $user->ID; ?>">
		<input type="hidden" name="fcc_2fa_token" value="<?php echo esc_attr( $token ); ?>">
		<input type="hidden" name="redirect_to" value="<?php echo esc_url( $redirect ); ?>">
		<?php if ( $remember ) : ?>
			<input type="hidden" name="rememberme" value="forever">
		<?php endif; ?>
		<p class="submit">
			<input type="submit" name="wp-submit" id="wp-submit" class="button button-primary button-large" value="<?php esc_attr_e( 'Entrar', 'fc-core' ); ?>">
		</p>
	</form>
	<?php if ( 'email' === $method ) : ?>
		<p id="nav">
			<a href="<?php echo esc_url( add_query_arg( array( 'action' => 'fcc_2fa', 'fcc_2fa_resend' => 1, 'fcc_2fa_user' => (int) $user->ID, 'fcc_2fa_token' => $token, 'redirect_to' => rawurlencode( $redirect ), 'rememberme' => $remember ? 'forever' : '' ), wp_login_url() ) ); ?>"><?php esc_html_e( 'Mandar otro código', 'fc-core' ); ?></a>
		</p>
	<?php endif; ?>
	<script>document.getElementById('fcc_2fa_code').focus();</script>
	<?php
	login_footer();
}

/**
 * Recibe el código del segundo paso (wp-login.php?action=fcc_2fa).
 */
function fcc_2fa_handle_code() {
	// phpcs:disable WordPress.Security.NonceVerification -- el token de un solo uso hace de nonce.
	$user_id  = isset( $_REQUEST['fcc_2fa_user'] ) ? absint( $_REQUEST['fcc_2fa_user'] ) : 0;
	$token    = isset( $_REQUEST['fcc_2fa_token'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['fcc_2fa_token'] ) ) : '';
	$code     = isset( $_POST['fcc_2fa_code'] ) ? sanitize_text_field( wp_unslash( $_POST['fcc_2fa_code'] ) ) : '';
	$redirect = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : admin_url();
	$remember = ! empty( $_REQUEST['rememberme'] );
	$resend   = ! empty( $_GET['fcc_2fa_resend'] );
	$show     = ! isset( $_POST['fcc_2fa_code'] ) && ! $resend;
	// phpcs:enable

	$user = $user_id ? get_userdata( $user_id ) : false;
	$data = $user ? get_user_meta( $user_id, 'fcc_2fa_login', true ) : array();

	if ( ! $user || ! is_array( $data ) || empty( $data['hash'] ) || '' === $token || ! hash_equals( $data['hash'], wp_hash( $token ) ) || time() > (int) $data['expires'] ) {
		if ( $user ) {
			delete_user_meta( $user_id, 'fcc_2fa_login' );
		}
		wp_safe_redirect( add_query_arg( 'fcc_2fa', 'expired', wp_login_url() ) );
		exit;
	}

	$method = fcc_2fa_method( $user_id );

	// Llegada desde otro formulario de acceso: solo se muestra el formulario.
	if ( $show ) {
		fcc_2fa_render_form( $user, $token, $redirect, $remember );
		exit;
	}

	if ( $resend && 'email' === $method ) {
		$data['code']    = fcc_2fa_send_email_code( $user );
		$data['expires'] = time() + FC_CORE_2FA_TTL;
		update_user_meta( $user_id, 'fcc_2fa_login', $data );
		fcc_2fa_render_form( $user, $token, $redirect, $remember );
		exit;
	}

	$valid = false;

	if ( 'email' === $method ) {
		$clean = preg_replace( '/\D/', '', $code );
		$valid = '' !== $data['code'] && 6 === strlen( $clean ) && hash_equals( $data['code'], wp_hash( $clean ) );
	} elseif ( 'totp' === $method ) {
		$valid = fcc_2fa_check_totp( (string) get_user_meta( $user_id, 'fcc_2fa_secret', true ), $code, $user_id ) || fcc_2fa_use_backup_code( $user_id, $code );
	}

	if ( ! $valid ) {
		++$data['attempts'];

		if ( $data['attempts'] >= FC_CORE_2FA_ATTEMPTS ) {
			delete_user_meta( $user_id, 'fcc_2fa_login' );
			wp_safe_redirect( add_query_arg( 'fcc_2fa', 'locked', wp_login_url() ) );
			exit;
		}

		update_user_meta( $user_id, 'fcc_2fa_login', $data );
		fcc_2fa_render_form( $user, $token, $redirect, $remember, __( 'El código no es correcto o ha caducado.', 'fc-core' ) );
		exit;
	}

	delete_user_meta( $user_id, 'fcc_2fa_login' );
	wp_set_auth_cookie( $user_id, $remember );
	wp_set_current_user( $user_id );

	/**
	 * El usuario ha pasado el segundo paso y ya tiene sesión.
	 *
	 * @param WP_User $user Usuario.
	 */
	do_action( 'fcc_2fa_verified', $user );

	$redirect = apply_filters( 'login_redirect', $redirect, $redirect, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de WordPress.

	if ( ! $redirect || admin_url() === $redirect ) {
		$redirect = $user->has_cap( 'edit_posts' ) ? admin_url() : home_url( '/' );
	}

	wp_safe_redirect( $redirect );
	exit;
}

/**
 * Avisos en la pantalla de acceso tras un intento caducado o bloqueado.
 *
 * @param WP_Error $errors Errores.
 * @return WP_Error
 */
function fcc_2fa_login_messages( $errors ) {
	$state = isset( $_GET['fcc_2fa'] ) ? sanitize_key( wp_unslash( $_GET['fcc_2fa'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( 'expired' === $state ) {
		$errors->add( 'fcc_2fa', __( 'El código ha caducado. Vuelve a entrar.', 'fc-core' ) );
	} elseif ( 'locked' === $state ) {
		$errors->add( 'fcc_2fa', __( 'Demasiados intentos con un código incorrecto. Vuelve a entrar.', 'fc-core' ) );
	}

	return $errors;
}

add_action( 'set_logged_in_cookie', 'fcc_2fa_session_opened', 10, 6 );
add_action( 'wp_login', 'fcc_2fa_after_password', 1, 2 );
add_action( 'login_form_fcc_2fa', 'fcc_2fa_handle_code' );
add_filter( 'wp_login_errors', 'fcc_2fa_login_messages' );

/*
 * Perfil del usuario.
 */

/**
 * Sección «Doble autenticación» del perfil.
 *
 * @param WP_User $user Usuario del perfil.
 */
function fcc_2fa_profile( $user ) {
	$own    = get_current_user_id() === $user->ID;
	$method = fcc_2fa_method( $user->ID );

	echo '<h2 id="fcc-2fa">' . esc_html__( 'Doble autenticación', 'fc-core' ) . '</h2>';
	wp_nonce_field( 'fcc_2fa_profile', 'fcc_2fa_nonce' );

	if ( ! $own ) {
		echo '<table class="form-table" role="presentation"><tr><th>' . esc_html__( 'Estado', 'fc-core' ) . '</th><td>';

		if ( '' === $method ) {
			esc_html_e( 'Este usuario no tiene activada la doble autenticación.', 'fc-core' );
		} else {
			echo esc_html( 'totp' === $method ? __( 'Activada con app de autenticación.', 'fc-core' ) : __( 'Activada con código por email.', 'fc-core' ) );
			echo '<br><label><input type="checkbox" name="fcc_2fa_reset" value="1"> ' . esc_html__( 'Quitar la doble autenticación a este usuario (por ejemplo, si ha perdido el móvil).', 'fc-core' ) . '</label>';
		}

		echo '</td></tr></table>';
		return;
	}

	$pending = (string) get_user_meta( $user->ID, 'fcc_2fa_pending', true );

	if ( '' === $pending ) {
		$pending = fcc_2fa_base32_encode( random_bytes( 20 ) );
		update_user_meta( $user->ID, 'fcc_2fa_pending', $pending );
	}

	$issuer = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$uri    = 'otpauth://totp/' . rawurlencode( $issuer . ':' . $user->user_login ) . '?secret=' . $pending . '&issuer=' . rawurlencode( $issuer ) . '&digits=' . FC_CORE_2FA_DIGITS . '&period=' . FC_CORE_2FA_STEP;
	$codes  = get_transient( 'fcc_2fa_codes_' . $user->ID );
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th><?php esc_html_e( 'Método', 'fc-core' ); ?></th>
			<td>
				<fieldset>
					<label><input type="radio" name="fcc_2fa_method" value="" <?php checked( $method, '' ); ?>> <?php esc_html_e( 'Desactivada', 'fc-core' ); ?></label><br>
					<label><input type="radio" name="fcc_2fa_method" value="totp" <?php checked( $method, 'totp' ); ?>> <?php esc_html_e( 'App de autenticación (Google Authenticator, Authy, 1Password…)', 'fc-core' ); ?></label><br>
					<label><input type="radio" name="fcc_2fa_method" value="email" <?php checked( $method, 'email' ); ?>> <?php echo esc_html( sprintf( /* translators: %s: email del usuario. */ __( 'Código por email (a %s)', 'fc-core' ), $user->user_email ) ); ?></label>
				</fieldset>
			</td>
		</tr>
		<?php if ( 'totp' !== $method ) : ?>
			<tr class="fcc-2fa-totp" <?php echo 'totp' === $method ? '' : 'hidden'; ?>>
				<th><?php esc_html_e( 'Configurar la app', 'fc-core' ); ?></th>
				<td>
					<p><?php esc_html_e( '1. Escanea este código con la app.', 'fc-core' ); ?></p>
					<div id="fcc-2fa-qr" data-uri="<?php echo esc_attr( $uri ); ?>" style="margin:8px 0;line-height:0"></div>
					<p class="description"><?php esc_html_e( 'Si no puedes escanearlo, escribe esta clave en la app:', 'fc-core' ); ?> <code><?php echo esc_html( trim( chunk_split( $pending, 4, ' ' ) ) ); ?></code></p>
					<p style="margin-top:12px"><label for="fcc_2fa_confirm"><?php esc_html_e( '2. Escribe el código de 6 cifras que te da la app y guarda el perfil:', 'fc-core' ); ?></label><br>
					<input type="text" id="fcc_2fa_confirm" name="fcc_2fa_confirm" class="regular-text" inputmode="numeric" autocomplete="one-time-code" style="max-width:10em"></p>
				</td>
			</tr>
		<?php else : ?>
			<tr>
				<th><?php esc_html_e( 'Códigos de recuperación', 'fc-core' ); ?></th>
				<td>
					<?php if ( is_array( $codes ) ) : ?>
						<p><strong><?php esc_html_e( 'Guarda estos códigos en un sitio seguro. Cada uno sirve una sola vez para entrar sin el móvil, y no se vuelven a mostrar:', 'fc-core' ); ?></strong></p>
						<p><code style="display:inline-block;padding:8px 12px;line-height:1.8"><?php echo wp_kses( implode( '<br>', array_map( 'esc_html', $codes ) ), array( 'br' => array() ) ); ?></code></p>
						<?php delete_transient( 'fcc_2fa_codes_' . $user->ID ); ?>
					<?php else : ?>
						<p>
						<?php
						/* translators: %d: códigos que quedan. */
						echo esc_html( sprintf( __( 'Te quedan %d códigos sin usar.', 'fc-core' ), count( (array) get_user_meta( $user->ID, 'fcc_2fa_backup', true ) ) ) );
						?>
						</p>
					<?php endif; ?>
					<label><input type="checkbox" name="fcc_2fa_new_codes" value="1"> <?php esc_html_e( 'Crear códigos nuevos (los anteriores dejan de valer)', 'fc-core' ); ?></label>
				</td>
			</tr>
		<?php endif; ?>
	</table>
	<?php
}

/**
 * Guarda la sección del perfil.
 *
 * @param WP_Error $errors Errores del perfil.
 * @param bool     $update Si es una actualización.
 * @param stdClass $user   Datos del usuario.
 */
function fcc_2fa_profile_save( $errors, $update, $user ) {
	if ( ! $update || empty( $user->ID ) || ! isset( $_POST['fcc_2fa_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['fcc_2fa_nonce'] ) ), 'fcc_2fa_profile' ) ) {
		return;
	}

	$user_id = (int) $user->ID;

	// Otro usuario: solo se puede quitar.
	if ( get_current_user_id() !== $user_id ) {
		if ( ! empty( $_POST['fcc_2fa_reset'] ) && current_user_can( 'edit_user', $user_id ) ) {
			fcc_2fa_disable( $user_id );
		}
		return;
	}

	$method  = isset( $_POST['fcc_2fa_method'] ) ? sanitize_key( wp_unslash( $_POST['fcc_2fa_method'] ) ) : '';
	$current = fcc_2fa_method( $user_id );

	if ( '' === $method ) {
		if ( '' !== $current ) {
			fcc_2fa_disable( $user_id );
		}
		return;
	}

	if ( 'email' === $method ) {
		update_user_meta( $user_id, 'fcc_2fa_method', 'email' );
		return;
	}

	if ( 'totp' !== $method ) {
		return;
	}

	if ( 'totp' === $current ) {
		if ( ! empty( $_POST['fcc_2fa_new_codes'] ) ) {
			set_transient( 'fcc_2fa_codes_' . $user_id, fcc_2fa_new_backup_codes( $user_id ), 10 * MINUTE_IN_SECONDS );
		}
		return;
	}

	$pending = (string) get_user_meta( $user_id, 'fcc_2fa_pending', true );
	$confirm = isset( $_POST['fcc_2fa_confirm'] ) ? sanitize_text_field( wp_unslash( $_POST['fcc_2fa_confirm'] ) ) : '';

	if ( ! fcc_2fa_check_totp( $pending, $confirm ) ) {
		$errors->add( 'fcc_2fa', __( '<strong>Doble autenticación</strong>: el código de la app no es correcto. Escanea el código QR y escribe el código que sale en la app.', 'fc-core' ) );
		return;
	}

	update_user_meta( $user_id, 'fcc_2fa_secret', $pending );
	update_user_meta( $user_id, 'fcc_2fa_method', 'totp' );
	update_user_meta( $user_id, 'fcc_2fa_last_step', (int) floor( time() / FC_CORE_2FA_STEP ) );
	delete_user_meta( $user_id, 'fcc_2fa_pending' );
	set_transient( 'fcc_2fa_codes_' . $user_id, fcc_2fa_new_backup_codes( $user_id ), 10 * MINUTE_IN_SECONDS );
}

/**
 * Código QR y mostrar u ocultar la configuración de la app en el perfil.
 *
 * @param string $hook Página del escritorio.
 */
function fcc_2fa_profile_assets( $hook ) {
	if ( 'profile.php' !== $hook ) {
		return;
	}

	wp_enqueue_script( 'fcc-qrcode', FC_CORE_URL . 'modules/two-factor/qrcode.js', array(), '1.4.4', true );
	wp_add_inline_script(
		'fcc-qrcode',
		'(function(){var b=document.getElementById("fcc-2fa-qr");if(b&&window.qrcode){var q=qrcode(0,"M");q.addData(b.getAttribute("data-uri"));q.make();b.innerHTML=q.createSvgTag({cellSize:4,margin:4});}'
		. 'var row=document.querySelector(".fcc-2fa-totp");if(!row)return;document.querySelectorAll("input[name=fcc_2fa_method]").forEach(function(r){r.addEventListener("change",function(){row.hidden=!(r.checked&&r.value==="totp");});});})();'
	);
}

/**
 * Aviso a los administradores que no tienen la doble autenticación.
 */
function fcc_2fa_admin_notice() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	if ( ! current_user_can( 'manage_options' ) || '' !== fcc_2fa_method( get_current_user_id() ) || ( $screen && 'profile' === $screen->id ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
		esc_html__( 'Tu cuenta de administrador no tiene la doble autenticación activada.', 'fc-core' ),
		esc_url( admin_url( 'profile.php#fcc-2fa' ) ),
		esc_html__( 'Activarla', 'fc-core' )
	);
}

add_action( 'show_user_profile', 'fcc_2fa_profile' );
add_action( 'edit_user_profile', 'fcc_2fa_profile' );
add_action( 'user_profile_update_errors', 'fcc_2fa_profile_save', 10, 3 );
add_action( 'admin_enqueue_scripts', 'fcc_2fa_profile_assets' );
add_action( 'admin_notices', 'fcc_2fa_admin_notice' );

/**
 * Aviso en FC Core > Inicio: administradores sin la doble autenticación.
 *
 * @param array $alerts Avisos.
 * @return array
 */
function fcc_2fa_dashboard_alert( $alerts ) {
	$missing = array();

	foreach ( get_users( array( 'role' => 'administrator', 'fields' => array( 'ID', 'user_login' ) ) ) as $user ) {
		if ( '' === fcc_2fa_method( (int) $user->ID ) ) {
			$missing[] = $user->user_login;
		}
	}

	if ( $missing ) {
		$alerts[] = array(
			'text'  => esc_html(
				sprintf(
					/* translators: 1: número, 2: usuarios. */
					_n( '%1$d administrador sin doble autenticación: %2$s.', '%1$d administradores sin doble autenticación: %2$s.', count( $missing ), 'fc-core' ),
					count( $missing ),
					implode( ', ', $missing )
				)
			),
			'url'   => admin_url( 'users.php?role=administrator' ),
			'link'  => __( 'Ver usuarios', 'fc-core' ),
			'level' => 'warn',
			'cap'   => fcc_section_capability( 'seguridad' ),
		);
	}

	return $alerts;
}
add_filter( 'fcc_dashboard_alerts', 'fcc_2fa_dashboard_alert' );
