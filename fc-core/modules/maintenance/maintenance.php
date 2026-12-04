<?php
/**
 * Modo mantenimiento.
 *
 * Se configura en la pestaña «Modo mantenimiento» de «Ajustes de la web», con
 * dos modos:
 *
 * - Próximamente: la web aún no se ha lanzado. Responde 200.
 * - Mantenimiento: la web está parada un rato. Responde 503 con Retry-After,
 *   para que los buscadores vuelvan más tarde sin quitarla del índice.
 *
 * En los dos, la página lleva noindex y es la plantilla mantenimiento.php de
 * este módulo, que funciona con cualquier tema (el tema puede tener la suya en
 * fc-core/mantenimiento.php). Se elige quién sigue viendo la web normal: quien
 * puede editar (lo de siempre), cualquiera con sesión o los roles que se
 * marquen; los administradores, siempre. No bloquea el escritorio, el acceso,
 * la API REST (conectores MCP), AJAX ni cron. Al cambiar el modo se vacía la
 * caché de páginas.
 *
 * Antes lo ponía el snippet de WPCode «FC - [*] - Modo mantenimiento», con las
 * mismas opciones (fc_maintenance, fc_maintenance_title, fc_maintenance_text),
 * que FC Origin, así que al pasar al plugin la web sigue igual. Mientras ese
 * snippet siga activo, el plugin le deja hacer a él y avisa en el escritorio
 * para desactivarlo.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿Sigue activo el snippet antiguo de WPCode? (se comprueba en after_setup_theme,
 * cuando WPCode ya ha cargado los snippets.)
 *
 * @return bool
 */
function fcc_maintenance_snippet_active() {
	return function_exists( 'fc_maintenance_gate' );
}

/**
 * Modos disponibles.
 *
 * @return array Valor => nombre.
 */
function fcc_maintenance_modes() {
	return array(
		''            => __( 'Desactivado', 'fc-core' ),
		'coming_soon' => __( 'Próximamente (código 200)', 'fc-core' ),
		'maintenance' => __( 'Mantenimiento (código 503)', 'fc-core' ),
	);
}

/**
 * Normaliza el valor guardado del modo. La opción fc_maintenance era antes un
 * sí/no: el «sí» de entonces es el modo mantenimiento.
 *
 * @param mixed $value Valor guardado o enviado.
 * @return string '', 'coming_soon' o 'maintenance'.
 */
function fcc_maintenance_sanitize_mode( $value ) {
	if ( true === $value || 1 === $value || '1' === $value ) {
		return 'maintenance';
	}

	$value = is_string( $value ) ? $value : '';

	return array_key_exists( $value, fcc_maintenance_modes() ) ? $value : '';
}

/**
 * Modo activo.
 *
 * @return string '', 'coming_soon' o 'maintenance'.
 */
function fcc_maintenance_mode() {
	$mode = fcc_maintenance_sanitize_mode( get_option( 'fc_maintenance', '' ) );

	/**
	 * Permite forzar el modo (por ejemplo, desde el tema).
	 *
	 * @param string $mode '', 'coming_soon' o 'maintenance'.
	 */
	return fcc_maintenance_sanitize_mode( apply_filters( 'fcc_maintenance_mode', $mode ) );
}

/**
 * ¿Está encendido (en cualquiera de los dos modos)?
 *
 * @return bool
 */
function fcc_maintenance_enabled() {
	/**
	 * Permite forzar el encendido o apagado.
	 *
	 * @param bool $enabled Si hay un modo elegido.
	 */
	return (bool) apply_filters( 'fcc_maintenance_enabled', '' !== fcc_maintenance_mode() );
}

/**
 * Título de la página.
 *
 * @return string
 */
function fcc_maintenance_title() {
	$title = (string) get_option( 'fc_maintenance_title', '' );

	return '' !== $title ? $title : fcc_maintenance_default_texts()['title'];
}

