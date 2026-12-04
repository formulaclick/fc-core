<?php
/**
 * Módulo «Punto de partida» (solo para webs de pruebas): guarda una foto de
 * la web y la deja igual que en la foto cuando se quiera, por ejemplo entre
 * dos pruebas de importación de diseño con Pencilino.
 *
 * Solo existe con define( 'FC_CORE_DEV_TOOLS', true ) en wp-config.php.
 *
 * La foto (wp-content/fcc-snapshot/, sin acceso desde fuera) guarda:
 * - Las tablas de la web, copiadas en la misma base de datos con el prefijo
 *   fcsnap_ delante del nombre.
 * - Copias de las carpetas de temas, plugins y uploads.
 *
 * «Volver al punto de partida» restaura todo eso: borra lo que se ha creado
 * después (tablas, temas, plugins, archivos) y vuelve a poner lo que había.
 * No se toca, para no romper la herramienta ni el acceso:
 * - FC Core y los plugins de Novamira (archivos), ni sus tablas y opciones
 *   (conexión MCP y OAuth).
 * - Los usuarios y los registros de actividad y de emails.
 *
 * Se usa desde FC Core > Punto de partida, con WP-CLI
 * (wp fcc punto-de-partida guardar|volver) o llamando a
 * fcc_snapshot_save() y fcc_snapshot_restore( $dominio ).
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prefijo de las tablas copiadas.
 */
const FC_CORE_SNAPSHOT_TABLE_PREFIX = 'fcsnap_';

/**
 * Carpeta de la foto.
 *
 * @return string Con barra final.
 */
function fcc_snapshot_dir() {
	return trailingslashit( WP_CONTENT_DIR ) . 'fcc-snapshot/';
}

/**
 * Carpetas de archivos que entran en la foto.
 *
 * @return array Nombre => ruta.
 */
function fcc_snapshot_folders() {
	$uploads = wp_upload_dir( null, false );

	return array(
		'themes'  => get_theme_root(),
		'plugins' => WP_PLUGIN_DIR,
		'uploads' => $uploads['basedir'],
	);
}

/**
 * Lo que nunca se copia ni se restaura, por carpeta (nombres de primer nivel).
 *
 * @return array Carpeta => nombres.
 */
function fcc_snapshot_keep_files() {
	/**
	 * Carpetas o archivos de primer nivel que el punto de partida no toca.
	 *
	 * @param array $keep themes, plugins y uploads => nombres.
	 */
	return (array) apply_filters(
		'fcc_snapshot_keep_files',
		array(
			'themes'  => array(),
			'plugins' => array( basename( FC_CORE_DIR ), 'novamira', 'novamira-pro', 'index.php' ),
			'uploads' => array(),
		)
	);
}

/**
 * ¿Es una tabla que el punto de partida no toca?
 *
 * @param string $table Nombre completo.
 * @return bool
 */
function fcc_snapshot_keep_table( $table ) {
	global $wpdb;

	$name = substr( $table, strlen( $wpdb->prefix ) );
	$keep = in_array( $name, array( 'users', 'usermeta', 'fcc_activity', 'fcc_mail' ), true ) || 0 === strpos( $name, 'novamira_' );

	/**
	 * ¿Se deja esta tabla sin tocar?
	 *
	 * @param bool   $keep  Por defecto, usuarios, registros de FC Core y Novamira.
	 * @param string $table Tabla.
	 */
	return (bool) apply_filters( 'fcc_snapshot_keep_table', $keep, $table );
}

/**
 * Tablas de la web (con su prefijo) que entran en la foto.
 *
 * @return string[]
 */
