<?php
/**
 * Menú de FC Core en el escritorio: Módulos (la portada, con la franja de
 * estado encima del catálogo), Registros y Permisos.
 *
 * El menú tiene siempre esas tres entradas, más una por cada herramienta
 * encendida que tenga pantalla propia, justo después de Módulos (campo menu del módulo, como el
 * diagnóstico del hosting). El resto de funciones no
 * añaden entradas: son una tarjeta más en el catálogo de módulos (con su ficha), una
 * pestaña más en Registros (filtro fcc_log_tabs) o una cifra más en la
 * franja de estado (filtro fcc_dashboard_cards).
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pantallas del menú.
 *
 * @return array Clave => slug de la página.
 */
function fcc_admin_pages() {
	return array(
		'modulos'   => FC_CORE_SETTINGS_SLUG,
		'registros' => FC_CORE_SETTINGS_SLUG . '-registros',
		'permisos'  => FC_CORE_SETTINGS_SLUG . '-permisos',
	);
}

/**
 * URL de una pantalla de FC Core.
 *
 * @param string $screen Clave de fcc_admin_pages().
 * @param array  $args   Parámetros de la URL.
 * @return string
 */
function fcc_admin_url( $screen = 'modulos', $args = array() ) {
	$pages = fcc_admin_pages();
	$page  = isset( $pages[ $screen ] ) ? $pages[ $screen ] : $pages['modulos'];

	return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
}

/**
 * URL de la ficha de un módulo.
 *
 * @param string $key Clave del módulo.
 * @return string
 */
function fcc_module_url( $key ) {
	return fcc_admin_url( 'modulos', array( 'modulo' => $key ) );
}

/**
 * URL de un registro.
 *
 * @param string $tab  Clave del registro (registro-actividad, registro-emails…).
 * @param array  $args Parámetros de la URL (filtros).
 * @return string
 */
function fcc_logs_url( $tab = '', $args = array() ) {
	return fcc_admin_url( 'registros', array_merge( '' !== $tab ? array( 'registro' => $tab ) : array(), $args ) );
}

/**
 * Herramientas con entrada propia en el menú: módulos activos con menu y screen.
 *
 * @return array Clave del módulo => campos.
 */
function fcc_tools() {
	$out = array();

	foreach ( fcc_modules() as $key => $module ) {
		if ( ! empty( $module['menu'] ) && ! empty( $module['screen'] ) && fcc_module_active( $key ) && function_exists( $module['screen'] ) ) {
			$out[ $key ] = $module;
		}
	}

	return $out;
}

/**
 * URL de la pantalla de una herramienta.
 *
 * @param string $key Clave del módulo.
 * @return string
 */
function fcc_tool_url( $key ) {
	return add_query_arg( 'page', FC_CORE_SETTINGS_SLUG . '-' . $key, admin_url( 'admin.php' ) );
}

/**
 * Herramienta en cuya pantalla se está, o ''.
 *
 * @return string
 */
function fcc_tool_current() {
	$page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$prefix = FC_CORE_SETTINGS_SLUG . '-';

	if ( 0 !== strpos( $page, $prefix ) ) {
		return '';
	}

	$key = substr( $page, strlen( $prefix ) );

	return isset( fcc_tools()[ $key ] ) ? $key : '';
}

/**
 * Pantalla de FC Core en la que se está (clave de fcc_admin_pages(), o
 * «herramienta» en la de una herramienta), o ''.
 *
 * @return string
 */
function fcc_admin_current_screen() {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$key  = array_search( $page, fcc_admin_pages(), true );

	if ( false === $key ) {
		return '' !== fcc_tool_current() ? 'herramienta' : '';
	}

	return (string) $key;
}

/**
 * Pinta la pantalla de una herramienta.
 */
function fcc_tool_render() {
	$key   = fcc_tool_current();
	$tools = fcc_tools();

	if ( '' === $key || ! current_user_can( fcc_section_capability( $key ) ) ) {
		return;
	}

	$link = '<a class="page-title-action" href="' . esc_url( fcc_module_url( $key ) ) . '">' . esc_html__( 'Qué hace', 'fc-core' ) . '</a>';

	fcc_admin_header( $tools[ $key ]['menu'], '', array(), $link );
	call_user_func( $tools[ $key ]['screen'] );
	fcc_admin_footer();
}

/**
 * ¿Se está viendo la ficha con los ajustes de esta pestaña?
 *
 * @param string $tab Clave de la pestaña.
 * @return bool
 */
