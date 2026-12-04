<?php
/**
 * Actualizaciones de FC Core.
 *
 * Usa la librería Plugin Update Checker (vendor/plugin-update-checker, licencia MIT).
 * Cuando hay versión nueva, la web muestra «Actualización disponible» en Plugins
 * y en Escritorio > Actualizaciones, como cualquier plugin del repositorio oficial.
 *
 * Hay dos caminos, por este orden:
 *
 * 1. Licencia (lo normal): la web tiene su clave en FC Core > Inicio y pregunta
 *    a Panel FC (ver includes/license.php). El panel solo contesta a las webs
 *    con el mantenimiento activo y les da un enlace de descarga temporal. La
 *    web no guarda ningún token de GitHub. Si la última comprobación dijo que
 *    la licencia no vale, no se pregunta hasta que se vuelva a comprobar.
 * 2. Token de GitHub (lo anterior, para la transición): solo sin clave de licencia, si
 *    wp-config.php define FC_GITHUB_TOKEN se baja de las releases de GitHub.
 *    Se quitará cuando todas las webs tengan licencia.
 *
 * En la web de ensayo, que se actualiza desde la rama develop, se puede apagar con:
 *
 *     define( 'FC_CORE_DISABLE_UPDATER', true );
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Token de GitHub para las actualizaciones (camino anterior).
 *
 * @return string Cadena vacía si no hay.
 */
function fcc_github_token() {
	return defined( 'FC_GITHUB_TOKEN' ) && is_string( FC_GITHUB_TOKEN ) ? FC_GITHUB_TOKEN : '';
}

/**
 * Arranca la comprobación de actualizaciones.
 */
function fcc_updater() {
	if ( defined( 'FC_CORE_DISABLE_UPDATER' ) && FC_CORE_DISABLE_UPDATER ) {
		return;
	}

	$license = fcc_license();
	$server  = fcc_license_server();
	$token   = fcc_github_token();

	// Con la licencia rechazada (sin mantenimiento, de otra web…) no se pregunta al panel.
	$key = in_array( $license['status'], array( 'invalid', 'inactive', 'domain' ), true ) ? '' : (string) $license['key'];

	// Con licencia puesta, el token de GitHub ya no se usa nunca (aunque siga en wp-config.php).
	if ( '' !== (string) $license['key'] ) {
		$token = '';
	}

	if ( ( '' === $key || '' === $server ) && '' === $token ) {
		return;
	}

	require_once FC_CORE_DIR . 'vendor/plugin-update-checker/load-v5p7.php';

	if ( '' !== $key && '' !== $server ) {
		$checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker( $server, FC_CORE_FILE, 'fc-core' );

		$checker->addQueryArgFilter(
			function ( $args ) {
				$args['site'] = fcc_license_site();
				return $args;
			}
		);

		$checker->addHttpRequestArgFilter(
			function ( $options ) use ( $key ) {
				$options['headers']                 = isset( $options['headers'] ) ? (array) $options['headers'] : array();
				$options['headers']['X-FC-License'] = $key;
				return $options;
			}
		);

		return;
	}

	$checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
		'https://github.com/formulaclick/fc-core/',
		FC_CORE_FILE,
		'fc-core'
	);

	$checker->setAuthentication( $token );

	// Instala el ZIP adjunto a la release (lleva solo el plugin, sin las herramientas del repositorio).
	$checker->getVcsApi()->enableReleaseAssets( '/^fc-core\.zip$/' );
}
add_action( 'plugins_loaded', 'fcc_updater' );
