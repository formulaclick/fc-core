<?php
/**
 * Orden manual: ordenar arrastrando las filas de los listados del escritorio
 * los tipos de contenido y las taxonomías que se marquen en su ficha.
 *
 * Opción fcc_post_order:
 * - types: tipos de contenido que se ordenan a mano.
 * - taxonomies: taxonomías que se ordenan a mano.
 * - admin_only: true si el orden solo se usa en el escritorio (no en la web).
 *
 * El orden de los contenidos se guarda en el campo menu_order de WordPress
 * (el mismo «Orden» de las páginas) y el de los términos en el metadato
 * fcc_order. En la web solo se aplica a las consultas que no piden otro orden.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Metadato con el orden de los términos.
 */
const FCC_TERM_ORDER_META = 'fcc_order';

/**
 * Ajustes guardados, con sus valores por defecto.
 *
 * @return array{types: string[], taxonomies: string[], admin_only: bool}
 */
function fcc_post_order_settings() {
	$value = get_option( 'fcc_post_order', array() );
	$value = is_array( $value ) ? $value : array();

	return array(
		'types'      => isset( $value['types'] ) && is_array( $value['types'] ) ? array_values( array_map( 'strval', $value['types'] ) ) : array(),
		'taxonomies' => isset( $value['taxonomies'] ) && is_array( $value['taxonomies'] ) ? array_values( array_map( 'strval', $value['taxonomies'] ) ) : array(),
		'admin_only' => ! empty( $value['admin_only'] ),
	);
}

/**
 * Tipos de contenido que se pueden ordenar (los que tienen listado en el escritorio).
 *
 * @return array Clave => nombre visible.
 */
function fcc_post_order_post_types() {
	$out = array();

	foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $type ) {
		if ( 'attachment' === $type->name || 0 === strpos( $type->name, 'wp_' ) || 0 === strpos( $type->name, 'acf-' ) ) {
			continue;
		}

		$out[ $type->name ] = $type->labels->name;
	}

	return $out;
}

/**
 * Taxonomías que se pueden ordenar.
 *
 * @return array Clave => nombre visible.
 */
function fcc_post_order_taxonomies() {
	$out = array();

	foreach ( get_taxonomies( array( 'show_ui' => true ), 'objects' ) as $tax ) {
		if ( in_array( $tax->name, array( 'post_format', 'wp_theme', 'wp_template_part_area', 'wp_pattern_category' ), true ) ) {
			continue;
		}

		$out[ $tax->name ] = $tax->labels->name;
	}

	return $out;
}

/**
 * ¿Se ordena a mano este tipo de contenido?
 *
 * @param string $type Tipo.
 * @return bool
 */
function fcc_post_order_type_on( $type ) {
	return is_string( $type ) && in_array( $type, fcc_post_order_settings()['types'], true );
}

/**
 * ¿Se ordena a mano esta taxonomía?
 *
 * @param string $taxonomy Taxonomía.
 * @return bool
 */
function fcc_post_order_tax_on( $taxonomy ) {
	return is_string( $taxonomy ) && in_array( $taxonomy, fcc_post_order_settings()['taxonomies'], true );
}

/*
 * Contenidos.
 */

/**
 * Las consultas de un tipo ordenado a mano que no piden otro orden van por
 * menu_order. En la web, solo si no está marcado «Solo en el escritorio».
 *
 * @param WP_Query $query Consulta.
 */
function fcc_post_order_pre_get_posts( $query ) {
	$orderby = $query->get( 'orderby' );

	if ( ! empty( $orderby ) && 'menu_order' !== $orderby ) {
		return;
	}

	$type = $query->get( 'post_type' );

	if ( is_array( $type ) ) {
		$type = 1 === count( $type ) ? reset( $type ) : '';
	}

	if ( ( '' === $type || null === $type ) && ( $query->is_home() || $query->is_category() || $query->is_tag() || $query->is_author() || $query->is_date() ) && ! $query->is_singular() ) {
		$type = 'post';
	}

	if ( ! fcc_post_order_type_on( (string) $type ) ) {
		return;
	}

	if ( is_admin() && ! wp_doing_ajax() ) {
		// En el escritorio, solo el listado principal; los demás listados (enlaces, selectores) siguen igual.
		if ( ! $query->is_main_query() ) {
			return;
		}
	} elseif ( fcc_post_order_settings()['admin_only'] ) {
		return;
	}

	$query->set(
		'orderby',
		array(
			'menu_order' => 'ASC',
			'date'       => 'DESC',
		)
	);
	$query->set( 'order', '' );
}

