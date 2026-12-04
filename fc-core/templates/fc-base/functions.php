<?php
/**
 * FC Base by Formula Click: configuración del tema y funciones seguras de Pencilino.
 *
 * En cada web: copia el tema, renómbralo a «{Web} by Formula Click» y cambia el prefijo fcb_ por el de la web.
 *
 * @package fc-base
 */

defined( 'ABSPATH' ) || exit;

define( 'FCB_VERSION', '1.0.0' );

/* ---------------------------------------------------------------------
 * Configuración del tema
 * ------------------------------------------------------------------ */
function fcb_setup() {
	load_theme_textdomain( 'fc-base', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor.css' );

	register_nav_menus(
		array(
			'primary' => __( 'Navegación principal', 'fc-base' ),
			'footer'  => __( 'Navegación del pie', 'fc-base' ),
		)
	);
}
add_action( 'after_setup_theme', 'fcb_setup' );

/* ---------------------------------------------------------------------
 * CSS y JavaScript siempre con la API de encolado
 * ------------------------------------------------------------------ */
function fcb_enqueue() {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();

	wp_enqueue_style( 'fcb-main', $uri . '/assets/css/main.css', array(), filemtime( $dir . '/assets/css/main.css' ) );
}
add_action( 'wp_enqueue_scripts', 'fcb_enqueue' );

/* ---------------------------------------------------------------------
 * Pencilino: funciones seguras. La web sigue mostrando los textos del
 * cliente aunque Pencilino esté desactivado (lee la opción pencil_values).
 * ------------------------------------------------------------------ */
function fcb_saved_value( $id, $default ) {
	$values = get_option( 'pencil_values', array() );

	return is_array( $values ) && array_key_exists( $id, $values ) ? $values[ $id ] : $default;
}

function fcb_text( $id, $args = array() ) {
	if ( function_exists( 'pencilino_text' ) ) {
		pencilino_text( $id, $args );
		return;
	}

	echo esc_html( fcb_saved_value( $id, isset( $args['default'] ) ? $args['default'] : '' ) );
}

function fcb_richtext( $id, $args = array() ) {
	if ( function_exists( 'pencilino_richtext' ) ) {
		pencilino_richtext( $id, $args );
		return;
	}

	$class = isset( $args['class'] ) ? ' ' . $args['class'] : '';
	echo '<div class="pencil-richtext' . esc_attr( $class ) . '">' . wp_kses_post( fcb_saved_value( $id, isset( $args['default'] ) ? $args['default'] : '' ) ) . '</div>';
}

function fcb_button( $id, $args = array() ) {
	if ( function_exists( 'pencilino_button' ) ) {
		pencilino_button( $id, $args );
		return;
	}

	$default = isset( $args['default'] ) ? $args['default'] : array( 'text' => '', 'url' => '' );
	$value   = fcb_saved_value( $id, $default );
	$text    = is_array( $value ) && isset( $value['text'] ) ? $value['text'] : '';
	$url     = is_array( $value ) && isset( $value['url'] ) ? $value['url'] : '';
	$before  = isset( $args['before'] ) ? wp_kses_post( $args['before'] ) : '';
	$after   = isset( $args['after'] ) ? wp_kses_post( $args['after'] ) : '';

	if ( '' === $text ) {
		return;
	}

	$text = ( '' !== $before || '' !== $after ) ? '<span class="pencil-button__text">' . esc_html( $text ) . '</span>' : esc_html( $text );

	printf(
		'<a class="%s" href="%s"%s>%s%s%s</a>',
		esc_attr( isset( $args['class'] ) ? $args['class'] : '' ),
		esc_url( '' !== $url ? $url : '#' ),
		( isset( $args['target'] ) && '_blank' === $args['target'] ) ? ' target="_blank" rel="noopener"' : '',
		$before, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post() arriba.
		$text, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado arriba.
		$after // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post() arriba.
	);
}

function fcb_image( $id, $args = array() ) {
	if ( function_exists( 'pencilino_image' ) ) {
		pencilino_image( $id, $args );
		return;
	}

	$attachment_id = (int) fcb_saved_value( $id, isset( $args['default'] ) ? $args['default'] : 0 );
	if ( ! $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
		return;
	}

	$attrs = array( 'class' => isset( $args['class'] ) ? $args['class'] : '' );
	$rules = array();
	if ( ! empty( $args['aspect_ratio'] ) ) {
		$rules[] = 'aspect-ratio:' . str_replace( '/', ' / ', preg_replace( '/[^0-9.\/ ]/', '', $args['aspect_ratio'] ) );
		$rules[] = 'object-fit:' . ( isset( $args['object_fit'] ) ? sanitize_key( $args['object_fit'] ) : 'cover' );
	}
	if ( ! empty( $args['object_position'] ) && preg_match( '/^[a-z0-9.%\s-]+$/i', $args['object_position'] ) ) {
		$rules[] = 'object-position:' . $args['object_position'];
	}
	if ( $rules ) {
		$attrs['style'] = implode( ';', $rules );
	}
	foreach ( array( 'loading', 'fetchpriority' ) as $key ) {
		if ( isset( $args[ $key ] ) ) {
			$attrs[ $key ] = sanitize_key( $args[ $key ] );
		}
	}

	echo wp_get_attachment_image( $attachment_id, isset( $args['size'] ) ? $args['size'] : 'large', false, $attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress escapa la imagen.
}

/**
 * Abre una región gestionada: contenido cuyo dueño es otro sistema (WordPress, ACF, Gravity Forms).
 *
 * @param string $provider wordpress | acf | gravityforms.
 * @param string $edit_url Pantalla donde se edita.
 * @param string $field    Qué marca Pencilino: title, content, excerpt, featured_image, acf:acf_nombre, name:atributo.
 * @param string $class    Clase del tema para el contenedor.
 * @param string $label    Texto opcional.
 */
function fcb_region_open( $provider, $edit_url, $field, $class = '', $label = '' ) {
	if ( function_exists( 'pencilino_managed_region_open' ) ) {
		pencilino_managed_region_open(
			array(
				'provider' => $provider,
				'edit_url' => $edit_url,
				'field'    => $field,
				'class'    => $class,
				'label'    => $label,
			)
		);
		return;
	}

	echo '<div' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>';
}

function fcb_region_close() {
	if ( function_exists( 'pencilino_managed_region_close' ) ) {
		pencilino_managed_region_close();
		return;
	}

	echo '</div>';
}

/* ---------------------------------------------------------------------
 * ACF: lectura segura de campos y opciones (prefijo acf_)
 * ------------------------------------------------------------------ */
function fcb_field( $name, $post_id = null ) {
	if ( function_exists( 'get_field' ) ) {
		return get_field( $name, $post_id );
	}

	return get_post_meta( $post_id ? $post_id : get_the_ID(), $name, true );
}

function fcb_option( $name ) {
	if ( function_exists( 'get_field' ) ) {
		$value = get_field( $name, 'option' );
		return is_string( $value ) ? $value : '';
	}

	return '';
}

/* ---------------------------------------------------------------------
 * ACF: los grupos de campos, CPT y taxonomías se guardan en acf-json/ del
 * tema (versionables y viajan con el tema). Las habilidades de IA de ACF
 * Pro se apagan porque duplican las de Novamira.
 * ------------------------------------------------------------------ */
function fcb_acf_json_save_path() {
	return get_stylesheet_directory() . '/acf-json';
}
add_filter( 'acf/settings/save_json', 'fcb_acf_json_save_path' );

function fcb_acf_json_load_paths( $paths ) {
	$paths   = is_array( $paths ) ? $paths : array();
	$paths[] = get_stylesheet_directory() . '/acf-json';

	return array_values( array_unique( $paths ) );
}
add_filter( 'acf/settings/load_json', 'fcb_acf_json_load_paths' );

add_filter( 'acf/settings/enable_abilities', '__return_false' );

/* ---------------------------------------------------------------------
 * Gravity Forms: el tema estiliza los formularios
 * ------------------------------------------------------------------ */
add_filter( 'gform_disable_form_theme_css', '__return_true' );

/* ---------------------------------------------------------------------
 * Menús: se estiliza la salida de WordPress, nunca se sustituye
 * ------------------------------------------------------------------ */
function fcb_nav_link_attributes( $atts, $item, $args ) {
	if ( isset( $args->theme_location ) && in_array( $args->theme_location, array( 'primary', 'footer' ), true ) ) {
		$atts['class'] = trim( 'nav-link' . ( $item->current ? ' is-current' : '' ) );
		if ( $item->current ) {
			$atts['aria-current'] = 'page';
		}
	}
	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'fcb_nav_link_attributes', 10, 3 );

/* ---------------------------------------------------------------------
 * Páginas cuyo diseño está en una plantilla: ocultar el editor vacío
 * ------------------------------------------------------------------ */
function fcb_hide_editor_on_template_pages() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Solo lectura de la pantalla abierta.
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	if ( $post_id && 'page' === get_post_type( $post_id ) && (int) get_option( 'page_on_front' ) === $post_id ) {
		remove_post_type_support( 'page', 'editor' );
	}
}
add_action( 'admin_init', 'fcb_hide_editor_on_template_pages' );