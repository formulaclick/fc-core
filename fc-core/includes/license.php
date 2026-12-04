<?php
/**
 * Licencia de FC Core: solo reciben actualizaciones las webs con el
 * mantenimiento activo en Panel FC. No hay que hacer nada en cada web.
 *
 * Cómo funciona:
 * - Al instalarse, FC Core crea su propia clave secreta (opción fcc_license).
 *   Nadie la ve ni la copia.
 * - Cuando pregunta al panel, manda su dominio y esa clave. La primera vez que
 *   el panel ve ese dominio con el mantenimiento activo, apunta la clave; desde
 *   entonces, para ese dominio solo acepta esa clave. Así nadie puede hacerse
 *   pasar por la web para bajarse el plugin.
 * - Si una web se reinstala o se clona y su clave cambia, en Panel FC se pulsa
 *   «Olvidar la clave» de ese dominio y se vuelve a enlazar sola.
 *
 * Petición (una sola dirección, la del servidor de licencias):
 *
 *     GET <servidor>?site=<dominio>&installed_version=<versión>
 *     Cabecera: X-FC-Key: <clave de la web>
 *
 * - Válida: 200 con el JSON de Plugin Update Checker (name, slug, version,
 *   download_url, requires, requires_php, tested, last_updated, sections) y
 *   además license: { status: "valid", site, client }.
 * - No válida: 403 con license: { status, message }. status: unknown (el
 *   dominio no está en el panel), inactive (sin mantenimiento activo) o
 *   mismatch (el dominio está enlazado con otra clave).
 *
 * El servidor se puede cambiar con la constante FC_CORE_LICENSE_SERVER o el
 * filtro fcc_license_server. Con FC_GITHUB_TOKEN en wp-config.php no se pasa
 * por el panel (webs de desarrollo; ver includes/updater.php).
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Servidor de licencias de Panel FC (el de producción). Para probar contra otro, FC_CORE_LICENSE_SERVER en wp-config.php.
 */
const FC_CORE_LICENSE_SERVER_DEFAULT = 'https://panel.formulaclick.com/api/fc-core/update';

/**
 * Dirección del servidor de licencias.
 *
 * @return string '' si no hay.
 */
function fcc_license_server() {
	$url = defined( 'FC_CORE_LICENSE_SERVER' ) && is_string( FC_CORE_LICENSE_SERVER ) ? FC_CORE_LICENSE_SERVER : FC_CORE_LICENSE_SERVER_DEFAULT;

	/**
	 * Dirección del servidor de licencias (Panel FC).
	 *
	 * @param string $url Dirección.
	 */
	return esc_url_raw( (string) apply_filters( 'fcc_license_server', $url ) );
}

/**
 * Estado guardado de la licencia.
 *
 * @return array key, status (valid, unknown, inactive, mismatch, error o ''), message, client, checked.
 */
function fcc_license() {
	$defaults = array(
		'key'     => '',
		'site'    => '',
		'status'  => '',
		'message' => '',
		'client'  => '',
		'checked' => 0,
	);
	$license  = wp_parse_args( (array) get_option( 'fcc_license', array() ), $defaults );
	$site     = fcc_license_site();

	if ( '' !== (string) $license['key'] && $site !== $license['site'] ) {
		if ( '' === (string) $license['site'] ) {
			// Instalación de antes de guardar el dominio: se queda con su clave, que ya puede estar enlazada.
			$license['site'] = $site;
		} else {
			// La web ha cambiado de dominio (un clon, por ejemplo): clave nueva y estado en blanco, para que
			// cada web tenga la suya y el panel la enlace con su dominio.
			$license = array_merge(
				$defaults,
				array(
					'key'  => wp_generate_password( 40, false, false ),
					'site' => $site,
				)
			);
		}

		update_option( 'fcc_license', $license, false );
	}

	return $license;
}

/**
 * Clave secreta de la web. Se crea la primera vez que hace falta, y de nuevo si la web cambia de dominio.
 *
 * @return string
 */
function fcc_license_key() {
	$license = fcc_license();

	if ( '' === (string) $license['key'] ) {
		$license['key']  = wp_generate_password( 40, false, false );
		$license['site'] = fcc_license_site();
		update_option( 'fcc_license', $license, false );
	}

	return (string) $license['key'];
}

/**
 * Dominio con el que se presenta la web.
 *
 * @return string
 */
function fcc_license_site() {
	return strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
}

/**
 * Dirección de la petición al servidor, con la web y la versión.
 *
 * @return string
 */
function fcc_license_request_url() {
	return add_query_arg(
		array(
			'site'              => rawurlencode( fcc_license_site() ),
			'installed_version' => rawurlencode( FC_CORE_VERSION ),
		),
		fcc_license_server()
	);
}

