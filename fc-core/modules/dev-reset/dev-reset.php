<?php
/**
 * Módulo «Reset para importaciones» (solo para la web de importaciones): deja
 * la web limpia para importar otro diseño, con los plugins y las páginas de la
 * receta y el tema FC Base recién instalado.
 *
 * Funciona junto con «Snapshots»: antes de tocar nada guarda un snapshot
 * («Antes del reset») para poder deshacerlo. Sin Snapshots encendido no se puede
 * lanzar.
 *
 * La receta (FC Core > Reset) dice qué se conserva:
 * - Plugins activos. El resto se desactiva (no se borra). FC Core y Novamira
 *   se quedan siempre.
 * - Páginas. Por defecto, la portada, la Política de privacidad y la Guía de
 *   marca (brand-guide). Se conservan con su contenido; se les quitan los datos
 *   extra (SEO, campos…) salvo la plantilla.
 * - Snippets de WPCode.
 *
 * El reset borra todo lo demás:
 * - Entradas, páginas, CPT, revisiones, adjuntos (y sus archivos), elementos de
 *   menú que no apunten a páginas conservadas, grupos y tipos de ACF.
 * - Términos de las taxonomías de contenido (no los de menús ni de WPCode).
 * - Comentarios, formularios y entradas de Gravity Forms, valores de las
 *   páginas de opciones de ACF.
 * - Los textos e imágenes guardados con Pencilino (pencil_values), su registro
 *   de campos, sus comentarios y su actividad: si no, un ID repetido en la web
 *   siguiente enseñaría el texto de la anterior.
 * - Los temas: instala FC Base desde la copia que lleva FC Core
 *   (templates/fc-base/), lo activa y borra los demás.
 * - Las carpetas de año de uploads.
 *
 * Al acabar deja la guía de marca como la quiere Pencilino: página privada con
 * el slug brand-guide (la crea si no existe).
 *
 * No toca usuarios, ajustes generales, enlaces permanentes, licencias,
 * Novamira (archivos, tablas y opciones) ni FC Core.
 *
 * Solo se puede lanzar si la web pide a los buscadores que no la indexen
 * (Ajustes > Lectura), escribiendo RESET para confirmar.
 *
 * Se usa desde FC Core > Reset o con WP-CLI: wp fcc reset --confirmar=RESET.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tema que se instala, carpeta dentro de templates/.
 */
const FC_CORE_RESET_THEME = 'fc-base';

/**
 * Elementos que se borran en cada paso.
 */
const FC_CORE_RESET_BATCH = 100;

/**
 * Plugins que nunca se desactivan.
 *
 * @param string $file Archivo del plugin (carpeta/archivo.php).
 * @return bool
 */
function fcc_reset_locked_plugin( $file ) {
	$dir = strtok( $file, '/' );

	return plugin_basename( FC_CORE_FILE ) === $file || false !== strpos( $dir, 'novamira' );
}

/**
 * Tipos de contenido que el reset no borra (o trata aparte).
 *
 * @param string $type Tipo.
 * @return bool
 */
function fcc_reset_keep_type( $type ) {
	return false !== strpos( $type, 'novamira' ) || in_array( $type, array( 'nav_menu_item', 'page', 'wpcode' ), true );
}

/**
 * Taxonomías cuyos términos se conservan.
 *
 * @param string $taxonomy Taxonomía.
 * @return bool
 */
function fcc_reset_keep_taxonomy( $taxonomy ) {
	return 0 === strpos( $taxonomy, 'wpcode' )
		|| false !== strpos( $taxonomy, 'novamira' )
		|| in_array( $taxonomy, array( 'nav_menu', 'link_category', 'post_format', 'wp_theme', 'wp_template_part_area', 'wp_pattern_category' ), true );
}

/**
 * Receta guardada.
 *
 * @return array|null plugins, pages y snippets; null si aún no se ha guardado.
 */
function fcc_reset_recipe() {
	$recipe = get_option( 'fcc_reset_recipe', null );

	if ( ! is_array( $recipe ) ) {
		return null;
	}

	return array(
		'plugins'  => array_values( array_map( 'strval', isset( $recipe['plugins'] ) ? (array) $recipe['plugins'] : array() ) ),
		'pages'    => array_values( array_map( 'intval', isset( $recipe['pages'] ) ? (array) $recipe['pages'] : array() ) ),
		'snippets' => array_values( array_map( 'intval', isset( $recipe['snippets'] ) ? (array) $recipe['snippets'] : array() ) ),
	);
}

/**
 * Receta propuesta mientras no se guarda una: los plugins activos, la portada,
 * la privacidad y la guía de marca, y todos los snippets.
 *
 * @return array
 */
function fcc_reset_default_recipe() {
	$pages = array( (int) get_option( 'page_on_front' ), (int) get_option( 'wp_page_for_privacy_policy' ) );
	$guide = get_page_by_path( 'brand-guide' );

	if ( $guide ) {
		$pages[] = (int) $guide->ID;
	}

	// La guía de marca también se reconoce por su plantilla.
	foreach ( get_pages( array( 'post_status' => array( 'publish', 'private', 'draft' ), 'meta_key' => '_wp_page_template', 'meta_value' => 'page-brand-guide.php' ) ) as $page ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		$pages[] = (int) $page->ID;
	}

	return array(
		'plugins'  => array_values( (array) get_option( 'active_plugins', array() ) ),
		'pages'    => array_values( array_unique( array_filter( $pages ) ) ),
		'snippets' => array_map( 'intval', wp_list_pluck( fcc_reset_snippets(), 'ID' ) ),
	);
}

/**
 * Snippets de WPCode.
 *
 * @return WP_Post[]
 */
