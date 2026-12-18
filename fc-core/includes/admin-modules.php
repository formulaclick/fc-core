<?php
/**
 * FC Core (portada): la franja de estado y el catálogo (buscador, filtros por área y tarjetas con
 * interruptor) y la ficha de cada módulo (ajustes, estado, «Qué hace» y su
 * actividad). Las pestañas de ajustes del tema salen como fichas sueltas del
 * área «Web».
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Áreas que puede abrir el usuario, con sus módulos.
 *
 * @return array Clave => array( label, modules ).
 */
function fcc_modules_visible_areas() {
	$out = array();

	foreach ( fcc_module_categories() as $area => $label ) {
		$modules = fcc_category_modules( $area );

		if ( ( $modules || 'web' === $area ) && current_user_can( fcc_section_capability( $area ) ) ) {
			$out[ $area ] = array(
				'label'   => $label,
				'modules' => $modules,
			);
		}
	}

	return $out;
}

/**
 * Estado de un módulo para su tarjeta y su ficha.
 *
 * @param string $key    Clave.
 * @param array  $module Campos.
 * @return array array( level, html ).
 */
function fcc_module_state( $key, $module ) {
	$alerts = fcc_module_alerts( $key );

	if ( $alerts ) {
		return array( 'warn', $alerts[0] );
	}

	$on = ! empty( $module['always'] ) || fcc_module_enabled( $key );

	if ( ! $on ) {
		return array( 'off', esc_html__( 'Apagado', 'fc-core' ) );
	}

	if ( fcc_module_active( $key ) && ! empty( $module['status'] ) && function_exists( $module['status'] ) ) {
		$status = wp_kses_post( (string) call_user_func( $module['status'] ) );

		if ( '' !== $status ) {
			return array( 'ok', $status );
		}
	}

	return array( 'ok', ! empty( $module['always'] ) ? esc_html__( 'Siempre disponible', 'fc-core' ) : esc_html__( 'Encendido', 'fc-core' ) );
}

/**
 * Pinta FC Core > Módulos (catálogo o ficha).
 */
