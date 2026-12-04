<?php
/**
 * Ajustes de FC Core: opciones que puede cambiar el cliente, en «pestañas».
 *
 * Cada módulo con opciones tiene su pestaña, que se ve dentro de su ficha (FC Core >
 * Módulos). El tema de la web puede añadir las suyas con el filtro fcc_settings_tabs:
 * salen como fichas sueltas en el área «Web». Cada pestaña es
 * una página de la API de ajustes de WordPress, cuyo identificador da
 * fcc_settings_page( 'pestaña' ) y sirve también de grupo de opciones.
 * Ejemplo en el functions.php del tema:
 *
 *     add_filter( 'fcc_settings_tabs', function ( $tabs ) {
 *         $tabs['portada'] = 'Portada';
 *         return $tabs;
 *     } );
 *
 *     add_action( 'fcc_register_settings', function () {
 *         $page = fcc_settings_page( 'portada' );
 *         register_setting( $page, 'mi_tema_ocultar_aviso', array( 'type' => 'boolean', 'sanitize_callback' => 'rest_sanitize_boolean' ) );
 *         add_settings_section( 'mi_tema_aviso', 'Aviso de la portada', '__return_false', $page );
 *         add_settings_field( 'mi_tema_ocultar_aviso', 'Ocultar', 'mi_tema_campo_aviso', $page, 'mi_tema_aviso' );
 *     } );
 *
 * Aquí van solo las opciones que de verdad deba poder cambiar el cliente. Las
 * decisiones de diseño las toma el tema en su código.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Identificador de la página del menú y prefijo de las pestañas.
 */
const FC_CORE_SETTINGS_SLUG = 'fc-core';

/**
 * Pestañas de la página.
 *
 * @return array Clave => nombre, en el orden en que se muestran.
 */
function fcc_settings_tabs() {
	/**
	 * Pestañas de «Ajustes de la web». Los módulos ponen las suyas; el tema
	 * añade las propias del proyecto. Una pestaña sin opciones registradas no se muestra.
	 *
	 * @param array $tabs Clave (minúsculas y guiones) => nombre visible.
	 */
	$tabs = (array) apply_filters( 'fcc_settings_tabs', array() );
	$out  = array();

	foreach ( $tabs as $key => $label ) {
		$key = sanitize_key( $key );

		if ( '' !== $key ) {
			$out[ $key ] = (string) $label;
		}
	}

	return $out;
}

/**
 * Página (y grupo de opciones) de una pestaña, para register_setting() y
 * add_settings_section(). Sin pestaña devuelve la página general, la del menú.
 *
 * @param string $tab Clave de la pestaña.
 * @return string
 */
function fcc_settings_page( $tab = '' ) {
	$tab = sanitize_key( $tab );

	return '' === $tab ? FC_CORE_SETTINGS_SLUG : FC_CORE_SETTINGS_SLUG . '-' . $tab;
}

/**
 * Permiso necesario para ver y guardar la página.
 *
 * @return string
 */
function fcc_settings_capability() {
	/**
	 * Permiso para la página «Ajustes de la web». Por defecto, administradores.
	 *
	 * @param string $capability Permiso de WordPress.
	 */
	return (string) apply_filters( 'fcc_settings_capability', 'manage_options' );
}

/**
 * URL de una pestaña de ajustes: la ficha del módulo que la usa o, si es del
 * tema, su propia ficha dentro de «Módulos». Con un ancla opcional; para que
 * funcione, la sección se registra con 'before_section' => '<div id="...">' y
 * 'after_section' => '</div>' (sexto argumento de add_settings_section()).
 *
 * @param string $section ID de la sección a la que saltar (opcional).
 * @param string $tab     Clave de la pestaña (opcional; sin ella, la general).
 * @return string
 */