/**
 * Siguiente y anterior de una entrada, según el orden manual.
 *
 * @param string $where Condición.
 * @param bool   $in_same_term Mismo término.
 * @param array  $excluded_terms Excluidos.
 * @param string $taxonomy Taxonomía.
 * @param object $post Entrada.
 * @return string
 */
function fcc_post_order_adjacent_where( $where, $in_same_term, $excluded_terms, $taxonomy, $post ) {
	if ( ! $post || ! fcc_post_order_type_on( $post->post_type ) || fcc_post_order_settings()['admin_only'] ) {
		return $where;
	}

	global $wpdb;

	$order = 'get_previous_post_where' === current_filter()
		? $wpdb->prepare( 'p.menu_order < %d', (int) $post->menu_order )
		: $wpdb->prepare( 'p.menu_order > %d', (int) $post->menu_order );
	$where = preg_replace( '/p\.post_date\s*[<>]\s*\'[^\']*\'/', $order, $where );

	return $where;
}

/**
 * Orden para siguiente y anterior.
 *
 * @param string $sort Orden.
 * @param object $post Entrada.
 * @return string
 */
function fcc_post_order_adjacent_sort( $sort, $post ) {
	if ( ! $post || ! fcc_post_order_type_on( $post->post_type ) || fcc_post_order_settings()['admin_only'] ) {
		return $sort;
	}

	return 'get_previous_post_sort' === current_filter() ? 'ORDER BY p.menu_order DESC LIMIT 1' : 'ORDER BY p.menu_order ASC LIMIT 1';
}

/*
 * Términos.
 */

/**
 * Los términos de una taxonomía ordenada a mano van, de serie, por su orden.
 *
 * @param array    $defaults   Argumentos por defecto.
 * @param string[] $taxonomies Taxonomías.
 * @return array
 */
function fcc_post_order_terms_defaults( $defaults, $taxonomies ) {
	$taxonomies = array_filter( (array) $taxonomies );

	if ( ! $taxonomies || ( ! is_admin() && fcc_post_order_settings()['admin_only'] ) ) {
		return $defaults;
	}

	foreach ( $taxonomies as $tax ) {
		if ( ! fcc_post_order_tax_on( $tax ) ) {
			return $defaults;
		}
	}

	$defaults['orderby'] = 'fcc_order';

	return $defaults;
}

/**
 * Aplica el orden manual a la consulta de términos (los que no tienen orden van al final, por nombre).
 *
 * @param array    $clauses    Partes de la consulta.
 * @param string[] $taxonomies Taxonomías.
 * @param array    $args       Argumentos.
 * @return array
 */
function fcc_post_order_terms_clauses( $clauses, $taxonomies, $args ) {
	if ( empty( $args['orderby'] ) || 'fcc_order' !== $args['orderby'] || '' === $clauses['orderby'] ) {
		return $clauses;
	}

	global $wpdb;

	$clauses['join']   .= $wpdb->prepare( " LEFT JOIN {$wpdb->termmeta} AS fcco ON ( fcco.term_id = t.term_id AND fcco.meta_key = %s )", FCC_TERM_ORDER_META );
	$clauses['orderby'] = 'ORDER BY ( fcco.meta_value IS NULL ), CAST( fcco.meta_value AS SIGNED ), t.name';
	$clauses['order']   = 'ASC';

	return $clauses;
}

/*
 * Arrastrar y soltar en el escritorio.
 */

/**
 * ¿Es la pantalla un listado que se puede ordenar? Solo con el orden de serie y sin búsqueda.
 *
 * @return array{0: string, 1: string} array( 'post'|'term', tipo o taxonomía ), o vacíos.
 */
