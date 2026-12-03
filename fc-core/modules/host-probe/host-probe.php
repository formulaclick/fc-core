<?php
/**
 * Diagnóstico hosting.
 *
 * Página Herramientas > Diagnóstico hosting (solo administradores) que mide,
 * en serie, el servidor por dentro (load average frente a CPUs, CPU de PHP,
 * disco y MySQL) y los tiempos que ve el navegador (un estático, la API REST
 * y la portada). Con eso da un veredicto: si la lentitud es del servidor, de
 * WordPress o mixta, y un texto listo para pegar en un ticket de soporte.
 *
 * No crea archivos en el servidor, para no disparar ModSecurity ni Imunify.
 * Viene del snippet de WPCode «FC Diagnóstico hosting»: mientras ese snippet
 * siga activo, el módulo le deja hacer a él y avisa para desactivarlo.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿Sigue activo el snippet antiguo de WPCode?
 *
 * @return bool
 */
function fcc_host_probe_snippet_active() {
	return defined( 'FC_HOST_PROBE_SNIPPET' ) || function_exists( 'fc_host_probe_boot' );
}

/**
 * Número de CPUs del servidor (0 si no se puede leer).
 *
 * @return int
 */
function fcc_host_probe_cpu_count() {
	$path = '/proc/cpuinfo';

	if ( is_readable( $path ) ) {
		$n = preg_match_all( '/^processor/m', (string) file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- archivo local del sistema.

		if ( $n ) {
			return (int) $n;
		}
	}

	return 0;
}

/**
 * Load average (1, 5 y 15 minutos), o null si no se puede leer.
 *
 * @return float[]|null
 */
function fcc_host_probe_load() {
	if ( function_exists( 'sys_getloadavg' ) ) {
		$load = sys_getloadavg();

		if ( is_array( $load ) ) {
			return array_map(
				function ( $v ) {
					return round( (float) $v, 2 );
				},
				$load
			);
		}
	}

	$path = '/proc/loadavg';

	if ( is_readable( $path ) ) {
		$parts = preg_split( '/\s+/', trim( (string) file_get_contents( $path ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- archivo local del sistema.

		return array(
			round( (float) $parts[0], 2 ),
			round( (float) $parts[1], 2 ),
			round( (float) $parts[2], 2 ),
		);
	}

	return null;
}

/**
 * Milisegundos desde un instante.
 *
 * @param float $start microtime( true ) del inicio.
 * @return float
 */
function fcc_host_probe_ms( $start ) {
	return round( ( microtime( true ) - $start ) * 1000, 2 );
}

/**
 * Ejecuta una prueba.
 *
 * @param string $mode info, cpu, disk o mysql.
 * @return array Resultados.
 */
function fcc_host_probe_run( $mode ) {
	global $wpdb;

	$started = microtime( true );
	$load    = fcc_host_probe_load();
	$cpus    = fcc_host_probe_cpu_count();
	$ratio   = ( $cpus && $load ) ? round( $load[0] / $cpus, 2 ) : null;
	$opc     = function_exists( 'opcache_get_status' ) ? opcache_get_status( false ) : false;
	$data    = array(
		'ok'                 => 1,
		'mode'               => $mode,
		'php'                => PHP_VERSION,
		'sapi'               => PHP_SAPI,
		'software'           => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '',
		'os'                 => PHP_OS,
		'memory_limit'       => ini_get( 'memory_limit' ),
		'max_execution_time' => ini_get( 'max_execution_time' ),
		'opcache'            => is_array( $opc ) && ! empty( $opc['opcache_enabled'] ),
		'load'               => $load,
		'cpus'               => $cpus,
		'load_ratio'         => $ratio,
		'host'               => wp_parse_url( home_url(), PHP_URL_HOST ),
		'time'               => gmdate( 'Y-m-d H:i:s' ) . ' UTC',
		'active_plugins'     => count( (array) get_option( 'active_plugins', array() ) ),
	);

	if ( 'cpu' === $mode ) {
		$t = microtime( true );
		$x = 0.0;

		for ( $i = 0; $i < 400000; $i++ ) {
			$x += sqrt( $i );
		}

		$data['cpu_ms']       = fcc_host_probe_ms( $t );
		$data['cpu_checksum'] = round( $x, 2 );
	}

	if ( 'disk' === $mode ) {
		$dir   = trailingslashit( ABSPATH ) . WPINC;
		$names = array( 'version.php', 'load.php', 'plugin.php', 'functions.php', 'formatting.php', 'option.php', 'user.php', 'post.php', 'query.php', 'http.php' );
		$t     = microtime( true );
		$count = 0;
		$bytes = 0;
		$files = array();

		foreach ( $names as $name ) {
			$path = $dir . '/' . $name;

			if ( is_readable( $path ) ) {
				$files[] = $path;
			}
		}

		while ( $files && $count < 40 ) {
			$file   = $files[ $count % count( $files ) ];
			$bytes += strlen( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- se mide la lectura de disco.
			++$count;
		}

		$data['disk_ms']    = fcc_host_probe_ms( $t );
		$data['disk_files'] = $count;
		$data['disk_bytes'] = $bytes;
	}

	if ( 'mysql' === $mode && isset( $wpdb ) ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- se mide la base de datos: sin caché a propósito.
		$t                        = microtime( true );
		$ok                       = $wpdb->get_var( 'SELECT 1' );
		$data['mysql_select1_ms'] = fcc_host_probe_ms( $t );

		$t                         = microtime( true );
		$autoload                  = $wpdb->get_var( "SELECT ROUND(SUM(LENGTH(option_value))/1024, 1) FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto','auto-on')" );
		$data['mysql_autoload_ms'] = fcc_host_probe_ms( $t );
		$data['autoload_kb']       = null !== $autoload ? (float) $autoload : null;

		$rows                 = $wpdb->get_results( "SHOW STATUS WHERE Variable_name IN ('Threads_running','Uptime','Slow_queries')", OBJECT_K );
		$data['mysql_status'] = array();

		if ( is_array( $rows ) ) {
			foreach ( $rows as $name => $row ) {
				$data['mysql_status'][ $name ] = isset( $row->Value ) ? $row->Value : ''; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- columna de MySQL.
			}
		}

		$data['mysql_version'] = $wpdb->get_var( 'SELECT VERSION()' );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
		$data['mysql_connect_ms'] = $data['mysql_select1_ms'];
		$data['mysql']            = ( '1' === (string) $ok ) ? 'ok' : 'query_failed';
	}

	$data['probe_ms']       = fcc_host_probe_ms( $started );
	$data['memory_peak_mb'] = round( memory_get_peak_usage( true ) / 1048576, 2 );

	return $data;
}

/**
 * AJAX: una prueba en JSON.
 */
function fcc_host_probe_ajax() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
	}

	check_ajax_referer( 'fcc_host_probe', 'nonce' );

	$mode = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : 'info';

	if ( ! in_array( $mode, array( 'info', 'cpu', 'disk', 'mysql' ), true ) ) {
		$mode = 'info';
	}

	wp_send_json( fcc_host_probe_run( $mode ) );
}

/**
 * Entrada en Herramientas.
 */
function fcc_host_probe_menu() {
	$hook = add_submenu_page(
		'tools.php',
		__( 'Diagnóstico hosting', 'fc-core' ),
		__( 'Diagnóstico hosting', 'fc-core' ),
		'manage_options',
		'fc-host-probe',
		'fcc_host_probe_render'
	);

	if ( $hook ) {
		$GLOBALS['fcc_host_probe_hook'] = $hook;
		add_action( 'admin_enqueue_scripts', 'fcc_host_probe_assets' );
	}
}

/**
 * Estilos y script de la página (solo en ella).
 *
 * @param string $hook_suffix Pantalla actual.
 */
function fcc_host_probe_assets( $hook_suffix ) {
	if ( empty( $GLOBALS['fcc_host_probe_hook'] ) || $hook_suffix !== $GLOBALS['fcc_host_probe_hook'] ) {
		return;
	}

	$base = FC_CORE_URL . 'modules/host-probe/';

	wp_enqueue_style( 'fcc-host-probe', $base . 'host-probe.css', array(), FC_CORE_VERSION );
	wp_enqueue_script( 'fcc-host-probe', $base . 'host-probe.js', array(), FC_CORE_VERSION, true );
	wp_localize_script(
		'fcc-host-probe',
		'fccHostProbe',
		array(
			'ajax'   => admin_url( 'admin-ajax.php' ),
			'nonce'  => wp_create_nonce( 'fcc_host_probe' ),
			'home'   => home_url( '/' ),
			'static' => includes_url( 'js/jquery/jquery.min.js' ),
			'rest'   => rest_url(),
		)
	);
}

/**
 * Enlace en la barra de administración (también en la web, para medir sobre la marcha).
 *
 * @param WP_Admin_Bar $bar Barra de administración.
 */
function fcc_host_probe_admin_bar( $bar ) {
	if ( ! is_a( $bar, 'WP_Admin_Bar' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$bar->add_node(
		array(
			'id'    => 'fc-host-probe',
			'title' => __( 'Diagnóstico hosting', 'fc-core' ),
			'href'  => admin_url( 'tools.php?page=fc-host-probe' ),
			'meta'  => array(
				'target' => '_blank',
				'title'  => __( 'Medir servidor frente a WordPress', 'fc-core' ),
			),
		)
	);
}

/**
 * Pinta la página. Los resultados los rellena host-probe.js.
 */
function fcc_host_probe_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap fcc-hp">
		<h1><?php esc_html_e( 'Diagnóstico hosting frente a WordPress', 'fc-core' ); ?></h1>
		<p class="sub"><?php esc_html_e( 'Pruebas internas (CPU, disco, MySQL y load) y tiempos de respuesta desde el navegador (estático, REST y portada). No crea archivos en el servidor.', 'fc-core' ); ?></p>
		<div class="verdict wait" id="fcc-hp-verdict"><strong><?php esc_html_e( 'Ejecutando pruebas…', 'fc-core' ); ?></strong><span><?php esc_html_e( 'No cierres esta pestaña.', 'fc-core' ); ?></span></div>
		<div class="row">
			<button type="button" class="button button-primary" id="fcc-hp-run"><?php esc_html_e( 'Repetir prueba', 'fc-core' ); ?></button>
			<button type="button" class="button" id="fcc-hp-copy"><?php esc_html_e( 'Copiar informe para ticket', 'fc-core' ); ?></button>
			<span id="fcc-hp-copied" aria-live="polite"></span>
		</div>
		<table>
			<thead><tr><th><?php esc_html_e( 'Capa', 'fc-core' ); ?></th><th><?php esc_html_e( 'Qué mide', 'fc-core' ); ?></th><th><?php esc_html_e( 'Tiempo interno', 'fc-core' ); ?></th><th>HTTP</th><th><?php esc_html_e( 'Estado', 'fc-core' ); ?></th></tr></thead>
			<tbody id="fcc-hp-rows"></tbody>
		</table>
		<p class="note"><?php esc_html_e( 'Si el load supera claramente el número de CPUs, es el servidor. Si el estático es rápido y la portada lenta, es WordPress. HTTP alto con tiempo interno bajo: cola de PHP en el hosting.', 'fc-core' ); ?></p>
		<h2><?php esc_html_e( 'Texto para soporte', 'fc-core' ); ?></h2>
		<pre id="fcc-hp-ticket"><?php esc_html_e( 'Generando…', 'fc-core' ); ?></pre>
	</div>
	<?php
}

/**
 * Aviso para desactivar el snippet antiguo de WPCode.
 */
function fcc_host_probe_snippet_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p>%s</p></div>',
		esc_html__( 'El diagnóstico de hosting ya viene en el plugin FC Core. Desactiva el snippet «FC Diagnóstico hosting» de WPCode.', 'fc-core' )
	);
}

/**
 * Engancha el módulo, o solo el aviso si el snippet sigue activo.
 */
function fcc_host_probe_init() {
	if ( fcc_host_probe_snippet_active() ) {
		add_action( 'admin_notices', 'fcc_host_probe_snippet_notice' );
		return;
	}

	add_action( 'admin_menu', 'fcc_host_probe_menu' );
	add_action( 'admin_bar_menu', 'fcc_host_probe_admin_bar', 100 );
	add_action( 'wp_ajax_fcc_host_probe_run', 'fcc_host_probe_ajax' );
}
add_action( 'after_setup_theme', 'fcc_host_probe_init' );
