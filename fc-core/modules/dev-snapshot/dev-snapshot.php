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
 * Guardar y volver van por pasos (una tabla, una carpeta…): la pantalla los pide
 * uno tras otro y enseña el progreso, y si se corta se puede seguir donde se quedó.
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

/*
 * Trabajo por pasos: guardar y volver se parten en pasos cortos (una tabla, una
 * carpeta…) para que la pantalla enseñe el progreso y ninguna petición se alargue.
 * WP-CLI y fcc_snapshot_save() / fcc_snapshot_restore() hacen los mismos pasos seguidos.
 */

/**
 * Partes de una carpeta que se copian o restauran por separado: cada nombre de
 * primer nivel y, en uploads, cada carpeta de mes (2026/11) por separado.
 *
 * @param string   $base Carpeta.
 * @param string   $key  themes, plugins o uploads.
 * @param string[] $keep Nombres de primer nivel que no se tocan.
 * @return array Lista de array( 'rel' => ruta relativa, 'parent' => true si es una carpeta que se parte ).
 */
function fcc_snapshot_units( $base, $key, $keep = array() ) {
	$units = array();

	if ( ! is_dir( $base ) ) {
		return $units;
	}

	foreach ( (array) scandir( $base ) as $name ) {
		if ( '.' === $name || '..' === $name || in_array( $name, $keep, true ) || is_link( $base . '/' . $name ) ) {
			continue;
		}

		if ( 'uploads' === $key && preg_match( '/^\d{4}$/', $name ) && is_dir( $base . '/' . $name ) ) {
			$units[] = array(
				'rel'    => $name,
				'parent' => true,
			);

			foreach ( (array) scandir( $base . '/' . $name ) as $child ) {
				if ( '.' !== $child && '..' !== $child ) {
					$units[] = array(
						'rel'    => $name . '/' . $child,
						'parent' => false,
					);
				}
			}

			continue;
		}

		$units[] = array(
			'rel'    => $name,
			'parent' => false,
		);
	}

	return $units;
}

/**
 * Prepara un trabajo: comprueba que se puede hacer y apunta sus pasos.
 *
 * @param string $type    save o restore.
 * @param string $confirm Al volver, el dominio de la web como confirmación.
 * @return array|WP_Error Trabajo.
 */
function fcc_snapshot_job_create( $type, $confirm = '' ) {
	$steps = array();
	$keep  = fcc_snapshot_keep_files();
	$job   = array(
		'type'    => $type,
		'started' => microtime( true ),
		'pos'     => 0,
		'files'   => 0,
		'user'    => wp_get_current_user()->user_login,
	);

	if ( 'save' === $type ) {
		$tables = fcc_snapshot_tables();

		$steps[] = array( 'clean' );

		foreach ( $tables as $table ) {
			$steps[] = array( 'copy_table', $table );
		}

		foreach ( fcc_snapshot_folders() as $key => $path ) {
			$steps[] = array( 'mkdir', $key );

			foreach ( fcc_snapshot_units( $path, $key, isset( $keep[ $key ] ) ? (array) $keep[ $key ] : array() ) as $unit ) {
				if ( ! $unit['parent'] ) {
					$steps[] = array( 'copy_files', $key, $unit['rel'] );
				}
			}
		}

		$steps[] = array( 'manifest' );

		$job['tables'] = $tables;
	} elseif ( 'restore' === $type ) {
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

		global $wpdb;

		$saved = (array) $manifest['tables'];

		foreach ( $saved as $table ) {
			if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', FC_CORE_SNAPSHOT_TABLE_PREFIX . $table ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				return new WP_Error( 'fcc_snapshot_db', 'Falta la copia de la tabla ' . $table . '. Guarda de nuevo el punto de partida.' );
			}
		}

		foreach ( fcc_snapshot_tables() as $table ) {
			if ( ! in_array( $table, $saved, true ) ) {
				$steps[] = array( 'drop_table', $table );
			}
		}

		foreach ( $saved as $table ) {
			$steps[] = array( 'restore_table', $table );
		}

		$steps[] = array( 'options' );

		foreach ( fcc_snapshot_folders() as $key => $path ) {
			$copy = fcc_snapshot_dir() . 'files/' . $key;

			if ( ! is_dir( $copy ) ) {
				continue;
			}

			$steps[] = array( 'prune', $key, '' );

			foreach ( fcc_snapshot_units( $copy, $key, isset( $keep[ $key ] ) ? (array) $keep[ $key ] : array() ) as $unit ) {
				$steps[] = $unit['parent'] ? array( 'prune', $key, $unit['rel'] ) : array( 'sync', $key, $unit['rel'] );
			}
		}

		$steps[] = array( 'finish' );

		$job['saved']   = $saved;
		$job['dropped'] = array();
		$job['options'] = fcc_snapshot_kept_options();
		$job['before']  = (array) get_option( 'active_plugins', array() );
		$job['theme']   = $manifest['theme'];
	} else {
		return new WP_Error( 'fcc_snapshot_type', 'Trabajo desconocido.' );
	}

	$job['steps'] = $steps;

	return $job;
}