/**
 * Mensaje de la página.
 *
 * @return string
 */
function fcc_maintenance_text() {
	$text = (string) get_option( 'fc_maintenance_text', '' );

	return '' !== $text ? $text : fcc_maintenance_default_texts()['text'];
}

/**
 * Textos por defecto según el modo.
 *
 * @param string|null $mode Modo; por defecto, el activo.
 * @return array Claves eyebrow, title y text.
 */
function fcc_maintenance_default_texts( $mode = null ) {
	$mode = null === $mode ? fcc_maintenance_mode() : $mode;

	if ( 'maintenance' === $mode ) {
		return array(
			'eyebrow' => __( 'En mantenimiento', 'fc-core' ),
			'title'   => __( 'Volvemos enseguida', 'fc-core' ),
			'text'    => __( 'Estamos haciendo unas mejoras en la web. Vuelve a visitarnos en un rato.', 'fc-core' ),
		);
	}

	return array(
		'eyebrow' => __( 'Próximamente', 'fc-core' ),
		'title'   => __( 'Estamos preparando la web', 'fc-core' ),
		'text'    => __( 'Muy pronto estará lista. Si necesitas algo mientras tanto, escríbenos.', 'fc-core' ),
	);
}

/**
 * Antetítulo de la página según el modo.
 *
 * @return string
 */
function fcc_maintenance_eyebrow() {
	return fcc_maintenance_default_texts()['eyebrow'];
}

/**
 * Roles que se pueden elegir, sin el de administrador (que siempre pasa).
 *
 * @return array Slug => nombre traducido.
 */
function fcc_maintenance_role_choices() {
	$roles = array();

	foreach ( wp_roles()->get_names() as $slug => $name ) {
		if ( 'administrator' !== $slug ) {
			$roles[ $slug ] = translate_user_role( $name );
		}
	}

	return $roles;
}

/**
 * ¿Ve el usuario actual la web normal?
 *
 * @return bool
 */
function fcc_maintenance_user_can_bypass() {
	if ( ! is_user_logged_in() ) {
		return false;
	}

	if ( current_user_can( 'manage_options' ) ) {
		return true;
	}

	$access = (string) get_option( 'fc_maintenance_access', 'editors' );

	if ( 'logged_in' === $access ) {
		return true;
	}

	if ( 'roles' === $access ) {
		$allowed = (array) get_option( 'fc_maintenance_roles', array() );

		return (bool) array_intersect( (array) wp_get_current_user()->roles, $allowed );
	}

	/**
	 * Permiso con el que se ve la web normal en el acceso «Quien puede editar».
	 *
	 * @param string $capability Permiso de WordPress. Por defecto, edit_posts.
	 */
	return current_user_can( apply_filters( 'fcc_maintenance_capability', 'edit_posts' ) );
}

/**
 * Sirve la página a los visitantes.
 */
function fcc_maintenance_gate() {
	if ( ! fcc_maintenance_enabled() ) {
		return;
	}

	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}

	if ( fcc_maintenance_user_can_bypass() ) {
		return;
	}

	if ( 'maintenance' === fcc_maintenance_mode() ) {
		status_header( 503 );
		header( 'Retry-After: 3600' );
	} else {
		status_header( 200 );
	}

	nocache_headers();

	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Constante estándar de los plugins de caché.
	}

	do_action( 'fcc_maintenance_page' );

	wp_enqueue_style( 'fcc-maintenance', FC_CORE_URL . 'modules/maintenance/maintenance.css', array(), FC_CORE_VERSION );

	$template = locate_template( 'fc-core/mantenimiento.php' );

	/**
	 * Plantilla de la página de mantenimiento.
	 *
	 * @param string $template Ruta del archivo.
	 */
	$template = (string) apply_filters( 'fcc_maintenance_template', $template ? $template : __DIR__ . '/mantenimiento.php' );

	load_template( $template, false );
	exit;
}

