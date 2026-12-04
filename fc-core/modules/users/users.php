<?php
/**
 * Usuarios: cambiar el nombre de usuario y columna «Último acceso».
 *
 * Dos módulos comparten este archivo; cada parte comprueba el suyo.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/*
 * Cambiar el nombre de usuario (módulo username-change).
 */

/**
 * ¿Puede el usuario actual cambiar el nombre de usuario de otro?
 *
 * @param int $user_id Usuario que se edita.
 * @return bool
 */
function fcc_username_can_change( $user_id ) {
	if ( is_multisite() ) {
		return false;
	}

	/**
	 * Permiso para cambiar nombres de usuario. Por defecto, administradores.
	 *
	 * @param string $capability Permiso de WordPress.
	 */
	$capability = (string) apply_filters( 'fcc_username_capability', 'manage_options' );

	return current_user_can( $capability ) && current_user_can( 'edit_user', $user_id );
}

/**
 * Campo «Nuevo nombre de usuario» en el perfil. Un script lo pone debajo del nombre actual.
 *
 * @param WP_User $user Usuario que se edita.
 */
function fcc_username_field( $user ) {
	if ( ! fcc_username_can_change( $user->ID ) ) {
		return;
	}
	?>
	<table class="form-table" role="presentation" id="fcc-username-table">
		<tr class="fcc-username-wrap">
			<th scope="row"><label for="fcc_new_login"><?php esc_html_e( 'Nuevo nombre de usuario', 'fc-core' ); ?></label></th>
			<td>
				<input type="text" name="fcc_new_login" id="fcc_new_login" value="" class="regular-text" autocomplete="off" autocapitalize="none" spellcheck="false">
				<p class="description"><?php esc_html_e( 'Déjalo vacío para no cambiarlo. Letras, números, espacios y los signos _ . - @. La persona entrará con el nombre nuevo (o con su email); su contraseña no cambia.', 'fc-core' ); ?></p>
				<?php wp_nonce_field( 'fcc_username_' . $user->ID, 'fcc_username_nonce' ); ?>
			</td>
		</tr>
	</table>
	<script>
	( function () {
		var row = document.querySelector( '.fcc-username-wrap' );
		var login = document.querySelector( 'tr.user-user-login-wrap' );
		if ( row && login ) {
			login.parentNode.insertBefore( row, login.nextSibling );
			var table = document.getElementById( 'fcc-username-table' );
			if ( table && ! table.querySelector( 'tr' ) ) {
				table.remove();
			}
		}
	} )();
	</script>
	<?php
}

/**
 * Nombre nuevo enviado en el formulario, limpio, o cadena vacía.
 *
 * @param int $user_id Usuario que se edita.
 * @return string
 */