/**
 * Texto de un paso, para la pantalla.
 *
 * @param array $step Paso.
 * @return string
 */
function fcc_snapshot_step_label( $step ) {
	$folders = array(
		'themes'  => __( 'temas', 'fc-core' ),
		'plugins' => __( 'plugins', 'fc-core' ),
		'uploads' => __( 'archivos subidos', 'fc-core' ),
	);
	$folder  = isset( $step[1], $folders[ $step[1] ] ) ? $folders[ $step[1] ] : '';

	switch ( $step[0] ) {
		case 'clean':
			return __( 'Borrando la foto anterior', 'fc-core' );
		case 'copy_table':
			/* translators: %s: tabla. */
			return sprintf( __( 'Copiando la tabla %s', 'fc-core' ), $step[1] );
		case 'mkdir':
			/* translators: %s: carpeta. */
			return sprintf( __( 'Preparando la copia de %s', 'fc-core' ), $folder );
		case 'copy_files':
			/* translators: 1: carpeta, 2: nombre. */
			return sprintf( __( 'Copiando %1$s: %2$s', 'fc-core' ), $folder, $step[2] );
		case 'manifest':
			return __( 'Guardando el resumen de la foto', 'fc-core' );
		case 'drop_table':
			/* translators: %s: tabla. */
			return sprintf( __( 'Borrando la tabla nueva %s', 'fc-core' ), $step[1] );
		case 'restore_table':
			/* translators: %s: tabla. */
			return sprintf( __( 'Restaurando la tabla %s', 'fc-core' ), $step[1] );
		case 'options':
			return __( 'Conservando la conexión MCP', 'fc-core' );
		case 'prune':
			/* translators: 1: carpeta, 2: subcarpeta. */
			return '' === $step[2] ? sprintf( __( 'Quitando lo nuevo de %s', 'fc-core' ), $folder ) : sprintf( __( 'Quitando lo nuevo de %1$s: %2$s', 'fc-core' ), $folder, $step[2] );
		case 'sync':
			/* translators: 1: carpeta, 2: nombre. */
			return sprintf( __( 'Restaurando %1$s: %2$s', 'fc-core' ), $folder, $step[2] );
		case 'finish':
			return __( 'Reactivando FC Core y Novamira y vaciando cachés', 'fc-core' );
	}

	return '';
}

/**
 * Hace un paso.
 *
 * @param array $job  Trabajo (se actualiza).
 * @param array $step Paso.
 * @return true|WP_Error
 */