/**
 * Pide noindex en la página de mantenimiento.
 *
 * @param array $robots Directivas.
 * @return array
 */
function fcc_maintenance_robots( $robots ) {
	if ( did_action( 'fcc_maintenance_page' ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}

	return $robots;
}

/**
 * Al cambiar el modo, vacía la caché de páginas para que los visitantes vean
 * el cambio. Usa el vaciado común de los snippets FC si está; si no, llama
 * directamente a los plugins de caché conocidos.
 */
function fcc_maintenance_purge_cache() {
	if ( function_exists( 'fc_purge_page_cache' ) ) {
		fc_purge_page_cache();
		return;
	}

	if ( isset( $GLOBALS['wp_fastest_cache'] ) && method_exists( $GLOBALS['wp_fastest_cache'], 'deleteCache' ) ) {
		$GLOBALS['wp_fastest_cache']->deleteCache();
	}

	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}

	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
	}

	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Acción de LiteSpeed Cache.
	do_action( 'fc_page_cache_purged' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Acción común de los snippets FC.
}

/**
 * Limpia la lista de roles marcados.
 *
 * @param mixed $value Roles enviados.
 * @return string[]
 */
function fcc_maintenance_sanitize_roles( $value ) {
	$value = is_array( $value ) ? array_map( 'sanitize_key', $value ) : array();

	return array_values( array_intersect( $value, array_keys( fcc_maintenance_role_choices() ) ) );
}

/**
 * Limpia el tipo de acceso.
 *
 * @param mixed $value Valor enviado.
 * @return string
 */
function fcc_maintenance_sanitize_access( $value ) {
	return in_array( $value, array( 'editors', 'logged_in', 'roles' ), true ) ? $value : 'editors';
}

/**
 * Pestaña «Modo mantenimiento» en «Ajustes de la web». Va la primera.
 *
 * @param array $tabs Pestañas.
 * @return array
 */
function fcc_maintenance_settings_tab( $tabs ) {
	return array( 'mantenimiento' => __( 'Modo mantenimiento', 'fc-core' ) ) + $tabs;
}

/**
 * Opciones de la pestaña «Modo mantenimiento».
 */
function fcc_maintenance_settings() {
	$page = fcc_settings_page( 'mantenimiento' );

	register_setting(
		$page,
		'fc_maintenance',
		array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'fcc_maintenance_sanitize_mode',
		)
	);
	register_setting(
		$page,
		'fc_maintenance_access',
		array(
			'type'              => 'string',
			'default'           => 'editors',
			'sanitize_callback' => 'fcc_maintenance_sanitize_access',
		)
	);
	register_setting(
		$page,
		'fc_maintenance_roles',
		array(
			'type'              => 'array',
			'default'           => array(),
			'sanitize_callback' => 'fcc_maintenance_sanitize_roles',
		)
	);
	register_setting(
		$page,
		'fc_maintenance_title',
		array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	register_setting(
		$page,
		'fc_maintenance_text',
		array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);

	add_settings_section(
		'fc_maintenance',
		__( 'Modo mantenimiento', 'fc-core' ),
		'fcc_maintenance_section_intro',
		$page,
		array(
			'before_section' => '<div id="fc_maintenance">',
			'after_section'  => '</div>',
		)
	);

	add_settings_field( 'fc_maintenance', __( 'Modo', 'fc-core' ), 'fcc_maintenance_field_mode', $page, 'fc_maintenance', array( 'label_for' => 'fc_maintenance' ) );

	// El resto de filas solo se ven con un modo elegido (las muestra y oculta el campo «Modo»).
	$extra = 'fc-maintenance-extra' . ( '' === fcc_maintenance_sanitize_mode( get_option( 'fc_maintenance', '' ) ) ? ' hidden' : '' );

	add_settings_field(
		'fc_maintenance_access',
		__( 'Quién ve la web normal', 'fc-core' ),
		'fcc_maintenance_field_access',
		$page,
		'fc_maintenance',
		array(
			'label_for' => 'fc_maintenance_access',
			'class'     => $extra,
		)
	);
	add_settings_field(
		'fc_maintenance_title',
		__( 'Título', 'fc-core' ),
		'fcc_maintenance_field_title',
		$page,
		'fc_maintenance',
		array(
			'label_for' => 'fc_maintenance_title',
			'class'     => $extra,
		)
	);
	add_settings_field(
		'fc_maintenance_text',
		__( 'Mensaje', 'fc-core' ),
		'fcc_maintenance_field_text',
		$page,
		'fc_maintenance',
		array(
			'label_for' => 'fc_maintenance_text',
			'class'     => $extra,
		)
	);
}

