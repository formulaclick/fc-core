<?php
/**
 * Ilustraciones de las tarjetas del catálogo de módulos: una escena sencilla
 * en SVG (escritorio, acceso, web, email…) con el icono del módulo encima.
 *
 * Los colores van por clases (.a acento, .d oscuro, .m gris, .s suave, .w
 * blanco, .t acento claro) para que sigan el esquema de color del escritorio.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Escena e icono por defecto de cada área.
 *
 * @return array Área => array( escena, dashicon ).
 */
function fcc_art_area_defaults() {
	return array(
		'web'          => array( 'browser', 'admin-site-alt3' ),
		'acceso'       => array( 'login', 'lock' ),
		'seguridad'    => array( 'shield', 'shield' ),
		'usuarios'     => array( 'admin', 'admin-users' ),
		'escritorio'   => array( 'admin', 'dashboard' ),
		'contenido'    => array( 'list', 'admin-post' ),
		'medios'       => array( 'media', 'format-image' ),
		'emails'       => array( 'email', 'email-alt' ),
		'wordpress'    => array( 'admin', 'wordpress' ),
		'herramientas' => array( 'chart', 'performance' ),
	);
}

/**
 * Escenas disponibles (SVG interior, viewBox 0 0 320 150).
 *
 * @return array Clave => SVG.
 */