function fcc_snapshot_step_run( &$job, $step ) {
	global $wpdb;

	$folders = fcc_snapshot_folders();
	$dir     = fcc_snapshot_dir();

	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nombres de tabla sacados de SHOW TABLES y de la foto.
	switch ( $step[0] ) {
		case 'clean':
			foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( FC_CORE_SNAPSHOT_TABLE_PREFIX ) . '%' ) ) as $table ) {
				$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
			}

			fcc_snapshot_rmdir( $dir );
			fcc_snapshot_protect();
			break;

		case 'copy_table':
			$copy = FC_CORE_SNAPSHOT_TABLE_PREFIX . $step[1];

			if ( false === $wpdb->query( "CREATE TABLE `{$copy}` LIKE `{$step[1]}`" ) || false === $wpdb->query( "INSERT INTO `{$copy}` SELECT * FROM `{$step[1]}`" ) ) {
				return new WP_Error( 'fcc_snapshot_db', sprintf( 'No se ha podido copiar la tabla %s: %s', $step[1], $wpdb->last_error ) );
			}
			break;

		case 'mkdir':
			wp_mkdir_p( $dir . 'files/' . $step[1] );
			break;

		case 'copy_files':
			$job['files'] += fcc_snapshot_copy( $folders[ $step[1] ] . '/' . $step[2], $dir . 'files/' . $step[1] . '/' . $step[2] );
			break;

		case 'manifest':
			$manifest = array(
				'created' => time(),
				'user'    => $job['user'],
				'home'    => home_url(),
				'theme'   => get_stylesheet(),
				'plugins' => (array) get_option( 'active_plugins', array() ),
				'tables'  => $job['tables'],
				'files'   => $job['files'],
				'seconds' => round( microtime( true ) - $job['started'], 1 ),
			);

			file_put_contents( $dir . 'manifest.json', (string) wp_json_encode( $manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents

			$job['result'] = $manifest;
			break;

		case 'drop_table':
			$wpdb->query( "DROP TABLE IF EXISTS `{$step[1]}`" );
			$job['dropped'][] = $step[1];
			break;

		case 'restore_table':
			$copy = FC_CORE_SNAPSHOT_TABLE_PREFIX . $step[1];

			$wpdb->query( "DROP TABLE IF EXISTS `{$step[1]}`" );

			if ( false === $wpdb->query( "CREATE TABLE `{$step[1]}` LIKE `{$copy}`" ) || false === $wpdb->query( "INSERT INTO `{$step[1]}` SELECT * FROM `{$copy}`" ) ) {
				return new WP_Error( 'fcc_snapshot_db', sprintf( 'No se ha podido restaurar la tabla %s: %s', $step[1], $wpdb->last_error ) );
			}
			break;

		case 'options':
			foreach ( (array) $job['options'] as $row ) {
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s", $row['option_name'] ) );
				$wpdb->insert( $wpdb->options, $row );
			}

			wp_cache_flush();
			break;

		case 'prune':
			$keep = fcc_snapshot_keep_files();
			$keep = '' === $step[2] && isset( $keep[ $step[1] ] ) ? (array) $keep[ $step[1] ] : array();
			$copy = untrailingslashit( $dir . 'files/' . $step[1] . '/' . $step[2] );
			$live = untrailingslashit( untrailingslashit( $folders[ $step[1] ] ) . '/' . $step[2] );

			if ( is_dir( $live ) && ! is_link( $live ) ) {
				foreach ( (array) scandir( $live ) as $name ) {
					if ( '.' === $name || '..' === $name || in_array( $name, $keep, true ) ) {
						continue;
					}

					if ( ! file_exists( $copy . '/' . $name ) || is_dir( $copy . '/' . $name ) !== is_dir( $live . '/' . $name ) ) {
						fcc_snapshot_rmdir( $live . '/' . $name );
						++$job['files'];
					}
				}
			} else {
				fcc_snapshot_rmdir( $live );
				wp_mkdir_p( $live );
			}
			break;

		case 'sync':
			$copy = $dir . 'files/' . $step[1] . '/' . $step[2];
			$live = untrailingslashit( $folders[ $step[1] ] ) . '/' . $step[2];

			$job['files'] += is_dir( $copy ) ? fcc_snapshot_sync( $copy, $live, array(), false ) : fcc_snapshot_copy( $copy, $live );
			break;

		case 'finish':
			// FC Core y Novamira siguen activos aunque en la foto no lo estuvieran.
			wp_cache_flush();

			$keep   = fcc_snapshot_keep_files();
			$active = (array) get_option( 'active_plugins', array() );

			foreach ( (array) $job['before'] as $plugin ) {
				if ( in_array( dirname( $plugin ), (array) $keep['plugins'], true ) && ! in_array( $plugin, $active, true ) ) {
					$active[] = $plugin;
				}
			}

			update_option( 'active_plugins', array_values( $active ) );
			wp_cache_flush();

			if ( function_exists( 'opcache_reset' ) ) {
				opcache_reset();
			}

			do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de LiteSpeed Cache.

			$job['result'] = array(
				'restored' => count( (array) $job['saved'] ),
				'dropped'  => $job['dropped'],
				'files'    => $job['files'],
				'theme'    => $job['theme'],
				'seconds'  => round( microtime( true ) - $job['started'], 1 ),
			);
			break;
	}
	// phpcs:enable

	return true;
}

/**
 * Avanza un trabajo durante un rato (o hasta el final, con $budget 0).
 *
 * @param array $job    Trabajo (se actualiza).
 * @param float $budget Segundos como mucho; 0, sin límite.
 * @return true|WP_Error
 */