function fcc_modules_render() {
	if ( ! current_user_can( 'fcc_menu' ) ) {
		return;
	}

	// Quien ve FC Core pero ninguna área (solo registros) ve solo la franja de estado.
	if ( ! current_user_can( 'fcc_areas_any' ) ) {
		fcc_admin_header( __( 'FC Core', 'fc-core' ) );
		fcc_status_strip();
		fcc_admin_footer();
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$module = isset( $_GET['modulo'] ) ? sanitize_key( wp_unslash( $_GET['modulo'] ) ) : '';
	$ajuste = isset( $_GET['ajustes'] ) ? sanitize_key( wp_unslash( $_GET['ajustes'] ) ) : '';
	// phpcs:enable

	if ( '' !== $module ) {
		fcc_module_detail_render( $module );
	} elseif ( '' !== $ajuste ) {
		fcc_settings_detail_render( $ajuste );
	} else {
		fcc_modules_catalog_render();
	}
}

/**
 * Catálogo: a la izquierda las áreas y sus grupos (con buscador); a la derecha
 * las tarjetas, cada una con su ilustración y su interruptor. El interruptor
 * guarda al momento (AJAX); sin JavaScript, la barra «Guardar cambios» lo hace.
 */
function fcc_modules_catalog_render() {
	$areas  = fcc_modules_visible_areas();
	$groups = fcc_module_groups();
	$theme  = fcc_settings_theme_tabs();
	$total  = 0;
	$on     = 0;
	$warn   = 0;
	$tree   = array();

	foreach ( $areas as $area => $data ) {
		$by_group = array_fill_keys( array_keys( $groups ), array() ) + array( '' => array() );

		foreach ( $data['modules'] as $key => $module ) {
			++$total;
			$on   += fcc_module_counts_on( $key ) ? 1 : 0;
			$warn += fcc_module_alerts( $key ) ? 1 : 0;

			$group                      = isset( $module['group'], $groups[ $module['group'] ] ) ? $module['group'] : '';
			$by_group[ $group ][ $key ] = $module;
		}

		$tree[ $area ] = array_filter( $by_group );
	}

	$count = sprintf(
		/* translators: 1: número de módulos, 2: encendidos. */
		__( '%1$d módulos · %2$d encendidos', 'fc-core' ),
		$total,
		$on
	);

	$reset = '';

	if ( current_user_can( 'fcc_manage' ) ) {
		$reset = sprintf(
			'<form method="post" action="%1$s" class="fcc-reset" onsubmit="return confirm(\'%2$s\');"><input type="hidden" name="action" value="fcc_modules_reset">%3$s<button type="submit" class="button">%4$s</button></form>',
			esc_url( admin_url( 'admin-post.php' ) ),
			esc_js( __( '¿Dejar encendidos solo los módulos de serie? Se apagan los demás; sus ajustes se conservan.', 'fc-core' ) ),
			wp_nonce_field( 'fcc_modules_reset', '_wpnonce', true, false ),
			esc_html__( 'Restablecer los de serie', 'fc-core' )
		);
	}

	$config = array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'fcc_module_toggle' ),
		'saved' => __( 'Guardado', 'fc-core' ),
		'error' => __( 'No se ha podido guardar. Recarga la página y prueba otra vez.', 'fc-core' ),
		/* translators: 1: número de módulos, 2: encendidos. */
		'count' => __( '%1$d módulos · %2$d encendidos', 'fc-core' ),
	);

	fcc_admin_header( __( 'FC Core', 'fc-core' ), '', array(), '<span class="fcc-count" data-fcc-total>' . esc_html( $count ) . '</span>' . $reset );
	fcc_status_strip();
	?>
	<div class="fcc-cat">
		<nav class="fcc-side" aria-label="<?php esc_attr_e( 'Áreas de módulos', 'fc-core' ); ?>">
			<label class="screen-reader-text" for="fcc-search"><?php esc_html_e( 'Buscar módulos', 'fc-core' ); ?></label>
			<input type="search" id="fcc-search" class="fcc-search" placeholder="<?php esc_attr_e( 'Buscar módulos…', 'fc-core' ); ?>">
			<ul class="fcc-nav">
				<li><a href="#todos" class="fcc-nav-link is-current" data-filter="" aria-current="true"><?php esc_html_e( 'Todos', 'fc-core' ); ?> <span class="fcc-nav-count"><?php echo (int) $total; ?></span></a></li>
				<?php if ( $warn ) : ?>
					<li><a href="#avisos" class="fcc-nav-link fcc-nav-warn" data-filter="avisos"><?php esc_html_e( 'Con avisos', 'fc-core' ); ?> <span class="fcc-nav-count"><?php echo (int) $warn; ?></span></a></li>
				<?php endif; ?>
			</ul>
			<?php foreach ( $areas as $area => $data ) : ?>
				<?php
				if ( ! $tree[ $area ] && ! ( 'web' === $area && $theme ) ) {
					continue;
				}
				$area_on = count( array_filter( array_keys( $data['modules'] ), 'fcc_module_counts_on' ) );
				?>
				<p class="fcc-nav-area">
					<a href="#area-<?php echo esc_attr( $area ); ?>" class="fcc-nav-link" data-filter="<?php echo esc_attr( $area ); ?>">
						<?php echo esc_html( $data['label'] ); ?>
						<?php if ( $data['modules'] ) : ?>
							<span class="fcc-nav-count" data-fcc-area-count="<?php echo esc_attr( $area ); ?>"><?php echo esc_html( $area_on . '/' . count( $data['modules'] ) ); ?></span>
						<?php endif; ?>
					</a>
				</p>
				<?php if ( count( $tree[ $area ] ) > 1 ) : ?>
					<ul class="fcc-nav fcc-nav-sub">
						<?php foreach ( $tree[ $area ] as $group => $modules ) : ?>
							<li><a href="#grupo-<?php echo esc_attr( $area . '-' . ( '' === $group ? 'otros' : $group ) ); ?>" class="fcc-nav-link" data-filter="<?php echo esc_attr( $area . '/' . ( '' === $group ? 'otros' : $group ) ); ?>"><?php echo esc_html( '' === $group ? __( 'Otros', 'fc-core' ) : $groups[ $group ] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			<?php endforeach; ?>
		</nav>

		<form action="options.php" method="post" class="fcc-catalog" data-fcc-catalog data-fcc-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<?php settings_fields( fcc_settings_page( 'modulos' ) ); ?>
			<input type="hidden" name="fcc_modules[]" value="">
			<p class="fcc-empty" hidden><?php esc_html_e( 'Ningún módulo coincide con la búsqueda.', 'fc-core' ); ?></p>

			<?php foreach ( $areas as $area => $data ) : ?>
				<?php
				$extra = 'web' === $area ? $theme : array();

				if ( ! $tree[ $area ] && ! $extra ) {
					continue;
				}
				?>
				<section class="fcc-area" id="area-<?php echo esc_attr( $area ); ?>" data-area="<?php echo esc_attr( $area ); ?>">
					<h2><?php echo esc_html( $data['label'] ); ?></h2>
					<?php foreach ( $tree[ $area ] as $group => $modules ) : ?>
						<div class="fcc-group" data-group="<?php echo esc_attr( $area . '/' . ( '' === $group ? 'otros' : $group ) ); ?>">
							<?php if ( count( $tree[ $area ] ) > 1 ) : ?>
								<h3><?php echo esc_html( '' === $group ? __( 'Otros', 'fc-core' ) : $groups[ $group ] ); ?></h3>
							<?php endif; ?>
							<div class="fcc-grid">
								<?php
								foreach ( $modules as $key => $module ) {
									fcc_module_card( $key, $module, $area, $area . '/' . ( '' === $group ? 'otros' : $group ) );
								}
								?>
							</div>
						</div>
					<?php endforeach; ?>
					<?php if ( $extra ) : ?>
						<div class="fcc-group" data-group="web/tema">
							<h3><?php esc_html_e( 'Ajustes del tema', 'fc-core' ); ?></h3>
							<div class="fcc-grid">
								<?php foreach ( $extra as $tab => $label ) : ?>
									<?php $url = fcc_settings_url( '', FC_CORE_GENERAL_TAB === $tab ? '' : $tab ); ?>
									<article class="fcc-card" data-area="web" data-group="web/tema" data-search="<?php echo esc_attr( fcc_lower( $label . ' tema ajustes' ) ); ?>">
										<?php echo fcc_module_art( 'tema-' . $tab, array( 'art' => array( 'browser', 'admin-customizer' ), 'category' => 'web' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en la función. ?>
										<div class="fcc-card-body">
											<div class="fcc-card-top"><h4><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a></h4></div>
											<p><?php esc_html_e( 'Opciones propias del tema de esta web.', 'fc-core' ); ?></p>
										</div>
										<div class="fcc-card-foot">
											<?php echo fcc_admin_state( 'ok', esc_html__( 'Del tema', 'fc-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en la función. ?>
											<a class="button button-small" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Ajustes', 'fc-core' ); ?></a>
										</div>
									</article>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
				</section>
			<?php endforeach; ?>

			<div class="fcc-savebar" data-fcc-savebar>
				<span data-fcc-dirty hidden><?php esc_html_e( 'Hay cambios sin guardar.', 'fc-core' ); ?></span>
				<?php submit_button( __( 'Guardar cambios', 'fc-core' ), 'primary', 'submit', false ); ?>
			</div>
		</form>
	</div>
	<div class="fcc-toast" role="status" aria-live="polite" data-fcc-toast></div>
	<?php
	// El buscador y los filtros se ponen en marcha aquí mismo, sin esperar al pie: así no hay saltos al cargar.
	echo '<script>' . file_get_contents( FC_CORE_DIR . 'assets/admin.js' ) . '</script>'; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.Security.EscapeOutput.OutputNotEscaped -- archivo del plugin.
	fcc_admin_footer();
}

/**
 * ¿Cuenta como encendido? (para los contadores).
 *
 * @param string $key Clave del módulo.
 * @return bool
 */
function fcc_module_counts_on( $key ) {
	$modules = fcc_modules();

	return ! empty( $modules[ $key ]['always'] ) || fcc_module_enabled( $key );
}

/**
 * Minúsculas sin tildes, para el buscador.
 *
 * @param string $text Texto.
 * @return string
 */
function fcc_lower( $text ) {
	return strtolower( remove_accents( wp_strip_all_tags( $text ) ) );
}

/**
 * Tarjeta de un módulo en el catálogo: ilustración, nombre, qué hace, estado,
 * enlace a su ficha e interruptor.
 *
 * @param string $key    Clave.
 * @param array  $module Campos.
 * @param string $area   Área.
 * @param string $group  Área/grupo, para el filtro de la barra lateral.
 */
function fcc_module_card( $key, $module, $area, $group = '' ) {
	list( $level, $state ) = fcc_module_state( $key, $module );

	$on     = fcc_module_enabled( $key );
	$search = fcc_lower( $module['label'] . ' ' . $module['description'] . ' ' . implode( ' ', isset( $module['details'] ) ? (array) $module['details'] : array() ) . ' ' . $key );
	$link   = fcc_module_card_link( $key, $module );
	?>
	<article class="fcc-card<?php echo $on || ! empty( $module['always'] ) ? '' : ' is-off'; ?>" data-key="<?php echo esc_attr( $key ); ?>" data-area="<?php echo esc_attr( $area ); ?>" data-group="<?php echo esc_attr( $group ); ?>" data-search="<?php echo esc_attr( $search ); ?>"<?php echo 'warn' === $level ? ' data-warn="1"' : ''; ?>>
		<?php echo fcc_module_art( $key, $module ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en la función. ?>
		<div class="fcc-card-body">
			<div class="fcc-card-top">
				<h4><a href="<?php echo esc_url( fcc_module_url( $key ) ); ?>"><?php echo esc_html( $module['label'] ); ?></a></h4>
				<?php if ( ! empty( $module['always'] ) ) : ?>
					<span class="fcc-pill"><?php esc_html_e( 'Siempre', 'fc-core' ); ?></span>
				<?php else : ?>
					<input type="hidden" name="fcc_modules_scope[]" value="<?php echo esc_attr( $key ); ?>">
					<label class="fcc-switch">
						<input type="checkbox" name="fcc_modules[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $on ); ?>>
						<span class="fcc-switch-ui" aria-hidden="true"></span>
						<span class="screen-reader-text">
							<?php
							/* translators: %s: módulo. */
							echo esc_html( sprintf( __( 'Encender %s', 'fc-core' ), $module['label'] ) );
							?>
						</span>
					</label>
				<?php endif; ?>
			</div>
			<p><?php echo esc_html( $module['description'] ); ?></p>
		</div>
		<div class="fcc-card-foot">
			<span data-fcc-state><?php echo fcc_admin_state( $level, $state ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en fcc_module_state(). ?></span>
			<a class="button button-small" data-fcc-link href="<?php echo esc_url( $link[0] ); ?>"><?php echo esc_html( $link[1] ); ?></a>
		</div>
	</article>
	<?php
}

/**
 * Enciende o apaga un módulo desde su tarjeta, sin recargar (AJAX).
 */
function fcc_module_toggle_ajax() {
	check_ajax_referer( 'fcc_module_toggle' );

	$key     = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
	$on      = ! empty( $_POST['on'] );
	$modules = fcc_modules();

	if ( ! isset( $modules[ $key ] ) || ! empty( $modules[ $key ]['always'] ) ) {
		wp_send_json_error( null, 400 );
	}

	if ( ! current_user_can( fcc_section_capability( fcc_module_category( $key ) ) ) ) {
		wp_send_json_error( null, 403 );
	}

	$list = fcc_enabled_modules();
	$list = $on ? array_values( array_unique( array_merge( $list, array( $key ) ) ) ) : array_values( array_diff( $list, array( $key ) ) );

	update_option( 'fcc_modules', $list );

	// Al encenderlo se carga ya, para que su tarjeta diga su estado real.
	if ( $on && is_readable( $modules[ $key ]['file'] ) && '' === fcc_module_snippet( $key ) ) {
		require_once $modules[ $key ]['file'];
	}

	list( $level, $state ) = fcc_module_state( $key, $modules[ $key ] );

	$link  = fcc_module_card_link( $key, $modules[ $key ] );
	$areas = array();

	foreach ( fcc_modules_visible_areas() as $area => $data ) {
		$areas[ $area ] = count( array_filter( array_keys( $data['modules'] ), 'fcc_module_counts_on' ) ) . '/' . count( $data['modules'] );
	}

	$total = 0;
	$count = 0;

	foreach ( $modules as $k => $m ) {
		if ( current_user_can( fcc_section_capability( fcc_module_category( $k ) ) ) ) {
			++$total;
			$count += fcc_module_counts_on( $k ) ? 1 : 0;
		}
	}

	wp_send_json_success(
		array(
			'on'    => fcc_module_enabled( $key ),
			'state' => fcc_admin_state( $level, $state ),
			'warn'  => 'warn' === $level,
			'link'  => array( esc_url_raw( $link[0] ), $link[1] ),
			'areas' => $areas,
			'total' => $total,
			'count' => $count,
		)
	);
}
add_action( 'wp_ajax_fcc_module_toggle', 'fcc_module_toggle_ajax' );

/**
 * Enlace del pie de la tarjeta: ajustes, pantalla propia o «Qué hace».
 *
 * @param string $key    Clave.
 * @param array  $module Campos.
 * @return array array( url, texto ).
 */
function fcc_module_card_link( $key, $module ) {
	$active = fcc_module_active( $key );

	if ( $active && ! empty( $module['menu'] ) && isset( fcc_tools()[ $key ] ) ) {
		return array( fcc_tool_url( $key ), __( 'Abrir', 'fc-core' ) );
	}

	if ( $active && ! empty( $module['link'] ) && is_array( $module['link'] ) ) {
		return array( $module['link'][0], $module['link'][1] );
	}

	if ( $active && ( ! empty( $module['settings'] ) || ! empty( $module['screen'] ) ) ) {
		return array( fcc_module_url( $key ), __( 'Ajustes', 'fc-core' ) );
	}

	return array( fcc_module_url( $key ), __( 'Qué hace', 'fc-core' ) );
}

/**
 * Ficha de un módulo.
 *
 * @param string $key Clave.
 */
function fcc_module_detail_render( $key ) {
	$modules = fcc_modules();

	if ( ! isset( $modules[ $key ] ) ) {
		fcc_admin_header( __( 'Módulo no encontrado', 'fc-core' ), '', array( __( 'Módulos', 'fc-core' ) => fcc_admin_url( 'modulos' ) ) );
		fcc_admin_footer();
		return;
	}

	$module = $modules[ $key ];
	$area   = fcc_module_category( $key );

	if ( ! current_user_can( fcc_section_capability( $area ) ) ) {
		wp_die( esc_html__( 'No tienes permiso para ver este módulo.', 'fc-core' ), 403 );
	}

	$areas  = fcc_module_categories();
	$on     = ! empty( $module['always'] ) || fcc_module_enabled( $key );
	$active = fcc_module_active( $key );
	$alerts = fcc_module_alerts( $key );
	$tabs   = fcc_settings_tabs();

	list( $level, $state ) = fcc_module_state( $key, $module );

	$crumb = array(
		__( 'Módulos', 'fc-core' ) => fcc_admin_url( 'modulos' ),
		$areas[ $area ]           => fcc_admin_url( 'modulos' ) . '#area-' . $area,
	);

	fcc_admin_header( $module['label'], '', $crumb, '<span class="fcc-pill">' . esc_html( $areas[ $area ] ) . '</span>' );
	?>
	<div class="fcc-detail">
		<div class="fcc-detail-main">
			<?php foreach ( $alerts as $alert ) : ?>
				<div class="notice notice-warning inline"><p><?php echo wp_kses_post( $alert ); ?></p></div>
			<?php endforeach; ?>

			<?php if ( empty( $module['always'] ) ) : ?>
				<form action="options.php" method="post" class="fcc-panel fcc-toggle">
					<?php settings_fields( fcc_settings_page( 'modulos' ) ); ?>
					<input type="hidden" name="fcc_modules_scope[]" value="<?php echo esc_attr( $key ); ?>">
					<input type="hidden" name="fcc_modules[]" value="<?php echo esc_attr( $on ? '' : $key ); ?>">
					<p>
						<?php echo fcc_admin_state( $on ? 'ok' : 'off', $on ? esc_html__( 'Encendido en esta web.', 'fc-core' ) : esc_html__( 'Apagado en esta web.', 'fc-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado. ?>
					</p>
					<?php submit_button( $on ? __( 'Apagar', 'fc-core' ) : __( 'Encender', 'fc-core' ), $on ? 'secondary' : 'primary', 'submit', false ); ?>
				</form>
			<?php endif; ?>

			<?php if ( $active && ! empty( $module['settings'] ) && isset( $tabs[ $module['settings'] ] ) ) : ?>
				<div class="fcc-panel">
					<h2><?php esc_html_e( 'Ajustes', 'fc-core' ); ?></h2>
					<?php fcc_settings_form( $module['settings'] ); ?>
				</div>
			<?php elseif ( ! $on && ( ! empty( $module['settings'] ) || ! empty( $module['screen'] ) ) ) : ?>
				<div class="fcc-panel"><p class="fcc-muted"><?php esc_html_e( 'Enciende el módulo para ver sus ajustes. Si lo tenías antes, se conservan.', 'fc-core' ); ?></p></div>
			<?php endif; ?>

			<?php if ( isset( fcc_tools()[ $key ] ) ) : ?>
				<div class="fcc-panel">
					<p>
						<?php
						/* translators: %s: nombre de la herramienta. */
						echo esc_html( sprintf( __( 'Mientras está encendido, tiene su propia entrada en el menú FC Core: «%s».', 'fc-core' ), $module['menu'] ) );
						?>
					</p>
					<a class="button button-primary" href="<?php echo esc_url( fcc_tool_url( $key ) ); ?>"><?php esc_html_e( 'Abrir', 'fc-core' ); ?></a>
				</div>
			<?php elseif ( $active && ! empty( $module['screen'] ) && function_exists( $module['screen'] ) ) : ?>
				<div class="fcc-panel">
					<?php call_user_func( $module['screen'] ); ?>
				</div>
			<?php endif; ?>

			<?php if ( $active && ! empty( $module['link'] ) && is_array( $module['link'] ) ) : ?>
				<p><a class="button" href="<?php echo esc_url( $module['link'][0] ); ?>"><?php echo esc_html( $module['link'][1] ); ?></a></p>
			<?php endif; ?>
		</div>

		<aside class="fcc-detail-side">
			<div class="fcc-panel">
				<h2><?php esc_html_e( 'Estado', 'fc-core' ); ?></h2>
				<p><?php echo fcc_admin_state( $level, $state ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en fcc_module_state(). ?></p>
			</div>
			<div class="fcc-panel">
				<h2><?php esc_html_e( 'Qué hace', 'fc-core' ); ?></h2>
				<p><?php echo esc_html( $module['description'] ); ?></p>
				<?php if ( ! empty( $module['details'] ) ) : ?>
					<ul class="fcc-list">
						<?php foreach ( (array) $module['details'] as $line ) : ?>
							<li><?php echo esc_html( $line ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
			<?php
			/**
			 * Paneles de la columna lateral de la ficha de un módulo (por ejemplo, su actividad).
			 *
			 * @param string $key    Clave del módulo.
			 * @param array  $module Campos del módulo.
			 */
			do_action( 'fcc_module_detail_side', $key, $module );
			?>
		</aside>
	</div>
	<?php
	fcc_admin_footer();
}

/**
 * Ficha de una pestaña de ajustes del tema.
 *
 * @param string $tab Clave de la pestaña (FC_CORE_GENERAL_TAB, la general).
 */
function fcc_settings_detail_render( $tab ) {
	$tabs = fcc_settings_theme_tabs();

	if ( ! isset( $tabs[ $tab ] ) ) {
		$module = fcc_settings_tab_module( $tab );

		if ( '' !== $module ) {
			fcc_module_detail_render( $module );
			return;
		}

		fcc_admin_header( __( 'Ajustes no encontrados', 'fc-core' ), '', array( __( 'Módulos', 'fc-core' ) => fcc_admin_url( 'modulos' ) ) );
		fcc_admin_footer();
		return;
	}

	if ( ! current_user_can( fcc_section_capability( 'web' ) ) ) {
		wp_die( esc_html__( 'No tienes permiso para ver estos ajustes.', 'fc-core' ), 403 );
	}

	$crumb = array(
		__( 'Módulos', 'fc-core' ) => fcc_admin_url( 'modulos' ),
		__( 'Web', 'fc-core' )     => fcc_admin_url( 'modulos' ) . '#area-web',
	);

	fcc_admin_header( $tabs[ $tab ], '', $crumb, '<span class="fcc-pill">' . esc_html__( 'Tema', 'fc-core' ) . '</span>' );
	echo '<div class="fcc-panel fcc-panel-wide">';
	fcc_settings_form( FC_CORE_GENERAL_TAB === $tab ? '' : $tab );
	echo '</div>';
	fcc_admin_footer();
}

/**
 * «Restablecer los de serie»: deja encendidos solo los módulos de fcc_default_modules().
 * Los ajustes de cada módulo no se tocan.
 */
function fcc_modules_reset() {
	if ( ! current_user_can( 'fcc_manage' ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ), 403 );
	}

	check_admin_referer( 'fcc_modules_reset' );

	update_option( 'fcc_modules', fcc_default_modules() );

	add_settings_error( 'fcc_modules', 'fcc_modules_reset', __( 'Módulos restablecidos: están encendidos solo los de serie.', 'fc-core' ), 'success' );
	set_transient( 'settings_errors', get_settings_errors(), 30 );

	wp_safe_redirect( add_query_arg( 'settings-updated', 'true', fcc_admin_url( 'modulos' ) ) );
	exit;
}
add_action( 'admin_post_fcc_modules_reset', 'fcc_modules_reset' );