function fcc_reset_snippets() {
	return get_posts(
		array(
			'post_type'      => 'wpcode',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
}

/**
 * Motivo por el que no se puede lanzar el reset, o ''.
 *
 * @return string
 */
function fcc_reset_blocker() {
	if ( '0' !== (string) get_option( 'blog_public' ) ) {
		return __( 'La web se puede indexar. El reset solo funciona en webs de pruebas: marca «Pedir a los motores de búsqueda que no indexen este sitio» en Ajustes > Lectura.', 'fc-core' );
	}

	if ( ! function_exists( 'fcc_snapshot_job_create' ) ) {
		return __( 'Enciende el módulo «Snapshots»: el reset guarda uno antes de empezar para poder deshacerlo.', 'fc-core' );
	}

	if ( ! is_dir( fcc_reset_theme_source() ) ) {
		return __( 'Falta la copia de FC Base dentro de FC Core: reinstala el plugin.', 'fc-core' );
	}

	if ( null === fcc_reset_recipe() ) {
		return __( 'Guarda la receta (qué plugins, páginas y snippets se conservan) antes del primer reset.', 'fc-core' );
	}

	return '';
}

/**
 * Carpeta de FC Base dentro del plugin.
 *
 * @return string
 */
function fcc_reset_theme_source() {
	return FC_CORE_DIR . 'templates/' . FC_CORE_RESET_THEME;
}

/**
 * Borra una carpeta entera.
 *
 * @param string $dir Carpeta.
 */
function fcc_reset_rmdir( $dir ) {
	if ( ! is_dir( $dir ) || is_link( $dir ) ) {
		if ( file_exists( $dir ) || is_link( $dir ) ) {
			wp_delete_file( $dir );
		}
		return;
	}

	$items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );

	foreach ( $items as $item ) {
		if ( $item->isDir() && ! $item->isLink() ) {
			rmdir( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		} else {
			wp_delete_file( $item->getPathname() );
		}
	}

	rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
}

/**
 * Copia una carpeta.
 *
 * @param string $src Origen.
 * @param string $dst Destino.
 * @return bool
 */
function fcc_reset_copy( $src, $dst ) {
	if ( is_file( $src ) ) {
		return copy( $src, $dst );
	}

	if ( ! wp_mkdir_p( $dst ) ) {
		return false;
	}

	foreach ( (array) scandir( $src ) as $name ) {
		if ( '.' !== $name && '..' !== $name && ! fcc_reset_copy( $src . '/' . $name, $dst . '/' . $name ) ) {
			return false;
		}
	}

	return true;
}

/**
 * Prepara el trabajo.
 *
 * @param string $confirm La palabra RESET, como confirmación.
 * @return array|WP_Error
 */
function fcc_reset_job_create( $confirm ) {
	$blocker = fcc_reset_blocker();

	if ( '' !== $blocker ) {
		return new WP_Error( 'fcc_reset_blocked', $blocker );
	}

	if ( 'RESET' !== trim( (string) $confirm ) ) {
		return new WP_Error( 'fcc_reset_confirm', 'Para confirmar hay que escribir RESET, en mayúsculas.' );
	}

	$snap = fcc_snapshot_job_create( 'save', array( 'name' => sprintf( 'Antes del reset (%s)', wp_date( 'd/m/Y H:i' ) ) ) );

	if ( is_wp_error( $snap ) ) {
		return new WP_Error( 'fcc_reset_snapshot', $snap->get_error_message() . ' ' . __( 'El reset guarda un snapshot antes de empezar.', 'fc-core' ) );
	}

	return array(
		'type'    => 'reset',
		'id'      => 'reset',
		'name'    => 'Reset',
		'started' => microtime( true ),
		'pos'     => 0,
		'cursor'  => 0,
		'user'    => wp_get_current_user()->user_login,
		'recipe'  => fcc_reset_recipe(),
		'snap'    => $snap,
		'counts'  => array(),
		// El contenido se borra antes de desactivar plugins: hace falta, por ejemplo,
		// Gravity Forms activo para borrar sus formularios.
		'steps'   => array( 'snapshot', 'posts', 'pages', 'terms', 'comments', 'forms', 'pencilino', 'uploads', 'plugins', 'theme', 'finish' ),
	);
}

/**
 * Qué se hace en un paso (para la pantalla).
 *
 * @param string $step Paso.
 * @param array  $job  Trabajo.
 * @return string
 */
function fcc_reset_step_label( $step, $job = array() ) {
	if ( 'snapshot' === $step && ! empty( $job['snap']['steps'] ) && function_exists( 'fcc_snapshot_step_label' ) ) {
		$snap = $job['snap'];
		$pos  = min( $snap['pos'], count( $snap['steps'] ) - 1 );

		/* translators: %s: qué se guarda. */
		return sprintf( __( 'snapshot previo, %s', 'fc-core' ), fcc_snapshot_step_label( $snap['steps'][ $pos ], $snap ) );
	}

	$labels = array(
		'snapshot'  => __( 'snapshot previo', 'fc-core' ),
		'plugins'   => __( 'desactivando los plugins que no están en la receta', 'fc-core' ),
		'theme'     => __( 'instalando FC Base y borrando los demás temas', 'fc-core' ),
		'posts'     => __( 'borrando contenido, imágenes y menús', 'fc-core' ),
		'pages'     => __( 'limpiando las páginas que se conservan', 'fc-core' ),
		'terms'     => __( 'borrando categorías, etiquetas y taxonomías', 'fc-core' ),
		'comments'  => __( 'borrando comentarios', 'fc-core' ),
		'forms'     => __( 'borrando formularios y opciones de ACF', 'fc-core' ),
		'pencilino' => __( 'vaciando los textos guardados con Pencilino', 'fc-core' ),
		'uploads'   => __( 'borrando archivos subidos', 'fc-core' ),
		'finish'    => __( 'terminando', 'fc-core' ),
	);

	return isset( $labels[ $step ] ) ? $labels[ $step ] : $step;
}

/**
 * Suma a los contadores del resumen.
 *
 * @param array  $job Trabajo.
 * @param string $key Qué.
 * @param int    $n   Cuántos.
 */
function fcc_reset_count( &$job, $key, $n ) {
	$job['counts'][ $key ] = ( isset( $job['counts'][ $key ] ) ? $job['counts'][ $key ] : 0 ) + (int) $n;
}

/**
 * Hace un paso.
 *
 * @param array  $job    Trabajo (se actualiza).
 * @param string $step   Paso.
 * @param float  $budget Segundos para el snapshot previo.
 * @return true|string|WP_Error True, 'more' (seguir en el mismo paso) o error.
 */
function fcc_reset_step_run( &$job, $step, $budget = 4 ) {
	global $wpdb;

	$recipe = $job['recipe'];

	switch ( $step ) {
		case 'snapshot':
			if ( ! function_exists( 'fcc_snapshot_job_run' ) ) {
				return new WP_Error( 'fcc_reset_snapshot', __( 'El módulo «Snapshots» está apagado.', 'fc-core' ) );
			}

			$done = fcc_snapshot_job_run( $job['snap'], $budget );

			if ( is_wp_error( $done ) ) {
				return new WP_Error( 'fcc_reset_snapshot', __( 'No se pudo guardar el snapshot previo; no se ha tocado nada.', 'fc-core' ) . ' ' . $done->get_error_message() );
			}

			return $job['snap']['pos'] < count( $job['snap']['steps'] ) ? 'more' : true;

		case 'plugins':
			$off = array();

			foreach ( (array) get_option( 'active_plugins', array() ) as $file ) {
				if ( ! fcc_reset_locked_plugin( $file ) && ! in_array( $file, $recipe['plugins'], true ) ) {
					$off[] = $file;
				}
			}

			if ( $off ) {
				deactivate_plugins( $off, true );
			}

			$installed = get_plugins();
			$on        = array();

			foreach ( $recipe['plugins'] as $file ) {
				if ( isset( $installed[ $file ] ) && ! is_plugin_active( $file ) ) {
					$on[] = $file;
				}
			}

			if ( $on ) {
				$result = activate_plugins( $on, '', false, true );

				if ( is_wp_error( $result ) ) {
					return $result;
				}
			}

			$job['counts']['plugins_off'] = count( $off );
			return true;

		case 'theme':
			$root = get_theme_root();
			$dst  = $root . '/' . FC_CORE_RESET_THEME;
			$tmp  = $root . '/.' . FC_CORE_RESET_THEME . '-nuevo';

			// Primero se copia aparte: si falla, el tema que había sigue entero.
			fcc_reset_rmdir( $tmp );

			if ( ! fcc_reset_copy( fcc_reset_theme_source(), $tmp ) ) {
				fcc_reset_rmdir( $tmp );
				return new WP_Error( 'fcc_reset_theme', __( 'No se pudo copiar FC Base a la carpeta de temas (¿permisos?).', 'fc-core' ) );
			}

			fcc_reset_rmdir( $dst );

			if ( ! rename( $tmp, $dst ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
				return new WP_Error( 'fcc_reset_theme', __( 'No se pudo instalar FC Base en la carpeta de temas.', 'fc-core' ) );
			}

			wp_clean_themes_cache();
			switch_theme( FC_CORE_RESET_THEME );

			$deleted = 0;

			foreach ( (array) scandir( $root ) as $name ) {
				if ( '.' === $name[0] || FC_CORE_RESET_THEME === $name || ! is_dir( $root . '/' . $name ) ) {
					continue;
				}

				fcc_reset_rmdir( $root . '/' . $name );
				delete_option( 'theme_mods_' . $name );
				++$deleted;
			}

			wp_clean_themes_cache();
			$job['counts']['themes'] = $deleted;
			return true;

		case 'posts':
			$types = array();

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			foreach ( (array) $wpdb->get_col( "SELECT DISTINCT post_type FROM {$wpdb->posts}" ) as $type ) {
				if ( ! fcc_reset_keep_type( $type ) ) {
					$types[] = $type;
				}
			}

			$types[] = 'page';
			$types[] = 'wpcode';
			$types[] = 'nav_menu_item';
			$in      = implode( ',', array_fill( 0, count( $types ), '%s' ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_type FROM {$wpdb->posts} WHERE ID > %d AND post_type IN ($in) ORDER BY ID LIMIT %d", array_merge( array( (int) $job['cursor'] ), $types, array( FC_CORE_RESET_BATCH ) ) ) );

			foreach ( $rows as $row ) {
				$job['cursor'] = (int) $row->ID;
				$id            = (int) $row->ID;

				if ( 'page' === $row->post_type && in_array( $id, $recipe['pages'], true ) ) {
					continue;
				}

				if ( 'wpcode' === $row->post_type && in_array( $id, $recipe['snippets'], true ) ) {
					continue;
				}

				if ( 'nav_menu_item' === $row->post_type && 'post_type' === get_post_meta( $id, '_menu_item_type', true ) && in_array( (int) get_post_meta( $id, '_menu_item_object_id', true ), $recipe['pages'], true ) ) {
					continue;
				}

				if ( ! get_post( $id ) ) {
					continue; // Ya se borró con su padre.
				}

				if ( 'attachment' === $row->post_type ) {
					wp_delete_attachment( $id, true );
				} else {
					wp_delete_post( $id, true );
				}

				fcc_reset_count( $job, 'posts', 1 );
			}

			return count( $rows ) < FC_CORE_RESET_BATCH ? true : 'more';

		case 'pages':
			foreach ( $recipe['pages'] as $id ) {
				if ( ! get_post( $id ) ) {
					continue;
				}

				foreach ( array_keys( (array) get_post_meta( $id ) ) as $key ) {
					if ( ! in_array( $key, array( '_wp_page_template', 'rank_math_robots' ), true ) ) {
						delete_post_meta( $id, $key );
					}
				}

				foreach ( wp_get_post_revisions( $id, array( 'fields' => 'ids' ) ) as $rev ) {
					wp_delete_post_revision( $rev );
				}
			}

			return true;

		case 'terms':
			$default = (int) get_option( 'default_category' );
			$count   = 0;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results( "SELECT term_id, taxonomy FROM {$wpdb->term_taxonomy}" );

			foreach ( $rows as $row ) {
				if ( fcc_reset_keep_taxonomy( $row->taxonomy ) || ( 'category' === $row->taxonomy && (int) $row->term_id === $default ) ) {
					continue;
				}

				// La taxonomía puede no estar registrada (la creaba un plugin o ACF).
				if ( ! taxonomy_exists( $row->taxonomy ) ) {
					register_taxonomy( $row->taxonomy, array(), array( 'public' => false ) );
				}

				if ( true === wp_delete_term( (int) $row->term_id, $row->taxonomy ) ) {
					++$count;
				}
			}

			$job['counts']['terms'] = $count;
			return true;

		case 'comments':
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$job['counts']['comments'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments}" );
			$wpdb->query( "DELETE FROM {$wpdb->commentmeta}" );
			$wpdb->query( "DELETE FROM {$wpdb->comments}" );
			$wpdb->query( "UPDATE {$wpdb->posts} SET comment_count = 0" );
			// phpcs:enable
			wp_cache_flush();
			return true;

		case 'forms':
			if ( class_exists( 'GFAPI' ) ) {
				$table = $wpdb->prefix . 'gf_form';

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$ids = array_map( 'intval', (array) $wpdb->get_col( "SELECT id FROM `{$table}`" ) );

					if ( $ids ) {
						GFAPI::delete_forms( $ids );
					}

					$job['counts']['forms'] = count( $ids );
				}
			}

			// Valores de las páginas de opciones de ACF (options_<campo> y _options_<campo>).
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( 'options_' ) . '%', $wpdb->esc_like( '_options_' ) . '%' ) );
			wp_cache_flush();
			return true;

		case 'pencilino':
			delete_option( 'pencil_values' );
			delete_option( 'pencil_field_registry' );

			foreach ( array( 'pencil_comments', 'pencil_activity' ) as $name ) {
				$table = $wpdb->prefix . $name;

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
					$wpdb->query( "DELETE FROM `{$table}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				}
			}

			return true;

		case 'uploads':
			$uploads = wp_upload_dir( null, false );
			$base    = $uploads['basedir'];

			foreach ( (array) scandir( $base ) as $name ) {
				if ( preg_match( '/^\d{4}$/', $name ) || 'gravity_forms' === $name ) {
					fcc_reset_rmdir( $base . '/' . $name );
				}
			}

			return true;

		case 'finish':
			$front = (int) get_option( 'page_on_front' );

			if ( ! in_array( $front, $recipe['pages'], true ) ) {
				$pages = get_posts(
					array(
						'post_type'      => 'page',
						'name'           => 'inicio',
						'post_status'    => 'publish',
						'posts_per_page' => 1,
						'fields'         => 'ids',
					)
				);
				$front = $pages ? (int) $pages[0] : 0;
			}

			update_option( 'show_on_front', $front ? 'page' : 'posts' );
			update_option( 'page_on_front', $front );

			if ( ! in_array( (int) get_option( 'page_for_posts' ), $recipe['pages'], true ) ) {
				update_option( 'page_for_posts', 0 );
			}

			if ( ! in_array( (int) get_option( 'wp_page_for_privacy_policy' ), $recipe['pages'], true ) ) {
				$privacy = get_page_by_path( 'politica-de-privacidad' );
				update_option( 'wp_page_for_privacy_policy', $privacy && in_array( (int) $privacy->ID, $recipe['pages'], true ) ? (int) $privacy->ID : 0 );
			}

			fcc_reset_brand_guide();

			if ( function_exists( 'wpcode' ) && isset( wpcode()->cache ) && is_object( wpcode()->cache ) && method_exists( wpcode()->cache, 'cache_all_loaded_snippets' ) ) {
				wpcode()->cache->cache_all_loaded_snippets();
			}

			flush_rewrite_rules( false );
			wp_cache_flush();

			$job['result'] = array(
				'snapshot' => $job['snap']['name'],
				'contenido' => isset( $job['counts']['posts'] ) ? $job['counts']['posts'] : 0,
				'terminos'  => isset( $job['counts']['terms'] ) ? $job['counts']['terms'] : 0,
				'formularios' => isset( $job['counts']['forms'] ) ? $job['counts']['forms'] : 0,
				'plugins_desactivados' => isset( $job['counts']['plugins_off'] ) ? $job['counts']['plugins_off'] : 0,
				'temas_borrados' => isset( $job['counts']['themes'] ) ? $job['counts']['themes'] : 0,
				'segundos'  => round( microtime( true ) - $job['started'], 1 ),
			);
			update_option(
				'fcc_reset_last',
				array(
					'time'   => time(),
					'user'   => $job['user'],
					'result' => $job['result'],
				),
				false
			);
			return true;
	}

	return new WP_Error( 'fcc_reset_step', 'Paso desconocido: ' . $step );
}

/**
 * Deja la guía de marca lista para FC Base y Pencilino: una página privada con
 * el slug exacto brand-guide (FC Base la pinta con page-brand-guide.php). Si hay
 * una página «Guía de marca» con otro slug, se le cambia; si no hay ninguna, se crea.
 */
function fcc_reset_brand_guide() {
	if ( get_page_by_path( 'brand-guide', OBJECT, 'page' ) ) {
		return;
	}

	$found = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'private', 'draft' ),
			'title'          => 'Guía de marca',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);

	if ( $found ) {
		wp_update_post(
			array(
				'ID'          => (int) $found[0],
				'post_name'   => 'brand-guide',
				'post_status' => 'private',
			)
		);
		return;
	}

	wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'private',
			'post_title'  => 'Guía de marca',
			'post_name'   => 'brand-guide',
		)
	);
}

