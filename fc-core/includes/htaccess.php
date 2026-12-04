<?php
/**
 * Reglas de .htaccess de los módulos «Archivos sensibles bloqueados»
 * (block-files, en el .htaccess de la raíz) y «Sin PHP en la carpeta de
 * subidas» (uploads-no-php, en uploads/.htaccess).
 *
 * Las reglas van entre las marcas «# BEGIN FC Core» y «# END FC Core», con la
 * misma función que usa WordPress para las suyas (insert_with_markers), así
 * que no se toca nada más del archivo. Se escriben o se quitan solas al
 * cambiar los módulos y al desactivar el plugin. Este archivo se carga
 * siempre, para poder quitar las reglas de un módulo apagado.
 *
 * Solo funciona en Apache y LiteSpeed. En Nginx no se escribe nada y la
 * pestaña avisa.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reglas que denegan el acceso a los archivos que casan con una expresión,
 * para Apache 2.4 y 2.2.
 *
 * @param string $regex Expresión de FilesMatch.
 * @return string[]
 */
function fcc_htaccess_deny( $regex ) {
	return array(
		'<FilesMatch "' . $regex . '">',
		'	<IfModule mod_authz_core.c>',
		'		Require all denied',
		'	</IfModule>',
		'	<IfModule !mod_authz_core.c>',
		'		Order allow,deny',
		'		Deny from all',
		'	</IfModule>',
		'</FilesMatch>',
	);
}

/**
 * Reglas que tocan ahora según los módulos encendidos.
 *
 * @param bool $all true para todas, como si los dos módulos estuvieran encendidos.
 * @return array root y uploads => líneas.
 */
function fcc_htaccess_rules( $all = false ) {
	$rules = array(
		'root'    => array(),
		'uploads' => array(),
	);

	if ( $all || fcc_module_active( 'block-files' ) ) {
		$rules['root'] = array_merge(
			array( '# Archivos que no deben poder descargarse (módulo «Archivos sensibles bloqueados»).' ),
			fcc_htaccess_deny( '^(readme\.html|license\.txt|wp-config\.php|wp-config-sample\.php|error_log|php_errors\.log|\.env.*|composer\.(json|lock)|package(-lock)?\.json)$' ),
			fcc_htaccess_deny( '\.(log|sql|bak|old|orig|save|swp|dist|tmp)$|~$' ),
			array(
				'# Archivos y carpetas ocultos (.git, .env…), salvo .well-known.',
				'<IfModule mod_alias.c>',
				'	RedirectMatch 404 /\.(?!well-known/)',
				'</IfModule>',
			)
		);
	}

	if ( $all || fcc_module_active( 'uploads-no-php' ) ) {
		$rules['uploads'] = array_merge(
			array( '# En la carpeta de subidas no se ejecuta PHP (módulo «Sin PHP en la carpeta de subidas»).' ),
			fcc_htaccess_deny( '\.(php[0-9]?|phtml|phar|pht|phps)$' )
		);
	}

	return $rules;
}

/**
 * ¿Lee el servidor los .htaccess (Apache o LiteSpeed)?
 *
 * @return bool
 */
function fcc_htaccess_supported() {
	global $is_apache;

	return ! empty( $is_apache );
}

/**
 * Archivos .htaccess que maneja FC Core.
 *
 * @return array root y uploads => ruta.
 */
function fcc_htaccess_files() {
	if ( ! function_exists( 'get_home_path' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}

	$uploads = wp_upload_dir( null, false );

	return array(
		'root'    => get_home_path() . '.htaccess',
		'uploads' => empty( $uploads['error'] ) ? trailingslashit( $uploads['basedir'] ) . '.htaccess' : '',
	);
}

/**
 * Escribe (o vacía) el bloque de FC Core de un .htaccess.
 *
 * @param string   $file  Ruta.
 * @param string[] $lines Reglas.
 * @return bool
 */
function fcc_htaccess_write( $file, $lines ) {
	if ( '' === $file ) {
		return ! $lines;
	}

	if ( ! file_exists( $file ) ) {
		if ( ! $lines ) {
			return true;
		}

		if ( ! wp_is_writable( dirname( $file ) ) ) {
			return false;
		}
	} elseif ( ! wp_is_writable( $file ) ) {
		return false;
	}

	if ( ! function_exists( 'insert_with_markers' ) ) {
		require_once ABSPATH . 'wp-admin/includes/misc.php';
	}

	return (bool) insert_with_markers( $file, 'FC Core', $lines );
}

/**
 * Pone los .htaccess al día si han cambiado las reglas.
 *
 * Estado en la opción fcc_htaccess: hash de las reglas escritas y resultado
 * (ok, server o write).
 *
 * @param bool $force Escribir aunque no haya cambios.
 */
function fcc_htaccess_sync( $force = false ) {
	$rules = fcc_htaccess_rules();
	$hash  = md5( (string) wp_json_encode( $rules ) );
	$state = get_option( 'fcc_htaccess', array() );

	if ( ! $force && is_array( $state ) && isset( $state['hash'] ) && $state['hash'] === $hash ) {
		return;
	}

	if ( ! fcc_htaccess_supported() ) {
		$result = 'server';
	} else {
		$files  = fcc_htaccess_files();
		$ok     = fcc_htaccess_write( $files['root'], $rules['root'] );
		$ok     = fcc_htaccess_write( $files['uploads'], $rules['uploads'] ) && $ok;
		$result = $ok ? 'ok' : 'write';
	}

	update_option(
		'fcc_htaccess',
		array(
			'hash'   => 'ok' === $result || 'server' === $result ? $hash : '',
			'result' => $result,
		),
		false
	);
}
add_action( 'admin_init', 'fcc_htaccess_sync' );

/**
 * Al guardar los módulos, las reglas se ponen al día en la misma petición.
 */
function fcc_htaccess_modules_saved() {
	fcc_htaccess_sync( true );
}
add_action( 'update_option_fcc_modules', 'fcc_htaccess_modules_saved', 20 );
add_action( 'add_option_fcc_modules', 'fcc_htaccess_modules_saved', 20 );

/**
 * Al desactivar el plugin se quitan las reglas.
 */
function fcc_htaccess_remove() {
	if ( fcc_htaccess_supported() ) {
		foreach ( fcc_htaccess_files() as $file ) {
			fcc_htaccess_write( $file, array() );
		}
	}

	delete_option( 'fcc_htaccess' );
}

/**
 * Línea de estado de los módulos que escriben en .htaccess.
 *
 * @return string
 */
function fcc_htaccess_status() {
	$state  = get_option( 'fcc_htaccess', array() );
	$result = is_array( $state ) && isset( $state['result'] ) ? $state['result'] : '';

	if ( 'server' === $result || ! fcc_htaccess_supported() ) {
		return __( 'No aplica: el servidor no es Apache ni LiteSpeed. Hay que poner la regla en la configuración de Nginx.', 'fc-core' );
	}

	if ( 'write' === $result ) {
		return __( 'No se ha podido escribir el .htaccess (permisos). Las reglas no están puestas.', 'fc-core' );
	}

	return 'ok' === $result ? __( 'Reglas puestas en .htaccess.', 'fc-core' ) : '';
}

/**
 * Aviso de los módulos que escriben en .htaccess, si las reglas no están puestas.
 *
 * @return string
 */
function fcc_htaccess_alert() {
	$state  = get_option( 'fcc_htaccess', array() );
	$result = is_array( $state ) && isset( $state['result'] ) ? $state['result'] : '';

	return in_array( $result, array( 'server', 'write' ), true ) || ! fcc_htaccess_supported() ? fcc_htaccess_status() : '';
}