function fcc_post_order_screen() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- solo se lee la vista.
	if ( ! $screen || ! empty( $_GET['orderby'] ) || ! empty( $_GET['s'] ) ) {
		return array( '', '' );
	}

	if ( 'edit' === $screen->base && fcc_post_order_type_on( $screen->post_type ) ) {
		$status = isset( $_GET['post_status'] ) ? sanitize_key( wp_unslash( $_GET['post_status'] ) ) : '';

		if ( 'trash' !== $status ) {
			return array( 'post', $screen->post_type );
		}
	}

	if ( 'edit-tags' === $screen->base && fcc_post_order_tax_on( $screen->taxonomy ) ) {
		return array( 'term', $screen->taxonomy );
	}
	// phpcs:enable

	return array( '', '' );
}

/**
 * Carga el arrastrar y soltar en los listados ordenables.
 */
function fcc_post_order_assets() {
	list( $kind, $name ) = fcc_post_order_screen();

	if ( '' === $kind ) {
		return;
	}

	wp_enqueue_script( 'jquery-ui-sortable' );

	$data = array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'fcc_post_order' ),
		'kind'  => $kind,
		'name'  => $name,
		'saved' => __( 'Orden guardado.', 'fc-core' ),
		'error' => __( 'No se ha podido guardar el orden. Recarga la página y prueba otra vez.', 'fc-core' ),
	);

	wp_add_inline_script( 'jquery-ui-sortable', 'window.fccPostOrder=' . wp_json_encode( $data ) . ';' . fcc_post_order_js(), 'after' );
	wp_add_inline_style( 'common', fcc_post_order_css() );
}

/**
 * JavaScript del arrastrar y soltar.
 *
 * @return string
 */
function fcc_post_order_js() {
	return <<<'JS'
jQuery(function($){
	var cfg=window.fccPostOrder,$list=$('#the-list');
	if(!$list.length||$list.find('tr.no-items').length){return;}
	var $msg=$('<div class="fcc-order-msg" role="status" aria-live="polite"></div>').insertBefore($list.closest('table'));
	$list.addClass('fcc-order-list').sortable({
		items:'> tr',axis:'y',cursor:'move',distance:4,opacity:.9,containment:'parent',tolerance:'pointer',
		cancel:'input,textarea,button,select,option,a,.row-actions,.inline-edit-row',
		helper:function(e,tr){var $o=tr.children(),$h=tr.clone();$h.children().each(function(i){$(this).width($o.eq(i).outerWidth());});return $h;},
		start:function(e,ui){ui.placeholder.height(ui.item.height());},
		update:function(){
			var ids=$list.children('tr').map(function(){var m=(this.id||'').match(/-(\d+)$/);return m?m[1]:null;}).get();
			$list.sortable('disable');
			$.post(cfg.ajax,{action:'fcc_post_order_save',_wpnonce:cfg.nonce,kind:cfg.kind,name:cfg.name,ids:ids})
				.done(function(r){$msg.text(r&&r.success?cfg.saved:cfg.error).toggleClass('is-error',!(r&&r.success));})
				.fail(function(){$msg.text(cfg.error).addClass('is-error');})
				.always(function(){$list.sortable('enable');setTimeout(function(){if(!$msg.hasClass('is-error')){$msg.text('');}},2500);});
		}
	});
});
JS;
}

/**
 * Estilo del arrastrar y soltar.
 *
 * @return string
 */
function fcc_post_order_css() {
	return '.fcc-order-list>tr{cursor:move}.fcc-order-list>tr.ui-sortable-helper{background:#fff;box-shadow:0 4px 14px rgba(0,0,0,.15)}.fcc-order-list>tr.ui-sortable-placeholder{visibility:visible!important;background:#f0f6fc;outline:1px dashed #2271b1}.fcc-order-msg{min-height:20px;margin:4px 0;color:#00a32a;font-weight:600}.fcc-order-msg.is-error{color:#d63638}';
}

/**
 * Aviso de ayuda arriba del listado.
 */
function fcc_post_order_help_notice() {
	list( $kind ) = fcc_post_order_screen();

	if ( '' !== $kind ) {
		echo '<div class="notice notice-info inline"><p>' . esc_html__( 'Orden manual: arrastra las filas para cambiar el orden. Se guarda solo.', 'fc-core' ) . '</p></div>';
	}
}