/**
 * Avanza el trabajo.
 *
 * @param array $job    Trabajo (se actualiza).
 * @param float $budget Segundos como mucho; 0, sin límite.
 * @return true|WP_Error
 */
function fcc_reset_job_run( &$job, $budget = 0 ) {
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 600 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
	}

	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	require_once ABSPATH . 'wp-admin/includes/theme.php';

	$start = microtime( true );
	$total = count( $job['steps'] );

	while ( $job['pos'] < $total ) {
		$left = $budget > 0 ? max( 1, $budget - ( microtime( true ) - $start ) ) : 0;
		$done = fcc_reset_step_run( $job, $job['steps'][ $job['pos'] ], $left );

		if ( is_wp_error( $done ) ) {
			return $done;
		}

		if ( 'more' !== $done ) {
			++$job['pos'];
			$job['cursor'] = 0;
		}

		if ( $budget > 0 && microtime( true ) - $start >= $budget ) {
			break;
		}
	}

	return true;
}

/**
 * Hace el reset entero de una vez.
 *
 * @param string $confirm La palabra RESET, como confirmación.
 * @return array|WP_Error Resumen.
 */
function fcc_reset_run( $confirm ) {
	$job = fcc_reset_job_create( $confirm );

	if ( is_wp_error( $job ) ) {
		return $job;
	}

	$done = fcc_reset_job_run( $job );

	return is_wp_error( $done ) ? $done : $job['result'];
}

