<?php
/**
 * Módulo «Tamaños de imagen a la vista».
 *
 * - En el escritorio de inicio (solo administradores), la lista de tamaños de
 *   imagen registrados por WordPress, el tema y los plugins.
 * - En la ficha de cada imagen, las miniaturas generadas con su tamaño y peso.
 *
 * Sustituye al snippet de WPCode «Mostrar image sizes en dashboard y en edición
 * del medio».
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Widget del escritorio, el primero de la columna principal.
 */
function fcc_image_sizes_dashboard() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	wp_add_dashboard_widget( 'fcc_image_sizes', __( 'Tamaños de imagen registrados', 'fc-core' ), 'fcc_image_sizes_dashboard_render' );

	global $wp_meta_boxes;

	if ( isset( $wp_meta_boxes['dashboard']['normal']['core']['fcc_image_sizes'] ) ) {
		$core   = $wp_meta_boxes['dashboard']['normal']['core'];
		$widget = array( 'fcc_image_sizes' => $core['fcc_image_sizes'] );
		unset( $core['fcc_image_sizes'] );
		$wp_meta_boxes['dashboard']['normal']['core'] = array_merge( $widget, $core ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}
}

/**
 * Contenido del widget.
 */
function fcc_image_sizes_dashboard_render() {
	echo '<ul>';

	foreach ( wp_get_registered_image_subsizes() as $name => $size ) {
		printf(
			'<li><strong>%s:</strong> %s × %s px%s</li>',
			esc_html( $name ),
			esc_html( (string) $size['width'] ),
			esc_html( (string) $size['height'] ),
			! empty( $size['crop'] ) ? ' · ' . esc_html__( 'recortada', 'fc-core' ) : ''
		);
	}

	echo '</ul>';
}

/**
 * Caja «Miniaturas generadas» en la ficha de las imágenes.
 *
 * @param WP_Post $post Adjunto.
 */
function fcc_image_sizes_metabox( $post ) {
	if ( wp_attachment_is_image( $post ) ) {
		add_meta_box( 'fcc_image_sizes', __( 'Miniaturas generadas', 'fc-core' ), 'fcc_image_sizes_metabox_render', 'attachment', 'side' );
	}
}

/**
 * Contenido de la caja.
 *
 * @param WP_Post $post Adjunto.
 */
function fcc_image_sizes_metabox_render( $post ) {
	$meta = wp_get_attachment_metadata( $post->ID );

	if ( empty( $meta['sizes'] ) || empty( $meta['file'] ) ) {
		echo '<p>' . esc_html__( 'Esta imagen no tiene miniaturas generadas.', 'fc-core' ) . '</p>';
		return;
	}

	$uploads = wp_get_upload_dir();
	$dir     = dirname( trailingslashit( $uploads['basedir'] ) . $meta['file'] );

	echo '<div style="max-height:300px;overflow-y:auto">';

	foreach ( $meta['sizes'] as $name => $data ) {
		$src = wp_get_attachment_image_src( $post->ID, $name );

		if ( ! $src ) {
			continue;
		}

		$path   = $dir . '/' . $data['file'];
		$weight = file_exists( $path ) ? size_format( (int) filesize( $path ), 1 ) : '—';

		printf(
			'<div style="margin-bottom:8px"><strong>%s</strong> (%s × %s, %s)<a href="%s" target="_blank" rel="noopener"><img src="%s" alt="" style="display:block;max-width:100px;height:auto;margin-top:5px;padding:3px;border:1px solid #ddd"></a></div>',
			esc_html( $name ),
			esc_html( (string) $data['width'] ),
			esc_html( (string) $data['height'] ),
			esc_html( $weight ),
			esc_url( $src[0] ),
			esc_url( $src[0] )
		);
	}

	echo '</div>';
}

add_action( 'wp_dashboard_setup', 'fcc_image_sizes_dashboard' );
add_action( 'add_meta_boxes_attachment', 'fcc_image_sizes_metabox' );