function fcc_settings_url( $section = '', $tab = '' ) {
	$tab    = sanitize_key( $tab );
	$module = '' !== $tab ? fcc_settings_tab_module( $tab ) : '';
	$url    = '' !== $module ? fcc_module_url( $module ) : fcc_admin_url( 'modulos', array( 'ajustes' => '' !== $tab ? $tab : FC_CORE_GENERAL_TAB ) );

	return '' !== $section ? $url . '#' . rawurlencode( $section ) : $url;
}

/**
 * Clave de la pestaña general en las URL (la general no tiene clave propia).
 */
const FC_CORE_GENERAL_TAB = 'general';

/**
 * Módulo que tiene sus opciones en una pestaña.
 *
 * @param string $tab Clave de la pestaña.
 * @return string Clave del módulo, o cadena vacía si es una pestaña del tema.
 */
function fcc_settings_tab_module( $tab ) {
	foreach ( fcc_modules() as $key => $module ) {
		if ( ! empty( $module['settings'] ) && $module['settings'] === $tab ) {
			return $key;
		}
	}

	return '';
}

/**
 * Área de una pestaña: la del módulo que la usa, o «Web» si es del tema.
 *
 * @param string $tab Clave de la pestaña.
 * @return string
 */
function fcc_settings_tab_area( $tab ) {
	$module = fcc_settings_tab_module( $tab );

	return '' !== $module ? fcc_module_category( $module ) : 'web';
}

/**
 * Pestañas del tema (las que no son de ningún módulo) con opciones
 * registradas; salen como fichas sueltas en el área «Web».
 *
 * @return array Clave => nombre. La general, con la clave FC_CORE_GENERAL_TAB.
 */
function fcc_settings_theme_tabs() {
	global $wp_settings_sections;

	$out = array();

	if ( ! empty( $wp_settings_sections[ fcc_settings_page() ] ) ) {
		$out[ FC_CORE_GENERAL_TAB ] = __( 'Ajustes generales', 'fc-core' );
	}

	foreach ( fcc_settings_tabs() as $key => $label ) {
		if ( '' === fcc_settings_tab_module( $key ) && ! empty( $wp_settings_sections[ fcc_settings_page( $key ) ] ) ) {
			$out[ $key ] = $label;
		}
	}

	return $out;
}

/**
 * Pinta el formulario de una pestaña de ajustes (dentro de una ficha).
 *
 * @param string $tab Clave de la pestaña ('' la general).
 */
function fcc_settings_form( $tab ) {
	global $new_allowed_options;

	$page = fcc_settings_page( $tab );
	?>
	<form action="options.php" method="post" class="fcc-settings-form">
		<?php
		settings_fields( $page );
		do_settings_sections( $page );

		// Sin opciones registradas (una pestaña solo informativa) no hay nada que guardar.
		// Se mira la lista de opciones del grupo y no get_registered_settings(), que
		// guarda un solo grupo por opción.
		if ( ! empty( $new_allowed_options[ $page ] ) ) {
			submit_button();
		}
		?>
	</form>
	<?php
}

/**
 * Da a los demás la ocasión de registrar sus opciones y deja guardarlas con el
 * permiso de la página (options.php pide manage_options si no se dice otra cosa).
 */
function fcc_register_settings() {
	/**
	 * Registro de opciones de «Ajustes de la web». Cada pestaña usa como página
	 * y grupo fcc_settings_page( 'pestaña' ).
	 *
	 * @param string $page Página general (fcc_settings_page()).
	 */
	do_action( 'fcc_register_settings', fcc_settings_page() );

	foreach ( array_merge( array( '' ), array_keys( fcc_settings_tabs() ) ) as $tab ) {
		$capability = fcc_section_capability( '' === $tab ? 'web' : $tab );

		add_filter(
			'option_page_capability_' . fcc_settings_page( $tab ),
			function () use ( $capability ) {
				return $capability;
			}
		);
	}
}
add_action( 'admin_init', 'fcc_register_settings', 20 );