/**
 * Pregunta al panel y guarda el resultado.
 *
 * @return array Licencia, como fcc_license().
 */
function fcc_license_check() {
	$key     = fcc_license_key();
	$license = fcc_license();

	$license['checked'] = time();
	$license['client']  = '';
	$license['message'] = '';

	if ( '' === fcc_license_server() ) {
		$license['status'] = '';
	} else {
		$response = wp_remote_get(
			fcc_license_request_url(),
			array(
				'timeout' => 15,
				'headers' => array(
					'X-FC-Key' => $key,
					'Accept'   => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			$license['status'] = 'error';
			/* translators: %s: error. */
			$license['message'] = sprintf( __( 'No se pudo contactar con Panel FC: %s', 'fc-core' ), $response->get_error_message() );
		} else {
			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
			$info = is_array( $body ) && isset( $body['license'] ) && is_array( $body['license'] ) ? $body['license'] : array();

			if ( 200 === $code && isset( $info['status'] ) && 'valid' === $info['status'] ) {
				$license['status']  = 'valid';
				$license['message'] = isset( $info['message'] ) ? sanitize_text_field( (string) $info['message'] ) : '';
				$license['client']  = isset( $info['client'] ) ? sanitize_text_field( (string) $info['client'] ) : '';
			} elseif ( in_array( $code, array( 401, 403 ), true ) ) {
				$status             = isset( $info['status'] ) ? sanitize_key( (string) $info['status'] ) : 'unknown';
				$license['status']  = in_array( $status, array( 'unknown', 'inactive', 'mismatch' ), true ) ? $status : 'unknown';
				$license['message'] = isset( $info['message'] ) ? sanitize_text_field( (string) $info['message'] ) : '';
			} else {
				$license['status'] = 'error';
				/* translators: %d: código HTTP. */
				$license['message'] = sprintf( __( 'Panel FC respondió con un error (%d).', 'fc-core' ), $code );
			}
		}
	}

	update_option( 'fcc_license', $license, false );

	// Que la búsqueda de actualizaciones tenga en cuenta el estado nuevo.
	delete_site_transient( 'update_plugins' );

	return $license;
}

/**
 * Texto del estado de la licencia.
 *
 * @param array $license Licencia.
 * @return string
 */
function fcc_license_status_text( $license ) {
	if ( '' !== fcc_github_token() ) {
		return __( 'Esta web tiene FC_GITHUB_TOKEN en wp-config.php y se actualiza directamente desde GitHub, sin pasar por Panel FC. Es solo para webs de desarrollo: quítalo antes de pasar la web a producción.', 'fc-core' );
	}

	if ( '' === fcc_license_server() ) {
		return __( 'Las actualizaciones aún llegan por el método anterior (token de GitHub): esta versión de FC Core todavía no conoce el servidor de Panel FC.', 'fc-core' );
	}

	$texts = array(
		''         => __( 'Aún no se ha comprobado con Panel FC.', 'fc-core' ),
		'valid'    => __( 'Mantenimiento activo en Panel FC: esta web recibe las actualizaciones de FC Core.', 'fc-core' ),
		'unknown'  => __( 'Esta web no está en Panel FC: no recibe actualizaciones de FC Core.', 'fc-core' ),
		'inactive' => __( 'Esta web no tiene el mantenimiento activo en Panel FC: no recibe actualizaciones de FC Core.', 'fc-core' ),
		'mismatch' => __( 'Panel FC tiene esta web enlazada con otra instalación. Pulsa «Olvidar la clave» en Panel FC y vuelve a comprobar.', 'fc-core' ),
		'error'    => __( 'No se pudo comprobar con Panel FC.', 'fc-core' ),
	);

	return isset( $texts[ $license['status'] ] ) ? $texts[ $license['status'] ] : $texts['error'];
}

/**
 * Panel «Actualizaciones» en FC Core > Inicio (solo administradores).
 */
function fcc_license_panel() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$license = fcc_license();
	$token   = '' !== fcc_github_token();
	$server  = ! $token && '' !== fcc_license_server();
	$state   = $token ? 'warn' : ( ! $server || 'valid' === $license['status'] ? 'ok' : ( '' === $license['status'] || 'error' === $license['status'] ? 'warn' : 'error' ) );
	?>
	<div class="fcc-panel fcc-license">
		<h2><?php esc_html_e( 'Actualizaciones de FC Core', 'fc-core' ); ?></h2>
		<p><?php echo fcc_admin_state( $state, esc_html( fcc_license_status_text( $license ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado. ?></p>
		<?php fcc_license_token_result(); ?>
		<?php if ( $token ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( fcc_license_token_confirm_text() ) ); ?>);">
				<input type="hidden" name="action" value="fcc_license_token_remove">
				<?php wp_nonce_field( 'fcc_license_token_remove' ); ?>
				<p><?php submit_button( __( 'Quitar el token de wp-config.php', 'fc-core' ), 'secondary', 'submit', false ); ?></p>
			</form>
		<?php endif; ?>
		<?php if ( '' !== $license['message'] || '' !== $license['client'] ) : ?>
			<p class="fcc-muted"><?php echo esc_html( trim( $license['client'] . ( '' !== $license['client'] && '' !== $license['message'] ? ' · ' : '' ) . $license['message'] ) ); ?></p>
		<?php endif; ?>
		<?php if ( $server ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fcc_license_check">
				<?php wp_nonce_field( 'fcc_license_check' ); ?>
				<p>
					<?php submit_button( __( 'Comprobar ahora', 'fc-core' ), 'secondary', 'submit', false ); ?>
					<?php if ( $license['checked'] ) : ?>
						<span class="fcc-muted">
							<?php
							/* translators: %s: fecha. */
							echo esc_html( sprintf( __( 'Última comprobación: %s.', 'fc-core' ), wp_date( 'd/m/Y H:i', (int) $license['checked'] ) ) );
							?>
						</span>
					<?php endif; ?>
				</p>
			</form>
		<?php endif; ?>
		<p class="fcc-muted"><?php esc_html_e( 'Solo se actualizan las webs con el mantenimiento activo en Panel FC. Si deja de tenerlo, FC Core sigue funcionando con la versión que tenga.', 'fc-core' ); ?></p>
	</div>
	<?php
}
add_action( 'fcc_dashboard_panels', 'fcc_license_panel', 5 );

/**
 * «Comprobar ahora».
 */
function fcc_license_handle_check() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ), 403 );
	}

	check_admin_referer( 'fcc_license_check' );

	fcc_license_check();

	wp_safe_redirect( fcc_admin_url( 'inicio' ) );
	exit;
}
add_action( 'admin_post_fcc_license_check', 'fcc_license_handle_check' );