/*
 * Peticiones de la pantalla.
 */

/**
 * Trabajo a medias del usuario.
 *
 * @return array|null
 */
function fcc_reset_pending_job() {
	$job = get_user_meta( get_current_user_id(), 'fcc_reset_job', true );

	return is_array( $job ) && ! empty( $job['steps'] ) && $job['pos'] < count( $job['steps'] ) ? $job : null;
}

/**
 * Respuesta con el estado del trabajo.
 *
 * @param array $job Trabajo.
 */
function fcc_reset_ajax_reply( $job ) {
	$total = count( $job['steps'] );
	$done  = $job['pos'] >= $total;

	if ( $done ) {
		delete_user_meta( get_current_user_id(), 'fcc_reset_job' );
	} else {
		update_user_meta( get_current_user_id(), 'fcc_reset_job', $job );
	}

	wp_send_json_success(
		array(
			'done'  => $done,
			'pos'   => $job['pos'],
			'total' => $total,
			'label' => $done ? '' : fcc_reset_step_label( $job['steps'][ $job['pos'] ], $job ),
			/* translators: %s: nombre del snapshot previo. */
			'text'  => $done ? sprintf( __( 'Web reseteada. Si necesitas deshacerlo, vuelve al snapshot «%s».', 'fc-core' ), $job['snap']['name'] ) : '',
		)
	);
}

