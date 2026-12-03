<?php
/**
 * Cambios pequeños de WordPress. Cada uno es un módulo que se enciende por
 * separado (todos comparten este archivo):
 *
 * - hide-admin-bar: sin la barra de administración en la web (sí en el escritorio).
 * - no-font-library: sin la librería de fuentes del editor: las fuentes las pone el tema.
 * - no-bundled-themes: al actualizar WordPress no se instalan sus temas nuevos (Twenty…).
 * - no-link-manager: sin el menú «Enlaces» (el gestor de enlaces antiguo), aunque
 *   la web tenga enlaces guardados de antes.
 *
 * Sustituye al snippet de WPCode «FC - [*] - Optimizaciones varias» (la meta
 * generator va en «Endurecimiento básico» y el logo de la barra en «Quitar el
 * logo de WordPress de la barra»). El snippet apagaba el gestor de enlaces
 * guardando la opción en cada carga; aquí se filtra, sin escribir en la base de
 * datos.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

if ( fcc_module_active( 'no-bundled-themes' ) && ! defined( 'CORE_UPGRADE_SKIP_NEW_BUNDLED' ) ) {
	define( 'CORE_UPGRADE_SKIP_NEW_BUNDLED', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- constante de WordPress.
}

/**
 * Sin librería de fuentes en el editor.
 *
 * @param array $settings Ajustes del editor.
 * @return array
 */
function fcc_tweaks_editor_settings( $settings ) {
	$settings['fontLibraryEnabled'] = false;

	return $settings;
}

/**
 * ¿Se muestra la barra de administración en la web? Por defecto, no.
 *
 * @return bool
 */
function fcc_tweaks_admin_bar() {
	/**
	 * Barra de administración en la web.
	 *
	 * @param bool $show false.
	 */
	return (bool) apply_filters( 'fcc_show_admin_bar', false );
}

if ( fcc_module_active( 'hide-admin-bar' ) ) {
	add_filter( 'show_admin_bar', 'fcc_tweaks_admin_bar' );
}

if ( fcc_module_active( 'no-font-library' ) ) {
	add_filter( 'block_editor_settings_all', 'fcc_tweaks_editor_settings' );
}

if ( fcc_module_active( 'no-link-manager' ) ) {
	add_filter( 'pre_option_link_manager_enabled', '__return_zero' );
}