/**
 * Guarda el orden de la página arrastrada. Los demás elementos conservan su sitio:
 * las posiciones que ocupaban los de la página se reparten en el orden nuevo.
 */
function fcc_post_order_ajax_save() {
	check_ajax_referer( 'fcc_post_order' );

	$kind = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
	$name = isset( $_POST['name'] ) ? sanitize_key( wp_unslash( $_POST['name'] ) ) : '';
	$ids  = isset( $_POST['ids'] ) ? array_values( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) ) ) : array();

	if ( ! $ids ) {
		wp_send_json_error( null, 400 );
	}

	if ( 'post' === $kind && fcc_post_order_type_on( $name ) ) {
		$type = get_post_type_object( $name );

		if ( ! $type || ! current_user_can( $type->cap->edit_others_posts ) ) {
			wp_send_json_error( null, 403 );
		}

		fcc_post_order_save_posts( $name, $ids );
		wp_send_json_success();
	}

	if ( 'term' === $kind && fcc_post_order_tax_on( $name ) ) {
		$tax = get_taxonomy( $name );

		if ( ! $tax || ! current_user_can( $tax->cap->manage_terms ) ) {
			wp_send_json_error( null, 403 );
		}

		fcc_post_order_save_terms( $name, $ids );
		wp_send_json_success();
	}

	wp_send_json_error( null, 400 );
}

/**
 * Coloca los IDs de la página en el orden completo.
 *
 * @param int[] $all Orden completo actual.
 * @param int[] $ids Orden nuevo de la página.
 * @return int[] Orden completo nuevo.
 */
function fcc_post_order_merge( $all, $ids ) {
	$ids   = array_values( array_intersect( $ids, $all ) );
	$slots = array_keys( array_intersect( $all, $ids ) );

	foreach ( $slots as $i => $slot ) {
		$all[ $slot ] = $ids[ $i ];
	}

	return $all;
}

/**
 * Guarda el orden de los contenidos (menu_order).
 *
 * @param string $type Tipo.
 * @param int[]  $ids  Orden nuevo de la página.
 */
function fcc_post_order_save_posts( $type, $ids ) {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- lectura de todo el orden de un tipo, sin caché posible.
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, menu_order FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ( 'auto-draft', 'trash', 'inherit' ) ORDER BY menu_order ASC, post_date DESC, ID DESC", $type ) );
	$old  = wp_list_pluck( $rows, 'menu_order', 'ID' );
	$all  = fcc_post_order_merge( array_map( 'intval', array_keys( $old ) ), $ids );

	foreach ( $all as $pos => $id ) {
		if ( (int) $old[ $id ] !== $pos + 1 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- solo el campo de orden; la caché se limpia abajo.
			$wpdb->update( $wpdb->posts, array( 'menu_order' => $pos + 1 ), array( 'ID' => $id ) );
			clean_post_cache( $id );
		}
	}

	/**
	 * Se ha guardado el orden manual de un tipo de contenido.
	 *
	 * @param string $type Tipo.
	 * @param int[]  $all  IDs en el orden nuevo.
	 */
	do_action( 'fcc_post_order_saved', $type, $all );
}

/**
 * Guarda el orden de los términos (metadato fcc_order).
 *
 * @param string $taxonomy Taxonomía.
 * @param int[]  $ids      Orden nuevo de la página.
 */
function fcc_post_order_save_terms( $taxonomy, $ids ) {
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'orderby'    => 'fcc_order',
			'fields'     => 'ids',
		)
	);

	if ( is_wp_error( $terms ) ) {
		return;
	}

	$all = fcc_post_order_merge( array_map( 'intval', $terms ), $ids );

	foreach ( $all as $pos => $id ) {
		if ( (int) get_term_meta( $id, FCC_TERM_ORDER_META, true ) !== $pos + 1 || '' === get_term_meta( $id, FCC_TERM_ORDER_META, true ) ) {
			update_term_meta( $id, FCC_TERM_ORDER_META, $pos + 1 );
		}
	}

	clean_taxonomy_cache( $taxonomy );

	/** This action is documented in modules/post-order/post-order.php */
	do_action( 'fcc_post_order_saved', $taxonomy, $all );
}

