<?php
/**
 * Actualizaciones de FC Core.
 *
 * Usa la librería Plugin Update Checker (vendor/plugin-update-checker, licencia MIT).
 * Cuando hay versión nueva, la web muestra «Actualización disponible» en Plugins
 * y en Escritorio > Actualizaciones, como cualquier plugin del repositorio oficial.
 *
 * Hay dos caminos:
 *
 * 1. Panel FC (lo normal en producción, en cuanto FC Core tiene la dirección del servidor):
 *    la web pregunta al panel con su dominio y su clave secreta, que crea ella
 *    sola (ver includes/license.php). El panel solo contesta a las webs con el
 *    mantenimiento activo y les da un enlace de descarga temporal. La web no
 *    guarda ningún token de GitHub ni hay que hacer nada en ella.
 * 2. Token de GitHub: si wp-config.php define FC_GITHUB_TOKEN, se actualiza
 *    siempre desde GitHub, con mantenimiento o sin él. Es para webs de
 *    desarrollo y de ensayo: la portada de FC Core avisa para quitarlo en producción.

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

	// Con el token de GitHub en wp-config.php se actualiza siempre desde GitHub, sin pasar por el panel
	// (webs de desarrollo y de ensayo). la portada de FC Core avisa para quitarlo en producción.
	$token  = fcc_github_token();
	$server = '' === $token ? fcc_license_server() : '';

	if ( '' === $server && '' === $token ) {
		return;
	}

	// Si el panel ya dijo que esta web no tiene mantenimiento (o no la conoce), no se le pregunta hasta la
	// siguiente comprobación diaria.
	if ( '' !== $server && in_array( fcc_license()['status'], array( 'unknown', 'inactive', 'mismatch' ), true ) ) {
		return;
	}

	require_once FC_CORE_DIR . 'vendor/plugin-update-checker/load-v5p7.php';

	if ( '' !== $server ) {
		$key = fcc_license_key();

		$checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker( $server, FC_CORE_FILE, 'fc-core' );

		$checker->addQueryArgFilter(
			function ( $args ) {
				$args['site'] = fcc_license_site();
				return $args;
			}
		);

		$checker->addHttpRequestArgFilter(
			function ( $options ) use ( $key ) {
				$options['headers']             = isset( $options['headers'] ) ? (array) $options['headers'] : array();
				$options['headers']['X-FC-Key'] = $key;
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
