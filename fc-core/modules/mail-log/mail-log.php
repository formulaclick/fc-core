<?php
/**
 * Módulo «Registro de emails»: cada email que manda la web, con destinatario,
 * asunto, contenido y si salió bien o dio error.
 *
 * - Se apunta lo que llega a wp_mail() tal y como sale (con la plantilla de
 *   FC Core si está encendida).
 * - Estado: «Enviado» (wp_mail_succeeded), «Error» con el motivo
 *   (wp_mail_failed) o «Sin confirmar», si otro plugin se encarga del envío
 *   y no avisa.
 * - Tabla {prefijo}fcc_mail. Se borra lo que tiene más de 30 días (filtro
 *   fcc_mail_log_days): el contenido puede llevar datos personales de los
 *   formularios. Solo lo ven los administradores, en FC Core > Registro de emails.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Versión de la tabla.
 */
const FC_CORE_MAIL_LOG_DB = '1';

/**
 * Nombre de la tabla.
 *
 * @return string
 */
function fcc_mail_log_table() {
	global $wpdb;

	return $wpdb->prefix . 'fcc_mail';
}

/**
 * Crea la tabla si falta.
 */
function fcc_mail_log_install() {
	if ( FC_CORE_MAIL_LOG_DB === get_option( 'fcc_mail_log_db' ) ) {
		return;
	}

	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = fcc_mail_log_table();
	$collate = $wpdb->get_charset_collate();

	dbDelta(
		"CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created datetime NOT NULL,
  to_addr text NOT NULL,
  subject text NOT NULL,
  headers text NOT NULL,
  message longtext NOT NULL,
  attachments text NOT NULL,
  status varchar(10) NOT NULL DEFAULT 'pending',
  error text NOT NULL,
  PRIMARY KEY  (id),
  KEY created (created),
  KEY status (status)
) {$collate};"
	);

	update_option( 'fcc_mail_log_db', FC_CORE_MAIL_LOG_DB, false );
}
add_action( 'admin_init', 'fcc_mail_log_install' );

/**
 * Programa la limpieza diaria.
 */
function fcc_mail_log_schedule() {
	if ( ! wp_next_scheduled( 'fcc_mail_log_prune' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'fcc_mail_log_prune' );
	}
}
add_action( 'admin_init', 'fcc_mail_log_schedule' );

/**
 * Días que se guarda el registro.
 *
 * @return int
 */
function fcc_mail_log_days() {
	/**
	 * Días que se guardan los emails.
	 *
	 * @param int $days 30 por defecto.
	 */
	return max( 1, (int) apply_filters( 'fcc_mail_log_days', 30 ) );
}

/**
 * Borra lo antiguo.
 */
function fcc_mail_log_prune() {
	global $wpdb;

	$table = fcc_mail_log_table();

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tabla propia.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created < %s", gmdate( 'Y-m-d H:i:s', time() - fcc_mail_log_days() * DAY_IN_SECONDS ) ) );
}
add_action( 'fcc_mail_log_prune', 'fcc_mail_log_prune' );

/**
 * ID del email que se está mandando.
 *
 * @param int|null $id Nuevo valor, o null para leer.
 * @return int
 */
function fcc_mail_log_current( $id = null ) {
	static $current = 0;

	if ( null !== $id ) {
		$current = (int) $id;
	}

	return $current;
}

/**
 * Lista de direcciones o cabeceras como texto.
 *
 * @param mixed $value Cadena o lista.
 * @return string
 */
function fcc_mail_log_join( $value ) {
	return is_array( $value ) ? implode( "\n", array_map( 'strval', $value ) ) : (string) $value;
}

/**
 * Apunta el email, el último de los filtros de wp_mail.
 *
 * @param array $atts to, subject, message, headers, attachments.
 * @return array Sin cambios.
 */
function fcc_mail_log_capture( $atts ) {
	global $wpdb;

	fcc_mail_log_install();

	$attachments = isset( $atts['attachments'] ) ? (array) $atts['attachments'] : array();
	$to          = isset( $atts['to'] ) ? $atts['to'] : '';

	$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- tabla propia.
		fcc_mail_log_table(),
		array(
			'created'     => gmdate( 'Y-m-d H:i:s' ),
			'to_addr'     => is_array( $to ) ? implode( ', ', $to ) : (string) $to,
			'subject'     => isset( $atts['subject'] ) ? (string) $atts['subject'] : '',
			'headers'     => isset( $atts['headers'] ) ? fcc_mail_log_join( $atts['headers'] ) : '',
			'message'     => substr( isset( $atts['message'] ) ? (string) $atts['message'] : '', 0, 200000 ),
			'attachments' => implode( "\n", array_map( 'basename', array_map( 'strval', $attachments ) ) ),
			'status'      => 'pending',
			'error'       => '',
		)
	);

	fcc_mail_log_current( (int) $wpdb->insert_id );

	return $atts;
}
add_filter( 'wp_mail', 'fcc_mail_log_capture', PHP_INT_MAX );