/**
 * Comprueba permiso y nonce.
 */
function fcc_reset_ajax_check() {
	if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'fcc_reset_job', 'nonce', false ) ) {
		wp_send_json_error( array( 'text' => __( 'No tienes permiso para hacer esto, o la página ha caducado: recárgala.', 'fc-core' ) ), 403 );
	}
}

/**
 * Empieza el reset.
 */
function fcc_reset_ajax_start() {
	fcc_reset_ajax_check();

	$confirm = isset( $_POST['confirm'] ) ? sanitize_text_field( wp_unslash( $_POST['confirm'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- comprobado arriba.

	if ( fcc_reset_pending_job() || ( function_exists( 'fcc_snapshot_pending_job' ) && fcc_snapshot_pending_job() ) ) {
		wp_send_json_error( array( 'text' => __( 'Hay un proceso a medias: síguelo antes de empezar otro.', 'fc-core' ) ) );
	}

	$job = fcc_reset_job_create( $confirm );

	if ( is_wp_error( $job ) ) {
		wp_send_json_error( array( 'text' => $job->get_error_message() ) );
	}

	fcc_reset_ajax_reply( $job );
}
add_action( 'wp_ajax_fcc_reset_start', 'fcc_reset_ajax_start' );

/**
 * Avanza el reset unos segundos.
 */
function fcc_reset_ajax_step() {
	fcc_reset_ajax_check();

	$job = get_user_meta( get_current_user_id(), 'fcc_reset_job', true );

	if ( ! is_array( $job ) || empty( $job['steps'] ) ) {
		wp_send_json_error( array( 'text' => __( 'No hay nada en marcha.', 'fc-core' ) ) );
	}

	$done = fcc_reset_job_run( $job, 5 );

	if ( is_wp_error( $done ) ) {
		$job['error'] = $done->get_error_message();
		update_user_meta( get_current_user_id(), 'fcc_reset_job', $job );
		wp_send_json_error( array( 'text' => $job['error'] ) );
	}

	unset( $job['error'] );

	fcc_reset_ajax_reply( $job );
}
add_action( 'wp_ajax_fcc_reset_step', 'fcc_reset_ajax_step' );

/**
 * Aviso en todo el escritorio si el reset se quedó a medias.
 */
function fcc_reset_pending_notice() {
	$job = current_user_can( 'manage_options' ) ? fcc_reset_pending_job() : null;

	if ( ! $job || ( function_exists( 'fcc_tool_current' ) && 'dev-reset' === fcc_tool_current() ) ) {
		return;
	}
	?>
	<div class="notice notice-error">
		<p>
			<strong><?php esc_html_e( 'Reset: se ha quedado a medias.', 'fc-core' ); ?></strong>
			<?php if ( ! empty( $job['error'] ) ) : ?>
				<?php echo esc_html( $job['error'] ); ?>
			<?php endif; ?>
			<a href="<?php echo esc_url( fcc_tool_url( 'dev-reset' ) ); ?>"><?php esc_html_e( 'Ir a Reset para seguir', 'fc-core' ); ?></a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'fcc_reset_pending_notice' );

/*
 * Pantalla (FC Core > Reset).
 */

/**
 * Pinta una lista de casillas.
 *
 * @param string $name    Nombre del campo.
 * @param array  $items   Valor => array( etiqueta, detalle, bloqueada ).
 * @param array  $checked Valores marcados.
 */
function fcc_reset_checklist( $name, $items, $checked ) {
	echo '<ul class="fcc-reset-list">';

	foreach ( $items as $value => $item ) {
		$on = $item[2] || in_array( $value, $checked, true );
		?>
		<li>
			<label>
				<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[]" value="<?php echo esc_attr( (string) $value ); ?>"<?php checked( $on ); ?><?php disabled( $item[2] ); ?>>
				<span><?php echo esc_html( $item[0] ); ?></span>
				<?php if ( '' !== $item[1] ) : ?>
					<span class="fcc-muted"><?php echo esc_html( $item[1] ); ?></span>
				<?php endif; ?>
			</label>
		</li>
		<?php
	}

	echo '</ul>';
}

/**
 * Pinta la pantalla.
 */
function fcc_reset_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$saved   = fcc_reset_recipe();
	$recipe  = $saved ? $saved : fcc_reset_default_recipe();
	$blocker = fcc_reset_blocker();
	$notice  = get_transient( 'fcc_reset_notice_' . get_current_user_id() );
	$pending = fcc_reset_pending_job();
	$last    = get_option( 'fcc_reset_last' );
	$post    = admin_url( 'admin-post.php' );

	delete_transient( 'fcc_reset_notice_' . get_current_user_id() );

	$plugins = array();

	foreach ( get_plugins() as $file => $data ) {
		$plugins[ $file ] = array( $data['Name'], is_plugin_active( $file ) ? __( 'activo ahora', 'fc-core' ) : '', fcc_reset_locked_plugin( $file ) );
	}

	$pages    = array();
	$statuses = get_post_statuses();

	foreach ( get_pages( array( 'post_status' => array( 'publish', 'private', 'draft', 'pending' ) ) ) as $page ) {
		$pages[ (int) $page->ID ] = array( $page->post_title, '/' . $page->post_name . ( 'publish' !== $page->post_status && isset( $statuses[ $page->post_status ] ) ? ' · ' . $statuses[ $page->post_status ] : '' ), false );
	}

	$snippets = array();

	foreach ( fcc_reset_snippets() as $snippet ) {
		$snippets[ (int) $snippet->ID ] = array( '' !== $snippet->post_title ? $snippet->post_title : '#' . $snippet->ID, 'publish' === $snippet->post_status ? __( 'activo', 'fc-core' ) : __( 'inactivo', 'fc-core' ), false );
	}
	?>
	<div class="fcc-snap fcc-reset">
		<p class="fcc-intro"><?php esc_html_e( 'Para la web de importaciones. Deja la web limpia para importar otro diseño: solo con los plugins, las páginas y los snippets de la receta, el tema FC Base recién instalado y sin imágenes ni contenido. Antes guarda un snapshot para poder deshacerlo.', 'fc-core' ); ?></p>

		<?php if ( is_array( $notice ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?>"><p><?php echo esc_html( $notice['text'] ); ?></p></div>
		<?php endif; ?>

		<div class="fcc-panel fcc-job<?php echo $pending && ! empty( $pending['error'] ) ? ' is-error' : ''; ?>" data-fcc-job<?php echo $pending ? '' : ' hidden'; ?>>
			<p class="fcc-job-head"><span class="spinner" data-fcc-job-spinner></span> <strong data-fcc-job-title><?php echo $pending ? esc_html( ! empty( $pending['error'] ) ? $pending['error'] : __( 'El reset se ha quedado a medias', 'fc-core' ) ) : ''; ?></strong></p>
			<span class="fcc-meter" aria-hidden="true"><i data-fcc-job-bar style="width:<?php echo $pending ? esc_attr( (string) round( 100 * $pending['pos'] / count( $pending['steps'] ) ) ) : '0'; ?>%"></i></span>
			<p class="fcc-muted" data-fcc-job-step aria-live="polite">
				<?php
				if ( $pending ) {
					/* translators: 1: paso, 2: total, 3: qué se hace. */
					echo esc_html( sprintf( __( 'Se quedó en el paso %1$d de %2$d (%3$s). Sigue desde ahí o vuelve al snapshot previo.', 'fc-core' ), $pending['pos'] + 1, count( $pending['steps'] ), fcc_reset_step_label( $pending['steps'][ $pending['pos'] ], $pending ) ) );
				}
				?>
			</p>
			<p data-fcc-job-resume<?php echo $pending ? '' : ' hidden'; ?>><button type="button" class="button button-primary"><?php esc_html_e( 'Seguir', 'fc-core' ); ?></button></p>
		</div>

		<div class="fcc-snap-actions">
			<div class="fcc-panel">
				<h2><?php esc_html_e( 'Resetear la web', 'fc-core' ); ?></h2>
				<?php if ( '' !== $blocker ) : ?>
					<div class="notice notice-warning inline"><p><?php echo esc_html( $blocker ); ?></p></div>
				<?php else : ?>
					<form method="post" action="<?php echo esc_url( $post ); ?>" data-fcc-reset-form>
						<input type="hidden" name="action" value="fcc_reset_run">
						<?php wp_nonce_field( 'fcc_reset_run' ); ?>
						<label class="fcc-snap-field">
							<span>
								<?php esc_html_e( 'Escribe RESET para confirmar', 'fc-core' ); ?>
							</span>
							<input type="text" name="fcc_confirm" autocomplete="off" required pattern="RESET" placeholder="RESET">
						</label>
						<?php submit_button( __( 'Resetear la web', 'fc-core' ), 'secondary fcc-snap-danger', 'submit', false ); ?>
					</form>
				<?php endif; ?>
				<p class="fcc-muted fcc-snap-note"><?php esc_html_e( 'Primero guarda el snapshot «Antes del reset» (hace falta un hueco libre en Snapshots). Después desactiva los plugins que no están en la receta, instala FC Base y borra los demás temas, borra el contenido, las imágenes, los formularios, los grupos de ACF, los snippets que no están en la receta y los textos de Pencilino. No toca usuarios, ajustes, Novamira ni FC Core.', 'fc-core' ); ?></p>
				<?php if ( is_array( $last ) && ! empty( $last['time'] ) ) : ?>
					<p class="fcc-muted fcc-snap-note">
						<?php
						/* translators: 1: fecha, 2: usuario. */
						echo esc_html( sprintf( __( 'Último reset: %1$s, por %2$s.', 'fc-core' ), wp_date( 'd/m/Y H:i', (int) $last['time'] ), $last['user'] ) );
						?>
					</p>
				<?php endif; ?>
			</div>
		</div>

		<form method="post" action="<?php echo esc_url( $post ); ?>" class="fcc-panel">
			<h2><?php esc_html_e( 'Receta: qué se conserva', 'fc-core' ); ?></h2>
			<?php if ( ! $saved ) : ?>
				<p class="fcc-muted"><?php esc_html_e( 'Propuesta a partir de cómo está la web ahora. Revísala y guárdala.', 'fc-core' ); ?></p>
			<?php endif; ?>
			<input type="hidden" name="action" value="fcc_reset_recipe">
			<?php wp_nonce_field( 'fcc_reset_recipe' ); ?>

			<div class="fcc-reset-cols">
				<fieldset>
					<legend><?php esc_html_e( 'Plugins activos', 'fc-core' ); ?></legend>
					<p class="fcc-muted"><?php esc_html_e( 'Los no marcados se desactivan (no se borran). FC Core y Novamira, siempre.', 'fc-core' ); ?></p>
					<?php fcc_reset_checklist( 'fcc_plugins', $plugins, $recipe['plugins'] ); ?>
				</fieldset>

				<fieldset>
					<legend><?php esc_html_e( 'Páginas', 'fc-core' ); ?></legend>
					<p class="fcc-muted"><?php esc_html_e( 'Las demás se borran. Las marcadas pierden sus datos extra (SEO, campos), no el contenido ni la plantilla.', 'fc-core' ); ?></p>
					<?php fcc_reset_checklist( 'fcc_pages', $pages, $recipe['pages'] ); ?>
				</fieldset>

				<?php if ( $snippets ) : ?>
					<fieldset>
						<legend><?php esc_html_e( 'Snippets de WPCode', 'fc-core' ); ?></legend>
						<p class="fcc-muted"><?php esc_html_e( 'Los no marcados se borran.', 'fc-core' ); ?></p>
						<?php fcc_reset_checklist( 'fcc_snippets', $snippets, $recipe['snippets'] ); ?>
					</fieldset>
				<?php endif; ?>
			</div>

			<?php submit_button( __( 'Guardar la receta', 'fc-core' ), 'primary', 'submit', false ); ?>
		</form>
	</div>
	<?php
	fcc_reset_screen_script();
}

/**
 * Script de la pantalla: hace el reset por pasos y enseña el progreso. Sin
 * JavaScript, el formulario lo hace todo de una vez.
 */
function fcc_reset_screen_script() {
	$data = array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'fcc_reset_job' ),
		'run'   => __( 'Reseteando la web…', 'fc-core' ),
		'go'    => __( 'Siguiendo con el reset…', 'fc-core' ),
		'sure'  => __( '¿Resetear la web? Se guarda un snapshot antes, pero se borrará el contenido, las imágenes y los temas.', 'fc-core' ),
		/* translators: 1: paso, 2: total, 3: qué se hace. */
		'step'  => __( 'Paso %1$s de %2$s: %3$s', 'fc-core' ),
		'fail'  => __( 'Se ha cortado la conexión. Puedes seguir desde donde se quedó.', 'fc-core' ),
		'leave' => __( 'Hay un reset en marcha. Si sales, se queda a medias.', 'fc-core' ),
	);
	?>
	<script>
	( function ( d ) {
		'use strict';
		var box = document.querySelector( '[data-fcc-job]' );
		var form = document.querySelector( '[data-fcc-reset-form]' );
		if ( ! box || ! window.fetch ) {
			return;
		}
		var title = box.querySelector( '[data-fcc-job-title]' );
		var bar = box.querySelector( '[data-fcc-job-bar]' );
		var line = box.querySelector( '[data-fcc-job-step]' );
		var spin = box.querySelector( '[data-fcc-job-spinner]' );
		var resume = box.querySelector( '[data-fcc-job-resume]' );
		var busy = false;

		function post( action, extra ) {
			var body = new URLSearchParams( { action: action, nonce: d.nonce } );
			Object.keys( extra || {} ).forEach( function ( k ) {
				body.append( k, extra[ k ] );
			} );
			return fetch( d.ajax, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) {
				return r.json();
			} );
		}

		function lock( on ) {
			busy = on;
			spin.classList.toggle( 'is-active', on );
			Array.prototype.forEach.call( document.querySelectorAll( '.fcc-reset form' ), function ( f ) {
				Array.prototype.forEach.call( f.elements, function ( el ) {
					el.disabled = on;
				} );
			} );
		}

		function stop( text, ok ) {
			lock( false );
			title.textContent = text;
			box.classList.toggle( 'is-error', ! ok );
			if ( ok ) {
				bar.style.width = '100%';
				line.textContent = '';
				setTimeout( function () {
					window.location.reload();
				}, 2500 );
			} else {
				resume.hidden = false;
			}
		}

		function show( res ) {
			if ( ! res || ! res.success ) {
				stop( res && res.data && res.data.text ? res.data.text : d.fail, false );
				return;
			}
			var s = res.data;
			bar.style.width = Math.round( 100 * s.pos / Math.max( 1, s.total ) ) + '%';
			if ( s.done ) {
				stop( s.text, true );
				return;
			}
			line.textContent = d.step.replace( '%1$s', s.pos + 1 ).replace( '%2$s', s.total ).replace( '%3$s', s.label );
			post( 'fcc_reset_step' ).then( show, function () {
				stop( d.fail, false );
			} );
		}

		function start( text, action, extra ) {
			box.hidden = false;
			box.classList.remove( 'is-error' );
			resume.hidden = true;
			title.textContent = text;
			lock( true );
			post( action, extra ).then( show, function () {
				stop( d.fail, false );
			} );
		}

		if ( form ) {
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				if ( busy || ! window.confirm( d.sure ) ) {
					return;
				}
				start( d.run, 'fcc_reset_start', { confirm: form.querySelector( '[name="fcc_confirm"]' ).value } );
			} );
		}

		resume.querySelector( 'button' ).addEventListener( 'click', function () {
			start( d.go, 'fcc_reset_step' );
		} );

		window.addEventListener( 'beforeunload', function ( e ) {
			if ( busy ) {
				e.preventDefault();
				e.returnValue = d.leave;
			}
		} );
	}( <?php echo wp_json_encode( $data ); ?> ) );
	</script>
	<?php
}