function fcc_admin_is_settings_screen( $tab ) {
	if ( 'modulos' !== fcc_admin_current_screen() ) {
		return false;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$module = isset( $_GET['modulo'] ) ? sanitize_key( wp_unslash( $_GET['modulo'] ) ) : '';
	$ajuste = isset( $_GET['ajustes'] ) ? sanitize_key( wp_unslash( $_GET['ajustes'] ) ) : '';
	// phpcs:enable

	if ( '' !== $ajuste ) {
		return $ajuste === $tab;
	}

	$modules = fcc_modules();

	return '' !== $module && isset( $modules[ $module ]['settings'] ) && $modules[ $module ]['settings'] === $tab;
}

/**
 * Icono del menú: el favicon de Formula Click (fc en un círculo) en SVG (WordPress lo pinta con los colores del
 * esquema del escritorio).
 *
 * @return string
 */
function fcc_settings_menu_icon() {
	return 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyMCAyMCI+PHBhdGggZmlsbD0iYmxhY2siIGZpbGwtcnVsZT0iZXZlbm9kZCIgZD0iTTEwLDBBMTAsMTAgMCAxLDEgMTAsMjBBMTAsMTAgMCAxLDEgMTAsMFogTSAzLjY5LDUuNTUgTCAzLjY5LDcuMjYgTCAyLjE3LDcuNjQgTCAyLjE3LDguNTEgTCAzLjY5LDguNTEgTCAzLjY5LDE2LjQxIEwgNS4xOSwxNi40MSBMIDUuMTksOC41MCBMIDcuODMsOC41MCBMIDcuODMsNy4zMSBMIDUuMDgsNy4zMSBMIDUuMDgsNC44NSBMIDguMzQsNC44NSBMIDguMzQsMy43IEwgNi4wMSwzLjcgQyA0LjM2LDMuNyAzLjY5LDQuMjMgMy42OSw1LjU1IE0gMTYuMzgsMTIuOTIgQyAxNi4xOSwxNC41NiAxNS4xNiwxNS40NiAxMy40NywxNS40NiBDIDExLjQzLDE1LjQ2IDEwLjQ0LDE0LjI4IDEwLjQ0LDExLjg2IEMgMTAuNDQsMTAuNjIgMTAuNzIsOS42OCAxMS4yNyw5LjA5IEMgMTEuNzgsOC41NCAxMi41NCw4LjI1IDEzLjUyLDguMjUgQyAxNS4xMCw4LjI1IDE2LjA2LDkuMDggMTYuMjksMTAuNjUgTCAxNi4zMCwxMC42NyBMIDE3LjcxLDEwLjY3IEwgMTcuNzEsMTAuNjUgQyAxNy41NSw4LjM0IDE2LjAwLDcuMDIgMTMuNDcsNy4wMiBDIDEyLjA2LDcuMDIgMTAuODksNy41MCAxMC4wOSw4LjQwIEMgOS4zMyw5LjI2IDguOTIsMTAuNDYgOC45MiwxMS44NiBDIDguOTIsMTQuODQgMTAuNjYsMTYuNyAxMy40NywxNi43MCBDIDE0Ljc4LDE2LjcwIDE1Ljg3LDE2LjMyIDE2LjY0LDE1LjU5IEMgMTcuMzYsMTQuOTMgMTcuNzcsMTQuMDAgMTcuODIsMTIuOTMgTCAxNy44MiwxMi45MCBMIDE2LjM5LDEyLjkwIEwgMTYuMzgsMTIuOTIiLz48L3N2Zz4=';
}

/**
 * Entradas del menú.
 */
function fcc_admin_menu() {
	$pages = fcc_admin_pages();

	add_menu_page( __( 'FC Core', 'fc-core' ), __( 'FC Core', 'fc-core' ), 'fcc_menu', $pages['modulos'], 'fcc_modules_render', fcc_settings_menu_icon(), 81 );
	add_submenu_page( $pages['modulos'], __( 'Módulos', 'fc-core' ), __( 'Módulos', 'fc-core' ), 'fcc_menu', $pages['modulos'], 'fcc_modules_render' );

	foreach ( fcc_tools() as $key => $tool ) {
		add_submenu_page( $pages['modulos'], $tool['menu'], $tool['menu'], fcc_section_capability( $key ), FC_CORE_SETTINGS_SLUG . '-' . $key, 'fcc_tool_render' );
	}

	if ( fcc_log_tabs() ) {
		$badge = fcc_logs_badge_total();
		$title = __( 'Registros', 'fc-core' );

		if ( $badge > 0 ) {
			$title .= ' <span class="awaiting-mod"><span class="pending-count">' . number_format_i18n( $badge ) . '</span></span>';
		}

		add_submenu_page( $pages['modulos'], __( 'Registros', 'fc-core' ), $title, 'fcc_logs_any', $pages['registros'], 'fcc_logs_render' );
	}

	add_submenu_page( $pages['modulos'], __( 'Permisos', 'fc-core' ), __( 'Permisos', 'fc-core' ), 'fcc_manage', $pages['permisos'], 'fcc_access_render' );
}
add_action( 'admin_menu', 'fcc_admin_menu' );

/**
 * Lleva las direcciones de antes (pestañas y pantallas sueltas) a las nuevas.
 */
function fcc_admin_legacy_redirect() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	// phpcs:enable

	$to = '';

	if ( FC_CORE_SETTINGS_SLUG === $page && '' !== $tab ) {
		if ( 0 === strpos( $tab, 'modulos-' ) ) {
			$to = fcc_admin_url( 'modulos' ) . '#area-' . substr( $tab, 8 );
		} elseif ( FC_CORE_ACCESS_TAB === $tab ) {
			$to = fcc_admin_url( 'permisos' );
		} else {
			$to = fcc_settings_url( '', $tab );
		}
	} elseif ( FC_CORE_SETTINGS_SLUG . '-modulos' === $page ) {
		// Módulos tenía su propia página hasta la 2.6.0; ahora es la portada de FC Core.
		$args = array();

		foreach ( array( 'modulo', 'ajustes', 'settings-updated' ) as $arg ) {
			if ( isset( $_GET[ $arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$args[ $arg ] = sanitize_key( wp_unslash( $_GET[ $arg ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
		}

		$to = fcc_admin_url( 'modulos', $args );
	} elseif ( 'fcc-activity' === $page ) {
		$to = fcc_logs_url( 'registro-actividad' );
	} elseif ( 'fcc-mail-log' === $page ) {
		$to = fcc_logs_url( 'registro-emails' );
	} elseif ( 'fc-host-probe' === $page ) {
		$to = fcc_tool_url( 'host-probe' );
	}

	if ( '' !== $to ) {
		wp_safe_redirect( $to );
		exit;
	}
}
// En admin_menu y no en admin_init: WordPress corta las páginas que no existen antes de admin_init.
add_action( 'admin_menu', 'fcc_admin_legacy_redirect', 0 );

/**
 * Estilos y script de las pantallas de FC Core.
 */
function fcc_admin_assets() {
	if ( '' === fcc_admin_current_screen() ) {
		return;
	}

	wp_enqueue_style( 'fcc-admin', FC_CORE_URL . 'assets/admin.css', array(), FC_CORE_VERSION . '.' . filemtime( FC_CORE_DIR . 'assets/admin.css' ) );
}
add_action( 'admin_enqueue_scripts', 'fcc_admin_assets' );

/**
 * Cabecera de una pantalla.
 *
 * @param string $title Título.
 * @param string $intro Texto de debajo (opcional).
 * @param array  $crumb Migas: texto => URL, antes del título (opcional).
 * @param string $after HTML junto al título (opcional, ya escapado).
 */
function fcc_admin_header( $title, $intro = '', $crumb = array(), $after = '' ) {
	echo '<div class="wrap fcc-wrap">';

	if ( $crumb ) {
		echo '<p class="fcc-crumb">';

		foreach ( $crumb as $label => $url ) {
			echo '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a> <span aria-hidden="true">›</span> ';
		}

		echo '</p>';
	}

	echo '<div class="fcc-head"><h1>' . esc_html( $title ) . '</h1>' . $after . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $after viene escapado.

	if ( '' !== $intro ) {
		echo '<p class="fcc-intro">' . esc_html( $intro ) . '</p>';
	}

	// Los avisos de WordPress se colocan tras el primer h1 o h2 de .wrap; este hueco los recoge.
	echo '<hr class="wp-header-end">';
	settings_errors();
}

/**
 * Cierre de una pantalla.
 */
function fcc_admin_footer() {
	echo '</div>';
}

/**
 * Punto de color con texto, para estados.
 *
 * @param string $level ok, warn, error u off.
 * @param string $html  Texto (HTML ya escapado).
 * @return string
 */
function fcc_admin_state( $level, $html ) {
	return '<span class="fcc-state fcc-state-' . esc_attr( $level ) . '">' . $html . '</span>';
}