/**
 * Texto de la sección.
 */
function fcc_maintenance_section_intro() {
	echo '<p>' . esc_html__( 'Mientras está encendido, los visitantes ven una página de aviso en lugar de la web. «Próximamente» es para una web que aún no se ha lanzado; «Mantenimiento», para una parada corta (los buscadores vuelven más tarde sin quitar la web del índice).', 'fc-core' ) . '</p>';
}

/**
 * Campo: modo.
 */
function fcc_maintenance_field_mode() {
	$current = fcc_maintenance_sanitize_mode( get_option( 'fc_maintenance', '' ) );

	echo '<select id="fc_maintenance" name="fc_maintenance">';
	foreach ( fcc_maintenance_modes() as $value => $label ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $label ) );
	}
	echo '</select>';
	echo '<script>document.getElementById("fc_maintenance").addEventListener("change",function(e){document.querySelectorAll(".fc-maintenance-extra").forEach(function(r){r.classList.toggle("hidden",""===e.target.value);});});</script>';
}

/**
 * Campo: quién se lo salta.
 */
function fcc_maintenance_field_access() {
	$access  = fcc_maintenance_sanitize_access( get_option( 'fc_maintenance_access', 'editors' ) );
	$allowed = (array) get_option( 'fc_maintenance_roles', array() );
	$options = array(
		'editors'   => __( 'Quien puede editar contenido', 'fc-core' ),
		'logged_in' => __( 'Cualquiera con sesión iniciada', 'fc-core' ),
		'roles'     => __( 'Personalizado (elegir roles)', 'fc-core' ),
	);

	echo '<select id="fc_maintenance_access" name="fc_maintenance_access">';
	foreach ( $options as $value => $label ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $access, $value, false ), esc_html( $label ) );
	}
	echo '</select>';

	printf( '<fieldset id="fc_maintenance_roles" style="margin-top:12px"%s>', 'roles' === $access ? '' : ' hidden' );
	printf(
		'<label style="display:block;margin-bottom:6px"><input type="checkbox" checked disabled> %s</label>',
		esc_html( translate_user_role( 'Administrator' ) . ' ' . __( '(siempre)', 'fc-core' ) )
	);
	foreach ( fcc_maintenance_role_choices() as $slug => $name ) {
		printf(
			'<label style="display:block;margin-bottom:6px"><input type="checkbox" name="fc_maintenance_roles[]" value="%s" %s> %s</label>',
			esc_attr( $slug ),
			checked( in_array( $slug, $allowed, true ), true, false ),
			esc_html( $name )
		);
	}
	echo '</fieldset>';

	echo '<p class="description">' . esc_html__( 'Los demás ven la página de aviso. Para verla tú, abre la web en una ventana privada.', 'fc-core' ) . '</p>';
	echo '<script>document.getElementById("fc_maintenance_access").addEventListener("change",function(e){document.getElementById("fc_maintenance_roles").hidden="roles"!==e.target.value;});</script>';
}

/**
 * Campo: título.
 */
function fcc_maintenance_field_title() {
	printf(
		'<input type="text" class="regular-text" id="fc_maintenance_title" name="fc_maintenance_title" value="%s">',
		esc_attr( get_option( 'fc_maintenance_title', '' ) )
	);
	fcc_maintenance_default_hint( 'title' );
}

