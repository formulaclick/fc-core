<?php
/**
 * Contraseñas seguras: al crear o cambiar una contraseña se rechazan las
 * débiles y las que salen en filtraciones conocidas.
 *
 * - Mínimo 12 caracteres para quien puede editar la web y 8 para el resto
 *   (clientes, suscriptores). Sin el nombre de usuario ni el email dentro.
 * - Filtraciones: Pwned Passwords (haveibeenpwned.com). Solo se mandan los 5
 *   primeros caracteres del hash SHA-1, nunca la contraseña, el usuario ni la
 *   dirección de la web. Si el servicio no responde, no se bloquea a nadie.
 * - Se comprueba en el perfil, al crear un usuario, al recuperar la contraseña y
 *   en WooCommerce (registro, compra clásica y datos de la cuenta).
 * - Las contraseñas que ya hay siguen valiendo hasta que se cambien.
 *
 * Filtros: fcc_password_min_length y fcc_password_check_leaks.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿Sale la contraseña en alguna filtración conocida?
 *
 * @param string $password Contraseña.
 * @return bool false también si no se ha podido comprobar.
 */
function fcc_password_is_leaked( $password ) {
	/**
	 * ¿Se consulta Pwned Passwords?
	 *
	 * @param bool $check true por defecto.
	 */
	if ( ! apply_filters( 'fcc_password_check_leaks', true ) ) {
		return false;
	}

	$hash     = strtoupper( sha1( $password ) );
	$response = wp_remote_get(
		'https://api.pwnedpasswords.com/range/' . substr( $hash, 0, 5 ),
		array(
			'timeout'    => 3,
			// El user-agent de serie de WordPress lleva la dirección de la web.
			'user-agent' => 'FC-Core',
			'headers'    => array( 'Add-Padding' => 'true' ),
		)
	);

	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return false;
	}

	// Las líneas de relleno llevan 0 apariciones.
	return (bool) preg_match( '/^' . substr( $hash, 5 ) . ':0*[1-9]/mi', wp_remote_retrieve_body( $response ) );
}

/**
 * Qué le pasa a una contraseña.
 *
 * @param string   $password Contraseña.
 * @param string[] $personal Nombre de usuario y email.
 * @param bool     $editor   Si es de alguien que puede editar la web.
 * @return string Mensaje, o cadena vacía si vale.
 */
function fcc_password_problem( $password, $personal, $editor ) {
	/**
	 * Longitud mínima de las contraseñas.
	 *
	 * @param int  $min    12 para quien edita la web, 8 para el resto.
	 * @param bool $editor Si puede editar la web.
	 */
	$min = (int) apply_filters( 'fcc_password_min_length', $editor ? 12 : 8, $editor );

	if ( mb_strlen( $password ) < $min ) {
		/* translators: %d: número de caracteres. */
		return sprintf( __( 'La contraseña tiene que tener al menos %d caracteres. Una frase de varias palabras es fácil de recordar.', 'fc-core' ), $min );
	}

	if ( count( array_unique( mb_str_split( $password ) ) ) < 5 ) {
		return __( 'La contraseña repite demasiado los mismos caracteres.', 'fc-core' );
	}

	foreach ( $personal as $text ) {
		$text = (string) strtok( (string) $text, '@' );

		if ( mb_strlen( $text ) >= 4 && false !== mb_stripos( $password, $text ) ) {
			return __( 'La contraseña no puede llevar dentro tu nombre de usuario ni tu email.', 'fc-core' );
		}
	}

	if ( fcc_password_is_leaked( $password ) ) {
		return __( 'Esa contraseña aparece en filtraciones de otras webs y es de las primeras que se prueban. Elige otra.', 'fc-core' );
	}

	return '';
}

/**
 * Añade el error, si lo hay.
 *
 * @param WP_Error $errors   Errores.
 * @param string   $password Contraseña.
 * @param string[] $personal Nombre de usuario y email.
 * @param bool     $editor   Si puede editar la web.
 */
