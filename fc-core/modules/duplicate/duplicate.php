<?php
/**
 * Módulo «Duplicar contenido»: enlace «Duplicar» en la lista de páginas,
 * entradas y tipos propios. Crea un borrador con el mismo contenido, campos
 * personalizados (ACF, Pencilino, Elementor…) y taxonomías, y abre su edición.
 *
 * Sustituye al snippet de WPCode «FC - [*] - Duplicar post / page».
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Metadatos que no se copian: los propios de la edición y las cachés que se
 * regeneran solas.
 *
 * @return string[]
 */
function fcc_duplicate_skip_meta() {
	/**
	 * Metadatos que no se copian al duplicar.
	 *
	 * @param string[] $keys Claves.
	 */
	return (array) apply_filters( 'fcc_duplicate_skip_meta', array( '_wp_old_slug', '_wp_old_date', '_edit_lock', '_edit_last', '_elementor_css', '_elementor_controls_usage', '_elementor_element_cache' ) );
}

/**
 * ¿Puede el usuario actual duplicar esta entrada?
 *
 * @param WP_Post $post Entrada.
 * @return bool
 */
function fcc_duplicate_can( $post ) {
	if ( ! $post instanceof WP_Post || 'attachment' === $post->post_type || 'trash' === $post->post_status ) {
		return false;
	}

	$type = get_post_type_object( $post->post_type );

	return $type && $type->show_ui && current_user_can( $type->cap->create_posts ) && current_user_can( 'edit_post', $post->ID );
}

/**
 * Enlace «Duplicar» en las acciones de la lista.
 *
 * @param array   $actions Acciones.
 * @param WP_Post $post    Entrada.
 * @return array
 */
function fcc_duplicate_row_action( $actions, $post ) {
	if ( ! fcc_duplicate_can( $post ) ) {
		return $actions;
	}

	$url = wp_nonce_url(
		add_query_arg(
			array(
				'action'  => 'fcc_duplicate_post',
				'post_id' => $post->ID,
			),
			admin_url( 'admin.php' )
		),
		'fcc_duplicate_post_' . $post->ID
	);

	$actions['fcc_duplicate'] = sprintf(
		'<a href="%s" aria-label="%s">%s</a>',
		esc_url( $url ),
		/* translators: %s: título. */
		esc_attr( sprintf( __( 'Duplicar «%s»', 'fc-core' ), get_the_title( $post ) ) ),
		esc_html__( 'Duplicar', 'fc-core' )
	);

	return $actions;
}

/**
 * Crea el duplicado y lleva a su edición.
 */
function fcc_duplicate_handle() {
	$post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;

	check_admin_referer( 'fcc_duplicate_post_' . $post_id );

	$post = get_post( $post_id );

	if ( ! fcc_duplicate_can( $post ) ) {
		wp_die( esc_html__( 'No puedes duplicar este contenido.', 'fc-core' ), 403 );
	}

	$new_id = wp_insert_post(
		wp_slash(
			array(
				'comment_status' => $post->comment_status,
				'ping_status'    => $post->ping_status,
				'menu_order'     => $post->menu_order,
				'post_author'    => get_current_user_id(),
				'post_content'   => $post->post_content,
				'post_excerpt'   => $post->post_excerpt,
				'post_parent'    => $post->post_parent,
				'post_password'  => $post->post_password,
				'post_status'    => 'draft',
				/* translators: %s: título original. */
				'post_title'     => sprintf( __( '%s (copia)', 'fc-core' ), $post->post_title ),
				'post_type'      => $post->post_type,
				'to_ping'        => $post->to_ping,
			)
		),
		true
	);

	if ( is_wp_error( $new_id ) ) {
		wp_die( esc_html( $new_id->get_error_message() ) );
	}

	// Taxonomías.
	foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
		$terms = wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) );

		if ( ! is_wp_error( $terms ) && $terms ) {
			wp_set_object_terms( $new_id, array_map( 'intval', $terms ), $taxonomy );
		}
	}

	// Metadatos. update/add_post_meta quitan una capa de barras: wp_slash la repone
	// (importante en _elementor_data y en cualquier JSON).
	$skip = fcc_duplicate_skip_meta();

	foreach ( (array) get_post_meta( $post->ID ) as $key => $values ) {
		if ( in_array( $key, $skip, true ) ) {
			continue;
		}

		delete_post_meta( $new_id, $key );

		foreach ( (array) $values as $value ) {
			$value = maybe_unserialize( $value );

			if ( '_elementor_page_settings' === $key && ! is_array( $value ) ) {
				$value = array();
			}

			add_post_meta( $new_id, $key, wp_slash( $value ) );
		}
	}

	/**
	 * Se ha duplicado una entrada.
	 *
	 * @param int     $new_id ID del duplicado.
	 * @param WP_Post $post   Original.
	 */
	do_action( 'fcc_duplicated_post', $new_id, $post );

	wp_safe_redirect( get_edit_post_link( $new_id, 'url' ) );
	exit;
}

add_filter( 'post_row_actions', 'fcc_duplicate_row_action', 10, 2 );
add_filter( 'page_row_actions', 'fcc_duplicate_row_action', 10, 2 );
add_action( 'admin_action_fcc_duplicate_post', 'fcc_duplicate_handle' );