/**
 * Cambia el estado del email en curso.
 *
 * @param string $status sent o failed.
 * @param string $error  Motivo del error.
 */
function fcc_mail_log_set_status( $status, $error = '' ) {
	global $wpdb;

	$id = fcc_mail_log_current();

	if ( ! $id ) {
		return;
	}

	$wpdb->update( fcc_mail_log_table(), array( 'status' => $status, 'error' => $error ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tabla propia.
	fcc_mail_log_current( 0 );
}

/**
 * Enviado.
 */
function fcc_mail_log_succeeded() {
	fcc_mail_log_set_status( 'sent' );
}
add_action( 'wp_mail_succeeded', 'fcc_mail_log_succeeded' );

/**
 * Error.
 *
 * @param WP_Error $error Error.
 */
function fcc_mail_log_failed( $error ) {
	fcc_mail_log_set_status( 'failed', is_wp_error( $error ) ? $error->get_error_message() : '' );
}
add_action( 'wp_mail_failed', 'fcc_mail_log_failed' );

/**
 * Entrada en el menú de FC Core.
 */
function fcc_mail_log_menu() {
	add_submenu_page(
		FC_CORE_SETTINGS_SLUG,
		__( 'Registro de emails', 'fc-core' ),
		__( 'Registro de emails', 'fc-core' ),
		fcc_section_capability( 'mail-log' ),
		'fcc-mail-log',
		'fcc_mail_log_render'
	);
}
add_action( 'admin_menu', 'fcc_mail_log_menu', 21 );

/**
 * Estados.
 *
 * @return array Clave => nombre.
 */
function fcc_mail_log_statuses() {
	return array(
		'sent'    => __( 'Enviado', 'fc-core' ),
		'failed'  => __( 'Error', 'fc-core' ),
		'pending' => __( 'Sin confirmar', 'fc-core' ),
	);
}

/**
 * Pinta el registro.
 */
function fcc_mail_log_render() {
	global $wpdb;

	if ( ! current_user_can( fcc_section_capability( 'mail-log' ) ) ) {
		return;
	}

	fcc_mail_log_install();

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- filtros de una pantalla de solo lectura.
	$status = isset( $_GET['estado'] ) ? sanitize_key( wp_unslash( $_GET['estado'] ) ) : '';
	$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	// phpcs:enable

	$statuses = fcc_mail_log_statuses();
	$table    = fcc_mail_log_table();
	$where    = array( '1=1' );
	$args     = array();

	if ( isset( $statuses[ $status ] ) ) {
		$where[] = 'status = %s';
		$args[]  = $status;
	}

	if ( '' !== $search ) {
		$like    = '%' . $wpdb->esc_like( $search ) . '%';
		$where[] = '(to_addr LIKE %s OR subject LIKE %s)';
		$args    = array_merge( $args, array( $like, $like ) );
	}

	$per   = 30;
	$sql   = implode( ' AND ', $where );
	$count = "SELECT COUNT(*) FROM {$table} WHERE {$sql}";
	$list  = "SELECT * FROM {$table} WHERE {$sql} ORDER BY id DESC LIMIT %d OFFSET %d";

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- tabla propia; la consulta se arma con marcadores.
	$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( $count, $args ) ) : $wpdb->get_var( $count ) );
	$rows  = $wpdb->get_results( $wpdb->prepare( $list, array_merge( $args, array( $per, ( $paged - 1 ) * $per ) ) ) );
	// phpcs:enable

	$colors = array(
		'sent'    => '#00a32a',
		'failed'  => '#d63638',
		'pending' => '#996800',
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Registro de emails', 'fc-core' ); ?></h1>
		<p class="description">
			<?php
			/* translators: %d: días. */
			echo esc_html( sprintf( __( 'Los emails que ha mandado la web. Se guardan %d días. «Sin confirmar» quiere decir que otro plugin se encargó del envío sin decir cómo fue.', 'fc-core' ), fcc_mail_log_days() ) );
			?>
		</p>

		<form method="get" style="margin:12px 0">
			<input type="hidden" name="page" value="fcc-mail-log">
			<select name="estado">
				<option value=""><?php esc_html_e( 'Todos', 'fc-core' ); ?></option>
				<?php foreach ( $statuses as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Destinatario o asunto', 'fc-core' ); ?>">
			<?php submit_button( __( 'Filtrar', 'fc-core' ), 'secondary', '', false ); ?>
		</form>

		<table class="widefat striped">
			<thead>
				<tr>
					<th style="width:150px"><?php esc_html_e( 'Fecha', 'fc-core' ); ?></th>
					<th style="width:220px"><?php esc_html_e( 'Para', 'fc-core' ); ?></th>
					<th><?php esc_html_e( 'Asunto', 'fc-core' ); ?></th>
					<th style="width:110px"><?php esc_html_e( 'Estado', 'fc-core' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="4"><?php esc_html_e( 'No hay emails apuntados.', 'fc-core' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( (array) $rows as $row ) : ?>
					<?php
					$is_html = false !== stripos( $row->headers, 'text/html' ) || (bool) preg_match( '/<(html|body|p|br|div|table)\b/i', $row->message );
					$label   = isset( $statuses[ $row->status ] ) ? $statuses[ $row->status ] : $row->status;
					$color   = isset( $colors[ $row->status ] ) ? $colors[ $row->status ] : '#50575e';
					?>
					<tr>
						<td><?php echo esc_html( wp_date( 'd/m/Y H:i:s', strtotime( $row->created . ' UTC' ) ) ); ?></td>
						<td style="word-break:break-all"><?php echo esc_html( $row->to_addr ); ?></td>
						<td>
							<details>
								<summary style="cursor:pointer"><?php echo esc_html( '' !== $row->subject ? $row->subject : __( '(sin asunto)', 'fc-core' ) ); ?></summary>
								<div style="margin-top:8px">
									<?php if ( '' !== $row->error ) : ?>
										<p style="color:#d63638"><strong><?php esc_html_e( 'Error:', 'fc-core' ); ?></strong> <?php echo esc_html( $row->error ); ?></p>
									<?php endif; ?>
									<?php if ( '' !== $row->headers ) : ?>
										<p><strong><?php esc_html_e( 'Cabeceras:', 'fc-core' ); ?></strong></p>
										<pre style="white-space:pre-wrap;background:#f6f7f7;padding:8px;margin:0 0 8px"><?php echo esc_html( $row->headers ); ?></pre>
									<?php endif; ?>
									<?php if ( '' !== $row->attachments ) : ?>
										<p><strong><?php esc_html_e( 'Adjuntos:', 'fc-core' ); ?></strong> <?php echo esc_html( str_replace( "\n", ', ', $row->attachments ) ); ?></p>
									<?php endif; ?>
									<?php if ( $is_html ) : ?>
										<iframe sandbox="" referrerpolicy="no-referrer" title="<?php esc_attr_e( 'Contenido del email', 'fc-core' ); ?>" style="width:100%;height:420px;border:1px solid #dcdcde;background:#fff" srcdoc="<?php echo esc_attr( $row->message ); ?>"></iframe>
									<?php else : ?>
										<pre style="white-space:pre-wrap;background:#fff;border:1px solid #dcdcde;padding:8px"><?php echo esc_html( $row->message ); ?></pre>
									<?php endif; ?>
								</div>
							</details>
						</td>
						<td><span style="color:<?php echo esc_attr( $color ); ?>;font-weight:600"><?php echo esc_html( $label ); ?></span></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<?php
		$links = paginate_links(
			array(
				'base'    => add_query_arg( 'paged', '%#%' ),
				'format'  => '',
				'current' => $paged,
				'total'   => (int) ceil( $total / $per ),
			)
		);

		if ( $links ) {
			echo '<div class="tablenav"><div class="tablenav-pages" style="margin:12px 0">' . wp_kses_post( $links ) . '</div></div>';
		}
		?>
	</div>
	<?php
}

/**
 * Línea de estado en su pestaña.
 *
 * @return string HTML.
 */
function fcc_mail_log_status() {
	return '<a href="' . esc_url( admin_url( 'admin.php?page=fcc-mail-log' ) ) . '">' . esc_html__( 'Ver el registro', 'fc-core' ) . '</a>';
}