/**
 * Campo: mensaje.
 */
function fcc_maintenance_field_text() {
	printf(
		'<textarea class="large-text" rows="3" id="fc_maintenance_text" name="fc_maintenance_text">%s</textarea>',
		esc_textarea( get_option( 'fc_maintenance_text', '' ) )
	);
	fcc_maintenance_default_hint( 'text' );
}

/**
 * Explica qué texto sale si el campo se deja vacío.
 *
 * @param string $key title o text.
 */
function fcc_maintenance_default_hint( $key ) {
	printf(
		'<p class="description">%s<br>%s «%s»<br>%s «%s»</p>',
		esc_html__( 'Vacío, se usa el texto del modo elegido:', 'fc-core' ),
		esc_html__( 'Próximamente:', 'fc-core' ),
		esc_html( fcc_maintenance_default_texts( 'coming_soon' )[ $key ] ),
		esc_html__( 'Mantenimiento:', 'fc-core' ),
		esc_html( fcc_maintenance_default_texts( 'maintenance' )[ $key ] )
	);
}

/**
 * Aviso en rojo en la barra de administración mientras está encendido.
 *
 * @param WP_Admin_Bar $bar Barra de administración.
 */
function fcc_maintenance_admin_bar( $bar ) {
	if ( ! fcc_maintenance_enabled() || ! current_user_can( fcc_section_capability( 'mantenimiento' ) ) ) {
		return;
	}

	$bar->add_node(
		array(
			'id'    => 'fc-maintenance',
			'title' => 'maintenance' === fcc_maintenance_mode() ? __( 'Mantenimiento activo', 'fc-core' ) : __( 'Próximamente activo', 'fc-core' ),
			'href'  => fcc_settings_url( '', 'mantenimiento' ),
			'meta'  => array( 'html' => '<style>#wp-admin-bar-fc-maintenance>.ab-item{background:#b32d2e!important;color:#fff!important}</style>' ),
		)
	);
}

/**
 * Aviso para desactivar el snippet antiguo de WPCode.
 */
function fcc_maintenance_snippet_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p>%s</p></div>',
		esc_html__( 'El modo mantenimiento ya viene en el plugin FC Core. Desactiva el snippet «FC - [*] - Modo mantenimiento» de WPCode: los ajustes y el estado actual se conservan.', 'fc-core' )
	);
}

/**
 * Engancha el modo mantenimiento, o solo el aviso si el snippet sigue activo.
 */
function fcc_maintenance_init() {
	if ( fcc_maintenance_snippet_active() ) {
		add_action( 'admin_notices', 'fcc_maintenance_snippet_notice' );
		return;
	}

	add_action( 'template_redirect', 'fcc_maintenance_gate', 0 );
	add_filter( 'wp_robots', 'fcc_maintenance_robots' );
	add_action( 'add_option_fc_maintenance', 'fcc_maintenance_purge_cache' );
	add_action( 'update_option_fc_maintenance', 'fcc_maintenance_purge_cache' );
	add_filter( 'fcc_settings_tabs', 'fcc_maintenance_settings_tab', 5 );
	add_action( 'fcc_register_settings', 'fcc_maintenance_settings' );
	add_action( 'admin_bar_menu', 'fcc_maintenance_admin_bar', 100 );
}
add_action( 'after_setup_theme', 'fcc_maintenance_init' );

/**
 * Línea de estado en su tarjeta.
 *
 * @return string
 */
function fcc_maintenance_status() {
	$modes = fcc_maintenance_modes();
	$mode  = fcc_maintenance_mode();

	/* translators: %s: modo. */
	return '' === $mode ? esc_html__( 'Desactivado: la web está publicada.', 'fc-core' ) : esc_html( sprintf( __( 'Activo: %s.', 'fc-core' ), $modes[ $mode ] ) );
}