/**
 * Deja el aviso del resultado y vuelve a la pantalla.
 *
 * @param array|true|WP_Error $result Resultado.
 * @param string              $ok     Texto si ha ido bien.
 */
function fcc_reset_notice( $result, $ok ) {
	set_transient(
		'fcc_reset_notice_' . get_current_user_id(),
		is_wp_error( $result ) ? array(
			'type' => 'error',
			'text' => $result->get_error_message(),
		) : array(
			'type' => 'success',
			'text' => $ok,
		),
		5 * MINUTE_IN_SECONDS
	);

	wp_safe_redirect( fcc_tool_url( 'dev-reset' ) );
	exit;
}

/**
 * Guarda la receta.
 */
function fcc_reset_handle_recipe() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ), 403 );
	}

	check_admin_referer( 'fcc_reset_recipe' );

	$installed = array_keys( get_plugins() );
	$plugins   = isset( $_POST['fcc_plugins'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['fcc_plugins'] ) ) : array();
	$pages     = isset( $_POST['fcc_pages'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['fcc_pages'] ) ) : array();
	$snippets  = isset( $_POST['fcc_snippets'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['fcc_snippets'] ) ) : array();

	update_option(
		'fcc_reset_recipe',
		array(
			'plugins'  => array_values( array_intersect( $plugins, $installed ) ),
			'pages'    => array_values( array_unique( array_filter( $pages ) ) ),
			'snippets' => array_values( array_unique( array_filter( $snippets ) ) ),
		),
		false
	);

	fcc_reset_notice( true, __( 'Receta guardada.', 'fc-core' ) );
}
add_action( 'admin_post_fcc_reset_recipe', 'fcc_reset_handle_recipe' );

