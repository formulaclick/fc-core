<?php
/**
 * Licencia de FC Core: cada web tiene su clave, que valida Panel FC.
 *
 * Solo reciben actualizaciones las webs con licencia válida, es decir, con el
 * mantenimiento activo en Panel FC. La clave se pega en FC Core > Inicio
 * (panel «Licencia», solo administradores) y se guarda en la opción
 * fcc_license; no hace falta tocar wp-config.php.
 *
 * Cómo habla FC Core con el panel (una sola dirección, la del servidor de
 * licencias):
 *
 *     GET <servidor>?site=<dominio>&installed_version=<versión>
 *     Cabecera: X-FC-License: <clave>
 *
 * - Licencia válida: 200 con el JSON de Plugin Update Checker (name, slug,
 *   version, download_url, requires, requires_php, tested, last_updated,
 *   sections) y además license: { status: "valid", site, client }.
 * - Licencia no válida: 403 con license: { status, message }. status puede
 *   ser invalid (no existe), inactive (sin mantenimiento) o domain (otra web).
 *
 * El servidor se puede cambiar con la constante FC_CORE_LICENSE_SERVER o el
 * filtro fcc_license_server.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Servidor de licencias de Panel FC. Vacío mientras el panel no lo tenga.
 */
const FC_CORE_LICENSE_SERVER_DEFAULT = '';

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
 * Licencia guardada.
 *
 * @return array key, status (valid, invalid, inactive, domain, error o ''), message, client, checked.
 */
function fcc_license() {
	return wp_parse_args(
		(array) get_option( 'fcc_license', array() ),
		array(
			'key'     => '',
			'status'  => '',
			'message' => '',
			'client'  => '',
			'checked' => 0,
		)
	);
}

/**
 * Clave de la licencia.
 *
 * @return string
 */
