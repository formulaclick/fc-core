<?php
/**
 * Página «Ajustes de la web»: opciones que puede cambiar el cliente, en pestañas.
 *
 * Cada módulo de FC Core pone su pestaña y el tema de la web puede añadir las
 * suyas con el filtro fcc_settings_tabs. Cada pestaña es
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
 * URL de la página de ajustes, en una pestaña y con un ancla opcionales. Para
 * que el ancla funcione, la sección se registra con 'before_section' =>
 * '<div id="...">' y 'after_section' => '</div>' (sexto argumento de
 * add_settings_section()).
 *
 * @param string $section ID de la sección a la que saltar (opcional).
 * @param string $tab     Clave de la pestaña (opcional).
 * @return string
 */
function fcc_settings_url( $section = '', $tab = '' ) {
	$args = array( 'page' => FC_CORE_SETTINGS_SLUG );

	if ( '' !== $tab ) {
		$args['tab'] = sanitize_key( $tab );
	}

	$url = add_query_arg( $args, admin_url( 'admin.php' ) );

	return '' !== $section ? $url . '#' . rawurlencode( $section ) : $url;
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
		$capability = '' === $tab ? fcc_settings_capability() : fcc_section_capability( $tab );

		add_filter(
			'option_page_capability_' . fcc_settings_page( $tab ),
			function () use ( $capability ) {
				return $capability;
			}
		);
	}
}
add_action( 'admin_init', 'fcc_register_settings', 20 );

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
 * Entrada en el menú del escritorio.
 */
function fcc_settings_menu() {
	add_menu_page(
		__( 'FC Core', 'fc-core' ),
		__( 'FC Core', 'fc-core' ),
		'fcc_menu',
		FC_CORE_SETTINGS_SLUG,
		'fcc_settings_render',
		fcc_settings_menu_icon(),
		81
	);

	// Primera entrada del submenú (cuando hay registros debajo): «Ajustes».
	add_submenu_page(
		FC_CORE_SETTINGS_SLUG,
		__( 'FC Core', 'fc-core' ),
		__( 'Ajustes', 'fc-core' ),
		'fcc_settings_any',
		FC_CORE_SETTINGS_SLUG,
		'fcc_settings_render'
	);
}
add_action( 'admin_menu', 'fcc_settings_menu' );

/**
 * Pestañas que tienen opciones registradas. La general («General») solo
 * aparece si alguien registra opciones en ella.
 *
 * @return array Clave => nombre.
 */
function fcc_settings_visible_tabs() {
	global $wp_settings_sections;

	$tabs = array();

	if ( ! empty( $wp_settings_sections[ fcc_settings_page() ] ) && current_user_can( fcc_settings_capability() ) ) {
		$tabs[''] = __( 'General', 'fc-core' );
	}

	foreach ( fcc_settings_tabs() as $key => $label ) {
		if ( ! empty( $wp_settings_sections[ fcc_settings_page( $key ) ] ) && current_user_can( fcc_section_capability( $key ) ) ) {
			$tabs[ $key ] = $label;
		}
	}

	return $tabs;
}

/**
 * Pinta la página.
 */
function fcc_settings_render() {
	if ( ! current_user_can( 'fcc_settings_any' ) ) {
		return;
	}

	$tabs    = fcc_settings_visible_tabs();
	$current = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( ! array_key_exists( $current, $tabs ) ) {
		$current = (string) key( $tabs );
	}

	$page = fcc_settings_page( $current );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'FC Core', 'fc-core' ); ?></h1>
		<?php settings_errors(); ?>

		<?php if ( ! $tabs ) : ?>
			<p><?php esc_html_e( 'Todavía no hay ajustes en esta página.', 'fc-core' ); ?></p>
		<?php else : ?>
				<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Secciones de ajustes', 'fc-core' ); ?>">
					<?php foreach ( $tabs as $key => $label ) : ?>
						<a href="<?php echo esc_url( fcc_settings_url( '', (string) $key ) ); ?>" class="nav-tab<?php echo $key === $current ? ' nav-tab-active' : ''; ?>"<?php echo $key === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>

			<form action="options.php" method="post">
				<?php
				settings_fields( $page );
				do_settings_sections( $page );

				// Sin opciones registradas (una pestaña solo informativa) no hay nada que guardar.
				// Se mira la lista de opciones del grupo y no get_registered_settings(), que
				// guarda un solo grupo por opción (fcc_modules se registra en varias pestañas).
				global $new_allowed_options;
				if ( ! empty( $new_allowed_options[ $page ] ) ) {
					submit_button();
				}
				?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}