function fcc_art_scenes() {
	$admin = '<rect x="40" y="18" width="240" height="132" rx="8" class="w"/><rect x="40" y="18" width="62" height="132" rx="8" class="d"/><rect x="94" y="18" width="8" height="132" class="d"/>'
		. '<rect x="50" y="34" width="42" height="7" rx="3.5" class="a"/><rect x="50" y="50" width="36" height="5" rx="2.5" class="m"/><rect x="50" y="62" width="40" height="5" rx="2.5" class="m"/><rect x="50" y="74" width="32" height="5" rx="2.5" class="m"/><rect x="50" y="86" width="38" height="5" rx="2.5" class="m"/>'
		. '<rect x="116" y="32" width="90" height="9" rx="4" class="d"/><rect x="116" y="52" width="150" height="40" rx="5" class="s"/><rect x="116" y="100" width="70" height="40" rx="5" class="s"/><rect x="196" y="100" width="70" height="40" rx="5" class="s"/>';

	$login = '<rect x="40" y="18" width="240" height="132" rx="8" class="w"/><path d="M160 18h112a8 8 0 0 1 8 8v124H160z" class="s"/>'
		. '<rect x="62" y="40" width="74" height="9" rx="4" class="d"/><rect x="62" y="62" width="74" height="5" rx="2.5" class="m"/><rect x="62" y="72" width="74" height="14" rx="4" class="w o"/><rect x="62" y="94" width="74" height="14" rx="4" class="w o"/><rect x="62" y="116" width="74" height="14" rx="4" class="a"/>'
		. '<text x="220" y="92" text-anchor="middle" class="m" font-family="monospace" font-size="16" opacity=".6">{ } # / *</text>';

	$browser = '<rect x="40" y="18" width="240" height="132" rx="8" class="w"/><path d="M48 18h224a8 8 0 0 1 8 8v12H40V26a8 8 0 0 1 8-8z" class="s"/><circle cx="52" cy="28" r="3" class="m"/><circle cx="62" cy="28" r="3" class="m"/><circle cx="72" cy="28" r="3" class="m"/><rect x="90" y="23" width="130" height="10" rx="5" class="w"/>'
		. '<rect x="60" y="52" width="110" height="10" rx="4" class="d"/><rect x="60" y="70" width="140" height="5" rx="2.5" class="m"/><rect x="60" y="80" width="120" height="5" rx="2.5" class="m"/><rect x="60" y="94" width="50" height="14" rx="7" class="a"/><rect x="200" y="50" width="62" height="62" rx="6" class="t"/>';

	$email = '<rect x="70" y="26" width="180" height="118" rx="8" class="w"/><rect x="70" y="26" width="180" height="28" rx="8" class="s"/><rect x="70" y="46" width="180" height="8" class="s"/><rect x="134" y="34" width="52" height="12" rx="3" class="d"/>'
		. '<rect x="90" y="68" width="140" height="7" rx="3.5" class="d"/><rect x="90" y="84" width="128" height="5" rx="2.5" class="m"/><rect x="90" y="94" width="118" height="5" rx="2.5" class="m"/><rect x="90" y="110" width="60" height="16" rx="5" class="a"/>';

	$shield = '<rect x="40" y="18" width="240" height="132" rx="8" class="w"/><path d="M160 34l40 14v26c0 26-17 42-40 50-23-8-40-24-40-50V48z" class="t"/><path d="M160 46l28 10v18c0 18-12 30-28 36-16-6-28-18-28-36V56z" class="a"/>'
		. '<path d="M148 78l9 9 17-18" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/><rect x="60" y="40" width="40" height="5" rx="2.5" class="m"/><rect x="60" y="52" width="30" height="5" rx="2.5" class="m"/><rect x="222" y="104" width="38" height="5" rx="2.5" class="m"/><rect x="230" y="116" width="30" height="5" rx="2.5" class="m"/>';

	$list = '<rect x="40" y="18" width="240" height="132" rx="8" class="w"/><rect x="56" y="30" width="80" height="9" rx="4" class="d"/>'
		. '<rect x="56" y="50" width="208" height="20" rx="4" class="s"/><rect x="56" y="76" width="208" height="20" rx="4" class="t"/><rect x="56" y="102" width="208" height="20" rx="4" class="s"/>'
		. '<rect x="66" y="57" width="90" height="6" rx="3" class="m"/><rect x="66" y="83" width="110" height="6" rx="3" class="a"/><rect x="66" y="109" width="80" height="6" rx="3" class="m"/><rect x="230" y="57" width="24" height="6" rx="3" class="m"/><rect x="230" y="83" width="24" height="6" rx="3" class="a"/><rect x="230" y="109" width="24" height="6" rx="3" class="m"/>';

	$media = '<rect x="40" y="18" width="240" height="132" rx="8" class="w"/>'
		. '<rect x="56" y="32" width="60" height="50" rx="5" class="s"/><rect x="130" y="32" width="60" height="50" rx="5" class="t"/><rect x="204" y="32" width="60" height="50" rx="5" class="s"/><rect x="56" y="92" width="60" height="44" rx="5" class="t"/><rect x="130" y="92" width="60" height="44" rx="5" class="s"/><rect x="204" y="92" width="60" height="44" rx="5" class="s"/>'
		. '<path d="M136 76l14-16 10 10 8-6 16 12z" class="a"/><circle cx="174" cy="46" r="5" class="a"/><path d="M62 76l12-12 10 8 14-14 12 18z" class="m"/>';

	$chart = '<rect x="40" y="18" width="240" height="132" rx="8" class="w"/><rect x="56" y="30" width="80" height="9" rx="4" class="d"/>'
		. '<rect x="66" y="96" width="22" height="38" rx="3" class="m"/><rect x="100" y="78" width="22" height="56" rx="3" class="t"/><rect x="134" y="60" width="22" height="74" rx="3" class="a"/><rect x="168" y="86" width="22" height="48" rx="3" class="m"/><rect x="202" y="70" width="22" height="64" rx="3" class="t"/><rect x="236" y="54" width="22" height="80" rx="3" class="a"/><rect x="56" y="134" width="210" height="2" class="m"/>';

	$doc = '<rect x="104" y="16" width="112" height="134" rx="6" class="w"/><rect x="120" y="32" width="60" height="9" rx="4" class="d"/>'
		. '<rect x="120" y="52" width="80" height="5" rx="2.5" class="m"/><rect x="120" y="62" width="72" height="5" rx="2.5" class="m"/><rect x="120" y="72" width="80" height="5" rx="2.5" class="m"/><rect x="120" y="88" width="50" height="7" rx="3.5" class="a"/><rect x="120" y="102" width="80" height="5" rx="2.5" class="m"/><rect x="120" y="112" width="64" height="5" rx="2.5" class="m"/><rect x="120" y="122" width="76" height="5" rx="2.5" class="m"/>';

	$cookie = $browser . '<rect x="52" y="96" width="104" height="46" rx="6" class="d"/><rect x="62" y="106" width="70" height="5" rx="2.5" class="w" opacity=".7"/><rect x="62" y="116" width="56" height="5" rx="2.5" class="w" opacity=".5"/><rect x="62" y="126" width="34" height="10" rx="5" class="a"/><rect x="100" y="126" width="34" height="10" rx="5" class="w" opacity=".3"/>';

	$maintenance = '<rect x="40" y="18" width="240" height="132" rx="8" class="w"/><path d="M48 18h224a8 8 0 0 1 8 8v12H40V26a8 8 0 0 1 8-8z" class="s"/><circle cx="52" cy="28" r="3" class="m"/><circle cx="62" cy="28" r="3" class="m"/><circle cx="72" cy="28" r="3" class="m"/>'
		. '<circle cx="160" cy="80" r="22" class="t"/><rect x="110" y="112" width="100" height="8" rx="4" class="d"/><rect x="126" y="126" width="68" height="5" rx="2.5" class="m"/>';

	return array(
		'admin'       => $admin,
		'login'       => $login,
		'browser'     => $browser,
		'email'       => $email,
		'shield'      => $shield,
		'list'        => $list,
		'media'       => $media,
		'chart'       => $chart,
		'doc'         => $doc,
		'cookie'      => $cookie,
		'maintenance' => $maintenance,
	);
}

/**
 * Ilustración de un módulo.
 *
 * @param string $key    Clave del módulo.
 * @param array  $module Campos (usa 'art' => array( escena, dashicon ) y 'category').
 * @return string HTML.
 */
function fcc_module_art( $key, $module ) {
	$defaults = fcc_art_area_defaults();
	$area     = isset( $module['category'], $defaults[ $module['category'] ] ) ? $module['category'] : 'escritorio';
	$art      = isset( $module['art'] ) && is_array( $module['art'] ) ? $module['art'] + $defaults[ $area ] : $defaults[ $area ];
	$scenes   = fcc_art_scenes();
	$scene    = isset( $scenes[ $art[0] ] ) ? $art[0] : $defaults[ $area ][0];

	return '<div class="fcc-art fcc-art-' . esc_attr( $scene ) . '" aria-hidden="true">'
		. '<svg viewBox="0 0 320 150" preserveAspectRatio="xMidYMax meet" focusable="false">' . $scenes[ $scene ] . '</svg>'
		. '<span class="fcc-art-icon dashicons dashicons-' . esc_attr( sanitize_html_class( $art[1] ) ) . '"></span>'
		. '</div>';
}
