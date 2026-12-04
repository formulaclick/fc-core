<?php
/**
 * Módulo «Imágenes optimizadas al subir». Al subir una imagen:
 *
 * - Los JPG y PNG se guardan como WebP (también sus tamaños). Los GIF no se
 *   tocan, para no perder animaciones.
 * - Las de más de 1920 px se reducen a 1920 px de lado mayor (WordPress trae
 *   2560). El archivo original se conserva sin tocar.
 * - Calidad de compresión 82.
 *
 * Solo afecta a lo que se sube a partir de ahora. Si el servidor no sabe
 * generar WebP, las imágenes se guardan como siempre.
 *
 * Sustituye al snippet de WPCode «FC - [*] - Imágenes optimizadas al subir».
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * JPG y PNG se guardan como WebP si el servidor lo admite.
 *
 * @param array $formats Formato de salida por tipo MIME.
 * @return array
 */
function fcc_images_output_format( $formats ) {
	if ( ! wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
		return $formats;
	}

	$formats['image/jpeg'] = 'image/webp';
	$formats['image/png']  = 'image/webp';

	return $formats;
}

/**
 * Lado mayor máximo de las imágenes subidas.
 *
 * @return int
 */
function fcc_images_max_size() {
	/**
	 * Lado mayor máximo, en píxeles.
	 *
	 * @param int $size 1920.
	 */
	return (int) apply_filters( 'fcc_images_max_size', 1920 );
}

/**
 * Calidad de compresión de JPG y WebP.
 *
 * @param int    $quality   Calidad por defecto.
 * @param string $mime_type Tipo de la imagen que se guarda.
 * @return int
 */
function fcc_images_quality( $quality, $mime_type = '' ) {
	return in_array( $mime_type, array( 'image/webp', 'image/jpeg' ), true ) ? 82 : $quality;
}

add_filter( 'image_editor_output_format', 'fcc_images_output_format' );
add_filter( 'big_image_size_threshold', 'fcc_images_max_size' );
add_filter( 'wp_editor_set_quality', 'fcc_images_quality', 10, 2 );