/**
 * Reset desde la pantalla (sin JavaScript).
 */
function fcc_reset_handle_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ), 403 );
	}

	check_admin_referer( 'fcc_reset_run' );

	$confirm = isset( $_POST['fcc_confirm'] ) ? sanitize_text_field( wp_unslash( $_POST['fcc_confirm'] ) ) : '';

	fcc_reset_notice( fcc_reset_run( $confirm ), __( 'Web reseteada. Si necesitas deshacerlo, vuelve al snapshot «Antes del reset».', 'fc-core' ) );
}
add_action( 'admin_post_fcc_reset_run', 'fcc_reset_handle_run' );

/**
 * Estado para la ficha del módulo.
 *
 * @return string HTML escapado.
 */
function fcc_reset_status() {
	$blocker = fcc_reset_blocker();

	if ( '' !== $blocker ) {
		return esc_html( $blocker );
	}

	$last = get_option( 'fcc_reset_last' );

	return is_array( $last ) && ! empty( $last['time'] )
		/* translators: %s: fecha. */
		? esc_html( sprintf( __( 'Listo. Último reset: %s.', 'fc-core' ), wp_date( 'd/m/Y H:i', (int) $last['time'] ) ) )
		: esc_html__( 'Listo. Aún no se ha hecho ningún reset.', 'fc-core' );
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Comando de WP-CLI: wp fcc reset --confirmar=RESET
	 *
	 * @param array $args       Argumentos.
	 * @param array $assoc_args Opciones.
	 */
	function fcc_reset_cli( $args, $assoc_args ) {
		$result = fcc_reset_run( isset( $assoc_args['confirmar'] ) ? (string) $assoc_args['confirmar'] : '' );

		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}

		WP_CLI::success( (string) wp_json_encode( $result, JSON_UNESCAPED_UNICODE ) );
	}

	WP_CLI::add_command( 'fcc reset', 'fcc_reset_cli' );
}
