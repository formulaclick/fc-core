<?php
/**
 * FC Core > Registros: una pestaña por cada registro encendido.
 *
 * Un módulo con registro añade su pestaña con el filtro fcc_log_tabs:
 *
 *     add_filter( 'fcc_log_tabs', function ( $tabs ) {
 *         $tabs['registro-pedidos'] = array(
 *             'label'  => 'Pedidos',
 *             'render' => 'mi_registro_render', // Pinta el contenido (sin cabecera).
 *             'badge'  => 'mi_registro_errores', // Opcional: número para el globo del menú.
 *             'clear'  => 'mi_registro_vaciar', // Opcional: borra todo; devuelve cuántas filas. Saca el botón «Borrar todo».
 *         );
 *         return $tabs;
 *     } );
 *
 * La clave empieza por «registro-» y es también su permiso (fcc_section_{clave}).
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registros disponibles.
 *
 * @return array Clave => array( label, render, badge ).
 */
function fcc_log_tabs() {
	/**
	 * Pestañas de FC Core > Registros.
	 *
	 * @param array $tabs Clave («registro-…») => array( 'label', 'render', 'badge' ).
	 */
	$tabs = (array) apply_filters( 'fcc_log_tabs', array() );
	$out  = array();

	foreach ( $tabs as $key => $tab ) {
		$key = sanitize_key( $key );

		if ( 0 === strpos( $key, 'registro-' ) && ! empty( $tab['label'] ) && ! empty( $tab['render'] ) && is_callable( $tab['render'] ) ) {
			$out[ $key ] = wp_parse_args(
				$tab,
				array(
					'badge' => null,
					'clear' => null,
				)
			);
		}
	}

	return $out;
}

/**
 * Registros que puede abrir el usuario.
 *
 * @return array Clave => campos.
 */
function fcc_log_tabs_visible() {
	return array_filter(
		fcc_log_tabs(),
		function ( $key ) {
			return current_user_can( fcc_section_capability( $key ) );
		},
		ARRAY_FILTER_USE_KEY
	);
}

/**
 * Número del globo de un registro.
 *
 * @param array $tab Campos del registro.
 * @return int
 */
function fcc_log_badge( $tab ) {
	return ! empty( $tab['badge'] ) && is_callable( $tab['badge'] ) ? max( 0, (int) call_user_func( $tab['badge'] ) ) : 0;
}

/**
 * Suma de los globos de los registros que puede abrir el usuario (para el menú).
 *
 * @return int
 */
function fcc_logs_badge_total() {
	$total = 0;

	foreach ( fcc_log_tabs_visible() as $tab ) {
		$total += fcc_log_badge( $tab );
	}

	return $total;
}

/**
 * Pinta FC Core > Registros.
 */
function fcc_logs_render() {
	$tabs = fcc_log_tabs_visible();

	if ( ! $tabs ) {
		return;
	}

	$current = isset( $_GET['registro'] ) ? sanitize_key( wp_unslash( $_GET['registro'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( ! isset( $tabs[ $current ] ) ) {
		$current = (string) key( $tabs );
	}

	fcc_admin_header( __( 'Registros', 'fc-core' ) );
	?>
	<nav class="nav-tab-wrapper fcc-tabs" aria-label="<?php esc_attr_e( 'Registros', 'fc-core' ); ?>">
		<?php foreach ( $tabs as $key => $tab ) : ?>
			<?php $badge = fcc_log_badge( $tab ); ?>
			<a href="<?php echo esc_url( fcc_logs_url( $key ) ); ?>" class="nav-tab<?php echo $key === $current ? ' nav-tab-active' : ''; ?>"<?php echo $key === $current ? ' aria-current="page"' : ''; ?>>
				<?php echo esc_html( $tab['label'] ); ?>
				<?php if ( $badge > 0 ) : ?>
					<span class="fcc-badge"><?php echo esc_html( number_format_i18n( $badge ) ); ?></span>
				<?php endif; ?>
			</a>
		<?php endforeach; ?>
	</nav>
	<?php fcc_logs_cleared_notice(); ?>
	<div class="fcc-log">
		<?php call_user_func( $tabs[ $current ]['render'] ); ?>
	</div>
	<?php fcc_logs_clear_button( $current, $tabs[ $current ] ); ?>
	<p class="fcc-muted"><?php esc_html_e( 'Cada registro sale aquí mientras su módulo está encendido.', 'fc-core' ); ?></p>
	<?php
	fcc_admin_footer();
}

/**
 * Formulario de filtros de un registro (GET): conserva la página y la pestaña.
 *
 * @param string $tab Clave del registro.
 */
function fcc_logs_filter_fields( $tab ) {
	printf( '<input type="hidden" name="page" value="%s">', esc_attr( fcc_admin_pages()['registros'] ) );
	printf( '<input type="hidden" name="registro" value="%s">', esc_attr( $tab ) );
}

/**
 * Botón «Borrar todo» de un registro (si el registro sabe vaciarse).
 *
 * @param string $key Clave del registro.
 * @param array  $tab Campos del registro.
 */
function fcc_logs_clear_button( $key, $tab ) {
	if ( empty( $tab['clear'] ) || ! is_callable( $tab['clear'] ) ) {
		return;
	}

	$confirm = sprintf(
		/* translators: %s: nombre del registro. */
		__( '¿Borrar todo el registro «%s»? No se puede deshacer.', 'fc-core' ),
		$tab['label']
	);
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px" onsubmit="return window.confirm(<?php echo esc_attr( wp_json_encode( $confirm ) ); ?>);">
		<input type="hidden" name="action" value="fcc_logs_clear">
		<input type="hidden" name="registro" value="<?php echo esc_attr( $key ); ?>">
		<?php wp_nonce_field( 'fcc_logs_clear_' . $key ); ?>
		<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Borrar todo el registro', 'fc-core' ); ?></button>
	</form>
	<?php
}

/**
 * Vacía un registro desde su botón.
 */
function fcc_logs_clear() {
	$key  = isset( $_POST['registro'] ) ? sanitize_key( wp_unslash( $_POST['registro'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- se comprueba justo después.
	$tabs = fcc_log_tabs();

	check_admin_referer( 'fcc_logs_clear_' . $key );

	if ( ! isset( $tabs[ $key ] ) || empty( $tabs[ $key ]['clear'] ) || ! is_callable( $tabs[ $key ]['clear'] ) || ! current_user_can( fcc_section_capability( $key ) ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ) );
	}

	$deleted = max( 0, (int) call_user_func( $tabs[ $key ]['clear'] ) );

	/**
	 * Tras vaciar un registro desde FC Core > Registros.
	 *
	 * @param string $key     Clave del registro.
	 * @param int    $deleted Filas borradas.
	 */
	do_action( 'fcc_log_cleared', $key, $deleted );

	wp_safe_redirect( fcc_logs_url( $key, array( 'borrado' => $deleted ) ) );
	exit;
}
add_action( 'admin_post_fcc_logs_clear', 'fcc_logs_clear' );

/**
 * Aviso tras vaciar un registro.
 */
function fcc_logs_cleared_notice() {
	if ( ! isset( $_GET['borrado'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	$deleted = absint( $_GET['borrado'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	printf(
		'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
		esc_html(
			sprintf(
				/* translators: %s: número de entradas. */
				_n( 'Registro borrado (%s entrada).', 'Registro borrado (%s entradas).', $deleted, 'fc-core' ),
				number_format_i18n( $deleted )
			)
		)
	);
}
