<?php
/**
 * Confirmar el email al registrarse: quien se crea una cuenta no puede entrar
 * hasta demostrar que el email es suyo.
 *
 * - Solo afecta a las cuentas que se crea uno mismo con el módulo encendido
 *   (WordPress, WooCommerce o un formulario). Las que ya existían y las que crea
 *   alguien con permiso para crear usuarios, cron o WP-CLI no se tocan.
 * - Registro de WordPress: el email de siempre, con el enlace para elegir la
 *   contraseña, ya demuestra que el buzón es suyo; no se manda otro.
 * - Resto de registros: email con un enlace que lleva a un botón «Confirmar mi
 *   email». El botón evita que confirmen solos los antivirus que abren los enlaces.
 * - WooCommerce, al comprar: la compra sigue sin cortes y la sesión se mantiene;
 *   la confirmación se pide la próxima vez que se entre.
 * - Las cuentas sin confirmar se borran solas a los días que diga la ficha, salvo
 *   que tengan contenido, pedidos, algún acceso o permiso para editar.
 * - Al apagar el módulo o desactivar el plugin, las pendientes dejan de estarlo.
 *
 * Una cuenta pendiente tiene el metadato fcc_verify_since (cuándo se creó);
 * fcc_verify_token guarda el enlace en curso (solo su hash).
 *
 * En multisitio no hace nada: WordPress ya pide activar la cuenta por email.
 *
 * Filtros: fcc_verify_required, fcc_verify_allow_session, fcc_verify_login_url y
 * fcc_verify_can_delete. Acción: fcc_email_verified.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

const FC_CORE_VERIFY_TTL      = 3 * DAY_IN_SECONDS;
const FC_CORE_VERIFY_THROTTLE = 5 * MINUTE_IN_SECONDS;

/**
 * Días tras los que se borra una cuenta sin confirmar (0, nunca).
 *
 * @return int
 */
function fcc_verify_days() {
	$value = get_option( 'fcc_email_verify', array() );

	return is_array( $value ) && isset( $value['days'] ) ? max( 0, (int) $value['days'] ) : 7;
}

/**
 * ¿Está la cuenta sin confirmar?
 *
 * @param int $user_id Usuario.
 * @return bool
 */
function fcc_verify_is_pending( $user_id ) {
	return $user_id && (int) get_user_meta( $user_id, 'fcc_verify_since', true ) > 0;
}

/*
 * Alta de la cuenta.
 */

/**
 * Marca como pendiente la cuenta que se acaba de crear uno mismo.
 *
 * @param int $user_id Usuario.
 */
function fcc_verify_user_registered( $user_id ) {
	$required = ! is_multisite() && ! current_user_can( 'create_users' ) && ! in_array( fcc_request_context(), array( 'cli', 'cron' ), true );

	/**
	 * ¿Tiene que confirmar su email esta cuenta nueva?
	 *
	 * @param bool $required Según quién la ha creado.
	 * @param int  $user_id  Usuario.
	 */
	if ( ! apply_filters( 'fcc_verify_required', $required, $user_id ) ) {
		return;
	}

	update_user_meta( $user_id, 'fcc_verify_since', time() );
	fcc_verify_schedule();
	fcc_verify_queue( $user_id );
}

/**
 * Cuentas a las que hay que mandar el email al terminar la petición. Se espera
 * por si el registro es el de WordPress (que ya manda el suyo) o si el plugin
 * que lo ha hecho ya había confirmado el email.
 *
 * @param int  $user_id Usuario (0, solo consultar).
 * @param bool $remove  Quitarlo de la lista.
 * @return int[]
 */
function fcc_verify_queue( $user_id = 0, $remove = false ) {
	static $queue = array();

	if ( $user_id && $remove ) {
		unset( $queue[ $user_id ] );
	} elseif ( $user_id ) {
		$queue[ $user_id ] = (int) $user_id;
	}

	return $queue;
}

/**
 * Registro de WordPress: su email lleva el enlace para elegir la contraseña.
 *
 * @param int $user_id Usuario.
 */
