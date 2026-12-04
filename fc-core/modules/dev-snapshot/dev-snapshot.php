<?php
/**
 * Módulo «Punto de partida» (solo para webs de pruebas): guarda fotos de la
 * web y la deja igual que en la foto que se elija, por ejemplo entre dos
 * pruebas de importación de diseño con Pencilino.
 *
 * Solo existe con define( 'FC_CORE_DEV_TOOLS', true ) en wp-config.php.
 *
 * Cada foto vive en su carpeta, wp-content/fcc-snapshot/<id>/ (sin acceso desde fuera):
 * - manifest.json: nombre, fecha, tema, plugins activos, tablas y estado.
 * - db/<tabla>.sql.gz: copia (dump) comprimida de cada tabla. La base de datos
 *   de la web no lleva nada de las fotos, así que se puede clonar tal cual.
 * - files/: copias de las carpetas de temas, plugins y uploads. Lo que no ha
 *   cambiado desde la foto anterior se enlaza (enlace duro) y no ocupa más.
 *
 * «Volver a una foto» carga sus tablas en tablas temporales y las cambia todas
 * de golpe por las de la web al final, así que la web nunca se queda a medias.
 * Antes deja los archivos como en la foto. No se toca, para no romper la
 * herramienta ni el acceso:
 * - FC Core y los plugins de Novamira (archivos), ni sus tablas y opciones
 *   (conexión MCP y OAuth).
 * - Los usuarios y los registros de actividad y de emails.
 *
 * Guardar y volver van por pasos (una tabla, una carpeta…): la pantalla los pide
 * uno tras otro y enseña el progreso, y si se corta se puede seguir donde se quedó.
 *
 * Se usa desde FC Core > Punto de partida, con WP-CLI
 * (wp fcc punto-de-partida guardar|volver|lista|borrar) o llamando a
 * fcc_snapshot_save( $nombre ) y fcc_snapshot_restore( $dominio, $id ).
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Marca del nombre de la tabla dentro de las copias (se cambia al cargarlas).
 */
const FC_CORE_SNAPSHOT_TABLE_MARK = '`__FCC_TABLE__`';

/**
 * Carpeta de las fotos.
 *
 * @return string Con barra final.
 */
function fcc_snapshot_dir() {
	return trailingslashit( WP_CONTENT_DIR ) . 'fcc-snapshot/';
}

/**
 * ¿Es un id de foto válido? (20261204-153000-abc123).
 *
 * @param string $id Id.
 * @return bool
 */
function fcc_snapshot_valid_id( $id ) {
	return is_string( $id ) && (bool) preg_match( '/^\d{8}-\d{6}-[a-z0-9]{6}$/', $id );
}

/**
 * Carpeta de una foto.
 *
 * @param string $id Id.
 * @return string Con barra final.
 */
function fcc_snapshot_path( $id ) {
	return fcc_snapshot_dir() . $id . '/';
}

/**
 * Número máximo de fotos.
 *
 * @return int
 */
