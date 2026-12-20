<?php
/**
 * Franja de estado de FC Core, encima del catálogo de módulos: estado de la web,
 * emails con error, accesos bloqueados y actualizaciones de FC Core.
 *
 * Cada cifra la pone su módulo con el filtro fcc_dashboard_cards y dice qué
 * permiso hace falta para verla, así que cada rol ve solo lo suyo.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cifras de la franja de estado.
 *
 * @return array Lista de array( label, value, note, url, link, level, cap ).
 */
function fcc_dashboard_cards() {
	$cards = array();

	if ( function_exists( 'fcc_maintenance_mode' ) ) {
		$mode   = fcc_maintenance_mode();
		$labels = array(
			''            => __( 'Publicada', 'fc-core' ),
			'coming_soon' => __( 'Próximamente', 'fc-core' ),
			'maintenance' => __( 'Mantenimiento', 'fc-core' ),
		);

		$cards['estado'] = array(
			'label' => __( 'Estado de la web', 'fc-core' ),
			'value' => isset( $labels[ $mode ] ) ? $labels[ $mode ] : $labels[''],
			'note'  => '' === $mode ? __( 'La ven todos los visitantes.', 'fc-core' ) : __( 'Los visitantes ven el aviso.', 'fc-core' ),
			'url'   => fcc_module_url( 'maintenance' ),
			'link'  => __( 'Cambiar', 'fc-core' ),
			'level' => '' === $mode ? 'ok' : 'warn',
			'cap'   => fcc_section_capability( 'web' ),
		);
	}

	/**
	 * Cifras de la franja de estado de FC Core. Cada una: label, value, note,
	 * url, link, level (ok, warn, error) y cap (permiso para verla).
	 *
	 * @param array $cards Clave => campos.
	 */
	$cards = (array) apply_filters( 'fcc_dashboard_cards', $cards );

	return array_filter(
		$cards,
		function ( $card ) {
			return is_array( $card ) && isset( $card['label'], $card['value'] ) && ( empty( $card['cap'] ) || current_user_can( $card['cap'] ) );
		}
	);
}

/**
 * Pinta la franja de estado.
 *
 * @param bool $with_license Con la tarjeta de actualizaciones de FC Core (en el catálogo va bajo la barra lateral).
 */
function fcc_status_strip( $with_license = false ) {
	$cards = fcc_dashboard_cards();

	ob_start();
	if ( $with_license && function_exists( 'fcc_license_tile' ) ) {
		fcc_license_tile();
	}
	$license = trim( (string) ob_get_clean() );

	if ( ! $cards && '' === $license ) {
		return;
	}
	?>
	<div class="fcc-kpis">
		<?php foreach ( $cards as $card ) : ?>
			<div class="fcc-kpi fcc-kpi-<?php echo esc_attr( isset( $card['level'] ) ? $card['level'] : '' ); ?>">
				<span class="fcc-kpi-label"><?php echo esc_html( $card['label'] ); ?></span>
				<strong><?php echo esc_html( $card['value'] ); ?></strong>
				<?php if ( ! empty( $card['note'] ) ) : ?>
					<span class="fcc-kpi-note"><?php echo esc_html( $card['note'] ); ?></span>
				<?php endif; ?>
				<?php if ( ! empty( $card['url'] ) ) : ?>
					<a href="<?php echo esc_url( $card['url'] ); ?>"><?php echo esc_html( ! empty( $card['link'] ) ? $card['link'] : __( 'Ver', 'fc-core' ) ); ?></a>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
		<?php echo $license; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en fcc_license_tile(). ?>
	</div>
	<?php
}