/**
 * Un término nuevo va al final.
 *
 * @param int    $term_id  Término.
 * @param int    $tt_id    Relación.
 * @param string $taxonomy Taxonomía.
 */
function fcc_post_order_new_term( $term_id, $tt_id, $taxonomy ) {
	if ( ! fcc_post_order_tax_on( $taxonomy ) ) {
		return;
	}

	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- máximo del orden actual.
	$max = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX( CAST( tm.meta_value AS SIGNED ) ) FROM {$wpdb->termmeta} tm INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id WHERE tm.meta_key = %s AND tt.taxonomy = %s", FCC_TERM_ORDER_META, $taxonomy ) );

	if ( $max > 0 ) {
		update_term_meta( $term_id, FCC_TERM_ORDER_META, $max + 1 );
	}
}

/**
 * Línea de estado.
 *
 * @return string
 */
function fcc_post_order_status() {
	$settings = fcc_post_order_settings();
	$names    = array_merge(
		array_values( array_intersect_key( fcc_post_order_post_types(), array_flip( $settings['types'] ) ) ),
		array_values( array_intersect_key( fcc_post_order_taxonomies(), array_flip( $settings['taxonomies'] ) ) )
	);

	if ( ! $names ) {
		return __( 'No hay nada marcado: elige en la ficha qué se ordena a mano.', 'fc-core' );
	}

	/* translators: %s: lista de tipos y taxonomías. */
	$out = sprintf( __( 'Orden manual en: %s.', 'fc-core' ), implode( ', ', $names ) );

	return $settings['admin_only'] ? $out . ' ' . __( 'Solo en el escritorio.', 'fc-core' ) : $out;
}

/**
 * Aviso si hay otro plugin de orden.
 *
 * @return string
 */
function fcc_post_order_alert() {
	if ( class_exists( 'SCPO_Engine', false ) || function_exists( 'scporder_doing_ajax' ) || class_exists( 'CPTO', false ) || class_exists( 'Intuitive_Custom_Post_Order', false ) || ( class_exists( 'MK_Admin_Menu', false ) && get_option( 'mk_ame_order' ) ) ) {
		return esc_html__( 'Hay otro plugin que también ordena contenidos (Simple Custom Post Order, Post Types Order, Intuitive Custom Post Order o el orden de Adminino): desactiva su orden, este módulo lo sustituye.', 'fc-core' );
	}

	return '';
}

/*
 * Pestaña «Orden manual».
 */

/**
 * Pestaña.
 *
 * @param array $tabs Pestañas.
 * @return array
 */
function fcc_post_order_settings_tab( $tabs ) {
	$tabs['orden'] = __( 'Orden manual', 'fc-core' );

	return $tabs;
}

/**
 * Limpia los ajustes.
 *
 * @param mixed $value Datos del formulario.
 * @return array
 */
function fcc_post_order_sanitize( $value ) {
	$value = is_array( $value ) ? $value : array();
	$types = isset( $value['types'] ) && is_array( $value['types'] ) ? array_map( 'sanitize_key', $value['types'] ) : array();
	$taxes = isset( $value['taxonomies'] ) && is_array( $value['taxonomies'] ) ? array_map( 'sanitize_key', $value['taxonomies'] ) : array();

	return array(
		'types'      => array_values( array_intersect( $types, array_keys( fcc_post_order_post_types() ) ) ),
		'taxonomies' => array_values( array_intersect( $taxes, array_keys( fcc_post_order_taxonomies() ) ) ),
		'admin_only' => ! empty( $value['admin_only'] ),
	);
}

/**
 * Registra los ajustes.
 */