function fcc_snapshot_max() {
	/**
	 * Número máximo de fotos guardadas a la vez.
	 *
	 * @param int $max Por defecto, 5.
	 */
	return max( 1, (int) apply_filters( 'fcc_snapshot_max', 5 ) );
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
 * Tablas que empiezan por un prefijo.
 *
 * @param string $prefix Prefijo.
 * @return string[]
 */
function fcc_snapshot_tables_like( $prefix ) {
	global $wpdb;

	return (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $prefix ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}

/**
 * Tablas de la web (con su prefijo) que entran en la foto.
 *
 * @return string[]
 */
function fcc_snapshot_tables() {
	global $wpdb;

	return array_values(
		array_filter(
			fcc_snapshot_tables_like( $wpdb->prefix ),
			function ( $table ) {
				return ! fcc_snapshot_keep_table( $table );
			}
		)
	);
}

/**
 * Nombre de la tabla temporal (fcctmp_) o de la vieja (fccold_) de una tabla.
 *
 * @param string $table Tabla.
 * @param string $kind  tmp u old.
 * @return string Como mucho 64 caracteres (límite de MySQL).
 */
function fcc_snapshot_side_table( $table, $kind ) {
	$name = 'fcc' . $kind . '_' . $table;

	return strlen( $name ) > 64 ? 'fcc' . $kind . '_' . md5( $table ) : $name;
}

/**
 * Hace una consulta SQL tal cual (sin los filtros de $wpdb, que en las copias
 * solo gastan tiempo y podrían tocar datos binarios).
 *
 * @param string $sql Consulta.
 * @return true|string True o el error.
 */
function fcc_snapshot_sql( $sql ) {
	global $wpdb;

	$dbh = $wpdb->dbh;

	if ( $dbh instanceof mysqli ) {
		// phpcs:ignore WordPress.DB.RestrictedFunctions.mysql_mysqli_query, WordPress.DB.RestrictedFunctions.mysql_mysqli_error -- copia de tablas, consulta ya escapada.
		return false === mysqli_query( $dbh, $sql ) ? mysqli_error( $dbh ) : true;
	}

	return false === $wpdb->query( $sql ) ? (string) $wpdb->last_error : true; // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
}

/**
 * Escapa un valor para la copia de una tabla.
 *
 * @param string|null $value Valor.
 * @return string
 */
function fcc_snapshot_value( $value ) {
	global $wpdb;

	if ( null === $value ) {
		return 'NULL';
	}

	$dbh = $wpdb->dbh;

	if ( $dbh instanceof mysqli ) {
		// phpcs:ignore WordPress.DB.RestrictedFunctions.mysql_mysqli_real_escape_string
		return "'" . mysqli_real_escape_string( $dbh, (string) $value ) . "'";
	}

	return "'" . $wpdb->remove_placeholder_escape( $wpdb->_real_escape( (string) $value ) ) . "'";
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
 * Datos de una foto.
 *
 * @param string $id Id.
 * @return array|null
 */
function fcc_snapshot_manifest( $id ) {
	if ( ! fcc_snapshot_valid_id( $id ) ) {
		return null;
	}

	$file = fcc_snapshot_path( $id ) . 'manifest.json';

	if ( ! is_readable( $file ) ) {
		return null;
	}

	$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- archivo local.

	return is_array( $data ) ? array_merge( $data, array( 'id' => $id ) ) : null;
}

/**
 * Guarda los datos de una foto.
 *
 * @param string $id   Id.
 * @param array  $data Datos.
 */
function fcc_snapshot_write_manifest( $id, $data ) {
	file_put_contents( fcc_snapshot_path( $id ) . 'manifest.json', (string) wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
}

/**
 * Fotos guardadas, de la más nueva a la más vieja. Se leen de las carpetas (no
 * de la base de datos), así que volver a una foto no hace perder las demás.
 *
 * @return array[] Datos de cada foto.
 */
function fcc_snapshot_list() {
	$list = array();
	$dir  = fcc_snapshot_dir();

	if ( ! is_dir( $dir ) ) {
		return $list;
	}

	foreach ( (array) scandir( $dir ) as $name ) {
		if ( fcc_snapshot_valid_id( $name ) && is_dir( $dir . $name ) ) {
			$manifest = fcc_snapshot_manifest( $name );
			$list[]   = $manifest ? $manifest : array(
				'id'      => $name,
				'name'    => '',
				'created' => (int) filemtime( $dir . $name ),
				'status'  => 'partial',
			);
		}
	}

	usort(
		$list,
		function ( $a, $b ) {
			return strcmp( $b['id'], $a['id'] );
		}
	);

	return $list;
}

/**
 * ¿Se puede volver a esta foto? (completa y de esta dirección).
 *
 * @param array $manifest Datos de la foto.
 * @return bool
 */
function fcc_snapshot_usable( $manifest ) {
	return isset( $manifest['status'], $manifest['home'] ) && 'ok' === $manifest['status'] && untrailingslashit( (string) $manifest['home'] ) === untrailingslashit( home_url() );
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
 * Borra una foto.
 *
 * @param string $id Id.
 * @return true|WP_Error
 */
function fcc_snapshot_delete( $id ) {
	if ( ! fcc_snapshot_valid_id( $id ) || ! is_dir( fcc_snapshot_path( $id ) ) ) {
		return new WP_Error( 'fcc_snapshot_none', 'Esa foto no existe.' );
	}

	$job = fcc_snapshot_pending_job();

	if ( $job && isset( $job['id'] ) && $job['id'] === $id ) {
		return new WP_Error( 'fcc_snapshot_busy', 'Esa foto se está usando en un proceso a medias: síguelo antes de borrarla.' );
	}

	fcc_snapshot_rmdir( untrailingslashit( fcc_snapshot_path( $id ) ) );

	return true;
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
 * Copia a una foto nueva una carpeta (o un archivo) de la web. Si la foto
 * anterior tiene el mismo archivo (mismo tamaño y fecha), lo enlaza en vez de
 * copiarlo, y no ocupa más. Solo se enlaza entre fotos, nunca con la web.
 *
 * @param string $src  Origen, en la web.
 * @param string $dst  Destino, en la foto nueva.
 * @param string $prev El mismo archivo en la foto anterior ('' si no hay).
 * @return array array( archivos, bytes nuevos ).
 */
function fcc_snapshot_store( $src, $dst, $prev ) {
	if ( is_link( $src ) ) {
		return array( 0, 0 );
	}

	if ( is_file( $src ) ) {
		$size  = (int) filesize( $src );
		$mtime = (int) filemtime( $src );

		if ( '' !== $prev && is_file( $prev ) && ! is_link( $prev ) && (int) filesize( $prev ) === $size && (int) filemtime( $prev ) === $mtime && @link( $prev, $dst ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- si no se puede enlazar, se copia.
			return array( 1, 0 );
		}

		copy( $src, $dst );
		touch( $dst, $mtime ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch

		return array( 1, $size );
	}

	$total = array( 0, 0 );

	if ( ! is_dir( $src ) ) {
		return $total;
	}

	wp_mkdir_p( $dst );

	foreach ( (array) scandir( $src ) as $name ) {
		if ( '.' !== $name && '..' !== $name ) {
			$part      = fcc_snapshot_store( $src . '/' . $name, $dst . '/' . $name, '' !== $prev ? $prev . '/' . $name : '' );
			$total[0] += $part[0];
			$total[1] += $part[1];
		}
	}

	return $total;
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
	} elseif ( file_exists( $dst ) || is_link( $dst ) ) {
		fcc_snapshot_rmdir( $dst );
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
 * Protege la carpeta de las fotos.
 */
function fcc_snapshot_protect() {
	$dir = fcc_snapshot_dir();

	wp_mkdir_p( $dir );
	file_put_contents( $dir . '.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	file_put_contents( $dir . 'index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
}

/*
 * Copia (dump) de las tablas: un archivo .sql.gz por tabla, con una sentencia
 * por línea y la marca `__FCC_TABLE__` en vez del nombre de la tabla.
 */

/**
 * Sentencia CREATE TABLE de una tabla, en una línea y con la marca en vez del
 * nombre. Sin claves ajenas: sus nombres chocarían con los de la tabla de la web.
 *
 * @param string $table Tabla.
 * @return string|WP_Error
 */
function fcc_snapshot_create_sql( $table ) {
	global $wpdb;

	$row = $wpdb->get_row( "SHOW CREATE TABLE `{$table}`", ARRAY_N ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nombre sacado de SHOW TABLES.

	if ( empty( $row[1] ) ) {
		return new WP_Error( 'fcc_snapshot_db', sprintf( 'No se ha podido leer la tabla %s: %s', $table, $wpdb->last_error ) );
	}

	$lines = array();

	foreach ( preg_split( '/\r\n|\n/', $row[1] ) as $line ) {
		if ( ! preg_match( '/^\s*CONSTRAINT\s.+\sFOREIGN KEY\s/i', $line ) ) {
			$lines[] = $line;
		}
	}

	$sql = preg_replace( '/,\s*\n\)/', "\n)", implode( "\n", $lines ) );
	$sql = preg_replace( '/^CREATE TABLE `[^`]+`/', 'CREATE TABLE ' . FC_CORE_SNAPSHOT_TABLE_MARK, (string) $sql );

	return str_replace( "\n", ' ', (string) $sql );
}

/**
 * Columnas por las que se ordena la copia (la clave primaria, si hay).
 *
 * @param string $table Tabla.
 * @return string ORDER BY … o ''.
 */
function fcc_snapshot_order_by( $table ) {
	global $wpdb;

	$cols = array();

	foreach ( (array) $wpdb->get_results( "SHOW KEYS FROM `{$table}` WHERE Key_name = 'PRIMARY'", ARRAY_A ) as $key ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$cols[ (int) $key['Seq_in_index'] ] = '`' . str_replace( '`', '``', $key['Column_name'] ) . '`';
	}

	ksort( $cols );

	return $cols ? ' ORDER BY ' . implode( ', ', $cols ) : '';
}

/**
 * Copia un trozo de una tabla a su archivo.
 *
 * @param string $table  Tabla.
 * @param string $file   Archivo .sql.gz.
 * @param int    $offset Filas ya copiadas.
 * @return int|WP_Error Filas copiadas en este trozo (menos de 1000: se ha acabado).
 */
function fcc_snapshot_dump_chunk( $table, $file, $offset ) {
	global $wpdb;

	$limit = 1000;
	$gz    = gzopen( $file, 0 === $offset ? 'wb6' : 'ab6' );

	if ( ! $gz ) {
		return new WP_Error( 'fcc_snapshot_file', 'No se puede escribir la copia de la tabla ' . $table . '.' );
	}

	if ( 0 === $offset ) {
		$create = fcc_snapshot_create_sql( $table );

		if ( is_wp_error( $create ) ) {
			gzclose( $gz );
			return $create;
		}

		gzwrite( $gz, 'DROP TABLE IF EXISTS ' . FC_CORE_SNAPSHOT_TABLE_MARK . ";\n" . $create . ";\n" );
	}

	$sql  = "SELECT * FROM `{$table}`" . fcc_snapshot_order_by( $table ) . ' LIMIT ' . $limit . ' OFFSET ' . (int) $offset;
	$rows = $wpdb->get_results( $sql, ARRAY_N ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- nombre sacado de SHOW TABLES; LIMIT y OFFSET son enteros.

	if ( $wpdb->last_error ) {
		gzclose( $gz );
		return new WP_Error( 'fcc_snapshot_db', sprintf( 'No se ha podido leer la tabla %s: %s', $table, $wpdb->last_error ) );
	}

	$batch = array();
	$size  = 0;

	foreach ( (array) $rows as $row ) {
		$values  = '(' . implode( ',', array_map( 'fcc_snapshot_value', $row ) ) . ')';
		$batch[] = $values;
		$size   += strlen( $values );

		if ( $size > 512 * KB_IN_BYTES ) {
			gzwrite( $gz, 'INSERT INTO ' . FC_CORE_SNAPSHOT_TABLE_MARK . ' VALUES ' . implode( ',', $batch ) . ";\n" );
			$batch = array();
			$size  = 0;
		}
	}

	if ( $batch ) {
		gzwrite( $gz, 'INSERT INTO ' . FC_CORE_SNAPSHOT_TABLE_MARK . ' VALUES ' . implode( ',', $batch ) . ";\n" );
	}

	gzclose( $gz );

	return count( (array) $rows );
}

/**
 * Carga un trozo de la copia de una tabla en su tabla temporal.
 *
 * @param string $file   Archivo .sql.gz.
 * @param string $target Tabla temporal.
 * @param int    $offset Bytes (sin comprimir) ya cargados.
 * @return array|WP_Error array( bytes cargados en total, si se ha acabado ).
 */
function fcc_snapshot_load_chunk( $file, $target, $offset ) {
	$gz = gzopen( $file, 'rb' );

	if ( ! $gz ) {
		return new WP_Error( 'fcc_snapshot_file', 'No se puede leer ' . basename( $file ) . '.' );
	}

	if ( $offset > 0 ) {
		gzseek( $gz, $offset );
	}

	$read = 0;
	$mark = strlen( FC_CORE_SNAPSHOT_TABLE_MARK );

	fcc_snapshot_sql( 'SET SESSION foreign_key_checks = 0' );

	while ( ! gzeof( $gz ) && $read < 8 * MB_IN_BYTES ) {
		$line = '';

		do {
			$part = gzgets( $gz, 1048576 );

			if ( false === $part ) {
				break;
			}

			$line .= $part;
		} while ( "\n" !== substr( $line, -1 ) && ! gzeof( $gz ) );

		$read += strlen( $line );
		$line  = rtrim( $line, "\r\n" );

		if ( '' === $line ) {
			continue;
		}

		$pos = strpos( $line, FC_CORE_SNAPSHOT_TABLE_MARK );

		if ( false === $pos ) {
			gzclose( $gz );
			return new WP_Error( 'fcc_snapshot_file', 'La copia ' . basename( $file ) . ' está dañada.' );
		}

		$sql  = substr_replace( rtrim( $line, ';' ), '`' . $target . '`', $pos, $mark );
		$done = fcc_snapshot_sql( $sql );

		if ( true !== $done ) {
			gzclose( $gz );
			return new WP_Error( 'fcc_snapshot_db', sprintf( 'No se ha podido cargar %s: %s', basename( $file ), $done ) );
		}
	}

	$end = gzeof( $gz );

	gzclose( $gz );

	return array( $offset + $read, $end );
}

/*
 * Trabajo por pasos: guardar y volver se parten en pasos cortos (un trozo de
 * tabla, una carpeta…) para que la pantalla enseñe el progreso y ninguna
 * petición se alargue. Un paso que no acaba devuelve 'more' y sigue en la
 * siguiente vuelta desde $job['cursor'].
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
 * @param array  $args    name (al guardar); id y confirm (el dominio de la web, al volver).
 * @return array|WP_Error Trabajo.
 */
function fcc_snapshot_job_create( $type, $args = array() ) {
	$args  = wp_parse_args(
		$args,
		array(
			'name'    => '',
			'id'      => '',
			'confirm' => '',
		)
	);
	$steps = array();
	$keep  = fcc_snapshot_keep_files();
	$job   = array(
		'type'    => $type,
		'started' => microtime( true ),
		'pos'     => 0,
		'cursor'  => 0,
		'files'   => 0,
		'bytes'   => 0,
		'user'    => wp_get_current_user()->user_login,
	);

	if ( 'save' === $type ) {
		$list = fcc_snapshot_list();

		if ( count( $list ) >= fcc_snapshot_max() ) {
			/* translators: %d: número máximo de fotos. */
			return new WP_Error( 'fcc_snapshot_max', sprintf( __( 'Ya hay %d fotos guardadas, el máximo: borra alguna antes de guardar otra.', 'fc-core' ), fcc_snapshot_max() ) );
		}

		$prev = '';

		foreach ( $list as $item ) {
			if ( isset( $item['status'] ) && 'ok' === $item['status'] ) {
				$prev = $item['id'];
				break;
			}
		}

		$tables = fcc_snapshot_tables();
		$name   = trim( sanitize_text_field( (string) $args['name'] ) );

		$job['id']     = wp_date( 'Ymd-His' ) . '-' . strtolower( wp_generate_password( 6, false, false ) );
		$job['name']   = '' !== $name ? mb_substr( $name, 0, 80 ) : sprintf( 'Foto del %s', wp_date( 'd/m/Y H:i' ) );
		$job['prev']   = $prev;
		$job['tables'] = $tables;

		$steps[] = array( 'begin' );

		foreach ( $tables as $table ) {
			$steps[] = array( 'dump_table', $table );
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
	} elseif ( 'restore' === $type ) {
		$id       = (string) $args['id'];
		$manifest = fcc_snapshot_manifest( $id );
		$host     = (string) wp_parse_url( home_url(), PHP_URL_HOST );

		if ( ! $manifest ) {
			return new WP_Error( 'fcc_snapshot_none', 'Esa foto no existe.' );
		}

		if ( 'ok' !== ( isset( $manifest['status'] ) ? $manifest['status'] : '' ) ) {
			return new WP_Error( 'fcc_snapshot_partial', 'Esa foto no se terminó de guardar. Bórrala y guarda otra.' );
		}

		if ( strtolower( trim( (string) $args['confirm'] ) ) !== strtolower( $host ) ) {
			return new WP_Error( 'fcc_snapshot_confirm', 'Para confirmar hay que escribir el dominio de la web: ' . $host );
		}

		if ( ! fcc_snapshot_usable( $manifest ) ) {
			return new WP_Error( 'fcc_snapshot_home', 'La foto es de otra dirección (' . $manifest['home'] . '). Solo sirve en la web donde se guardó.' );
		}

		$saved = (array) $manifest['tables'];

		foreach ( $saved as $table ) {
			if ( ! is_readable( fcc_snapshot_path( $id ) . 'db/' . $table . '.sql.gz' ) ) {
				return new WP_Error( 'fcc_snapshot_db', 'Falta la copia de la tabla ' . $table . ' en la foto.' );
			}
		}

		$steps[] = array( 'prepare' );

		foreach ( $saved as $table ) {
			$steps[] = array( 'load_table', $table );
		}

		foreach ( fcc_snapshot_folders() as $key => $path ) {
			$copy = fcc_snapshot_path( $id ) . 'files/' . $key;

			if ( ! is_dir( $copy ) ) {
				continue;
			}

			$steps[] = array( 'prune', $key, '' );

			foreach ( fcc_snapshot_units( $copy, $key, isset( $keep[ $key ] ) ? (array) $keep[ $key ] : array() ) as $unit ) {
				$steps[] = $unit['parent'] ? array( 'prune', $key, $unit['rel'] ) : array( 'sync', $key, $unit['rel'] );
			}
		}

		$steps[] = array( 'swap' );
		$steps[] = array( 'finish' );

		$job['id']      = $id;
		$job['name']    = isset( $manifest['name'] ) ? $manifest['name'] : $id;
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
 * @param array $job  Trabajo (para el avance dentro del paso).
 * @return string
 */
function fcc_snapshot_step_label( $step, $job = array() ) {
	$folders = array(
		'themes'  => __( 'temas', 'fc-core' ),
		'plugins' => __( 'plugins', 'fc-core' ),
		'uploads' => __( 'archivos subidos', 'fc-core' ),
	);
	$folder  = isset( $step[1], $folders[ $step[1] ] ) ? $folders[ $step[1] ] : '';
	$cursor  = isset( $job['cursor'] ) ? (int) $job['cursor'] : 0;

	switch ( $step[0] ) {
		case 'begin':
			return __( 'Preparando la foto', 'fc-core' );
		case 'dump_table':
			/* translators: 1: tabla, 2: filas copiadas. */
			return $cursor ? sprintf( __( 'Copiando la tabla %1$s (%2$s filas)', 'fc-core' ), $step[1], number_format_i18n( $cursor ) ) : sprintf( __( 'Copiando la tabla %s', 'fc-core' ), $step[1] );
		case 'mkdir':
			/* translators: %s: carpeta. */
			return sprintf( __( 'Preparando la copia de %s', 'fc-core' ), $folder );
		case 'copy_files':
			/* translators: 1: carpeta, 2: nombre. */
			return sprintf( __( 'Copiando %1$s: %2$s', 'fc-core' ), $folder, $step[2] );
		case 'manifest':
			return __( 'Guardando el resumen de la foto', 'fc-core' );
		case 'prepare':
			return __( 'Preparando la vuelta', 'fc-core' );
		case 'load_table':
			/* translators: 1: tabla, 2: tamaño cargado. */
			return $cursor ? sprintf( __( 'Cargando la tabla %1$s (%2$s)', 'fc-core' ), $step[1], size_format( $cursor ) ) : sprintf( __( 'Cargando la tabla %s', 'fc-core' ), $step[1] );
		case 'prune':
			/* translators: 1: carpeta, 2: subcarpeta. */
			return '' === $step[2] ? sprintf( __( 'Quitando lo nuevo de %s', 'fc-core' ), $folder ) : sprintf( __( 'Quitando lo nuevo de %1$s: %2$s', 'fc-core' ), $folder, $step[2] );
		case 'sync':
			/* translators: 1: carpeta, 2: nombre. */
			return sprintf( __( 'Restaurando %1$s: %2$s', 'fc-core' ), $folder, $step[2] );
		case 'swap':
			return __( 'Cambiando las tablas de la web por las de la foto', 'fc-core' );
		case 'finish':
			return __( 'Reactivando FC Core y Novamira y vaciando cachés', 'fc-core' );
	}

	return '';
}

/**
 * Hace un paso (o un trozo de un paso largo).
 *
 * @param array $job  Trabajo (se actualiza).
 * @param array $step Paso.
 * @return true|string|WP_Error True, 'more' si el paso no ha acabado, o el error.
 */
function fcc_snapshot_step_run( &$job, $step ) {
	global $wpdb;

	$folders = fcc_snapshot_folders();
	$dir     = fcc_snapshot_path( $job['id'] );

	switch ( $step[0] ) {
		case 'begin':
			fcc_snapshot_protect();
			wp_mkdir_p( $dir . 'db' );
			wp_mkdir_p( $dir . 'files' );
			file_put_contents( $dir . 'index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents

			fcc_snapshot_write_manifest(
				$job['id'],
				array(
					'name'    => $job['name'],
					'created' => time(),
					'user'    => $job['user'],
					'home'    => home_url(),
					'status'  => 'partial',
				)
			);
			break;

		case 'dump_table':
			$file = $dir . 'db/' . $step[1] . '.sql.gz';
			$rows = fcc_snapshot_dump_chunk( $step[1], $file, (int) $job['cursor'] );

			if ( is_wp_error( $rows ) ) {
				return $rows;
			}

			if ( $rows >= 1000 ) {
				$job['cursor'] += $rows;
				return 'more';
			}

			$job['bytes'] += (int) filesize( $file );
			break;

		case 'mkdir':
			wp_mkdir_p( $dir . 'files/' . $step[1] );
			break;

		case 'copy_files':
			$prev = '' !== $job['prev'] ? fcc_snapshot_path( $job['prev'] ) . 'files/' . $step[1] . '/' . $step[2] : '';
			$done = fcc_snapshot_store( $folders[ $step[1] ] . '/' . $step[2], $dir . 'files/' . $step[1] . '/' . $step[2], $prev );

			$job['files'] += $done[0];
			$job['bytes'] += $done[1];
			break;

		case 'manifest':
			$manifest = array(
				'name'    => $job['name'],
				'created' => time(),
				'user'    => $job['user'],
				'home'    => home_url(),
				'theme'   => get_stylesheet(),
				'plugins' => (array) get_option( 'active_plugins', array() ),
				'tables'  => $job['tables'],
				'files'   => $job['files'],
				'size'    => $job['bytes'],
				'seconds' => round( microtime( true ) - $job['started'], 1 ),
				'status'  => 'ok',
			);

			fcc_snapshot_write_manifest( $job['id'], $manifest );

			$job['result'] = array_merge( array( 'id' => $job['id'] ), $manifest );
			break;

		case 'prepare':
			// Restos de una vuelta que se cortó.
			foreach ( array_merge( fcc_snapshot_tables_like( 'fcctmp_' ), fcc_snapshot_tables_like( 'fccold_' ) ) as $table ) {
				fcc_snapshot_sql( "DROP TABLE IF EXISTS `{$table}`" );
			}
			break;

		case 'load_table':
			$done = fcc_snapshot_load_chunk( $dir . 'db/' . $step[1] . '.sql.gz', fcc_snapshot_side_table( $step[1], 'tmp' ), (int) $job['cursor'] );

			if ( is_wp_error( $done ) ) {
				return $done;
			}

			if ( ! $done[1] ) {
				$job['cursor'] = $done[0];
				return 'more';
			}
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

		case 'swap':
			// Todas las tablas de golpe: la web pasa de golpe al estado de la foto.
			$saved  = (array) $job['saved'];
			$live   = fcc_snapshot_tables();
			$rename = array();

			foreach ( $saved as $table ) {
				if ( in_array( $table, $live, true ) ) {
					$rename[] = "`{$table}` TO `" . fcc_snapshot_side_table( $table, 'old' ) . '`';
				}

				$rename[] = '`' . fcc_snapshot_side_table( $table, 'tmp' ) . "` TO `{$table}`";
			}

			foreach ( $live as $table ) {
				if ( ! in_array( $table, $saved, true ) ) {
					$rename[]         = "`{$table}` TO `" . fcc_snapshot_side_table( $table, 'old' ) . '`';
					$job['dropped'][] = $table;
				}
			}

			$done = $rename ? fcc_snapshot_sql( 'RENAME TABLE ' . implode( ', ', $rename ) ) : true;

			if ( true !== $done ) {
				return new WP_Error( 'fcc_snapshot_db', 'No se han podido cambiar las tablas: ' . $done );
			}

			foreach ( fcc_snapshot_tables_like( 'fccold_' ) as $table ) {
				fcc_snapshot_sql( "DROP TABLE IF EXISTS `{$table}`" );
			}

			wp_cache_flush();

			// Conexión MCP de Novamira, como estaba antes de volver.
			// phpcs:disable WordPress.DB.DirectDatabaseQuery
			foreach ( (array) $job['options'] as $row ) {
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s", $row['option_name'] ) );
				$wpdb->insert( $wpdb->options, $row );
			}
			// phpcs:enable

			wp_cache_flush();

			// FC Core, Novamira y esta herramienta siguen activos aunque en la foto no lo estuvieran.
			$keep    = fcc_snapshot_keep_files();
			$active  = (array) get_option( 'active_plugins', array() );
			$modules = get_option( 'fcc_modules', null );

			foreach ( (array) $job['before'] as $plugin ) {
				if ( in_array( dirname( $plugin ), (array) $keep['plugins'], true ) && ! in_array( $plugin, $active, true ) ) {
					$active[] = $plugin;
				}
			}

			update_option( 'active_plugins', array_values( $active ) );

			if ( is_array( $modules ) && ! in_array( 'dev-snapshot', $modules, true ) ) {
				$modules[] = 'dev-snapshot';
				update_option( 'fcc_modules', $modules );
			}

			wp_cache_flush();
			break;

		case 'finish':
			if ( function_exists( 'opcache_reset' ) ) {
				opcache_reset();
			}

			do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de LiteSpeed Cache.

			$job['result'] = array(
				'id'       => $job['id'],
				'name'     => $job['name'],
				'restored' => count( (array) $job['saved'] ),
				'dropped'  => $job['dropped'],
				'files'    => $job['files'],
				'theme'    => $job['theme'],
				'seconds'  => round( microtime( true ) - $job['started'], 1 ),
			);
			break;
	}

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

		if ( 'more' !== $done ) {
			++$job['pos'];
			$job['cursor'] = 0;
		}

		if ( $budget > 0 && microtime( true ) - $start >= $budget ) {
			break;
		}
	}

	return true;
}

/**
 * Hace un trabajo entero de una vez.
 *
 * @param string $type save o restore.
 * @param array  $args Ver fcc_snapshot_job_create().
 * @return array|WP_Error Resumen.
 */
function fcc_snapshot_job_full( $type, $args = array() ) {
	$job = fcc_snapshot_job_create( $type, $args );

	if ( is_wp_error( $job ) ) {
		return $job;
	}

	$done = fcc_snapshot_job_run( $job );

	return is_wp_error( $done ) ? $done : $job['result'];
}

/**
 * Guarda una foto nueva.
 *
 * @param string $name Nombre (opcional).
 * @return array|WP_Error Resumen.
 */
function fcc_snapshot_save( $name = '' ) {
	return fcc_snapshot_job_full( 'save', array( 'name' => $name ) );
}

/**
 * Vuelve a una foto.
 *
 * @param string $confirm Dominio de la web, como confirmación.
 * @param string $id      Foto; si no se dice, la más nueva que sirva.
 * @return array|WP_Error Resumen.
 */
function fcc_snapshot_restore( $confirm, $id = '' ) {
	if ( '' === $id ) {
		foreach ( fcc_snapshot_list() as $item ) {
			if ( fcc_snapshot_usable( $item ) ) {
				$id = $item['id'];
				break;
			}
		}
	}

	return fcc_snapshot_job_full(
		'restore',
		array(
			'id'      => $id,
			'confirm' => $confirm,
		)
	);
}

/*
 * Peticiones de la pantalla: empezar un trabajo y avanzarlo. El trabajo en
 * curso se guarda en los datos del usuario, que volver a una foto no toca.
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
			'label' => $done ? '' : fcc_snapshot_step_label( $job['steps'][ $job['pos'] ], $job ),
			/* translators: %s: nombre de la foto. */
			'text'  => $done ? ( 'save' === $job['type'] ? sprintf( __( 'Foto guardada: %s.', 'fc-core' ), $job['name'] ) : sprintf( __( 'La web ha vuelto a la foto «%s».', 'fc-core' ), $job['name'] ) ) : '',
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

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- comprobado arriba.
	$type = isset( $_POST['type'] ) && 'restore' === $_POST['type'] ? 'restore' : 'save';
	$args = array(
		'name'    => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
		'id'      => isset( $_POST['photo'] ) ? sanitize_text_field( wp_unslash( $_POST['photo'] ) ) : '',
		'confirm' => isset( $_POST['confirm'] ) ? sanitize_text_field( wp_unslash( $_POST['confirm'] ) ) : '',
	);
	// phpcs:enable

	if ( fcc_snapshot_pending_job() ) {
		wp_send_json_error( array( 'text' => __( 'Hay un proceso a medias: síguelo antes de empezar otro.', 'fc-core' ) ) );
	}

	$job = fcc_snapshot_job_create( $type, $args );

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

	return is_array( $job ) && ! empty( $job['steps'] ) && isset( $job['id'] ) && $job['pos'] < count( $job['steps'] ) ? $job : null;
}

/**
 * Restos de la versión anterior (una sola foto, con las tablas copiadas en la base de datos).
 *
 * @return bool
 */
function fcc_snapshot_legacy() {
	return is_file( fcc_snapshot_dir() . 'manifest.json' ) || is_dir( fcc_snapshot_dir() . 'files' ) || (bool) fcc_snapshot_tables_like( 'fcsnap_' );
}

/**
 * Borra los restos de la versión anterior.
 */
function fcc_snapshot_legacy_delete() {
	foreach ( fcc_snapshot_tables_like( 'fcsnap_' ) as $table ) {
		fcc_snapshot_sql( "DROP TABLE IF EXISTS `{$table}`" );
	}

	fcc_snapshot_rmdir( fcc_snapshot_dir() . 'files' );

	if ( is_file( fcc_snapshot_dir() . 'manifest.json' ) ) {
		wp_delete_file( fcc_snapshot_dir() . 'manifest.json' );
	}
}

/*
 * Pantalla, dentro de la ficha del módulo (FC Core > Punto de partida).
 */

/**
 * Campos ocultos de un formulario de admin-post.
 *
 * @param string $action Acción.
 */
function fcc_snapshot_form_fields( $action ) {
	echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
	wp_nonce_field( $action );
}

/**
 * Pinta la pantalla.
 */
function fcc_snapshot_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$list    = fcc_snapshot_list();
	$usable  = array_values( array_filter( $list, 'fcc_snapshot_usable' ) );
	$full    = count( $list ) >= fcc_snapshot_max();
	$host    = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$notice  = get_transient( 'fcc_snapshot_notice_' . get_current_user_id() );
	$pending = fcc_snapshot_pending_job();
	$post    = admin_url( 'admin-post.php' );

	delete_transient( 'fcc_snapshot_notice_' . get_current_user_id() );
	?>
		<p class="description" style="max-width:760px"><?php esc_html_e( 'Herramienta para webs de pruebas. Guarda fotos de la web (base de datos, temas, plugins y archivos subidos) y vuelve a la que elijas, por ejemplo entre dos pruebas de importación de diseño. No toca FC Core, Novamira (ni la conexión MCP), los usuarios ni los registros.', 'fc-core' ); ?></p>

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

		<?php if ( fcc_snapshot_legacy() ) : ?>
			<div class="notice notice-warning inline">
				<p><?php esc_html_e( 'Queda la foto de la versión anterior de esta herramienta (con copias de las tablas dentro de la base de datos). Ya no se puede usar: bórrala para dejar la base de datos limpia.', 'fc-core' ); ?></p>
				<form method="post" action="<?php echo esc_url( $post ); ?>" data-fcc-confirm="<?php esc_attr_e( '¿Borrar la foto de la versión anterior?', 'fc-core' ); ?>">
					<?php fcc_snapshot_form_fields( 'fcc_snapshot_legacy' ); ?>
					<p><?php submit_button( __( 'Borrar la foto antigua', 'fc-core' ), 'secondary', 'submit', false ); ?></p>
				</form>
			</div>
		<?php endif; ?>

		<h2>
			<?php
			/* translators: 1: fotos guardadas, 2: máximo. */
			echo esc_html( sprintf( __( 'Fotos guardadas (%1$d de %2$d)', 'fc-core' ), count( $list ), fcc_snapshot_max() ) );
			?>
		</h2>
		<?php if ( $list ) : ?>
			<div class="fcc-table-wrap">
				<table class="fcc-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Nombre', 'fc-core' ); ?></th>
							<th><?php esc_html_e( 'Fecha', 'fc-core' ); ?></th>
							<th><?php esc_html_e( 'Tema activo', 'fc-core' ); ?></th>
							<th><?php esc_html_e( 'Ocupa', 'fc-core' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $list as $item ) : ?>
							<tr>
								<td>
									<strong><?php echo esc_html( '' !== (string) $item['name'] ? $item['name'] : $item['id'] ); ?></strong>
									<?php if ( 'ok' !== $item['status'] ) : ?>
										<span class="fcc-muted"><?php esc_html_e( '(a medias: no sirve para volver)', 'fc-core' ); ?></span>
									<?php elseif ( ! fcc_snapshot_usable( $item ) ) : ?>
										<span class="fcc-muted"><?php esc_html_e( '(de otra dirección: no sirve aquí)', 'fc-core' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<?php
									echo esc_html( wp_date( 'd/m/Y H:i', (int) $item['created'] ) );
									if ( ! empty( $item['user'] ) ) {
										echo ' <span class="fcc-muted">' . esc_html( $item['user'] ) . '</span>';
									}
									?>
								</td>
								<td><?php echo esc_html( isset( $item['theme'] ) ? $item['theme'] : '' ); ?></td>
								<td><?php echo esc_html( isset( $item['size'] ) ? size_format( (int) $item['size'], 1 ) : '' ); ?></td>
								<td>
									<form method="post" action="<?php echo esc_url( $post ); ?>" data-fcc-confirm="<?php esc_attr_e( '¿Borrar esta foto? No se puede deshacer.', 'fc-core' ); ?>">
										<?php fcc_snapshot_form_fields( 'fcc_snapshot_delete' ); ?>
										<input type="hidden" name="fcc_photo" value="<?php echo esc_attr( $item['id'] ); ?>">
										<?php submit_button( __( 'Borrar', 'fc-core' ), 'link-delete small', 'submit', false ); ?>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<p class="fcc-muted" style="max-width:760px"><?php esc_html_e( 'Lo que no cambia entre una foto y la siguiente se guarda una sola vez: «Ocupa» es lo que añade cada foto.', 'fc-core' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'Todavía no hay ninguna.', 'fc-core' ); ?></p>
		<?php endif; ?>

		<h2 style="margin-top:32px"><?php esc_html_e( 'Guardar una foto', 'fc-core' ); ?></h2>
		<?php if ( $full ) : ?>
			<p><?php esc_html_e( 'Has llegado al máximo de fotos: borra alguna para guardar otra.', 'fc-core' ); ?></p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( $post ); ?>" data-fcc-job-form="save">
				<?php fcc_snapshot_form_fields( 'fcc_snapshot_save' ); ?>
				<label>
					<?php esc_html_e( 'Nombre:', 'fc-core' ); ?>
					<input type="text" name="fcc_name" class="regular-text" maxlength="80" placeholder="<?php esc_attr_e( 'Ej.: Antes de importar la portada', 'fc-core' ); ?>">
				</label>
				<?php submit_button( __( 'Guardar foto', 'fc-core' ), 'secondary', 'submit', false ); ?>
			</form>
		<?php endif; ?>

		<?php if ( $usable ) : ?>
			<h2 style="margin-top:32px"><?php esc_html_e( 'Volver a una foto', 'fc-core' ); ?></h2>
			<p style="max-width:760px"><?php esc_html_e( 'Se pierde todo lo hecho desde esa foto: contenido, temas, plugins, ajustes y archivos subidos. Las demás fotos se conservan. No se puede deshacer, salvo guardando antes otra foto.', 'fc-core' ); ?></p>
			<form method="post" action="<?php echo esc_url( $post ); ?>" data-fcc-job-form="restore">
				<?php fcc_snapshot_form_fields( 'fcc_snapshot_restore' ); ?>
				<p>
					<label>
						<?php esc_html_e( 'Foto:', 'fc-core' ); ?>
						<select name="fcc_photo">
							<?php foreach ( $usable as $item ) : ?>
								<option value="<?php echo esc_attr( $item['id'] ); ?>"><?php echo esc_html( $item['name'] . ' · ' . wp_date( 'd/m/Y H:i', (int) $item['created'] ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</p>
				<p>
					<label>
						<?php
						/* translators: %s: dominio. */
						echo esc_html( sprintf( __( 'Escribe %s para confirmar:', 'fc-core' ), $host ) );
						?>
						<input type="text" name="fcc_confirm" class="regular-text" autocomplete="off" required>
					</label>
					<?php submit_button( __( 'Volver a esta foto', 'fc-core' ), 'delete', 'submit', false ); ?>
				</p>
			</form>
		<?php endif; ?>

		<?php if ( $list ) : ?>
			<h2 style="margin-top:32px"><?php esc_html_e( 'Antes de clonar la web', 'fc-core' ); ?></h2>
			<p style="max-width:760px"><?php esc_html_e( 'Las fotos están en wp-content/fcc-snapshot/ y no sirven en otra dirección. Antes de clonar la web con Installatron a su sitio final, bórralas para no llevártelas. La base de datos no tiene nada de las fotos.', 'fc-core' ); ?></p>
			<form method="post" action="<?php echo esc_url( $post ); ?>" data-fcc-confirm="<?php esc_attr_e( '¿Borrar todas las fotos? No se puede deshacer.', 'fc-core' ); ?>">
				<?php fcc_snapshot_form_fields( 'fcc_snapshot_delete_all' ); ?>
				<?php submit_button( __( 'Borrar todas las fotos', 'fc-core' ), 'delete', 'submit', false ); ?>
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
		'save'  => __( 'Guardando la foto…', 'fc-core' ),
		'back'  => __( 'Volviendo a la foto…', 'fc-core' ),
		'go'    => __( 'Siguiendo con el proceso…', 'fc-core' ),
		'sure'  => __( '¿Guardar la web tal como está ahora?', 'fc-core' ),
		/* translators: 1: paso, 2: total, 3: qué se hace. */
		'step'  => __( 'Paso %1$s de %2$s: %3$s', 'fc-core' ),
		'fail'  => __( 'Se ha cortado la conexión. Puedes seguir desde donde se quedó.', 'fc-core' ),
		'leave' => __( 'Hay un proceso en marcha. Si sales, se queda a medias.', 'fc-core' ),
	);
	?>
	<script>
	( function ( d ) {
		'use strict';
		Array.prototype.forEach.call( document.querySelectorAll( '[data-fcc-confirm]' ), function ( f ) {
			f.addEventListener( 'submit', function ( e ) {
				if ( ! window.confirm( f.getAttribute( 'data-fcc-confirm' ) ) ) {
					e.preventDefault();
				}
			} );
		} );
		var box = document.querySelector( '[data-fcc-job]' );
		if ( ! box || ! window.fetch ) {
			return;
		}
		var title = box.querySelector( '[data-fcc-job-title]' );
		var bar = box.querySelector( '[data-fcc-job-bar]' );
		var line = box.querySelector( '[data-fcc-job-step]' );
		var spin = box.querySelector( '[data-fcc-job-spinner]' );
		var resume = box.querySelector( '[data-fcc-job-resume]' );
		var forms = Array.prototype.slice.call( document.querySelectorAll( 'form' ) ).filter( function ( f ) {
			return f.closest( '.fcc-job' ) === null && f.querySelector( '[name="action"][value^="fcc_snapshot_"]' );
		} );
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

		function val( form, name ) {
			var el = form.querySelector( '[name="' + name + '"]' );
			return el ? el.value : '';
		}

		Array.prototype.forEach.call( document.querySelectorAll( '[data-fcc-job-form]' ), function ( form ) {
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				var type = form.getAttribute( 'data-fcc-job-form' );
				if ( busy || ( 'save' === type && ! window.confirm( d.sure ) ) ) {
					return;
				}
				start( 'save' === type ? d.save : d.back, 'fcc_snapshot_start', {
					type: type,
					name: val( form, 'fcc_name' ),
					photo: val( form, 'fcc_photo' ),
					confirm: val( form, 'fcc_confirm' )
				} );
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
 * @param array|true|WP_Error $result Resultado.
 * @param string              $ok     Texto si ha ido bien.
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
 * Comprueba permiso y nonce de los formularios.
 *
 * @param string $action Acción.
 */
function fcc_snapshot_form_check( $action ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ), 403 );
	}

	check_admin_referer( $action );
}

/**
 * Guardar desde la pantalla (sin JavaScript).
 */
function fcc_snapshot_handle_save() {
	fcc_snapshot_form_check( 'fcc_snapshot_save' );

	$name = isset( $_POST['fcc_name'] ) ? sanitize_text_field( wp_unslash( $_POST['fcc_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- comprobado en fcc_snapshot_form_check().

	fcc_snapshot_notice( fcc_snapshot_save( $name ), __( 'Foto guardada.', 'fc-core' ) );
}
add_action( 'admin_post_fcc_snapshot_save', 'fcc_snapshot_handle_save' );

/**
 * Volver desde la pantalla (sin JavaScript).
 */
function fcc_snapshot_handle_restore() {
	fcc_snapshot_form_check( 'fcc_snapshot_restore' );

	$confirm = isset( $_POST['fcc_confirm'] ) ? sanitize_text_field( wp_unslash( $_POST['fcc_confirm'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- comprobado en fcc_snapshot_form_check().
	$id      = isset( $_POST['fcc_photo'] ) ? sanitize_text_field( wp_unslash( $_POST['fcc_photo'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- comprobado en fcc_snapshot_form_check().

	fcc_snapshot_notice( '' === $id ? new WP_Error( 'fcc_snapshot_none', 'Elige una foto.' ) : fcc_snapshot_restore( $confirm, $id ), __( 'La web ha vuelto a la foto.', 'fc-core' ) );
}
add_action( 'admin_post_fcc_snapshot_restore', 'fcc_snapshot_handle_restore' );

/**
 * Borrar una foto.
 */
function fcc_snapshot_handle_delete() {
	fcc_snapshot_form_check( 'fcc_snapshot_delete' );

	$id = isset( $_POST['fcc_photo'] ) ? sanitize_text_field( wp_unslash( $_POST['fcc_photo'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- comprobado en fcc_snapshot_form_check().

	fcc_snapshot_notice( fcc_snapshot_delete( $id ), __( 'Foto borrada.', 'fc-core' ) );
}
add_action( 'admin_post_fcc_snapshot_delete', 'fcc_snapshot_handle_delete' );

/**
 * Borrar todas las fotos.
 */
function fcc_snapshot_handle_delete_all() {
	fcc_snapshot_form_check( 'fcc_snapshot_delete_all' );

	$result = true;

	foreach ( fcc_snapshot_list() as $item ) {
		$done = fcc_snapshot_delete( $item['id'] );

		if ( is_wp_error( $done ) ) {
			$result = $done;
		}
	}

	fcc_snapshot_notice( $result, __( 'Fotos borradas.', 'fc-core' ) );
}
add_action( 'admin_post_fcc_snapshot_delete_all', 'fcc_snapshot_handle_delete_all' );

/**
 * Borrar la foto de la versión anterior.
 */
function fcc_snapshot_handle_legacy() {
	fcc_snapshot_form_check( 'fcc_snapshot_legacy' );
	fcc_snapshot_legacy_delete();
	fcc_snapshot_notice( true, __( 'Foto antigua borrada.', 'fc-core' ) );
}
add_action( 'admin_post_fcc_snapshot_legacy', 'fcc_snapshot_handle_legacy' );

/**
 * Línea de estado en su tarjeta.
 *
 * @return string HTML.
 */
function fcc_snapshot_status() {
	$list = fcc_snapshot_list();
	$text = $list
		/* translators: 1: número de fotos, 2: fecha. */
		? sprintf( _n( '%1$d foto, la última del %2$s.', '%1$d fotos, la última del %2$s.', count( $list ), 'fc-core' ), count( $list ), wp_date( 'd/m/Y H:i', (int) $list[0]['created'] ) )
		: __( 'Sin fotos guardadas.', 'fc-core' );

	return esc_html( $text );
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Comando de WP-CLI:
	 * wp fcc punto-de-partida lista
	 * wp fcc punto-de-partida guardar [--nombre=<nombre>]
	 * wp fcc punto-de-partida volver --dominio=<dominio> [--foto=<id>]
	 * wp fcc punto-de-partida borrar --foto=<id> | --todas
	 *
	 * @param array $args       Argumentos.
	 * @param array $assoc_args Opciones.
	 */
	function fcc_snapshot_cli( $args, $assoc_args ) {
		$what = isset( $args[0] ) ? $args[0] : '';
		$id   = isset( $assoc_args['foto'] ) ? (string) $assoc_args['foto'] : '';

		if ( 'lista' === $what ) {
			$rows = array();

			foreach ( fcc_snapshot_list() as $item ) {
				$rows[] = array(
					'id'     => $item['id'],
					'nombre' => $item['name'],
					'fecha'  => wp_date( 'd/m/Y H:i', (int) $item['created'] ),
					'estado' => $item['status'],
					'ocupa'  => isset( $item['size'] ) ? size_format( (int) $item['size'], 1 ) : '',
				);
			}

			WP_CLI\Utils\format_items( 'table', $rows, array( 'id', 'nombre', 'fecha', 'estado', 'ocupa' ) );
			return;
		}

		if ( 'guardar' === $what ) {
			$result = fcc_snapshot_save( isset( $assoc_args['nombre'] ) ? (string) $assoc_args['nombre'] : '' );
		} elseif ( 'volver' === $what ) {
			$result = fcc_snapshot_restore( isset( $assoc_args['dominio'] ) ? (string) $assoc_args['dominio'] : '', $id );
		} elseif ( 'borrar' === $what && ! empty( $assoc_args['todas'] ) ) {
			$result = true;

			foreach ( fcc_snapshot_list() as $item ) {
				$result = fcc_snapshot_delete( $item['id'] );
			}
		} elseif ( 'borrar' === $what ) {
			$result = fcc_snapshot_delete( $id );
		} else {
			WP_CLI::error( 'Uso: wp fcc punto-de-partida lista | guardar [--nombre=…] | volver --dominio=… [--foto=…] | borrar --foto=… | borrar --todas' );
			return;
		}

		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}

		WP_CLI::success( true === $result ? 'Hecho.' : (string) wp_json_encode( $result, JSON_UNESCAPED_UNICODE ) );
	}

	WP_CLI::add_command( 'fcc punto-de-partida', 'fcc_snapshot_cli' );
}