/**
 * Texto de la confirmación del botón «Quitar el token».
 *
 * @return string
 */
function fcc_license_token_confirm_text() {
	if ( '' === fcc_license_server() ) {
		return __( 'Se quitará FC_GITHUB_TOKEN de wp-config.php. Esta versión de FC Core aún no conoce el servidor de Panel FC, así que la web dejará de recibir actualizaciones de FC Core hasta la siguiente versión. ¿Seguir?', 'fc-core' );
	}

	return __( 'Se quitará FC_GITHUB_TOKEN de wp-config.php. Desde entonces la web solo recibirá actualizaciones si tiene el mantenimiento activo en Panel FC. ¿Seguir?', 'fc-core' );
}

/**
 * Ruta de wp-config.php, donde la busca WordPress: en la raíz o en la carpeta de arriba.
 *
 * @return string Ruta, o cadena vacía si no está.
 */
function fcc_license_wp_config_path() {
	if ( file_exists( ABSPATH . 'wp-config.php' ) ) {
		return ABSPATH . 'wp-config.php';
	}

	$up = dirname( ABSPATH ) . '/wp-config.php';

	return file_exists( $up ) && ! file_exists( dirname( ABSPATH ) . '/wp-settings.php' ) ? $up : '';
}

/**
 * Quita de un wp-config.php las líneas `define( 'FC_GITHUB_TOKEN', '…' );`.
 *
 * Solo toca líneas que son esa instrucción completa y nada más. Si el token está
 * definido de otra forma (varias líneas, getenv…), no cambia nada y pide hacerlo a mano.
 * Escribe en un archivo temporal de la misma carpeta y lo cambia de golpe, para que
 * wp-config.php nunca quede a medias.
 *
 * @param string $path Ruta de wp-config.php.
 * @return string 'removed', 'missing' (no hay línea que quitar), 'manual' o 'readonly'.
 */