function fcc_license_key() {
	return (string) fcc_license()['key'];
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
 * Comprueba la licencia con el panel y guarda el resultado.
 *
 * @param string|null $key Clave nueva; null, la guardada.
 * @return array Licencia, como fcc_license().
 */
function fcc_license_check( $key = null ) {
	$license = fcc_license();

	if ( null !== $key ) {
		$license['key'] = trim( sanitize_text_field( (string) $key ) );
	}

	$license['checked'] = time();
	$license['client']  = '';

	if ( '' === $license['key'] ) {
		$license['status']  = '';
		$license['message'] = '';
	} elseif ( '' === fcc_license_server() ) {
		$license['status']  = 'error';
		$license['message'] = __( 'Esta versión de FC Core aún no tiene la dirección del servidor de licencias. La clave queda guardada y se comprobará cuando la tenga.', 'fc-core' );
	} else {
		$response = wp_remote_get(
			fcc_license_request_url(),
			array(
				'timeout' => 15,
				'headers' => array(
					'X-FC-License' => $license['key'],
					'Accept'       => 'application/json',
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
				$status             = isset( $info['status'] ) ? sanitize_key( (string) $info['status'] ) : 'invalid';
				$license['status']  = in_array( $status, array( 'invalid', 'inactive', 'domain' ), true ) ? $status : 'invalid';
				$license['message'] = isset( $info['message'] ) ? sanitize_text_field( (string) $info['message'] ) : '';
			} else {
				$license['status'] = 'error';
				/* translators: %d: código HTTP. */
				$license['message'] = sprintf( __( 'Panel FC respondió con un error (%d).', 'fc-core' ), $code );
			}
		}
	}

	update_option( 'fcc_license', $license, false );

	// Que la búsqueda de actualizaciones use ya la licencia nueva.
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
	$texts = array(
		''         => __( 'Sin licencia: esta web no recibe actualizaciones de FC Core.', 'fc-core' ),
		'valid'    => __( 'Licencia válida: esta web recibe las actualizaciones de FC Core.', 'fc-core' ),
		'invalid'  => __( 'La clave no existe en Panel FC.', 'fc-core' ),
		'inactive' => __( 'La licencia no está activa (sin mantenimiento): esta web no recibe actualizaciones.', 'fc-core' ),
		'domain'   => __( 'La licencia es de otra web.', 'fc-core' ),
		'error'    => __( 'No se pudo comprobar la licencia.', 'fc-core' ),
	);

	return isset( $texts[ $license['status'] ] ) ? $texts[ $license['status'] ] : $texts['error'];
}

/**
 * Panel «Licencia» en FC Core > Inicio (solo administradores).
 */
function fcc_license_panel() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$license = fcc_license();
	$state   = 'valid' === $license['status'] ? 'ok' : ( '' === $license['status'] || 'error' === $license['status'] ? 'warn' : 'error' );
	$post    = admin_url( 'admin-post.php' );
	?>
	<div class="fcc-panel fcc-license">
		<h2><?php esc_html_e( 'Licencia', 'fc-core' ); ?></h2>
		<p><?php echo fcc_admin_state( $state, esc_html( fcc_license_status_text( $license ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado. ?></p>
		<?php if ( '' !== $license['message'] || '' !== $license['client'] ) : ?>
			<p class="fcc-muted"><?php echo esc_html( trim( $license['client'] . ( '' !== $license['client'] && '' !== $license['message'] ? ' · ' : '' ) . $license['message'] ) ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( $post ); ?>">
			<input type="hidden" name="action" value="fcc_license_save">
			<?php wp_nonce_field( 'fcc_license_save' ); ?>
			<label class="screen-reader-text" for="fcc-license-key"><?php esc_html_e( 'Clave de la licencia', 'fc-core' ); ?></label>
			<input type="text" id="fcc-license-key" name="fcc_license_key" class="regular-text code" autocomplete="off" spellcheck="false" placeholder="<?php esc_attr_e( 'Clave de Panel FC', 'fc-core' ); ?>" value="<?php echo esc_attr( $license['key'] ); ?>">
			<p>
				<?php submit_button( '' !== $license['key'] ? __( 'Guardar y comprobar', 'fc-core' ) : __( 'Activar', 'fc-core' ), 'secondary', 'submit', false ); ?>
				<?php if ( $license['checked'] ) : ?>
					<span class="fcc-muted">
						<?php
						/* translators: %s: fecha. */
						echo esc_html( sprintf( __( 'Comprobada el %s.', 'fc-core' ), wp_date( 'd/m/Y H:i', (int) $license['checked'] ) ) );
						?>
					</span>
				<?php endif; ?>
			</p>
		</form>
		<p class="fcc-muted"><?php esc_html_e( 'La clave de cada web se saca de Panel FC. Si la web deja de tener mantenimiento, la licencia se desactiva allí y FC Core deja de actualizarse; el plugin sigue funcionando con la versión que tenga.', 'fc-core' ); ?></p>
	</div>
	<?php
}
add_action( 'fcc_dashboard_panels', 'fcc_license_panel', 5 );

/**
 * Guarda y comprueba la licencia.
 */
function fcc_license_handle_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ), 403 );
	}

	check_admin_referer( 'fcc_license_save' );

	fcc_license_check( isset( $_POST['fcc_license_key'] ) ? sanitize_text_field( wp_unslash( $_POST['fcc_license_key'] ) ) : '' );

	wp_safe_redirect( fcc_admin_url( 'inicio' ) );
	exit;
}
add_action( 'admin_post_fcc_license_save', 'fcc_license_handle_save' );

/**
 * Aviso en «Revisar» si la web no tiene licencia válida.
 *
 * @param array $alerts Avisos.
 * @return array
 */
function fcc_license_alert( $alerts ) {
	$license = fcc_license();

	if ( 'valid' !== $license['status'] && ! ( defined( 'FC_CORE_DISABLE_UPDATER' ) && FC_CORE_DISABLE_UPDATER ) ) {
		$alerts[] = array(
			'text'  => '<strong>' . esc_html__( 'Licencia:', 'fc-core' ) . '</strong> ' . esc_html( fcc_license_status_text( $license ) ),
			'level' => '' === $license['status'] || 'error' === $license['status'] ? 'warn' : 'error',
			'cap'   => 'manage_options',
		);
	}

	return $alerts;
}
add_filter( 'fcc_dashboard_alerts', 'fcc_license_alert' );

/**
 * Vuelve a comprobar la licencia una vez al día, para que el estado de la
 * pantalla esté al día (la búsqueda de actualizaciones va por su cuenta).
 */
function fcc_license_daily() {
	if ( '' !== fcc_license_key() ) {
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
