<?php
/**
 * Módulos «Nombres de archivo limpios» (clean-filenames) y «Nombre del
 * contenido delante del archivo» (clean-filenames-context).
 *
 * Al subir un archivo (biblioteca, ACF, API REST, MCP, importadores…), el
 * nombre pasa a minúsculas, sin tildes ni símbolos y con guiones:
 * «Foto Terraza_Ñandú (1).JPG» → «foto-terraza-nandu-1.jpg». Se conserva el
 * nombre original y no se añade marca de tiempo (WordPress ya añade -1, -2…
 * si el nombre está ocupado), así que los importadores que buscan imágenes
 * por nombre siguen encontrándolas. No toca títulos ni archivos ya subidos.
 *
 * Con el segundo módulo, delante va el contexto de la subida: el tipo y el
 * slug del contenido («post-mi-entrada-foto.jpg»), la taxonomía y el término
 * si se sube desde su pantalla, y el nombre del campo de ACF.
 *
 * Sustituye al snippet de WPCode de renombrado de subidas (fc_upload_rename_prefilter).
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Texto limpio para un nombre de archivo.
 *
 * @param string $text Texto.
 * @return string Puede quedar vacío.
 */
function fcc_clean_filename_text( $text ) {
	$text = remove_accents( rawurldecode( (string) $text ) );
	$text = str_replace( array( ' ', '_' ), '-', $text );
	$text = preg_replace( '/[^A-Za-z0-9\-.]/', '', $text );
	$text = preg_replace( '/-+/', '-', $text );
	$text = preg_replace( '/\.+/', '.', $text );

	return strtolower( trim( $text, '-.' ) );
}

/**
 * Contexto de la subida, para ponerlo delante del nombre.
 *
 * @return string
 */
function fcc_clean_filename_context() {
	// phpcs:disable WordPress.Security.NonceVerification -- la subida ya ha comprobado su nonce; aquí solo se lee el contexto.
	$parts = array();

	/**
	 * Tipos de contenido que no ponen su nombre delante del archivo.
	 *
	 * @param string[] $types Tipos.
	 */
	$ignore = (array) apply_filters( 'fcc_clean_filenames_ignore_types', array( 'page', 'attachment', 'elementor_library', 'elementor_font', 'wp_block', 'wp_template', 'wp_template_part' ) );

	if ( isset( $_REQUEST['post_id'] ) && is_numeric( $_REQUEST['post_id'] ) ) {
		$post = get_post( (int) $_REQUEST['post_id'] );

		if ( $post && 'auto-draft' !== $post->post_status && ! in_array( $post->post_type, $ignore, true ) ) {
			$parts[] = $post->post_type;
			$parts[] = $post->post_name ? $post->post_name : sanitize_title( $post->post_title );
		}
	}

	if ( ! $parts ) {
		$ref = wp_get_referer();
		$q   = array();

		if ( $ref ) {
			wp_parse_str( (string) wp_parse_url( $ref, PHP_URL_QUERY ), $q );
		}

		if ( ! empty( $q['taxonomy'] ) && ! empty( $q['tag_ID'] ) ) {
			$term = get_term( (int) $q['tag_ID'], sanitize_key( $q['taxonomy'] ) );

			if ( $term && ! is_wp_error( $term ) ) {
				$parts[] = $term->taxonomy;
				$parts[] = $term->slug;
			}
		}
	}

	if ( ! empty( $_REQUEST['_acfuploader'] ) && function_exists( 'acf_get_field' ) ) {
		$field = acf_get_field( sanitize_text_field( wp_unslash( $_REQUEST['_acfuploader'] ) ) );

		if ( $field && ! empty( $field['name'] ) ) {
			$parts[] = preg_replace( '/^acf_/', '', $field['name'] );
		}
	}
	// phpcs:enable

	return fcc_clean_filename_text( implode( '-', $parts ) );
}

/**
 * Limpia el nombre del archivo que se sube.
 *
 * @param array $file Datos del archivo (name, type, tmp_name, error, size).
 * @return array
 */
function fcc_clean_filename_prefilter( $file ) {
	if ( empty( $file['name'] ) || ! empty( $file['error'] ) ) {
		return $file;
	}

	$info = pathinfo( (string) $file['name'] );
	$ext  = isset( $info['extension'] ) ? strtolower( preg_replace( '/[^A-Za-z0-9]/', '', $info['extension'] ) ) : '';
	$base = fcc_clean_filename_text( isset( $info['filename'] ) ? $info['filename'] : '' );

	if ( fcc_module_active( 'clean-filenames-context' ) ) {
		$context = fcc_clean_filename_context();

		if ( '' !== $context && 0 !== strpos( $base, $context ) ) {
			$base = '' === $base ? $context : $context . '-' . $base;
		}
	}

	$base = trim( substr( '' === $base ? 'archivo' : $base, 0, 120 ), '-.' );

	/**
	 * Nombre limpio del archivo, sin extensión.
	 *
	 * @param string $base Nombre.
	 * @param array  $file Datos del archivo.
	 */
	$base = (string) apply_filters( 'fcc_clean_filename', $base, $file );

	$file['name'] = $base . ( '' !== $ext ? '.' . $ext : '' );

	return $file;
}

if ( fcc_module_active( 'clean-filenames' ) ) {
	add_filter( 'wp_handle_upload_prefilter', 'fcc_clean_filename_prefilter' );
	add_filter( 'wp_handle_sideload_prefilter', 'fcc_clean_filename_prefilter' );
}
