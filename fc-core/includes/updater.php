<?php
/**
 * Actualizaciones de FC Core desde las releases de GitHub.
 *
 * Usa la librería Plugin Update Checker (vendor/plugin-update-checker, licencia MIT).
 * Cada release publicada en github.com/formulaclick/fc-core lleva adjunto
 * fc-core.zip; cuando su versión es mayor que la instalada, la web muestra
 * «Actualización disponible» en Plugins y en Escritorio > Actualizaciones,
 * como cualquier plugin del repositorio oficial.
 *
 * El repositorio es privado, así que cada web necesita en wp-config.php un
 * token de GitHub de solo lectura (fine-grained, Contents: Read-only) con
 * acceso a este repositorio:
 *
 *     define( 'FC_GITHUB_TOKEN', 'github_pat_...' );
 *
 * Sin token no se busca nada. En la web de ensayo, que se actualiza desde la
 * rama develop, se puede apagar con:
 *
 *     define( 'FC_CORE_DISABLE_UPDATER', true );
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Token de GitHub para las actualizaciones.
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

	$token = fcc_github_token();

	if ( '' === $token ) {
		return;
	}

	require_once FC_CORE_DIR . 'vendor/plugin-update-checker/load-v5p7.php';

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