function fcc_snapshot_job_run( &$job, $budget = 0 ) {
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 600 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
	}

	$start = microtime( true );
	$total = count( $job['steps'] );

	while ( $job['pos'] < $total ) {
		$done = fcc_snapshot_step_run( $job, $job['steps'][ $job['pos'] ] );

		if ( is_wp_error( $done ) ) {
			return $done;
		}

		++$job['pos'];

		if ( $budget > 0 && microtime( true ) - $start >= $budget ) {
			break;
		}
	}

	return true;
}

/**
 * Hace un trabajo entero de una vez.
 *
 * @param string $type    save o restore.
 * @param string $confirm Dominio, al volver.
 * @return array|WP_Error Resumen.
 */
function fcc_snapshot_job_full( $type, $confirm = '' ) {
	$job = fcc_snapshot_job_create( $type, $confirm );

	if ( is_wp_error( $job ) ) {
		return $job;
	}

	$done = fcc_snapshot_job_run( $job );

	return is_wp_error( $done ) ? $done : $job['result'];
}

/**
 * Guarda el punto de partida (sustituye al anterior).
 *
 * @return array|WP_Error Resumen.
 */
function fcc_snapshot_save() {
	return fcc_snapshot_job_full( 'save' );
}

/**
 * Vuelve al punto de partida.
 *
 * @param string $confirm Dominio de la web, como confirmación.
 * @return array|WP_Error Resumen.
 */
function fcc_snapshot_restore( $confirm ) {
	return fcc_snapshot_job_full( 'restore', $confirm );
}

/*
 * Peticiones de la pantalla: empezar un trabajo y avanzarlo. El trabajo en
 * curso se guarda en los datos del usuario, que volver al punto de partida no toca.
 */

/**
 * Respuesta con el estado de un trabajo.
 *
 * @param array $job Trabajo.
 */
function fcc_snapshot_ajax_reply( $job ) {
	$total = count( $job['steps'] );
	$done  = $job['pos'] >= $total;

	if ( $done ) {
		delete_user_meta( get_current_user_id(), 'fcc_snapshot_job' );
	} else {
		update_user_meta( get_current_user_id(), 'fcc_snapshot_job', $job );
	}

	wp_send_json_success(
		array(
			'done'  => $done,
			'pos'   => $job['pos'],
			'total' => $total,
			'label' => $done ? '' : fcc_snapshot_step_label( $job['steps'][ $job['pos'] ] ),
			'text'  => $done ? ( 'save' === $job['type'] ? __( 'Punto de partida guardado.', 'fc-core' ) : __( 'La web ha vuelto al punto de partida.', 'fc-core' ) ) : '',
		)
	);
}

/**
 * Comprueba permiso y nonce de las peticiones.
 */
function fcc_snapshot_ajax_check() {
	if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'fcc_snapshot_job', 'nonce', false ) ) {
		wp_send_json_error( array( 'text' => __( 'No tienes permiso para hacer esto, o la página ha caducado: recárgala.', 'fc-core' ) ), 403 );
	}
}

/**
 * Empieza a guardar o a volver.
 */