function fcc_post_order_register_settings() {
	$page = fcc_settings_page( 'orden' );

	register_setting(
		$page,
		'fcc_post_order',
		array(
			'type'              => 'array',
			'default'           => array(),
			'sanitize_callback' => 'fcc_post_order_sanitize',
		)
	);

	add_settings_section( 'fcc_post_order', __( 'Qué se ordena a mano', 'fc-core' ), 'fcc_post_order_section_intro', $page );
	add_settings_field( 'fcc_post_order_types', __( 'Tipos de contenido', 'fc-core' ), 'fcc_post_order_field_types', $page, 'fcc_post_order' );
	add_settings_field( 'fcc_post_order_taxonomies', __( 'Taxonomías', 'fc-core' ), 'fcc_post_order_field_taxonomies', $page, 'fcc_post_order' );
	add_settings_field( 'fcc_post_order_admin_only', __( 'En la web', 'fc-core' ), 'fcc_post_order_field_admin_only', $page, 'fcc_post_order' );
}

/**
 * Introducción de la sección.
 */
function fcc_post_order_section_intro() {
	echo '<p>' . esc_html__( 'En el listado de cada tipo o taxonomía marcada, arrastra las filas para ordenarlas. Si el listado está ordenado por otra columna o tiene una búsqueda, no se puede arrastrar.', 'fc-core' ) . '</p>';
}

/**
 * Lista de casillas.
 *
 * @param string $field   Campo de la opción.
 * @param array  $choices Clave => nombre.
 * @param array  $checked Marcadas.
 */
function fcc_post_order_checkboxes( $field, $choices, $checked ) {
	echo '<fieldset><input type="hidden" name="fcc_post_order[' . esc_attr( $field ) . '][]" value="">';

	foreach ( $choices as $name => $label ) {
		printf(
			'<p><label><input type="checkbox" name="fcc_post_order[%1$s][]" value="%2$s" %3$s> %4$s <code>%2$s</code></label></p>',
			esc_attr( $field ),
			esc_attr( $name ),
			checked( in_array( $name, $checked, true ), true, false ),
			esc_html( $label )
		);
	}

	echo '</fieldset>';
}

/**
 * Campo: tipos.
 */
function fcc_post_order_field_types() {
	fcc_post_order_checkboxes( 'types', fcc_post_order_post_types(), fcc_post_order_settings()['types'] );
}

/**
 * Campo: taxonomías.
 */
function fcc_post_order_field_taxonomies() {
	fcc_post_order_checkboxes( 'taxonomies', fcc_post_order_taxonomies(), fcc_post_order_settings()['taxonomies'] );
}

/**
 * Campo: solo en el escritorio.
 */
function fcc_post_order_field_admin_only() {
	?>
	<label>
		<input type="checkbox" name="fcc_post_order[admin_only]" value="1" <?php checked( fcc_post_order_settings()['admin_only'] ); ?>>
		<?php esc_html_e( 'Solo en el escritorio: la web sigue con su orden de siempre', 'fc-core' ); ?>
	</label>
	<p class="description"><?php esc_html_e( 'Sin marcar, la web usa este orden en los listados que no piden otro (archivos, bucles sin «orderby», listas de categorías…).', 'fc-core' ); ?></p>
	<?php
}

if ( fcc_module_active( 'post-order' ) ) {
	add_action( 'pre_get_posts', 'fcc_post_order_pre_get_posts' );
	add_filter( 'get_previous_post_where', 'fcc_post_order_adjacent_where', 10, 5 );
	add_filter( 'get_next_post_where', 'fcc_post_order_adjacent_where', 10, 5 );
	add_filter( 'get_previous_post_sort', 'fcc_post_order_adjacent_sort', 10, 2 );
	add_filter( 'get_next_post_sort', 'fcc_post_order_adjacent_sort', 10, 2 );
	add_filter( 'get_terms_defaults', 'fcc_post_order_terms_defaults', 10, 2 );
	add_filter( 'terms_clauses', 'fcc_post_order_terms_clauses', 10, 3 );
	add_action( 'created_term', 'fcc_post_order_new_term', 10, 3 );
	add_action( 'admin_enqueue_scripts', 'fcc_post_order_assets' );
	add_action( 'admin_notices', 'fcc_post_order_help_notice' );
	add_action( 'wp_ajax_fcc_post_order_save', 'fcc_post_order_ajax_save' );
	add_filter( 'fcc_settings_tabs', 'fcc_post_order_settings_tab', 8 );
	add_action( 'fcc_register_settings', 'fcc_post_order_register_settings' );
}
