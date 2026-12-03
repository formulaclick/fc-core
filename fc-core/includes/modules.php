<?php
/**
 * Módulos de FC Core: cuáles hay, cuáles están activos en esta web y la
 * pestaña «Módulos» de «Ajustes de la web» para encenderlos y apagarlos.
 *
 * Cada módulo es una carpeta de modules/ con un archivo principal. Un módulo
 * apagado no carga ningún archivo. Los activos se guardan en la opción
 * fcc_modules (lista de claves); si la opción no existe (instalación nueva),
 * están encendidos los que tienen 'default' => true.
 *
 * Si el tema activo es FC Origin (o un hijo suyo), los módulos que el tema ya
 * trae (mantenimiento y legales) no se cargan, para que nunca haya dos haciendo
 * lo mismo, y se avisa en el escritorio. Usan las mismas opciones, así que al
 * pasar una web de FC Origin a FC Core los ajustes se conservan.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Módulos disponibles.
 *
 * @return array Clave => array( label, description, file, origin, default ). origin: true si FC Origin
 *               ya lo trae; default: si viene encendido en una instalación nueva.
 */
function fcc_modules() {
	$modules = array(
		'maintenance' => array(
			'label'       => __( 'Modo mantenimiento', 'fc-core' ),
			'description' => __( 'Páginas «Próximamente» y «Mantenimiento» para los visitantes mientras se trabaja en la web.', 'fc-core' ),
			'file'        => FCC_DIR . 'modules/maintenance/maintenance.php',
			'origin'      => true,
		),
		'legal'       => array(
			'label'       => __( 'Páginas legales', 'fc-core' ),
			'description' => __( 'Aviso legal, política de privacidad y política de cookies a partir de los datos del titular.', 'fc-core' ),
			'file'        => FCC_DIR . 'modules/legal/legal.php',
			'origin'      => true,
		),
		'host-probe'  => array(
			'label'       => __( 'Diagnóstico hosting', 'fc-core' ),
			'description' => __( 'Herramientas > Diagnóstico hosting: mide CPU, disco, MySQL, load y tiempos de respuesta para saber si la lentitud es del servidor o de WordPress.', 'fc-core' ),
			'file'        => FCC_DIR . 'modules/host-probe/host-probe.php',
			'origin'      => false,
			'default'     => false,
		),
	);

	/**
	 * Módulos de FC Core.
	 *
	 * @param array $modules Clave => array( label, description, file, origin ).
	 */
	return (array) apply_filters( 'fcc_modules', $modules );
}

/**
 * ¿Es FC Origin el tema activo (o el padre del activo)?
 *
 * @return bool
 */
function fcc_origin_theme_active() {
	return 'fc-origin' === get_template();
}

/**
 * Claves de los módulos encendidos en los ajustes.
 *
 * @return string[]
 */
function fcc_enabled_modules() {
	$saved = get_option( 'fcc_modules', null );

	if ( ! is_array( $saved ) ) {
		return fcc_default_modules();
	}

	return array_values( array_intersect( array_map( 'strval', $saved ), array_keys( fcc_modules() ) ) );
}

/**
 * Módulos que vienen encendidos en una instalación nueva.
 *
 * @return string[]
 */
function fcc_default_modules() {
	return array_keys(
		array_filter(
			fcc_modules(),
			function ( $module ) {
				return ! isset( $module['default'] ) || $module['default'];
			}
		)
	);
}

/**
 * ¿Está cargado un módulo? (encendido y sin chocar con FC Origin).
 *
 * @param string $key Clave del módulo.
 * @return bool
 */
function fcc_module_active( $key ) {
	$modules = fcc_modules();

	if ( ! isset( $modules[ $key ] ) || ! in_array( $key, fcc_enabled_modules(), true ) ) {
		return false;
	}

	return ! ( ! empty( $modules[ $key ]['origin'] ) && fcc_origin_theme_active() );
}