function fcc_license_token_remove_from( $path ) {
	if ( '' === $path || ! is_readable( $path ) ) {
		return 'manual';
	}

	$config = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- archivo local.
	if ( false === $config ) {
		return 'manual';
	}

	$line = '/^[ \t]*define[ \t]*\([ \t]*([\'"])FC_GITHUB_TOKEN\1[ \t]*,[ \t]*([\'"])[^\'"\r\n]*\2[ \t]*\)[ \t]*;[ \t]*(?:\/\/[^\r\n]*)?(?:\r?\n|$)/m';
	$new  = preg_replace( $line, '', $config, -1, $count );

	if ( null === $new ) {
		return 'manual';
	}

	if ( 0 === $count ) {
		return false === strpos( $config, 'FC_GITHUB_TOKEN' ) ? 'missing' : 'manual';
	}

	// Si aún se nombra el token en un define, está escrito de otra forma: mejor a mano.
	if ( preg_match( '/define[ \t]*\([ \t]*[\'"]FC_GITHUB_TOKEN/', $new ) ) {
		return 'manual';
	}

	$dir = dirname( $path );
	if ( ! wp_is_writable( $path ) || ! wp_is_writable( $dir ) ) {
		return 'readonly';
	}

	// Temporal con extensión .php: si alguien lo pidiera por la web, no se vería su contenido.
	$tmp = $dir . '/wp-config-fcc-' . wp_generate_password( 12, false, false ) . '.php';
	if ( false === file_put_contents( $tmp, $new, LOCK_EX ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- escritura atómica de wp-config.php.
		wp_delete_file( $tmp );
		return 'readonly';
	}

	$perms = fileperms( $path );
	if ( false !== $perms ) {
		chmod( $tmp, $perms & 0777 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- mismos permisos que el original.
	}

	if ( ! rename( $tmp, $path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- cambio atómico.
		wp_delete_file( $tmp );
		return 'readonly';
	}

	if ( function_exists( 'opcache_invalidate' ) ) {
		opcache_invalidate( $path, true );
	}

	return 'removed';
}

/**
 * Botón «Quitar el token de wp-config.php».
 */
function fcc_license_handle_token_remove() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ), 403 );
	}

	check_admin_referer( 'fcc_license_token_remove' );

	$result = fcc_license_token_remove_from( fcc_license_wp_config_path() );

	if ( 'removed' === $result ) {
		delete_site_transient( 'update_plugins' );
	}

	wp_safe_redirect( fcc_admin_url( 'inicio', array( 'fcc_token' => $result ) ) );
	exit;
}
add_action( 'admin_post_fcc_license_token_remove', 'fcc_license_handle_token_remove' );

/**
 * Resultado del botón «Quitar el token», en la tarjeta de actualizaciones.
 */
function fcc_license_token_result() {
	$result = isset( $_GET['fcc_token'] ) ? sanitize_key( wp_unslash( $_GET['fcc_token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$texts  = array(
		'removed'  => array( 'ok', __( 'Token quitado de wp-config.php.', 'fc-core' ) ),
		'missing'  => array( 'ok', __( 'wp-config.php ya no tiene el token.', 'fc-core' ) ),
		'manual'   => array( 'error', __( 'El token está escrito de una forma que FC Core no sabe quitar sin riesgo. Bórralo a mano de wp-config.php.', 'fc-core' ) ),
		'readonly' => array( 'error', __( 'No se puede escribir en wp-config.php. Borra a mano la línea de FC_GITHUB_TOKEN.', 'fc-core' ) ),
	);

	if ( isset( $texts[ $result ] ) ) {
		echo '<p>' . fcc_admin_state( $texts[ $result ][0], esc_html( $texts[ $result ][1] ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado.
	}
}

/**
 * Aviso en «Revisar» si Panel FC no da las actualizaciones a esta web.
 *
 * @param array $alerts Avisos.
 * @return array
 */
function fcc_license_alert( $alerts ) {
	$license = fcc_license();

	// Con FC_GITHUB_TOKEN el aviso ya sale en la tarjeta «Actualizaciones de FC Core»; no se repite aquí.
	if ( '' !== fcc_github_token() ) {
		return $alerts;
	}

	if ( '' !== fcc_license_server() && in_array( $license['status'], array( 'unknown', 'inactive', 'mismatch', 'error' ), true ) && ! ( defined( 'FC_CORE_DISABLE_UPDATER' ) && FC_CORE_DISABLE_UPDATER ) ) {
		$alerts[] = array(
			'text'  => '<strong>' . esc_html__( 'Actualizaciones:', 'fc-core' ) . '</strong> ' . esc_html( fcc_license_status_text( $license ) ),
			'level' => 'error' === $license['status'] ? 'warn' : 'error',
			'cap'   => 'manage_options',
		);
	}

	return $alerts;
}
add_filter( 'fcc_dashboard_alerts', 'fcc_license_alert' );

/**
 * Vuelve a comprobar una vez al día, para que el estado esté al día y para
 * que una web que vuelve a tener mantenimiento se reenganche sola.
 */
function fcc_license_daily() {
	if ( '' !== fcc_license_server() && '' === fcc_github_token() ) {
		fcc_license_check();
	}
}
add_action( 'fcc_license_daily', 'fcc_license_daily' );

/**
 * Programa la comprobación diaria.
 */
function fcc_license_schedule() {
	if ( ! wp_next_scheduled( 'fcc_license_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'fcc_license_daily' );
	}
}
add_action( 'init', 'fcc_license_schedule' );