function fcc_verify_native_registered( $user_id ) {
	fcc_verify_queue( $user_id, true );
}

/**
 * Manda los emails de confirmación pendientes de esta petición.
 */
function fcc_verify_send_queue() {
	foreach ( fcc_verify_queue() as $user_id ) {
		fcc_verify_queue( $user_id, true );
		fcc_verify_send( $user_id );
	}
}

/**
 * Manda el email con el enlace de confirmación.
 *
 * @param int $user_id Usuario.
 * @return bool false si no está pendiente o si se le acaba de mandar otro.
 */
function fcc_verify_send( $user_id ) {
	$user = get_userdata( $user_id );

	if ( ! $user || ! fcc_verify_is_pending( $user_id ) ) {
		return false;
	}

	$last = get_user_meta( $user_id, 'fcc_verify_token', true );

	if ( is_array( $last ) && (int) $last['sent'] + FC_CORE_VERIFY_THROTTLE > time() ) {
		return false;
	}

	$key = wp_generate_password( 40, false, false );

	update_user_meta(
		$user_id,
		'fcc_verify_token',
		array(
			'hash'    => wp_hash( $key ),
			'email'   => $user->user_email,
			'sent'    => time(),
			'expires' => time() + FC_CORE_VERIFY_TTL,
		)
	);

	$url = add_query_arg(
		array(
			'action'   => 'fcc_verify',
			'fcc_user' => (int) $user_id,
			'fcc_key'  => $key,
		),
		wp_login_url()
	);

	return wp_mail(
		$user->user_email,
		/* translators: %s: nombre de la web. */
		sprintf( __( 'Confirma tu email en %s', 'fc-core' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
		sprintf(
			/* translators: 1: nombre de la web, 2: enlace, 3: días. */
			__( "Alguien ha creado una cuenta en %1\$s con este email. Si has sido tú, confírmalo aquí para poder entrar:\n\n%2\$s\n\nEl enlace caduca en %3\$d días. Si no has sido tú, no hagas nada.", 'fc-core' ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			$url,
			(int) ( FC_CORE_VERIFY_TTL / DAY_IN_SECONDS )
		)
	);
}

/**
 * Da por confirmado el email.
 *
 * @param int    $user_id Usuario.
 * @param string $how     Cómo: link, password o admin.
 */
function fcc_verify_confirm( $user_id, $how = 'link' ) {
	if ( ! fcc_verify_is_pending( $user_id ) ) {
		return;
	}

	delete_user_meta( $user_id, 'fcc_verify_since' );
	delete_user_meta( $user_id, 'fcc_verify_token' );
	fcc_verify_queue( $user_id, true );

	/**
	 * Un usuario ha confirmado su email.
	 *
	 * @param int    $user_id Usuario.
	 * @param string $how     link (enlace), password (contraseña elegida desde el email) o admin (a mano).
	 */
	do_action( 'fcc_email_verified', $user_id, $how );
}

/**
 * Elegir la contraseña con el enlace recibido por email también lo confirma.
 *
 * @param WP_User $user Usuario.
 */
function fcc_verify_password_reset( $user ) {
	if ( $user instanceof WP_User ) {
		fcc_verify_confirm( $user->ID, 'password' );
	}
}

/**
 * Gravity Forms, registro con activación por email: ya está confirmado.
 *
 * @param int $user_id Usuario.
 */
function fcc_verify_gravity_activated( $user_id ) {
	fcc_verify_confirm( (int) $user_id, 'link' );
}

/*
 * Acceso.
 */

/**
 * No deja entrar a una cuenta sin confirmar. Va después de comprobar la
 * contraseña: a quien no la sabe no se le dice nada.
 *
 * @param WP_User|WP_Error|null $user Resultado hasta ahora.
 * @return WP_User|WP_Error|null
 */
function fcc_verify_authenticate( $user ) {
	if ( ! $user instanceof WP_User || ! fcc_verify_is_pending( $user->ID ) ) {
		return $user;
	}

	return new WP_Error(
		'fcc_email_unverified',
		sprintf(
			/* translators: %s: enlace para mandar otro email. */
			__( '<strong>Falta un paso:</strong> confirma tu email con el enlace que te hemos enviado. Si no te ha llegado, mira en el correo no deseado o %s.', 'fc-core' ),
			'<a href="' . esc_url( fcc_verify_resend_url( $user->ID ) ) . '">' . esc_html__( 'pide otro', 'fc-core' ) . '</a>'
		)
	);
}

/**
 * Tampoco se abre sesión sola al registrarse (lo hacen WooCommerce y otros).
 *
 * @param bool   $send       Si se mandan las cookies.
 * @param int    $expire     Caducidad de la cookie.
 * @param int    $expiration Caducidad de la sesión.
 * @param int    $user_id    Usuario (0 al cerrar sesión).
 * @param string $scheme     Tipo de cookie.
 * @param string $token      Sesión que se acaba de crear.
 * @return bool
 */
function fcc_verify_auth_cookies( $send, $expire = 0, $expiration = 0, $user_id = 0, $scheme = '', $token = '' ) {
	if ( ! $send || ! $user_id || ! fcc_verify_is_pending( $user_id ) ) {
		return $send;
	}

	// Al comprar en WooCommerce no se corta la sesión: el cliente tiene que poder pagar y ver su pedido.
	$allow = did_action( 'woocommerce_checkout_process' ) || ( class_exists( 'WooCommerce', false ) && 'rest' === fcc_request_context() );

	/**
	 * ¿Puede abrirse la sesión de una cuenta sin confirmar?
	 *
	 * @param bool $allow   Solo al comprar en WooCommerce.
	 * @param int  $user_id Usuario.
	 */
	$allow = (bool) apply_filters( 'fcc_verify_allow_session', $allow, $user_id );

	// Sin rastro de la sesión: si quedara, parecería que la cuenta se ha usado y no se borraría nunca.
	if ( ! $allow && '' !== $token ) {
		WP_Session_Tokens::get_instance( $user_id )->destroy( $token );
	}

	return $allow;
}

/**
 * WooCommerce > Mi cuenta: tras registrarse, aviso en lugar de entrar.
 *
 * @param bool $login   Si entra o no.
 * @param int  $user_id Usuario.
 * @return bool
 */
function fcc_verify_woo_login( $login, $user_id = 0 ) {
	if ( ! fcc_verify_is_pending( $user_id ) ) {
		return $login;
	}

	if ( function_exists( 'wc_add_notice' ) ) {
		wc_add_notice( esc_html__( 'Te hemos enviado un email para confirmar tu dirección. Ábrelo y pulsa el enlace para poder entrar.', 'fc-core' ), 'notice' );
	}

	return false;
}

/**
 * Firma del enlace «pide otro».
 *
 * @param int $user_id Usuario.
 * @return string
 */
function fcc_verify_resend_hash( $user_id ) {
	return wp_hash( 'fcc_verify_resend|' . (int) $user_id . '|' . (int) get_user_meta( $user_id, 'fcc_verify_since', true ) );
}

/**
 * Enlace para mandar otro email. Solo se enseña a quien sabe la contraseña.
 *
 * @param int $user_id Usuario.
 * @return string
 */
function fcc_verify_resend_url( $user_id ) {
	return add_query_arg(
		array(
			'action'   => 'fcc_verify_resend',
			'fcc_user' => (int) $user_id,
			'fcc_key'  => fcc_verify_resend_hash( $user_id ),
		),
		wp_login_url()
	);
}

/**
 * A dónde se va a entrar después de confirmar.
 *
 * @return string
 */
function fcc_verify_login_url() {
	$url = function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'myaccount' ) > 0 ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();

	/**
	 * Página de acceso a la que se manda tras confirmar el email.
	 *
	 * @param string $url URL.
	 */
	return (string) apply_filters( 'fcc_verify_login_url', $url );
}

/**
 * Página sencilla con el aspecto de la pantalla de acceso, y fin de la petición.
 *
 * @param string $message Mensaje.
 * @param string $button  Texto del botón, que lleva a la página de acceso ('' sin botón).
 * @param bool   $error   Si es un error.
 */
function fcc_verify_page( $message, $button = '', $error = false ) {
	$errors = new WP_Error();

	if ( $error ) {
		$errors->add( 'fcc_verify', esc_html( $message ) );
	}

	login_header( __( 'Confirma tu email', 'fc-core' ), $error ? '' : '<p class="message">' . esc_html( $message ) . '</p>', $errors );

	if ( '' !== $button ) {
		echo '<p style="margin-top:20px;text-align:center"><a class="button button-primary button-large" style="float:none" href="' . esc_url( fcc_verify_login_url() ) . '">' . esc_html( $button ) . '</a></p>';
	}

	login_footer();
	exit;
}

/**
 * Enlace del email (wp-login.php?action=fcc_verify): botón y confirmación.
 */
function fcc_verify_handle_link() {
	// phpcs:disable WordPress.Security.NonceVerification -- la clave de un solo uso hace de nonce.
	$user_id = isset( $_REQUEST['fcc_user'] ) ? absint( $_REQUEST['fcc_user'] ) : 0;
	$key     = isset( $_REQUEST['fcc_key'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['fcc_key'] ) ) : '';
	$confirm = ! empty( $_POST['fcc_verify_confirm'] );
	// phpcs:enable

	nocache_headers();

	$user  = get_userdata( $user_id );
	$token = $user && fcc_verify_is_pending( $user_id ) ? get_user_meta( $user_id, 'fcc_verify_token', true ) : array();
	$valid = is_array( $token ) && ! empty( $token['hash'] ) && '' !== $key && hash_equals( $token['hash'], wp_hash( $key ) )
		&& time() <= (int) $token['expires'] && $token['email'] === $user->user_email;

	if ( ! $valid ) {
		fcc_verify_page( __( 'Este enlace ya se ha usado o ha caducado. Prueba a entrar: si falta confirmar tu email, podrás pedir otro.', 'fc-core' ), __( 'Entrar', 'fc-core' ), true );
	}

	if ( $confirm ) {
		fcc_verify_confirm( $user_id, 'link' );
		fcc_verify_page( __( 'Email confirmado. Ya puedes entrar en tu cuenta.', 'fc-core' ), __( 'Entrar', 'fc-core' ) );
	}

	/* translators: %s: email. */
	login_header( __( 'Confirma tu email', 'fc-core' ), '<p class="message">' . esc_html( sprintf( __( 'Pulsa el botón para confirmar que %s es tu email.', 'fc-core' ), $user->user_email ) ) . '</p>' );
	?>
	<form name="fccverifyform" id="loginform" action="<?php echo esc_url( add_query_arg( 'action', 'fcc_verify', wp_login_url() ) ); ?>" method="post">
		<input type="hidden" name="fcc_user" value="<?php echo (int) $user_id; ?>">
		<input type="hidden" name="fcc_key" value="<?php echo esc_attr( $key ); ?>">
		<p class="submit">
			<input type="submit" name="fcc_verify_confirm" id="wp-submit" class="button button-primary button-large" value="<?php esc_attr_e( 'Confirmar mi email', 'fc-core' ); ?>">
		</p>
	</form>
	<?php
	login_footer();
	exit;
}

/**
 * Enlace «pide otro» (wp-login.php?action=fcc_verify_resend).
 */
function fcc_verify_handle_resend() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- el enlace va firmado.
	$user_id = isset( $_GET['fcc_user'] ) ? absint( $_GET['fcc_user'] ) : 0;
	$key     = isset( $_GET['fcc_key'] ) ? sanitize_text_field( wp_unslash( $_GET['fcc_key'] ) ) : '';
	// phpcs:enable

	nocache_headers();

	if ( ! fcc_verify_is_pending( $user_id ) || ! hash_equals( fcc_verify_resend_hash( $user_id ), $key ) ) {
		fcc_verify_page( __( 'Este enlace ya no vale. Prueba a entrar.', 'fc-core' ), __( 'Entrar', 'fc-core' ), true );
	}

	fcc_verify_send( $user_id );
	fcc_verify_page( __( 'Te hemos enviado un email con el enlace para confirmar tu dirección. Puede tardar unos minutos; mira también en el correo no deseado.', 'fc-core' ) );
}

/*
 * Limpieza.
 */

/**
 * Programa la limpieza diaria.
 */
function fcc_verify_schedule() {
	if ( ! wp_next_scheduled( 'fcc_verify_prune' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'fcc_verify_prune' );
	}
}

/**
 * ¿Se puede borrar una cuenta sin confirmar? No si tiene contenido, pedidos,
 * algún acceso o permiso para editar.
 *
 * @param int $user_id Usuario.
 * @return bool
 */
function fcc_verify_can_delete( $user_id ) {
	global $wpdb;

	$can = ! user_can( $user_id, 'edit_posts' ) && ! get_user_meta( $user_id, 'fcc_last_login', true ) && ! get_user_meta( $user_id, 'session_tokens', true );

	if ( $can ) {
		$can = ! $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_author = %d LIMIT 1", $user_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	if ( $can && function_exists( 'wc_get_customer_order_count' ) ) {
		$can = 0 === (int) wc_get_customer_order_count( $user_id );
	}

	/**
	 * ¿Se puede borrar esta cuenta sin confirmar?
	 *
	 * @param bool $can     Sin contenido, pedidos, accesos ni permiso para editar.
	 * @param int  $user_id Usuario.
	 */
	return (bool) apply_filters( 'fcc_verify_can_delete', $can, $user_id );
}

/**
 * Borra las cuentas que llevan demasiados días sin confirmar.
 */
function fcc_verify_prune() {
	$days = fcc_verify_days();

	if ( ! $days || is_multisite() ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/user.php';

	$done = 0;
	$ids  = get_users(
		array(
			'fields'     => 'ID',
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- una vez al día.
				array(
					'key'     => 'fcc_verify_since',
					'value'   => time() - $days * DAY_IN_SECONDS,
					'compare' => '<',
					'type'    => 'NUMERIC',
				),
			),
		)
	);

	foreach ( $ids as $id ) {
		if ( $done >= 500 ) {
			break;
		}

		if ( fcc_verify_can_delete( (int) $id ) ) {
			wp_delete_user( (int) $id );
			++$done;
		}
	}
}

/**
 * Nadie queda pendiente: al apagar el módulo o desactivar el plugin. Si no, al
 * volver a encenderlo se bloquearían (y borrarían) cuentas que ya se usan.
 */
function fcc_verify_release_all() {
	delete_metadata( 'user', 0, 'fcc_verify_since', '', true );
	delete_metadata( 'user', 0, 'fcc_verify_token', '', true );
	wp_clear_scheduled_hook( 'fcc_verify_prune' );
}

/**
 * Al guardar los módulos: si este se apaga, fuera los pendientes.
 *
 * @param mixed $old   Lista anterior.
 * @param mixed $value Lista nueva.
 */
function fcc_verify_modules_updated( $old, $value ) {
	if ( ! in_array( 'email-verify', (array) $value, true ) ) {
		fcc_verify_release_all();
	}
}

/*
 * Escritorio > Usuarios.
 */

/**
 * Cuentas sin confirmar.
 *
 * @return int
 */
function fcc_verify_count() {
	global $wpdb;

	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = 'fcc_verify_since'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}

/**
 * ¿Se está viendo el filtro «Email sin confirmar»?
 *
 * @return bool
 */
function fcc_verify_is_view() {
	return isset( $_GET['fcc_verify'] ) && 'pending' === sanitize_key( wp_unslash( $_GET['fcc_verify'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/**
 * Filtro «Email sin confirmar (N)» sobre la lista.
 *
 * @param array $views Filtros.
 * @return array
 */
function fcc_verify_views( $views ) {
	$count = fcc_verify_count();

	if ( $count || fcc_verify_is_view() ) {
		$views['fcc_verify'] = sprintf(
			'<a href="%s"%s>%s <span class="count">(%s)</span></a>',
			esc_url( add_query_arg( 'fcc_verify', 'pending', admin_url( 'users.php' ) ) ),
			fcc_verify_is_view() ? ' class="current" aria-current="page"' : '',
			esc_html__( 'Email sin confirmar', 'fc-core' ),
			esc_html( number_format_i18n( $count ) )
		);
	}

	return $views;
}

/**
 * Aplica el filtro a la lista de usuarios.
 *
 * @param array $args Argumentos de la consulta.
 * @return array
 */
function fcc_verify_list_args( $args ) {
	if ( fcc_verify_is_view() ) {
		$args['meta_key']     = 'fcc_verify_since'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- solo al pulsar el filtro.
		$args['meta_compare'] = 'EXISTS';
	}

	return $args;
}

/**
 * Enlace de una acción sobre una cuenta pendiente.
 *
 * @param int    $user_id Usuario.
 * @param string $what    confirm o resend.
 * @return string
 */
function fcc_verify_action_url( $user_id, $what ) {
	return wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'fcc_verify_user',
				'user'   => (int) $user_id,
				'do'     => $what,
			),
			admin_url( 'admin-post.php' )
		),
		'fcc_verify_user_' . (int) $user_id
	);
}

/**
 * Acciones en la fila de una cuenta pendiente.
 *
 * @param array   $actions Acciones.
 * @param WP_User $user    Usuario.
 * @return array
 */
function fcc_verify_row_actions( $actions, $user ) {
	if ( fcc_verify_is_pending( $user->ID ) && current_user_can( 'edit_user', $user->ID ) ) {
		$actions['fcc_verify_confirm'] = '<a href="' . esc_url( fcc_verify_action_url( $user->ID, 'confirm' ) ) . '">' . esc_html__( 'Dar por confirmado', 'fc-core' ) . '</a>';
		$actions['fcc_verify_resend']  = '<a href="' . esc_url( fcc_verify_action_url( $user->ID, 'resend' ) ) . '">' . esc_html__( 'Reenviar email de confirmación', 'fc-core' ) . '</a>';
	}

	return $actions;
}

/**
 * Hace la acción pedida desde la lista.
 */
function fcc_verify_admin_action() {
	$user_id = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0;
	$what    = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';

	check_admin_referer( 'fcc_verify_user_' . $user_id );

	if ( ! $user_id || ! current_user_can( 'edit_user', $user_id ) || ! current_user_can( 'list_users' ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ), 403 );
	}

	$done = 'wait';

	if ( 'confirm' === $what ) {
		fcc_verify_confirm( $user_id, 'admin' );
		$done = 'confirmed';
	} elseif ( 'resend' === $what && fcc_verify_send( $user_id ) ) {
		$done = 'sent';
	}

	wp_safe_redirect( add_query_arg( 'fcc_verify_done', $done, admin_url( 'users.php' ) ) );
	exit;
}

/**
 * Resultado de la acción.
 */
function fcc_verify_admin_notice() {
	$done  = isset( $_GET['fcc_verify_done'] ) ? sanitize_key( wp_unslash( $_GET['fcc_verify_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$texts = array(
		'confirmed' => array( 'success', __( 'Email dado por confirmado: ya puede entrar.', 'fc-core' ) ),
		'sent'      => array( 'success', __( 'Email de confirmación enviado.', 'fc-core' ) ),
		'wait'      => array( 'warning', __( 'No se ha enviado: se le mandó otro hace menos de 5 minutos o el envío ha fallado.', 'fc-core' ) ),
	);

	if ( isset( $texts[ $done ] ) && current_user_can( 'list_users' ) ) {
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $texts[ $done ][0] ), esc_html( $texts[ $done ][1] ) );
	}
}

/**
 * Línea de estado.
 *
 * @return string HTML.
 */
function fcc_verify_status() {
	if ( is_multisite() ) {
		return esc_html__( 'En multisitio no hace nada: WordPress ya pide activar la cuenta por email.', 'fc-core' );
	}

	$count = fcc_verify_count();

	if ( ! $count ) {
		return esc_html__( 'Ninguna cuenta sin confirmar.', 'fc-core' );
	}

	/* translators: %d: número de cuentas. */
	return esc_html( sprintf( _n( '%d cuenta sin confirmar.', '%d cuentas sin confirmar.', $count, 'fc-core' ), $count ) )
		. ' <a href="' . esc_url( add_query_arg( 'fcc_verify', 'pending', admin_url( 'users.php' ) ) ) . '">' . esc_html__( 'Ver', 'fc-core' ) . '</a>';
}

/*
 * Ajustes.
 */

/**
 * Pestaña.
 *
 * @param array $tabs Pestañas.
 * @return array
 */
function fcc_verify_settings_tab( $tabs ) {
	$tabs['confirmar-email'] = __( 'Confirmar el email al registrarse', 'fc-core' );

	return $tabs;
}

/**
 * Limpia los ajustes.
 *
 * @param mixed $value Datos del formulario.
 * @return array
 */
function fcc_verify_sanitize( $value ) {
	return array( 'days' => is_array( $value ) && isset( $value['days'] ) ? min( 365, absint( $value['days'] ) ) : 7 );
}

/**
 * Registra los ajustes.
 */
function fcc_verify_register_settings() {
	$page = fcc_settings_page( 'confirmar-email' );

	register_setting(
		$page,
		'fcc_email_verify',
		array(
			'type'              => 'array',
			'default'           => array( 'days' => 7 ),
			'sanitize_callback' => 'fcc_verify_sanitize',
		)
	);

	add_settings_section( 'fcc_email_verify', __( 'Cuentas sin confirmar', 'fc-core' ), '__return_false', $page );
	add_settings_field( 'fcc_email_verify_days', __( 'Borrarlas a los', 'fc-core' ), 'fcc_verify_field_days', $page, 'fcc_email_verify', array( 'label_for' => 'fcc_email_verify_days' ) );
}

/**
 * Campo: días.
 */
function fcc_verify_field_days() {
	?>
	<input type="number" min="0" max="365" class="small-text" id="fcc_email_verify_days" name="fcc_email_verify[days]" value="<?php echo esc_attr( (string) fcc_verify_days() ); ?>"> <?php esc_html_e( 'días', 'fc-core' ); ?>
	<p class="description"><?php esc_html_e( 'Con 0 no se borran. Nunca se borra una cuenta con contenido, pedidos, algún acceso o permiso para editar.', 'fc-core' ); ?></p>
	<?php
}

add_action( 'user_register', 'fcc_verify_user_registered', 5 );
add_action( 'register_new_user', 'fcc_verify_native_registered', 5 );
add_action( 'shutdown', 'fcc_verify_send_queue', 5 );
add_action( 'password_reset', 'fcc_verify_password_reset', 5 );
add_action( 'gform_activate_user', 'fcc_verify_gravity_activated', 5 );
add_filter( 'authenticate', 'fcc_verify_authenticate', 40 );
add_filter( 'send_auth_cookies', 'fcc_verify_auth_cookies', 10, 6 );
add_filter( 'woocommerce_registration_auth_new_customer', 'fcc_verify_woo_login', 20, 2 );
add_action( 'login_form_fcc_verify', 'fcc_verify_handle_link' );
add_action( 'login_form_fcc_verify_resend', 'fcc_verify_handle_resend' );
add_action( 'fcc_verify_prune', 'fcc_verify_prune' );
add_action( 'update_option_fcc_modules', 'fcc_verify_modules_updated', 10, 2 );
add_filter( 'views_users', 'fcc_verify_views' );
add_filter( 'users_list_table_query_args', 'fcc_verify_list_args' );
add_filter( 'user_row_actions', 'fcc_verify_row_actions', 10, 2 );
add_action( 'admin_post_fcc_verify_user', 'fcc_verify_admin_action' );
add_action( 'admin_notices', 'fcc_verify_admin_notice' );
add_filter( 'fcc_settings_tabs', 'fcc_verify_settings_tab', 8 );
add_action( 'fcc_register_settings', 'fcc_verify_register_settings' );