function fcc_username_posted( $user_id ) {
	if ( empty( $_POST['fcc_new_login'] ) || ! isset( $_POST['fcc_username_nonce'] ) ) {
		return '';
	}

	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['fcc_username_nonce'] ) ), 'fcc_username_' . $user_id ) ) {
		return '';
	}

	return trim( sanitize_user( wp_unslash( $_POST['fcc_new_login'] ), true ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_user() limpia el nombre.
}

/**
 * Comprueba un nombre de usuario nuevo.
 *
 * @param string $login   Nombre nuevo (ya limpio).
 * @param int    $user_id Usuario.
 * @return true|WP_Error
 */
function fcc_username_validate( $login, $user_id ) {
	$raw = isset( $_POST['fcc_new_login'] ) ? trim( (string) wp_unslash( $_POST['fcc_new_login'] ) ) : $login; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- solo se compara con el limpio.

	if ( '' === $login || $login !== $raw || ! validate_username( $login ) ) {
		return new WP_Error( 'fcc_username_invalid', __( '<strong>Error:</strong> el nombre de usuario nuevo tiene caracteres que no se pueden usar. Solo letras sin tilde, números, espacios y _ . - @.', 'fc-core' ) );
	}

	if ( mb_strlen( $login ) > 60 ) {
		return new WP_Error( 'fcc_username_long', __( '<strong>Error:</strong> el nombre de usuario no puede tener más de 60 caracteres.', 'fc-core' ) );
	}

	$illegal = array_map( 'strtolower', (array) apply_filters( 'illegal_user_logins', array() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de WordPress.

	if ( in_array( strtolower( $login ), $illegal, true ) ) {
		return new WP_Error( 'fcc_username_illegal', __( '<strong>Error:</strong> ese nombre de usuario no está permitido.', 'fc-core' ) );
	}

	$other = get_user_by( 'login', $login );

	if ( $other && (int) $other->ID !== (int) $user_id ) {
		return new WP_Error( 'fcc_username_taken', __( '<strong>Error:</strong> ese nombre de usuario ya lo tiene otra persona.', 'fc-core' ) );
	}

	$email = get_user_by( 'email', $login );

	if ( $email && (int) $email->ID !== (int) $user_id ) {
		return new WP_Error( 'fcc_username_email', __( '<strong>Error:</strong> ese nombre de usuario es el email de otra persona.', 'fc-core' ) );
	}

	return true;
}

/**
 * Valida el nombre nuevo junto con el resto del perfil.
 *
 * @param WP_Error $errors Errores.
 * @param bool     $update Si es una edición.
 * @param stdClass $user   Datos del usuario.
 */
function fcc_username_check( $errors, $update, $user ) {
	if ( ! $update || empty( $user->ID ) || ! fcc_username_can_change( $user->ID ) ) {
		return;
	}

	$login = fcc_username_posted( $user->ID );

	if ( '' === $login || get_userdata( $user->ID )->user_login === $login ) {
		return;
	}

	$valid = fcc_username_validate( $login, $user->ID );

	if ( is_wp_error( $valid ) ) {
		$errors->add( $valid->get_error_code(), $valid->get_error_message() );
	}
}

/**
 * Cambia el nombre de usuario. También el «nicename» (la URL de autor) si
 * era el que WordPress sacó del nombre anterior.
 *
 * @param int    $user_id Usuario.
 * @param string $login   Nombre nuevo (limpio y comprobado).
 * @return true|WP_Error
 */
function fcc_username_change( $user_id, $login ) {
	global $wpdb;

	$user = get_userdata( $user_id );

	if ( ! $user ) {
		return new WP_Error( 'fcc_username_user', __( 'El usuario no existe.', 'fc-core' ) );
	}

	$old = $user->user_login;

	if ( $old === $login ) {
		return true;
	}

	$valid = fcc_username_validate( $login, $user_id );

	if ( is_wp_error( $valid ) ) {
		return $valid;
	}

	$data = array( 'user_login' => $login );

	if ( sanitize_title( $old ) === $user->user_nicename ) {
		$nicename = sanitize_title( mb_substr( $login, 0, 50 ) );
		$taken    = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE user_nicename = %s AND ID != %d LIMIT 1", $nicename, $user_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( '' !== $nicename && ! $taken ) {
			$data['user_nicename'] = $nicename;
		}
	}

	if ( (string) $user->display_name === $old ) {
		$data['display_name'] = $login;
	}

	// wp_update_user() no deja cambiar user_login: se cambia en la tabla.
	$wpdb->update( $wpdb->users, $data, array( 'ID' => $user_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	clean_user_cache( $user );

	// La cookie de sesión lleva el nombre de usuario: si se lo cambia uno mismo, se rehace para no echarle.
	if ( get_current_user_id() === (int) $user_id && ! wp_doing_cron() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		wp_set_auth_cookie( $user_id, true );
	}

	/**
	 * Se ha cambiado un nombre de usuario.
	 *
	 * @param int    $user_id Usuario.
	 * @param string $old     Nombre anterior.
	 * @param string $login   Nombre nuevo.
	 */
	do_action( 'fcc_username_changed', $user_id, $old, $login );

	return true;
}

/**
 * Guarda el nombre nuevo al guardar el perfil (ya validado).
 *
 * @param int $user_id Usuario.
 */
function fcc_username_save( $user_id ) {
	if ( ! fcc_username_can_change( $user_id ) ) {
		return;
	}

	$login = fcc_username_posted( $user_id );

	if ( '' !== $login ) {
		fcc_username_change( $user_id, $login );
	}
}

if ( fcc_module_active( 'username-change' ) ) {
	add_action( 'show_user_profile', 'fcc_username_field', 1 );
	add_action( 'edit_user_profile', 'fcc_username_field', 1 );
	add_action( 'user_profile_update_errors', 'fcc_username_check', 10, 3 );
	// Después de que WordPress guarde el resto del perfil (que usa el nombre anterior).
	add_action( 'profile_update', 'fcc_username_save', 99 );
}

/*
 * Columna «Último acceso» (módulo last-login).
 */

/**
 * Apunta la fecha del acceso.
 *
 * @param string|WP_User $login Usuario (texto) o el usuario, según el gancho.
 * @param WP_User|null   $user  Usuario.
 */
function fcc_last_login_store( $login, $user = null ) {
	$user = $user instanceof WP_User ? $user : ( $login instanceof WP_User ? $login : null );

	if ( $user ) {
		update_user_meta( $user->ID, 'fcc_last_login', time() );
	}
}

/**
 * Rellena una vez el último acceso con lo que haya en el registro de actividad.
 */
function fcc_last_login_backfill() {
	global $wpdb;

	if ( get_option( 'fcc_last_login_backfill' ) ) {
		return;
	}

	update_option( 'fcc_last_login_backfill', 1, false );

	if ( ! get_option( 'fcc_activity_db' ) ) {
		return;
	}

	$table = $wpdb->prefix . 'fcc_activity';
	$rows  = $wpdb->get_results( "SELECT user_id, MAX(created) AS last FROM {$table} WHERE event = 'login' AND user_id > 0 GROUP BY user_id" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tabla propia, sin datos de fuera.

	foreach ( (array) $rows as $row ) {
		$time = strtotime( $row->last . ' UTC' );

		if ( $time && (int) get_user_meta( (int) $row->user_id, 'fcc_last_login', true ) < $time ) {
			update_user_meta( (int) $row->user_id, 'fcc_last_login', $time );
		}
	}
}

/**
 * Columna en Usuarios.
 *
 * @param array $columns Columnas.
 * @return array
 */
function fcc_last_login_column( $columns ) {
	$columns['fcc_last_login'] = __( 'Último acceso', 'fc-core' );

	return $columns;
}

/**
 * Contenido de la columna.
 *
 * @param string $output  Lo que hay.
 * @param string $column  Columna.
 * @param int    $user_id Usuario.
 * @return string
 */
function fcc_last_login_cell( $output, $column, $user_id ) {
	if ( 'fcc_last_login' !== $column ) {
		return $output;
	}

	$time = (int) get_user_meta( $user_id, 'fcc_last_login', true );

	if ( ! $time ) {
		return '<span aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'Nunca, o antes de encender el módulo', 'fc-core' ) . '</span>';
	}

	return sprintf(
		'<span title="%s">%s</span>',
		esc_attr( wp_date( 'd/m/Y H:i', $time ) ),
		/* translators: %s: tiempo, como «3 horas». */
		esc_html( sprintf( __( 'Hace %s', 'fc-core' ), human_time_diff( $time ) ) )
	);
}

/**
 * La columna se puede ordenar.
 *
 * @param array $columns Columnas ordenables.
 * @return array
 */
function fcc_last_login_sortable( $columns ) {
	$columns['fcc_last_login'] = array( 'fcc_last_login', true );

	return $columns;
}

/**
 * Orden por último acceso (los que nunca han entrado, al final).
 *
 * @param WP_User_Query $query Consulta.
 */
function fcc_last_login_orderby( $query ) {
	if ( ! is_admin() || 'fcc_last_login' !== $query->get( 'orderby' ) ) {
		return;
	}

	$query->set(
		'meta_query',
		array(
			'relation' => 'OR',
			'fcc_ll'   => array(
				'key'  => 'fcc_last_login',
				'type' => 'NUMERIC',
			),
			array(
				'key'     => 'fcc_last_login',
				'compare' => 'NOT EXISTS',
			),
		)
	);
	$query->set( 'orderby', 'fcc_ll' );
}

if ( fcc_module_active( 'last-login' ) ) {
	add_action( 'wp_login', 'fcc_last_login_store', 10, 2 );
	add_action( 'fcc_2fa_verified', 'fcc_last_login_store' );
	add_action( 'admin_init', 'fcc_last_login_backfill' );
	add_filter( 'manage_users_columns', 'fcc_last_login_column' );
	add_filter( 'manage_users_custom_column', 'fcc_last_login_cell', 10, 3 );
	add_filter( 'manage_users_sortable_columns', 'fcc_last_login_sortable' );
	add_action( 'pre_get_users', 'fcc_last_login_orderby' );
}