function fcc_password_check( $errors, $password, $personal, $editor ) {
	if ( '' === $password || ! is_wp_error( $errors ) ) {
		return;
	}

	$problem = fcc_password_problem( $password, $personal, $editor );

	if ( '' !== $problem ) {
		$errors->add( 'pass', '<strong>' . esc_html__( 'Error:', 'fc-core' ) . '</strong> ' . esc_html( $problem ) );
	}
}

/**
 * Perfil y «Añadir usuario» del escritorio.
 *
 * @param WP_Error $errors Errores.
 * @param bool     $update Si es una edición.
 * @param stdClass $user   Datos del usuario.
 */
function fcc_password_profile( $errors, $update, $user ) {
	if ( empty( $user->user_pass ) ) {
		return;
	}

	$role   = ! empty( $user->role ) ? get_role( $user->role ) : null;
	$editor = ( $role && $role->has_cap( 'edit_posts' ) ) || ( $update && ! empty( $user->ID ) && user_can( (int) $user->ID, 'edit_posts' ) );

	fcc_password_check(
		$errors,
		(string) $user->user_pass,
		array( isset( $user->user_login ) ? $user->user_login : '', isset( $user->user_email ) ? $user->user_email : '' ),
		$editor
	);
}

/**
 * Contraseña nueva desde el enlace del email (WordPress y WooCommerce).
 *
 * @param WP_Error         $errors Errores.
 * @param WP_User|WP_Error $user   Usuario.
 */
function fcc_password_reset( $errors, $user ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- lo comprueba quien llama; una contraseña no se limpia.
	$password = '';

	foreach ( array( 'pass1', 'password_1' ) as $field ) {
		if ( ! empty( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ) {
			$password = trim( wp_unslash( $_POST[ $field ] ) );
			break;
		}
	}
	// phpcs:enable

	if ( $user instanceof WP_User ) {
		fcc_password_check( $errors, $password, array( $user->user_login, $user->user_email ), user_can( $user, 'edit_posts' ) );
	}
}

/**
 * WooCommerce > Mi cuenta: registro.
 *
 * @param WP_Error $errors   Errores.
 * @param string   $login    Nombre de usuario.
 * @param string   $password Contraseña ('' si la genera WooCommerce).
 * @param string   $email    Email.
 * @return WP_Error
 */
function fcc_password_woo_register( $errors, $login, $password, $email ) {
	fcc_password_check( $errors, (string) wp_unslash( $password ), array( $login, $email ), false );

	return $errors;
}

/**
 * WooCommerce: cuenta creada en la compra clásica.
 *
 * @param array    $data   Datos de la compra.
 * @param WP_Error $errors Errores.
 */
function fcc_password_woo_checkout( $data, $errors ) {
	if ( is_user_logged_in() || empty( $data['account_password'] ) ) {
		return;
	}

	fcc_password_check(
		$errors,
		(string) $data['account_password'],
		array( isset( $data['account_username'] ) ? $data['account_username'] : '', isset( $data['billing_email'] ) ? $data['billing_email'] : '' ),
		false
	);
}

/**
 * WooCommerce > Detalles de la cuenta.
 *
 * @param WP_Error $errors Errores.
 * @param stdClass $user   Datos del usuario.
 */
function fcc_password_woo_account( $errors, $user ) {
	$current = wp_get_current_user();

	if ( ! empty( $user->user_pass ) ) {
		fcc_password_check( $errors, (string) $user->user_pass, array( $current->user_login, $current->user_email ), user_can( $current, 'edit_posts' ) );
	}
}

add_action( 'user_profile_update_errors', 'fcc_password_profile', 10, 3 );
add_action( 'validate_password_reset', 'fcc_password_reset', 10, 2 );
add_filter( 'woocommerce_process_registration_errors', 'fcc_password_woo_register', 10, 4 );
add_action( 'woocommerce_after_checkout_validation', 'fcc_password_woo_checkout', 10, 2 );
add_action( 'woocommerce_save_account_details_errors', 'fcc_password_woo_account', 10, 2 );