function fcc_snapshot_tables() {
	global $wpdb;

	$like = $wpdb->esc_like( $wpdb->prefix ) . '%';
	$all  = (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	return array_values(
		array_filter(
			$all,
			function ( $table ) {
				return ! fcc_snapshot_keep_table( $table );
			}
		)
	);
}

/**
 * Opciones que se conservan al volver (conexión MCP de Novamira).
 *
 * @return array Filas de wp_options.
 */
function fcc_snapshot_kept_options() {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	return (array) $wpdb->get_results( "SELECT option_name, option_value, autoload FROM {$wpdb->options} WHERE option_name LIKE '%novamira%'", ARRAY_A );
}

/**
 * Datos de la foto guardada.
 *
 * @return array|null
 */
function fcc_snapshot_manifest() {
	$file = fcc_snapshot_dir() . 'manifest.json';

	if ( ! is_readable( $file ) ) {
		return null;
	}

	$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- archivo local.

	return is_array( $data ) ? $data : null;
}

/**
 * Borra una carpeta entera.
 *
 * @param string $dir Carpeta.
 */
function fcc_snapshot_rmdir( $dir ) {
	if ( ! is_dir( $dir ) || is_link( $dir ) ) {
		if ( file_exists( $dir ) || is_link( $dir ) ) {
			wp_delete_file( $dir );
		}
		return;
	}

	$items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );

	foreach ( $items as $item ) {
		if ( $item->isDir() && ! $item->isLink() ) {
			rmdir( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		} else {
			wp_delete_file( $item->getPathname() );
		}
	}

	rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
}

/**
 * Copia una carpeta (o un archivo), conservando la fecha de cada archivo.
 *
 * @param string $src Origen.
 * @param string $dst Destino.
 * @return int Archivos copiados.
 */
function fcc_snapshot_copy( $src, $dst ) {
	if ( is_link( $src ) ) {
		return 0;
	}

	if ( is_file( $src ) ) {
		wp_mkdir_p( dirname( $dst ) );

		if ( ! is_file( $dst ) || filesize( $dst ) !== filesize( $src ) || filemtime( $dst ) !== filemtime( $src ) ) {
			copy( $src, $dst );
			touch( $dst, (int) filemtime( $src ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch
			return 1;
		}

		return 0;
	}

	$count = 0;

	wp_mkdir_p( $dst );

	foreach ( (array) scandir( $src ) as $name ) {
		if ( '.' !== $name && '..' !== $name ) {
			$count += fcc_snapshot_copy( $src . '/' . $name, $dst . '/' . $name );
		}
	}

	return $count;
}

/**
 * Deja $dst igual que $src: borra lo que sobra y copia lo que falta o ha cambiado.
 *
 * @param string   $src  Copia de la foto.
 * @param string   $dst  Carpeta de la web.
 * @param string[] $keep Nombres de primer nivel que no se tocan.
 * @param bool     $top  Si es el primer nivel.
 * @return int Archivos borrados o copiados.
 */
function fcc_snapshot_sync( $src, $dst, $keep = array(), $top = true ) {
	$count = 0;

	if ( is_dir( $dst ) && ! is_link( $dst ) ) {
		foreach ( (array) scandir( $dst ) as $name ) {
			if ( '.' === $name || '..' === $name || ( $top && in_array( $name, $keep, true ) ) ) {
				continue;
			}

			$live = $dst . '/' . $name;
			$copy = $src . '/' . $name;

			if ( ! file_exists( $copy ) || is_dir( $copy ) !== is_dir( $live ) ) {
				fcc_snapshot_rmdir( $live );
				++$count;
			}
		}
	}

	foreach ( (array) scandir( $src ) as $name ) {
		if ( '.' === $name || '..' === $name || ( $top && in_array( $name, $keep, true ) ) ) {
			continue;
		}

		$copy = $src . '/' . $name;
		$live = $dst . '/' . $name;

		$count += is_dir( $copy ) ? fcc_snapshot_sync( $copy, $live, array(), false ) : fcc_snapshot_copy( $copy, $live );
	}

	return $count;
}

/**
 * Protege la carpeta de la foto.
 */
function fcc_snapshot_protect() {
	$dir = fcc_snapshot_dir();

	wp_mkdir_p( $dir );
	file_put_contents( $dir . '.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	file_put_contents( $dir . 'index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
}

/**
 * Guarda el punto de partida (sustituye al anterior).
 *
 * @return array|WP_Error Resumen.
 */
function fcc_snapshot_save() {
	global $wpdb;

	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 600 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
	}

	$start = microtime( true );

	// Fuera la foto anterior.
	$old = (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( FC_CORE_SNAPSHOT_TABLE_PREFIX ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	foreach ( $old as $table ) {
		$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	fcc_snapshot_rmdir( fcc_snapshot_dir() );
	fcc_snapshot_protect();

	// Tablas.
	$tables = fcc_snapshot_tables();

	foreach ( $tables as $table ) {
		$copy = FC_CORE_SNAPSHOT_TABLE_PREFIX . $table;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nombres de tabla sacados de SHOW TABLES.
		if ( false === $wpdb->query( "CREATE TABLE `{$copy}` LIKE `{$table}`" ) || false === $wpdb->query( "INSERT INTO `{$copy}` SELECT * FROM `{$table}`" ) ) {
			return new WP_Error( 'fcc_snapshot_db', sprintf( 'No se ha podido copiar la tabla %s: %s', $table, $wpdb->last_error ) );
		}
		// phpcs:enable
	}

	// Archivos.
	$keep  = fcc_snapshot_keep_files();
	$files = 0;

	foreach ( fcc_snapshot_folders() as $key => $path ) {
		wp_mkdir_p( fcc_snapshot_dir() . 'files/' . $key );

		foreach ( (array) scandir( $path ) as $name ) {
			if ( '.' === $name || '..' === $name || in_array( $name, isset( $keep[ $key ] ) ? (array) $keep[ $key ] : array(), true ) ) {
				continue;
			}

			$files += fcc_snapshot_copy( $path . '/' . $name, fcc_snapshot_dir() . 'files/' . $key . '/' . $name );
		}
	}

	$manifest = array(
		'created' => time(),
		'user'    => wp_get_current_user()->user_login,
		'home'    => home_url(),
		'theme'   => get_stylesheet(),
		'plugins' => (array) get_option( 'active_plugins', array() ),
		'tables'  => $tables,
		'files'   => $files,
		'seconds' => round( microtime( true ) - $start, 1 ),
	);

	file_put_contents( fcc_snapshot_dir() . 'manifest.json', (string) wp_json_encode( $manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents

	return $manifest;
}

/**
 * Vuelve al punto de partida.
 *
 * @param string $confirm Dominio de la web, como confirmación.
 * @return array|WP_Error Resumen.
 */
function fcc_snapshot_restore( $confirm ) {
	global $wpdb;

	$manifest = fcc_snapshot_manifest();
	$host     = (string) wp_parse_url( home_url(), PHP_URL_HOST );

	if ( ! $manifest ) {
		return new WP_Error( 'fcc_snapshot_none', 'No hay ningún punto de partida guardado.' );
	}

	if ( strtolower( trim( (string) $confirm ) ) !== strtolower( $host ) ) {
		return new WP_Error( 'fcc_snapshot_confirm', 'Para confirmar hay que escribir el dominio de la web: ' . $host );
	}

	if ( untrailingslashit( (string) $manifest['home'] ) !== untrailingslashit( home_url() ) ) {
		return new WP_Error( 'fcc_snapshot_home', 'El punto de partida es de otra dirección (' . $manifest['home'] . '). Guárdalo de nuevo en esta web.' );
	}

	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 600 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
	}

	$start   = microtime( true );
	$options = fcc_snapshot_kept_options();
	$before  = (array) get_option( 'active_plugins', array() );
	$saved   = (array) $manifest['tables'];
	$dropped = array();

	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nombres de tabla sacados de SHOW TABLES y de la foto.

	// Tablas creadas después de la foto.
	foreach ( fcc_snapshot_tables() as $table ) {
		if ( ! in_array( $table, $saved, true ) ) {
			$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
			$dropped[] = $table;
		}
	}

	// Tablas de la foto.
	foreach ( $saved as $table ) {
		$copy = FC_CORE_SNAPSHOT_TABLE_PREFIX . $table;

		if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $copy ) ) ) {
			return new WP_Error( 'fcc_snapshot_db', 'Falta la copia de la tabla ' . $table . '. Guarda de nuevo el punto de partida.' );
		}

		$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
		$wpdb->query( "CREATE TABLE `{$table}` LIKE `{$copy}`" );
		$wpdb->query( "INSERT INTO `{$table}` SELECT * FROM `{$copy}`" );
	}

	// Opciones que se conservan (conexión MCP).
	foreach ( $options as $row ) {
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s", $row['option_name'] ) );
		$wpdb->insert( $wpdb->options, $row );
	}

	// phpcs:enable

	// Archivos.
	$keep  = fcc_snapshot_keep_files();
	$files = 0;

	foreach ( fcc_snapshot_folders() as $key => $path ) {
		$copy = fcc_snapshot_dir() . 'files/' . $key;

		if ( is_dir( $copy ) ) {
			$files += fcc_snapshot_sync( $copy, untrailingslashit( $path ), isset( $keep[ $key ] ) ? (array) $keep[ $key ] : array() );
		}
	}

	// FC Core y Novamira siguen activos aunque en la foto no lo estuvieran.
	wp_cache_flush();

	$active = (array) get_option( 'active_plugins', array() );

	foreach ( $before as $plugin ) {
		if ( in_array( dirname( $plugin ), (array) $keep['plugins'], true ) && ! in_array( $plugin, $active, true ) ) {
			$active[] = $plugin;
		}
	}

	update_option( 'active_plugins', array_values( $active ) );

	// Cachés.
	wp_cache_flush();

	if ( function_exists( 'opcache_reset' ) ) {
		opcache_reset();
	}

	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de LiteSpeed Cache.

	return array(
		'restored' => count( $saved ),
		'dropped'  => $dropped,
		'files'    => $files,
		'theme'    => $manifest['theme'],
		'seconds'  => round( microtime( true ) - $start, 1 ),
	);
}

/*
 * Pantalla FC Core > Punto de partida.
 */

/**
 * Entrada en el menú (solo administradores).
 */
function fcc_snapshot_menu() {
	add_submenu_page(
		FC_CORE_SETTINGS_SLUG,
		__( 'Punto de partida', 'fc-core' ),
		__( 'Punto de partida', 'fc-core' ),
		'manage_options',
		'fcc-snapshot',
		'fcc_snapshot_render'
	);
}
add_action( 'admin_menu', 'fcc_snapshot_menu', 22 );

/**
 * Pinta la pantalla.
 */
function fcc_snapshot_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$manifest = fcc_snapshot_manifest();
	$host     = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$notice   = get_transient( 'fcc_snapshot_notice_' . get_current_user_id() );

	delete_transient( 'fcc_snapshot_notice_' . get_current_user_id() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Punto de partida', 'fc-core' ); ?></h1>
		<p class="description" style="max-width:760px"><?php esc_html_e( 'Herramienta para webs de pruebas. Guarda una foto de la web (base de datos, temas, plugins y archivos subidos) y vuelve a ella cuando quieras, por ejemplo entre dos pruebas de importación de diseño. No toca FC Core, Novamira (ni la conexión MCP), los usuarios ni los registros.', 'fc-core' ); ?></p>

		<?php if ( is_array( $notice ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?>"><p><?php echo esc_html( $notice['text'] ); ?></p></div>
		<?php endif; ?>

		<h2><?php esc_html_e( 'Foto guardada', 'fc-core' ); ?></h2>
		<?php if ( $manifest ) : ?>
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: fecha, 2: usuario, 3: tema, 4: número de plugins activos, 5: número de tablas. */
						__( '%1$s, por %2$s. Tema activo: %3$s. Plugins activos: %4$d. Tablas: %5$d.', 'fc-core' ),
						wp_date( 'd/m/Y H:i', (int) $manifest['created'] ),
						$manifest['user'],
						$manifest['theme'],
						count( (array) $manifest['plugins'] ),
						count( (array) $manifest['tables'] )
					)
				);
				?>
			</p>
		<?php else : ?>
			<p><?php esc_html_e( 'Todavía no hay ninguna.', 'fc-core' ); ?></p>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( '¿Guardar la web tal como está ahora como punto de partida? Sustituye a la foto anterior.', 'fc-core' ) ); ?>');">
			<input type="hidden" name="action" value="fcc_snapshot_save">
			<?php wp_nonce_field( 'fcc_snapshot_save' ); ?>
			<?php submit_button( $manifest ? __( 'Guardar de nuevo el punto de partida', 'fc-core' ) : __( 'Guardar punto de partida', 'fc-core' ), 'secondary', 'submit', false ); ?>
		</form>

		<?php if ( $manifest ) : ?>
			<h2 style="margin-top:32px"><?php esc_html_e( 'Volver al punto de partida', 'fc-core' ); ?></h2>
			<p style="max-width:760px"><?php esc_html_e( 'Se pierde todo lo hecho desde la foto: contenido, temas, plugins, ajustes y archivos subidos. No se puede deshacer.', 'fc-core' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fcc_snapshot_restore">
				<?php wp_nonce_field( 'fcc_snapshot_restore' ); ?>
				<label>
					<?php
					/* translators: %s: dominio. */
					echo esc_html( sprintf( __( 'Escribe %s para confirmar:', 'fc-core' ), $host ) );
					?>
					<input type="text" name="fcc_confirm" class="regular-text" autocomplete="off" required>
				</label>
				<?php submit_button( __( 'Volver al punto de partida', 'fc-core' ), 'delete', 'submit', false ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Deja el aviso del resultado para la pantalla.
 *
 * @param array|WP_Error $result Resultado.
 * @param string         $ok     Texto si ha ido bien.
 */
function fcc_snapshot_notice( $result, $ok ) {
	set_transient(
		'fcc_snapshot_notice_' . get_current_user_id(),
		is_wp_error( $result ) ? array(
			'type' => 'error',
			'text' => $result->get_error_message(),
		) : array(
			'type' => 'success',
			'text' => $ok,
		),
		5 * MINUTE_IN_SECONDS
	);

	wp_safe_redirect( admin_url( 'admin.php?page=fcc-snapshot' ) );
	exit;
}

/**
 * Guardar desde la pantalla.
 */
function fcc_snapshot_handle_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ), 403 );
	}

	check_admin_referer( 'fcc_snapshot_save' );

	fcc_snapshot_notice( fcc_snapshot_save(), __( 'Punto de partida guardado.', 'fc-core' ) );
}
add_action( 'admin_post_fcc_snapshot_save', 'fcc_snapshot_handle_save' );

/**
 * Volver desde la pantalla.
 */
function fcc_snapshot_handle_restore() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ), 403 );
	}

	check_admin_referer( 'fcc_snapshot_restore' );

	$confirm = isset( $_POST['fcc_confirm'] ) ? sanitize_text_field( wp_unslash( $_POST['fcc_confirm'] ) ) : '';

	fcc_snapshot_notice( fcc_snapshot_restore( $confirm ), __( 'La web ha vuelto al punto de partida.', 'fc-core' ) );
}
add_action( 'admin_post_fcc_snapshot_restore', 'fcc_snapshot_handle_restore' );