/**
 * Carga los módulos activos.
 */
function fcc_load_modules() {
	foreach ( fcc_modules() as $key => $module ) {
		if ( fcc_module_active( $key ) && is_readable( $module['file'] ) ) {
			require_once $module['file'];
		}
	}

	if ( fcc_origin_theme_active() ) {
		add_action( 'admin_notices', 'fcc_origin_notice' );
	}

	/**
	 * Los módulos de FC Core ya están cargados.
	 */
	do_action( 'fcc_loaded' );
}

/**
 * Aviso cuando el tema es FC Origin.
 */
function fcc_origin_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$screen = get_current_screen();

	if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'toplevel_page_' . FCC_SETTINGS_SLUG ), true ) ) {
		return;
	}

	printf(
		'<div class="notice notice-info"><p>%s</p></div>',
		esc_html__( 'El tema activo es FC Origin, que ya trae el modo mantenimiento y las páginas legales. FC Core deja esos módulos apagados para no duplicarlos; los ajustes son los mismos.', 'fc-core' )
	);
}

/**
 * Limpia la lista de módulos encendidos.
 *
 * @param mixed $value Valor enviado.
 * @return string[]
 */
function fcc_sanitize_modules( $value ) {
	$value = is_array( $value ) ? array_map( 'sanitize_key', $value ) : array();

	return array_values( array_intersect( $value, array_keys( fcc_modules() ) ) );
}

/**
 * Pestaña «Módulos». Va la última.
 *
 * @param array $tabs Pestañas.
 * @return array
 */
function fcc_modules_settings_tab( $tabs ) {
	$tabs['modulos'] = __( 'Módulos', 'fc-core' );

	return $tabs;
}
add_filter( 'fcc_settings_tabs', 'fcc_modules_settings_tab', 99 );

/**
 * Opciones de la pestaña «Módulos».
 */
function fcc_modules_settings() {
	$page = fcc_settings_page( 'modulos' );

	register_setting(
		$page,
		'fcc_modules',
		array(
			'type'              => 'array',
			'default'           => fcc_default_modules(),
			'sanitize_callback' => 'fcc_sanitize_modules',
		)
	);

	add_settings_section( 'fcc_modules', __( 'Módulos de FC Core', 'fc-core' ), 'fcc_modules_section_intro', $page );
	add_settings_field( 'fcc_modules', __( 'Activos en esta web', 'fc-core' ), 'fcc_modules_field', $page, 'fcc_modules' );
}
add_action( 'fcc_register_settings', 'fcc_modules_settings' );

/**
 * Texto de la sección.
 */
function fcc_modules_section_intro() {
	echo '<p>' . esc_html__( 'Apaga los módulos que esta web no necesite. Al apagar uno, sus ajustes se conservan por si se vuelve a encender.', 'fc-core' ) . '</p>';
}

/**
 * Campo: casillas de los módulos.
 */
function fcc_modules_field() {
	$enabled = fcc_enabled_modules();

	// Sin ninguna casilla marcada el navegador no envía el campo: este oculto lo deja vacío.
	echo '<input type="hidden" name="fcc_modules[]" value="">';
	echo '<fieldset>';

	foreach ( fcc_modules() as $key => $module ) {
		$blocked = ! empty( $module['origin'] ) && fcc_origin_theme_active();

		printf(
			'<label style="display:block;margin-bottom:10px"><input type="checkbox" name="fcc_modules[]" value="%s" %s> <strong>%s</strong><br><span class="description" style="margin-left:24px">%s%s</span></label>',
			esc_attr( $key ),
			checked( in_array( $key, $enabled, true ), true, false ),
			esc_html( $module['label'] ),
			esc_html( $module['description'] ),
			$blocked ? ' ' . esc_html__( '(Ahora lo pone el tema FC Origin.)', 'fc-core' ) : ''
		);
	}

	echo '</fieldset>';
}
