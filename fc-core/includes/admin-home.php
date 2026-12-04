<?php
/**
 * FC Core > Inicio: responde «¿va todo bien?».
 *
 * Arriba, cifras de estado (filtro fcc_dashboard_cards); debajo, lo que hay que
 * revisar (filtro fcc_dashboard_alerts), los módulos encendidos por área y los
 * paneles que añadan los módulos (acción fcc_dashboard_panels, como la última
 * actividad). Cada cifra y cada aviso dice qué permiso hace falta para verlo,
 * así que cada rol ve solo lo de sus áreas y registros.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cifras de la portada.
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

	$security = fcc_category_modules( 'seguridad' );

	if ( $security ) {
		$on      = array_filter( array_keys( $security ), 'fcc_module_counts_on' );
		$missing = array_diff( array_keys( $security ), $on );

		$cards['seguridad'] = array(
			'label' => __( 'Seguridad', 'fc-core' ),
			/* translators: 1: encendidos, 2: total. */
			'value' => sprintf( __( '%1$d de %2$d', 'fc-core' ), count( $on ), count( $security ) ),
			/* translators: %s: nombre del módulo. */
			'note'  => $missing ? sprintf( __( 'Apagado: %s', 'fc-core' ), $security[ reset( $missing ) ]['label'] ) . ( count( $missing ) > 1 ? ' …' : '' ) : __( 'Todo encendido.', 'fc-core' ),
			'url'   => fcc_admin_url( 'modulos' ) . '#area-seguridad',
			'link'  => __( 'Ver', 'fc-core' ),
			'level' => $missing ? 'warn' : 'ok',
			'cap'   => fcc_section_capability( 'seguridad' ),
		);
	}

	/**
	 * Cifras de FC Core > Inicio. Cada una: label, value, note, url, link,
	 * level (ok, warn, error) y cap (permiso para verla).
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
 * Avisos de la portada: los de los módulos y los que añadan con el filtro.
 *
 * @return array Lista de array( text, url, link, level, cap ).
 */
function fcc_dashboard_alerts() {
	$alerts = array();

	foreach ( fcc_modules() as $key => $module ) {
		foreach ( fcc_module_alerts( $key ) as $text ) {
			$alerts[] = array(
				'text'  => '<strong>' . esc_html( $module['label'] ) . ':</strong> ' . $text,
				'url'   => fcc_module_url( $key ),
				'link'  => __( 'Ver', 'fc-core' ),
				'level' => 'warn',
				'cap'   => fcc_section_capability( fcc_module_category( $key ) ),
			);
		}
	}

	/**
	 * Avisos de «Revisar» en FC Core > Inicio. Cada uno: text (HTML sencillo),
	 * url, link, level (warn, error) y cap (permiso para verlo).
	 *
	 * @param array $alerts Lista de avisos.
	 */
	$alerts = (array) apply_filters( 'fcc_dashboard_alerts', $alerts );

	return array_filter(
		$alerts,
		function ( $alert ) {
			return is_array( $alert ) && ! empty( $alert['text'] ) && ( empty( $alert['cap'] ) || current_user_can( $alert['cap'] ) );
		}
	);
}

/**
 * Pinta FC Core > Inicio.
 */
function fcc_home_render() {
	if ( ! current_user_can( 'fcc_menu' ) ) {
		return;
	}

	$cards  = fcc_dashboard_cards();
	$alerts = fcc_dashboard_alerts();
	$areas  = current_user_can( 'fcc_areas_any' ) ? fcc_modules_visible_areas() : array();
	$link   = current_user_can( 'fcc_areas_any' ) ? '<a class="page-title-action" href="' . esc_url( fcc_admin_url( 'modulos' ) ) . '">' . esc_html__( 'Ver todos los módulos', 'fc-core' ) . '</a>' : '';

	ob_start();

	/**
	 * Paneles de la columna derecha de FC Core > Inicio (la última actividad…).
	 * Cada módulo comprueba sus permisos antes de pintar.
	 */
	do_action( 'fcc_dashboard_panels' );

	$side = trim( (string) ob_get_clean() );

	fcc_admin_header( __( 'FC Core', 'fc-core' ), '', array(), $link );
	?>
	<?php if ( $cards ) : ?>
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
		</div>
	<?php endif; ?>

	<div class="<?php echo '' !== $side ? 'fcc-two' : 'fcc-one'; ?>">
		<div class="fcc-col">
			<div class="fcc-panel">
				<h2>
					<?php esc_html_e( 'Revisar', 'fc-core' ); ?>
					<?php if ( $alerts ) : ?>
						<span class="fcc-badge"><?php echo esc_html( number_format_i18n( count( $alerts ) ) ); ?></span>
					<?php endif; ?>
				</h2>
				<?php if ( $alerts ) : ?>
					<ul class="fcc-alerts">
						<?php foreach ( $alerts as $alert ) : ?>
							<li class="fcc-alert-<?php echo esc_attr( isset( $alert['level'] ) ? $alert['level'] : 'warn' ); ?>">
								<span><?php echo wp_kses_post( $alert['text'] ); ?></span>
								<?php if ( ! empty( $alert['url'] ) ) : ?>
									<a href="<?php echo esc_url( $alert['url'] ); ?>"><?php echo esc_html( ! empty( $alert['link'] ) ? $alert['link'] : __( 'Ver', 'fc-core' ) ); ?></a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p><?php echo fcc_admin_state( 'ok', esc_html__( 'Todo en orden: no hay nada que revisar.', 'fc-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado. ?></p>
				<?php endif; ?>
			</div>

			<?php if ( $areas ) : ?>
				<div class="fcc-panel">
					<h2><?php esc_html_e( 'Funciones por área', 'fc-core' ); ?> <a href="<?php echo esc_url( fcc_admin_url( 'modulos' ) ); ?>"><?php esc_html_e( 'Abrir el catálogo', 'fc-core' ); ?></a></h2>
					<div class="fcc-areas">
						<?php foreach ( $areas as $area => $data ) : ?>
							<?php
							$total = count( $data['modules'] );

							if ( ! $total ) {
								continue;
							}

							$on = count( array_filter( array_keys( $data['modules'] ), 'fcc_module_counts_on' ) );
							?>
							<a class="fcc-area-meter" href="<?php echo esc_url( fcc_admin_url( 'modulos' ) . '#area-' . $area ); ?>">
								<b><?php echo esc_html( $data['label'] ); ?></b>
								<span>
									<?php
									/* translators: 1: encendidos, 2: total. */
									echo esc_html( sprintf( __( '%1$d de %2$d', 'fc-core' ), $on, $total ) );
									?>
								</span>
								<span class="fcc-meter" aria-hidden="true"><i style="width:<?php echo esc_attr( (string) round( 100 * $on / $total ) ); ?>%"></i></span>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( '' !== $side ) : ?>
			<div class="fcc-col">
				<?php echo $side; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cada panel escapa lo suyo. ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
	fcc_admin_footer();
}