/**
 * Línea de estado en la pestaña Herramientas.
 *
 * @return string HTML.
 */
function fcc_snapshot_status() {
	$manifest = fcc_snapshot_manifest();
	$text     = $manifest
		/* translators: %s: fecha. */
		? sprintf( __( 'Foto del %s.', 'fc-core' ), wp_date( 'd/m/Y H:i', (int) $manifest['created'] ) )
		: __( 'Sin foto guardada.', 'fc-core' );

	return esc_html( $text ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=fcc-snapshot' ) ) . '">' . esc_html__( 'Abrir', 'fc-core' ) . '</a>';
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Comando de WP-CLI: wp fcc punto-de-partida guardar | volver --dominio=<dominio>
	 *
	 * @param array $args       Argumentos.
	 * @param array $assoc_args Opciones.
	 */
	function fcc_snapshot_cli( $args, $assoc_args ) {
		$what = isset( $args[0] ) ? $args[0] : '';

		if ( 'guardar' === $what ) {
			$result = fcc_snapshot_save();
		} elseif ( 'volver' === $what ) {
			$result = fcc_snapshot_restore( isset( $assoc_args['dominio'] ) ? $assoc_args['dominio'] : '' );
		} else {
			WP_CLI::error( 'Uso: wp fcc punto-de-partida guardar | volver --dominio=<dominio>' );
			return;
		}

		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}

		WP_CLI::success( (string) wp_json_encode( $result ) );
	}

	WP_CLI::add_command( 'fcc punto-de-partida', 'fcc_snapshot_cli' );
}
