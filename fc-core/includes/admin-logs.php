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
			$out[ $key ] = wp_parse_args( $tab, array( 'badge' => null ) );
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
	<div class="fcc-log">
		<?php call_user_func( $tabs[ $current ]['render'] ); ?>
	</div>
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