function fcc_snapshot_ajax_start() {
	fcc_snapshot_ajax_check();

	$type    = isset( $_POST['type'] ) && 'restore' === $_POST['type'] ? 'restore' : 'save'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- comprobado arriba.
	$confirm = isset( $_POST['confirm'] ) ? sanitize_text_field( wp_unslash( $_POST['confirm'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- comprobado arriba.
	$job     = fcc_snapshot_job_create( $type, $confirm );

	if ( is_wp_error( $job ) ) {
		wp_send_json_error( array( 'text' => $job->get_error_message() ) );
	}

	fcc_snapshot_ajax_reply( $job );
}
add_action( 'wp_ajax_fcc_snapshot_start', 'fcc_snapshot_ajax_start' );

/**
 * Avanza el trabajo en curso unos segundos.
 */
function fcc_snapshot_ajax_step() {
	fcc_snapshot_ajax_check();

	$job = get_user_meta( get_current_user_id(), 'fcc_snapshot_job', true );

	if ( ! is_array( $job ) || empty( $job['steps'] ) ) {
		wp_send_json_error( array( 'text' => __( 'No hay nada en marcha.', 'fc-core' ) ) );
	}

	$done = fcc_snapshot_job_run( $job, 5 );

	if ( is_wp_error( $done ) ) {
		update_user_meta( get_current_user_id(), 'fcc_snapshot_job', $job );
		wp_send_json_error( array( 'text' => $done->get_error_message() ) );
	}

	fcc_snapshot_ajax_reply( $job );
}
add_action( 'wp_ajax_fcc_snapshot_step', 'fcc_snapshot_ajax_step' );

/**
 * Trabajo a medias del usuario (si cerró la página antes de acabar).
 *
 * @return array|null
 */
function fcc_snapshot_pending_job() {
	$job = get_user_meta( get_current_user_id(), 'fcc_snapshot_job', true );

	return is_array( $job ) && ! empty( $job['steps'] ) && $job['pos'] < count( $job['steps'] ) ? $job : null;
}

/*
 * Pantalla, dentro de la ficha del módulo (FC Core > Módulos > Punto de partida).
 */

/**
 * Pinta la pantalla.
 */
function fcc_snapshot_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$manifest = fcc_snapshot_manifest();
	$host     = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$notice   = get_transient( 'fcc_snapshot_notice_' . get_current_user_id() );

	delete_transient( 'fcc_snapshot_notice_' . get_current_user_id() );

	$pending = fcc_snapshot_pending_job();
	?>
		<p class="description" style="max-width:760px"><?php esc_html_e( 'Herramienta para webs de pruebas. Guarda una foto de la web (base de datos, temas, plugins y archivos subidos) y vuelve a ella cuando quieras, por ejemplo entre dos pruebas de importación de diseño. No toca FC Core, Novamira (ni la conexión MCP), los usuarios ni los registros.', 'fc-core' ); ?></p>

		<?php if ( is_array( $notice ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?>"><p><?php echo esc_html( $notice['text'] ); ?></p></div>
		<?php endif; ?>

		<div class="fcc-panel fcc-job" data-fcc-job<?php echo $pending ? '' : ' hidden'; ?>>
			<p class="fcc-job-head"><span class="spinner" data-fcc-job-spinner></span> <strong data-fcc-job-title><?php echo $pending ? esc_html__( 'Hay un proceso a medias', 'fc-core' ) : ''; ?></strong></p>
			<span class="fcc-meter" aria-hidden="true"><i data-fcc-job-bar style="width:<?php echo $pending ? esc_attr( (string) round( 100 * $pending['pos'] / count( $pending['steps'] ) ) ) : '0'; ?>%"></i></span>
			<p class="fcc-muted" data-fcc-job-step aria-live="polite">
				<?php
				if ( $pending ) {
					/* translators: 1: paso, 2: total. */
					echo esc_html( sprintf( __( 'Se quedó en el paso %1$d de %2$d. Si cerraste la página, sigue desde ahí.', 'fc-core' ), $pending['pos'] + 1, count( $pending['steps'] ) ) );
				}
				?>
			</p>
			<p data-fcc-job-resume<?php echo $pending ? '' : ' hidden'; ?>><button type="button" class="button button-primary"><?php esc_html_e( 'Seguir', 'fc-core' ); ?></button></p>
		</div>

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

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-fcc-job-form="save" data-confirm="<?php esc_attr_e( '¿Guardar la web tal como está ahora como punto de partida? Sustituye a la foto anterior.', 'fc-core' ); ?>">
			<input type="hidden" name="action" value="fcc_snapshot_save">
			<?php wp_nonce_field( 'fcc_snapshot_save' ); ?>
			<?php submit_button( $manifest ? __( 'Guardar de nuevo el punto de partida', 'fc-core' ) : __( 'Guardar punto de partida', 'fc-core' ), 'secondary', 'submit', false ); ?>
		</form>

		<?php if ( $manifest ) : ?>
			<h2 style="margin-top:32px"><?php esc_html_e( 'Volver al punto de partida', 'fc-core' ); ?></h2>
			<p style="max-width:760px"><?php esc_html_e( 'Se pierde todo lo hecho desde la foto: contenido, temas, plugins, ajustes y archivos subidos. No se puede deshacer.', 'fc-core' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-fcc-job-form="restore">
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
	<?php
	fcc_snapshot_screen_script();
}

/**
 * Script de la pantalla: hace el trabajo por pasos y enseña el progreso. Sin
 * JavaScript, los formularios lo hacen todo de una vez.
 */
function fcc_snapshot_screen_script() {
	$data = array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'fcc_snapshot_job' ),
		'save'  => __( 'Guardando el punto de partida…', 'fc-core' ),
		'back'  => __( 'Volviendo al punto de partida…', 'fc-core' ),
		'go'    => __( 'Siguiendo con el proceso…', 'fc-core' ),
		/* translators: 1: paso, 2: total, 3: qué se hace. */
		'step'  => __( 'Paso %1$s de %2$s: %3$s', 'fc-core' ),
		'fail'  => __( 'Se ha cortado la conexión. Puedes seguir desde donde se quedó.', 'fc-core' ),
		'leave' => __( 'Hay un proceso en marcha. Si sales, se queda a medias.', 'fc-core' ),
	);
	?>
	<script>
	( function ( d ) {
		'use strict';
		var box = document.querySelector( '[data-fcc-job]' );
		if ( ! box || ! window.fetch ) {
			return;
		}
		var title = box.querySelector( '[data-fcc-job-title]' );
		var bar = box.querySelector( '[data-fcc-job-bar]' );
		var line = box.querySelector( '[data-fcc-job-step]' );
		var spin = box.querySelector( '[data-fcc-job-spinner]' );
		var resume = box.querySelector( '[data-fcc-job-resume]' );
		var forms = Array.prototype.slice.call( document.querySelectorAll( '[data-fcc-job-form]' ) );
		var busy = false;

		function post( action, extra ) {
			var body = new URLSearchParams( { action: action, nonce: d.nonce } );
			Object.keys( extra || {} ).forEach( function ( k ) {
				body.append( k, extra[ k ] );
			} );
			return fetch( d.ajax, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) {
				return r.json();
			} );
		}

		function lock( on ) {
			busy = on;
			spin.classList.toggle( 'is-active', on );
			forms.forEach( function ( f ) {
				Array.prototype.forEach.call( f.elements, function ( el ) {
					el.disabled = on;
				} );
			} );
		}

		function stop( text, ok ) {
			lock( false );
			title.textContent = text;
			box.classList.toggle( 'is-error', ! ok );
			if ( ok ) {
				bar.style.width = '100%';
				line.textContent = '';
				setTimeout( function () {
					window.location.reload();
				}, 1200 );
			} else {
				resume.hidden = false;
			}
		}

		function show( res ) {
			if ( ! res || ! res.success ) {
				stop( res && res.data && res.data.text ? res.data.text : d.fail, false );
				return;
			}
			var s = res.data;
			bar.style.width = Math.round( 100 * s.pos / Math.max( 1, s.total ) ) + '%';
			if ( s.done ) {
				stop( s.text, true );
				return;
			}
			line.textContent = d.step.replace( '%1$s', s.pos + 1 ).replace( '%2$s', s.total ).replace( '%3$s', s.label );
			post( 'fcc_snapshot_step' ).then( show, function () {
				stop( d.fail, false );
			} );
		}

		function start( text, action, extra ) {
			box.hidden = false;
			box.classList.remove( 'is-error' );
			resume.hidden = true;
			title.textContent = text;
			lock( true );
			post( action, extra ).then( show, function () {
				stop( d.fail, false );
			} );
		}

		forms.forEach( function ( form ) {
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				var type = form.getAttribute( 'data-fcc-job-form' );
				if ( busy || ( form.getAttribute( 'data-confirm' ) && ! window.confirm( form.getAttribute( 'data-confirm' ) ) ) ) {
					return;
				}
				var field = form.querySelector( '[name="fcc_confirm"]' );
				start( 'save' === type ? d.save : d.back, 'fcc_snapshot_start', { type: type, confirm: field ? field.value : '' } );
			} );
		} );

		resume.querySelector( 'button' ).addEventListener( 'click', function () {
			start( d.go, 'fcc_snapshot_step' );
		} );

		window.addEventListener( 'beforeunload', function ( e ) {
			if ( busy ) {
				e.preventDefault();
				e.returnValue = d.leave;
			}
		} );
	}( <?php echo wp_json_encode( $data ); ?> ) );
	</script>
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

	wp_safe_redirect( fcc_tool_url( 'dev-snapshot' ) );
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
 * Línea de estado en su tarjeta.
 *
 * @return string HTML.
 */
function fcc_snapshot_status() {
	$manifest = fcc_snapshot_manifest();
	$text     = $manifest
		/* translators: %s: fecha. */
		? sprintf( __( 'Foto del %s.', 'fc-core' ), wp_date( 'd/m/Y H:i', (int) $manifest['created'] ) )
		: __( 'Sin foto guardada.', 'fc-core' );

	return esc_html( $text );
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
