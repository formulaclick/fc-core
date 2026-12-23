<?php
/**
 * Menú del escritorio por rol: orden, nombres y visibilidad del menú lateral y
 * de sus submenús, con un menú propio para cada rol (y uno «Para todos» para los
 * roles que no tengan el suyo).
 *
 * Opción fcc_admin_menu: rol (o '_all') => array(
 *   'order'  => slugs del menú principal en el orden elegido,
 *   'hidden' => slugs ocultos del menú principal,
 *   'titles' => slug => nombre nuevo,
 *   'sub'    => slug del padre => array( order, hidden, titles ) de su submenú,
 *   'block'  => true para bloquear también el acceso a las pantallas ocultas.
 * )
 *
 * Ocultar no quita permisos: el elemento solo deja de verse en el menú. Con
 * «Bloquear el acceso», además, entrar a esa pantalla por su dirección da un
 * error 403. A los administradores nunca se les bloquea nada y no se les puede
 * ocultar FC Core, para que nadie se quede sin poder deshacerlo.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menú original (antes de aplicar los cambios), para el editor.
 *
 * @var array|null
 */
$GLOBALS['fcc_admin_menu_original'] = null;

/**
 * Ajustes guardados.
 *
 * @return array Rol => ajustes.
 */
function fcc_admin_menu_settings() {
	$value = get_option( 'fcc_admin_menu', array() );

	return is_array( $value ) ? $value : array();
}

/**
 * Ajustes de un rol, con todas las claves.
 *
 * @param string $role Rol o '_all'.
 * @return array
 */
function fcc_admin_menu_role_settings( $role ) {
	$all = fcc_admin_menu_settings();
	$set = isset( $all[ $role ] ) && is_array( $all[ $role ] ) ? $all[ $role ] : array();

	return array(
		'order'  => isset( $set['order'] ) ? array_values( array_map( 'strval', (array) $set['order'] ) ) : array(),
		'hidden' => isset( $set['hidden'] ) ? array_values( array_map( 'strval', (array) $set['hidden'] ) ) : array(),
		'titles' => isset( $set['titles'] ) && is_array( $set['titles'] ) ? array_map( 'strval', $set['titles'] ) : array(),
		'sub'    => isset( $set['sub'] ) && is_array( $set['sub'] ) ? $set['sub'] : array(),
		'block'  => ! empty( $set['block'] ),
	);
}

/**
 * Menú que se aplica a un usuario: el de su rol (el primero que tenga menú
 * propio) o el de «Para todos».
 *
 * @param WP_User|null $user Usuario (el actual si no se pasa).
 * @return string Clave del menú ('' si no hay ninguno).
 */
function fcc_admin_menu_scope( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	$all  = fcc_admin_menu_settings();

	if ( ! $user || ! $user->exists() ) {
		return '';
	}

	foreach ( (array) $user->roles as $role ) {
		if ( ! empty( $all[ $role ] ) ) {
			return $role;
		}
	}

	return ! empty( $all['_all'] ) ? '_all' : '';
}

/**
 * ¿Es administrador? (a los administradores nunca se les bloquea nada).
 *
 * @return bool
 */
function fcc_admin_menu_is_admin() {
	return current_user_can( 'manage_options' ) || ( is_multisite() && is_super_admin() );
}

/**
 * Elementos que no se pueden ocultar a los administradores: FC Core y su menú.
 *
 * @param string $slug Slug del elemento.
 * @return bool
 */
function fcc_admin_menu_locked( $slug ) {
	return FC_CORE_SETTINGS_SLUG === $slug;
}

/**
 * Nombre limpio de un elemento (sin contadores ni HTML).
 *
 * @param string $title Título de WordPress.
 * @return string
 */
function fcc_admin_menu_plain( $title ) {
	$title = preg_replace( '#<span[^>]*class="[^"]*(update-plugins|awaiting-mod|count|pending-count|menu-counter)[^"]*"[^>]*>.*?</span>(\s*</span>)?#is', '', (string) $title );

	return trim( html_entity_decode( wp_strip_all_tags( (string) $title ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Cambia el nombre de un elemento sin perder sus contadores (actualizaciones, comentarios…).
 *
 * @param string $original Título de WordPress.
 * @param string $title    Nombre nuevo.
 * @return string
 */
function fcc_admin_menu_retitle( $original, $title ) {
	$badges = '';

	if ( preg_match_all( '#\s*<span[^>]*class="[^"]*(update-plugins|awaiting-mod|count|menu-counter)[^"]*"[^>]*>.*?</span>(\s*</span>)?#is', (string) $original, $m ) ) {
		$badges = implode( '', $m[0] );
	}

	return esc_html( $title ) . $badges;
}

/**
 * Guarda el menú original (para el editor) y aplica nombres, ocultos y orden de
 * los submenús. Va al final de admin_menu, cuando todos los plugins han puesto lo suyo.
 */
function fcc_admin_menu_apply() {
	global $menu, $submenu;

	$GLOBALS['fcc_admin_menu_original'] = array(
		'menu'    => is_array( $menu ) ? $menu : array(),
		'submenu' => is_array( $submenu ) ? $submenu : array(),
	);

	$scope = fcc_admin_menu_scope();

	if ( '' === $scope || ! is_array( $menu ) ) {
		return;
	}

	$set   = fcc_admin_menu_role_settings( $scope );
	$admin = fcc_admin_menu_is_admin();

	foreach ( $menu as $k => $item ) {
		$slug = isset( $item[2] ) ? (string) $item[2] : '';

		if ( '' === $slug ) {
			continue;
		}

		if ( isset( $set['titles'][ $slug ] ) && '' !== $set['titles'][ $slug ] && '' !== (string) $item[0] ) {
			$menu[ $k ][0] = fcc_admin_menu_retitle( $item[0], $set['titles'][ $slug ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- así es como se cambia el menú.
		}

		if ( in_array( $slug, $set['hidden'], true ) && ! ( $admin && fcc_admin_menu_locked( $slug ) ) ) {
			$menu[ $k ][4] = trim( ( isset( $item[4] ) ? $item[4] : '' ) . ' fcc-menu-hidden' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- así es como se cambia el menú.
		}
	}

	foreach ( $set['sub'] as $parent => $sub ) {
		if ( empty( $submenu[ $parent ] ) || ! is_array( $sub ) ) {
			continue;
		}

		$items  = $submenu[ $parent ];
		$order  = isset( $sub['order'] ) ? array_map( 'strval', (array) $sub['order'] ) : array();
		$hidden = isset( $sub['hidden'] ) ? array_map( 'strval', (array) $sub['hidden'] ) : array();
		$titles = isset( $sub['titles'] ) && is_array( $sub['titles'] ) ? $sub['titles'] : array();

		ksort( $items, SORT_NUMERIC );

		$by_slug = array();

		foreach ( $items as $pos => $item ) {
			$by_slug[ fcc_admin_menu_key( $item[2] ) ][] = $pos;
		}

		// Nombres y ocultos se aplican en su sitio.
		foreach ( $items as $pos => $item ) {
			$slug = fcc_admin_menu_key( $item[2] );

			if ( isset( $titles[ $slug ] ) && '' !== $titles[ $slug ] ) {
				$items[ $pos ][0] = fcc_admin_menu_retitle( $item[0], $titles[ $slug ] );
			}

			if ( in_array( $slug, $hidden, true ) && ! ( $admin && fcc_admin_menu_locked( $parent ) ) ) {
				$items[ $pos ]['fcc_hidden'] = true;
			}
		}

		// El orden solo se toca si de verdad se cambió (algunos plugins ordenan sus submenús a su manera).
		$native = array_keys( $by_slug );
		$wanted = array_values( array_intersect( $order, $native ) );

		if ( $wanted && array_values( array_intersect( $native, $wanted ) ) !== $wanted ) {
			$new = array();

			foreach ( fcc_admin_menu_merge_order( $native, $wanted ) as $slug ) {
				foreach ( $by_slug[ $slug ] as $pos ) {
					$new[] = $items[ $pos ];
				}
			}

			$items = $new;
		}

		$out = array();

		// Lo oculto del submenú se quita, como hace remove_submenu_page(): la pantalla sigue existiendo.
		foreach ( $items as $item ) {
			if ( empty( $item['fcc_hidden'] ) ) {
				$out[] = $item;
			}
		}

		$submenu[ $parent ] = $out; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- así es como se cambia el menú.
	}
}

/**
 * Clave estable de un elemento del submenú. «Personalizar» lleva en su enlace
 * la pantalla desde la que se abre (customize.php?return=...), así que cambia
 * en cada página: se guarda solo como customize.php.
 *
 * @param string $slug Enlace del elemento.
 * @return string
 */
function fcc_admin_menu_key( $slug ) {
	$slug = (string) $slug;

	return 0 === strpos( $slug, 'customize.php' ) ? 'customize.php' : $slug;
}

/**
 * Mezcla un orden guardado con el actual: los elementos nuevos (que no estaban
 * al guardar) quedan detrás del elemento que tenían delante.
 *
 * @param string[] $native Orden actual.
 * @param string[] $wanted Orden guardado (solo los que existen ahora).
 * @return string[]
 */
function fcc_admin_menu_merge_order( $native, $wanted ) {
	$out = $wanted;

	foreach ( $native as $i => $slug ) {
		if ( in_array( $slug, $out, true ) ) {
			continue;
		}

		$after = -1;

		for ( $j = $i - 1; $j >= 0; $j-- ) {
			$found = array_search( $native[ $j ], $out, true );

			if ( false !== $found ) {
				$after = $found;
				break;
			}
		}

		array_splice( $out, $after + 1, 0, array( $slug ) );
	}

	return $out;
}

/**
 * Orden del menú principal.
 *
 * @param string[] $order Orden de WordPress (slugs).
 * @return string[]
 */
function fcc_admin_menu_order( $order ) {
	$scope = fcc_admin_menu_scope();

	if ( '' === $scope ) {
		return $order;
	}

	$wanted = array_values( array_intersect( fcc_admin_menu_role_settings( $scope )['order'], $order ) );

	return $wanted ? fcc_admin_menu_merge_order( array_values( $order ), $wanted ) : $order;
}

/**
 * ¿Hay orden propio? (WordPress solo llama a menu_order si se le dice).
 *
 * @param bool $custom Valor actual.
 * @return bool
 */
function fcc_admin_menu_custom_order( $custom ) {
	$scope = fcc_admin_menu_scope();

	return '' !== $scope && fcc_admin_menu_role_settings( $scope )['order'] ? true : $custom;
}

/**
 * CSS que esconde lo oculto del menú principal.
 */
function fcc_admin_menu_css() {
	echo '<style id="fcc-admin-menu">#adminmenu li.fcc-menu-hidden{display:none!important}</style>';
}

/*
 * Bloquear el acceso a lo oculto.
 */

/**
 * ¿Coincide la pantalla actual con un slug del menú?
 *
 * @param string $slug Slug.
 * @return bool
 */
function fcc_admin_menu_matches( $slug ) {
	global $pagenow, $plugin_page;

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- solo se lee la dirección.
	$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

	if ( false === strpos( $slug, '.php' ) ) {
		return '' !== $page && ( $page === $slug || $plugin_page === $slug );
	}

	$parts = wp_parse_url( $slug );
	$path  = isset( $parts['path'] ) ? basename( $parts['path'] ) : '';
	$query = array();

	if ( isset( $parts['query'] ) ) {
		parse_str( $parts['query'], $query );
	}

	$type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';

	// La lista de un tipo de contenido bloquea también crear y editar ese tipo.
	if ( 'edit.php' === $path && in_array( $pagenow, array( 'post-new.php', 'post.php' ), true ) ) {
		$want = isset( $query['post_type'] ) ? $query['post_type'] : 'post';
		$id   = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$cur  = 'post.php' === $pagenow ? ( $id ? get_post_type( $id ) : '' ) : ( '' !== $type ? $type : 'post' );

		return $cur === $want;
	}
	// phpcs:enable

	if ( $path !== $pagenow ) {
		return false;
	}

	if ( '' !== $page && empty( $query['page'] ) ) {
		return false;
	}

	if ( ! $query && 'edit.php' === $path && '' !== $type && 'post' !== $type ) {
		return false;
	}

	foreach ( $query as $key => $value ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo se lee la dirección.
		if ( ! isset( $_GET[ $key ] ) || sanitize_text_field( wp_unslash( (string) $_GET[ $key ] ) ) !== (string) $value ) {
			return false;
		}
	}

	return true;
}

/**
 * Corta la entrada a las pantallas ocultas, si el menú del rol lo pide.
 */
function fcc_admin_menu_block() {
	if ( fcc_admin_menu_is_admin() || wp_doing_ajax() ) {
		return;
	}

	$scope = fcc_admin_menu_scope();

	if ( '' === $scope ) {
		return;
	}

	$set = fcc_admin_menu_role_settings( $scope );

	if ( ! $set['block'] ) {
		return;
	}

	$hidden = $set['hidden'];

	foreach ( $set['sub'] as $sub ) {
		$hidden = array_merge( $hidden, isset( $sub['hidden'] ) ? (array) $sub['hidden'] : array() );
	}

	foreach ( $hidden as $slug ) {
		// El escritorio (index.php) es la puerta de entrada: no se bloquea.
		if ( 'index.php' !== $slug && fcc_admin_menu_matches( (string) $slug ) ) {
			wp_die( esc_html__( 'No tienes permiso para entrar en esta pantalla.', 'fc-core' ), esc_html__( 'Sin acceso', 'fc-core' ), array( 'response' => 403, 'back_link' => true ) );
		}
	}
}

/*
 * Editor (ficha del módulo).
 */

/**
 * Roles que se pueden editar.
 *
 * @return array Clave => nombre.
 */
function fcc_admin_menu_roles() {
	$out = array( '_all' => __( 'Para todos (roles sin menú propio)', 'fc-core' ) );

	foreach ( wp_roles()->roles as $key => $role ) {
		$out[ $key ] = translate_user_role( $role['name'] );
	}

	return $out;
}

/**
 * ¿Ve este rol el elemento? (según el permiso que pide el elemento).
 *
 * @param string $role Rol ('_all': sí).
 * @param string $cap  Permiso.
 * @return bool
 */
function fcc_admin_menu_role_can( $role, $cap ) {
	if ( '_all' === $role ) {
		return true;
	}

	$obj = get_role( $role );

	if ( ! $obj ) {
		return false;
	}

	return $obj->has_cap( $cap ) || $role === $cap;
}

/**
 * Pantalla del editor, dentro de la ficha del módulo.
 */
function fcc_admin_menu_screen() {
	$original = $GLOBALS['fcc_admin_menu_original'];

	if ( ! is_array( $original ) ) {
		echo '<p>' . esc_html__( 'No se ha podido leer el menú. Recarga la página.', 'fc-core' ) . '</p>';
		return;
	}

	$roles = fcc_admin_menu_roles();
	$role  = isset( $_GET['rol'] ) ? sanitize_key( wp_unslash( $_GET['rol'] ) ) : '_all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$role  = isset( $roles[ $role ] ) ? $role : '_all';
	$set   = fcc_admin_menu_role_settings( $role );
	$saved = fcc_admin_menu_settings();
	$menu  = $original['menu'];
	$subs  = $original['submenu'];

	ksort( $menu, SORT_NUMERIC );

	$slugs = array();

	foreach ( $menu as $item ) {
		if ( isset( $item[2] ) && '' !== (string) $item[2] ) {
			$slugs[ (string) $item[2] ] = $item;
		}
	}

	// Quien no puede ver la lista de usuarios tiene «Perfil» en su lugar (así lo hace WordPress).
	if ( isset( $slugs['users.php'] ) && ! fcc_admin_menu_role_can( $role, 'list_users' ) ) {
		$keys  = array_keys( $slugs );
		$pos   = array_search( 'users.php', $keys, true );
		$users = $slugs['users.php'];
		$slugs = array_slice( $slugs, 0, $pos, true )
			+ array( 'profile.php' => array( __( 'Perfil', 'fc-core' ), 'read', 'profile.php', '', isset( $users[4] ) ? $users[4] : '' ) )
			+ array_slice( $slugs, $pos + 1, null, true );
	}

	$order = fcc_admin_menu_merge_order( array_keys( $slugs ), array_values( array_intersect( $set['order'], array_keys( $slugs ) ) ) );

	wp_enqueue_script( 'jquery-ui-sortable' );
	?>
	<div class="fcc-menu-editor">
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="fcc-menu-roles">
			<input type="hidden" name="page" value="<?php echo esc_attr( FC_CORE_SETTINGS_SLUG ); ?>">
			<input type="hidden" name="modulo" value="admin-menu">
			<label for="fcc-menu-role"><strong><?php esc_html_e( 'Menú de', 'fc-core' ); ?></strong></label>
			<select id="fcc-menu-role" name="rol" onchange="this.form.submit()">
				<?php foreach ( $roles as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $role ); ?>><?php echo esc_html( $label . ( ! empty( $saved[ $key ] ) ? ' ✓' : '' ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<noscript><button type="submit" class="button"><?php esc_html_e( 'Ver', 'fc-core' ); ?></button></noscript>
			<span class="fcc-muted">
				<?php
				if ( '_all' === $role ) {
					esc_html_e( 'Se usa en los roles que no tienen menú propio (los marcados con ✓ lo tienen).', 'fc-core' );
				} elseif ( empty( $saved[ $role ] ) ) {
					esc_html_e( 'Este rol aún no tiene menú propio: ahora usa el de «Para todos». Al guardar, tendrá el suyo.', 'fc-core' );
				} else {
					esc_html_e( 'Este rol tiene menú propio.', 'fc-core' );
				}
				?>
			</span>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-fcc-menu-form>
			<input type="hidden" name="action" value="fcc_admin_menu_save">
			<input type="hidden" name="rol" value="<?php echo esc_attr( $role ); ?>">
			<input type="hidden" name="fcc_menu" value="" data-fcc-menu-data>
			<?php wp_nonce_field( 'fcc_admin_menu_save' ); ?>

			<p class="fcc-muted"><?php esc_html_e( 'Arrastra para ordenar, cambia los nombres y desmarca el ojo para ocultar. Abre cada elemento para ver su submenú. Los elementos en gris son de pantallas que este rol no puede abrir de todos modos.', 'fc-core' ); ?></p>

			<ul class="fcc-menu-tree" data-fcc-menu-top data-fcc-native="<?php echo esc_attr( wp_json_encode( array_map( 'strval', array_keys( $slugs ) ) ) ); ?>">
				<?php foreach ( $order as $slug ) : ?>
					<?php
					$item   = $slugs[ $slug ];
					$is_sep = false !== strpos( isset( $item[4] ) ? (string) $item[4] : '', 'wp-menu-separator' );
					$label  = $is_sep ? __( '— Separador —', 'fc-core' ) : fcc_admin_menu_plain( $item[0] );
					$can    = fcc_admin_menu_role_can( $role, (string) $item[1] );
					$lock   = fcc_admin_menu_locked( $slug ) && in_array( $role, array( '_all', 'administrator' ), true );
					$items  = isset( $subs[ $slug ] ) && is_array( $subs[ $slug ] ) ? $subs[ $slug ] : array();
					$sub    = isset( $set['sub'][ $slug ] ) && is_array( $set['sub'][ $slug ] ) ? $set['sub'][ $slug ] : array();

					ksort( $items, SORT_NUMERIC );
					$sub_slugs = array();

					foreach ( $items as $s ) {
						$sub_slugs[ fcc_admin_menu_key( $s[2] ) ] = $s;
					}

					$sub_order = fcc_admin_menu_merge_order( array_keys( $sub_slugs ), array_values( array_intersect( isset( $sub['order'] ) ? (array) $sub['order'] : array(), array_keys( $sub_slugs ) ) ) );
					?>
					<li class="fcc-menu-item<?php echo $can ? '' : ' is-cant'; ?><?php echo $is_sep ? ' is-sep' : ''; ?>" data-slug="<?php echo esc_attr( $slug ); ?>">
						<div class="fcc-menu-row">
							<span class="fcc-menu-handle dashicons dashicons-menu" aria-hidden="true"></span>
							<?php if ( $is_sep ) : ?>
								<span class="fcc-menu-name"><?php echo esc_html( $label ); ?></span>
							<?php else : ?>
								<input type="text" class="fcc-menu-title" name="titles[<?php echo esc_attr( $slug ); ?>]" value="<?php echo esc_attr( isset( $set['titles'][ $slug ] ) ? $set['titles'][ $slug ] : '' ); ?>" placeholder="<?php echo esc_attr( $label ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: elemento. */ __( 'Nombre de «%s»', 'fc-core' ), $label ) ); ?>">
							<?php endif; ?>
							<?php if ( ! $can ) : ?>
								<span class="fcc-pill"><?php esc_html_e( 'Sin permiso', 'fc-core' ); ?></span>
							<?php endif; ?>
							<?php if ( count( $sub_slugs ) > 0 ) : ?>
								<button type="button" class="button-link fcc-menu-toggle" aria-expanded="false">
									<?php
									/* translators: %d: número de elementos del submenú. */
									echo esc_html( sprintf( _n( 'Submenú (%d)', 'Submenú (%d)', count( $sub_slugs ), 'fc-core' ), count( $sub_slugs ) ) );
									?>
								</button>
							<?php endif; ?>
							<label class="fcc-menu-eye" title="<?php echo esc_attr( $lock ? __( 'FC Core no se puede ocultar a los administradores.', 'fc-core' ) : __( 'Visible', 'fc-core' ) ); ?>">
								<input type="checkbox" name="visible[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( ! in_array( $slug, $set['hidden'], true ) || $lock ); ?> <?php disabled( $lock ); ?>>
								<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
								<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: elemento. */ __( 'Mostrar «%s»', 'fc-core' ), $label ) ); ?></span>
							</label>
							<input type="hidden" name="order[]" value="<?php echo esc_attr( $slug ); ?>">
						</div>
						<?php if ( $sub_slugs ) : ?>
							<ul class="fcc-menu-sub" data-parent="<?php echo esc_attr( $slug ); ?>" data-fcc-native="<?php echo esc_attr( wp_json_encode( array_map( 'strval', array_keys( $sub_slugs ) ) ) ); ?>" hidden>
								<?php foreach ( $sub_order as $sslug ) : ?>
									<?php
									$s      = $sub_slugs[ $sslug ];
									$slabel = fcc_admin_menu_plain( $s[0] );
									$scan   = fcc_admin_menu_role_can( $role, (string) $s[1] );
									$shid   = isset( $sub['hidden'] ) && in_array( $sslug, (array) $sub['hidden'], true );
									$stitle = isset( $sub['titles'][ $sslug ] ) ? (string) $sub['titles'][ $sslug ] : '';
									?>
									<li class="fcc-menu-item<?php echo $scan ? '' : ' is-cant'; ?>" data-slug="<?php echo esc_attr( $sslug ); ?>">
										<div class="fcc-menu-row">
											<span class="fcc-menu-handle dashicons dashicons-menu" aria-hidden="true"></span>
											<input type="text" class="fcc-menu-title" name="sub[<?php echo esc_attr( $slug ); ?>][titles][<?php echo esc_attr( $sslug ); ?>]" value="<?php echo esc_attr( $stitle ); ?>" placeholder="<?php echo esc_attr( $slabel ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: elemento. */ __( 'Nombre de «%s»', 'fc-core' ), $slabel ) ); ?>">
											<?php if ( ! $scan ) : ?>
												<span class="fcc-pill"><?php esc_html_e( 'Sin permiso', 'fc-core' ); ?></span>
											<?php endif; ?>
											<label class="fcc-menu-eye">
												<input type="checkbox" name="sub[<?php echo esc_attr( $slug ); ?>][visible][]" value="<?php echo esc_attr( $sslug ); ?>" <?php checked( ! $shid ); ?>>
												<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
												<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: elemento. */ __( 'Mostrar «%s»', 'fc-core' ), $slabel ) ); ?></span>
											</label>
											<input type="hidden" name="sub[<?php echo esc_attr( $slug ); ?>][order][]" value="<?php echo esc_attr( $sslug ); ?>">
										</div>
									</li>
								<?php endforeach; ?>
							</ul>
							<?php foreach ( array_keys( $sub_slugs ) as $sslug ) : ?>
								<input type="hidden" name="sub[<?php echo esc_attr( $slug ); ?>][all][]" value="<?php echo esc_attr( $sslug ); ?>">
							<?php endforeach; ?>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php // Orden de WordPress: con él se sabe si se ha cambiado el orden y qué se ha ocultado. ?>
			<?php foreach ( array_keys( $slugs ) as $nslug ) : ?>
				<input type="hidden" name="all[]" value="<?php echo esc_attr( $nslug ); ?>">
			<?php endforeach; ?>

			<?php if ( 'administrator' !== $role ) : ?>
				<p>
					<label>
						<input type="checkbox" name="block" value="1" <?php checked( $set['block'] ); ?>>
						<?php esc_html_e( 'Bloquear también el acceso: entrar por su dirección a una pantalla oculta da «Sin acceso»', 'fc-core' ); ?>
					</label>
					<br><span class="fcc-muted"><?php esc_html_e( 'Sin marcar, lo oculto solo deja de verse en el menú. A los administradores nunca se les bloquea nada.', 'fc-core' ); ?></span>
				</p>
			<?php endif; ?>

			<p class="fcc-menu-actions">
				<?php submit_button( __( 'Guardar el menú', 'fc-core' ), 'primary', 'submit', false ); ?>
				<?php if ( ! empty( $saved[ $role ] ) ) : ?>
					<button type="submit" name="reset" value="1" class="button" onclick="return confirm(<?php echo esc_attr( wp_json_encode( __( '¿Volver al menú de WordPress para este rol? Se borran sus cambios.', 'fc-core' ) ) ); ?>);"><?php esc_html_e( 'Volver al menú de WordPress', 'fc-core' ); ?></button>
				<?php endif; ?>
			</p>
		</form>
	</div>
	<style>
		.fcc-menu-roles{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin:0 0 12px}
		.fcc-menu-tree,.fcc-menu-sub{list-style:none;margin:0;padding:0}
		.fcc-menu-tree{max-width:720px}
		.fcc-menu-item{margin:0 0 6px}
		.fcc-menu-row{display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:6px 10px}
		.fcc-menu-item.is-sep>.fcc-menu-row{background:#f6f7f7}
		.fcc-menu-item.is-cant>.fcc-menu-row{opacity:.6}
		.fcc-menu-handle{cursor:move;color:#8c8f94}
		.fcc-menu-title{flex:1;min-width:0;border-color:transparent!important;box-shadow:none!important;background:transparent}
		.fcc-menu-title:hover,.fcc-menu-title:focus{border-color:#8c8f94!important;background:#fff}
		.fcc-menu-name{flex:1;color:#646970}
		.fcc-menu-eye{position:relative;display:inline-flex;cursor:pointer;color:var(--wp-admin-theme-color,#2271b1)}
		.fcc-menu-eye input{position:absolute;opacity:0;width:20px;height:20px;margin:0;cursor:pointer}
		.fcc-menu-eye input:not(:checked)+.dashicons:before{content:"\f530";color:#a7aaad}
		.fcc-menu-eye input:focus-visible+.dashicons{outline:2px solid var(--wp-admin-theme-color,#2271b1);border-radius:2px}
		.fcc-menu-eye input:disabled+.dashicons{opacity:.5}
		.fcc-menu-item:has(> .fcc-menu-row .fcc-menu-eye input:not(:checked))>.fcc-menu-row .fcc-menu-title{text-decoration:line-through;color:#a7aaad}
		.fcc-menu-sub{margin:6px 0 10px 30px}
		.fcc-menu-tree .ui-sortable-placeholder{visibility:visible!important;border:1px dashed var(--wp-admin-theme-color,#2271b1);border-radius:6px;background:#f0f6fc;height:38px}
		.fcc-menu-actions{display:flex;gap:8px;align-items:center}
	</style>
	<script>
	jQuery( function ( $ ) {
		var opts = { handle: '.fcc-menu-handle', axis: 'y', tolerance: 'pointer', placeholder: 'ui-sortable-placeholder' };
		$( '[data-fcc-menu-top]' ).sortable( $.extend( { items: '> li' }, opts ) );
		$( '.fcc-menu-sub' ).sortable( $.extend( { items: '> li' }, opts ) );
		// Todo el menú viaja en un solo campo: con cientos de campos sueltos (y con
		// nombres como edit.php?post_type=page) algunos cortafuegos del hosting
		// recortan el envío y se guardaba vacío.
		$( '[data-fcc-menu-form]' ).on( 'submit', function ( e ) {
			var $form = $( this );
			var submitter = e.originalEvent && e.originalEvent.submitter;

			if ( submitter && 'reset' === submitter.name ) {
				return;
			}

			var data = { order: [], all: $form.find( '[data-fcc-menu-top]' ).data( 'fccNative' ) || [], visible: [], titles: {}, sub: {}, block: $form.find( 'input[name="block"]' ).is( ':checked' ) };

			$form.find( '[data-fcc-menu-top] > li' ).each( function () {
				var $li = $( this );
				var slug = String( $li.data( 'slug' ) );
				var $row = $li.children( '.fcc-menu-row' );
				var $eye = $row.find( '.fcc-menu-eye input' );
				var title = $row.find( '.fcc-menu-title' ).val();

				data.order.push( slug );

				if ( $eye.is( ':checked' ) || $eye.is( ':disabled' ) ) {
					data.visible.push( slug );
				}

				if ( title ) {
					data.titles[ slug ] = title;
				}

				$li.children( '.fcc-menu-sub' ).each( function () {
					var sub = { order: [], all: $( this ).data( 'fccNative' ) || [], visible: [], titles: {} };

					$( this ).children( 'li' ).each( function () {
						var sslug = String( $( this ).data( 'slug' ) );
						var $srow = $( this ).children( '.fcc-menu-row' );
						var stitle = $srow.find( '.fcc-menu-title' ).val();

						sub.order.push( sslug );

						if ( $srow.find( '.fcc-menu-eye input' ).is( ':checked' ) ) {
							sub.visible.push( sslug );
						}

						if ( stitle ) {
							sub.titles[ sslug ] = stitle;
						}
					} );

					data.sub[ slug ] = sub;
				} );
			} );

			$form.find( '[data-fcc-menu-data]' ).val( window.btoa( unescape( encodeURIComponent( JSON.stringify( data ) ) ) ) );
			$form.find( '[name]' ).not( '[name="action"], [name="rol"], [name="_wpnonce"], [name="_wp_http_referer"], [data-fcc-menu-data]' ).prop( 'disabled', true );
		} );
		// Al volver con «Atrás», los campos desactivados al enviar se quedarían así.
		window.addEventListener( 'pageshow', function ( e ) {
			if ( e.persisted ) {
				window.location.reload();
			}
		} );
		$( '.fcc-menu-toggle' ).on( 'click', function () {
			var $ul = $( this ).closest( 'li' ).children( '.fcc-menu-sub' );
			var open = $ul.prop( 'hidden' );
			$ul.prop( 'hidden', ! open );
			$( this ).attr( 'aria-expanded', String( open ) );
		} );
	} );
	</script>
	<?php
}

/**
 * Guarda el menú de un rol.
 */
function fcc_admin_menu_save() {
	if ( ! current_user_can( fcc_section_capability( 'escritorio' ) ) || ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ), 403 );
	}

	check_admin_referer( 'fcc_admin_menu_save' );

	$roles = fcc_admin_menu_roles();
	$role  = isset( $_POST['rol'] ) ? sanitize_key( wp_unslash( $_POST['rol'] ) ) : '';

	if ( ! isset( $roles[ $role ] ) ) {
		wp_die( esc_html__( 'Rol desconocido.', 'fc-core' ), 400 );
	}

	$all = fcc_admin_menu_settings();

	if ( ! empty( $_POST['reset'] ) ) {
		unset( $all[ $role ] );
	} else {
		$clean = function ( $values ) {
			return array_values( array_filter( array_map( 'sanitize_text_field', (array) $values ), 'strlen' ) );
		};

		// El editor manda todo en un solo campo (JSON en base64); sin JavaScript llegan los campos sueltos.
		$data = array();

		if ( ! empty( $_POST['fcc_menu'] ) ) {
			$raw  = base64_decode( sanitize_text_field( wp_unslash( $_POST['fcc_menu'] ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- transporte del formulario, no código.
			$data = false !== $raw ? json_decode( $raw, true ) : null;

			if ( ! is_array( $data ) ) {
				wp_die( esc_html__( 'El menú no ha llegado bien al servidor. Recarga la página y vuelve a guardar.', 'fc-core' ), 400 );
			}
		} else {
			// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se limpia en $clean y abajo.
			foreach ( array( 'order', 'all', 'visible', 'titles', 'sub' ) as $field ) {
				$data[ $field ] = isset( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : array();
			}
			$data['block'] = ! empty( $_POST['block'] );
			// phpcs:enable
		}

		$order   = $clean( isset( $data['order'] ) ? $data['order'] : array() );
		$every   = $clean( isset( $data['all'] ) ? $data['all'] : array() );
		$visible = $clean( isset( $data['visible'] ) ? $data['visible'] : array() );
		$titles  = isset( $data['titles'] ) && is_array( $data['titles'] ) ? $data['titles'] : array();
		$subs    = isset( $data['sub'] ) && is_array( $data['sub'] ) ? $data['sub'] : array();

		// Sin la lista de elementos no se sabe qué se ocultó: mejor no guardar que guardar vacío.
		if ( ! $every ) {
			wp_die( esc_html__( 'El menú no ha llegado completo al servidor, así que no se ha guardado nada. Recarga la página y vuelve a intentarlo.', 'fc-core' ), 400 );
		}

		$hidden = array_values( array_diff( $every, $visible ) );

		if ( in_array( $role, array( '_all', 'administrator' ), true ) ) {
			$hidden = array_values( array_filter( $hidden, function ( $slug ) {
				return ! fcc_admin_menu_locked( $slug );
			} ) );
		}

		$set = array(
			'order'  => $order,
			'hidden' => $hidden,
			'titles' => array(),
			'sub'    => array(),
			'block'  => 'administrator' !== $role && ! empty( $data['block'] ),
		);

		foreach ( $titles as $slug => $title ) {
			$title = sanitize_text_field( (string) $title );

			if ( '' !== $title ) {
				$set['titles'][ sanitize_text_field( (string) $slug ) ] = $title;
			}
		}

		foreach ( $subs as $parent => $sub ) {
			if ( ! is_array( $sub ) ) {
				continue;
			}

			$parent = sanitize_text_field( (string) $parent );
			$sorder = $clean( isset( $sub['order'] ) ? $sub['order'] : array() );
			$sall   = $clean( isset( $sub['all'] ) ? $sub['all'] : array() );
			$svis   = $clean( isset( $sub['visible'] ) ? $sub['visible'] : array() );
			$stit   = array();

			foreach ( isset( $sub['titles'] ) && is_array( $sub['titles'] ) ? $sub['titles'] : array() as $slug => $title ) {
				$title = sanitize_text_field( (string) $title );

				if ( '' !== $title ) {
					$stit[ sanitize_text_field( (string) $slug ) ] = $title;
				}
			}

			$shid = array_values( array_diff( $sall, $svis ) );

			// Solo se guarda lo que cambia algo: nombre, oculto u orden distinto del de WordPress.
			if ( $shid || $stit || $sorder !== $sall ) {
				$set['sub'][ $parent ] = array(
					'order'  => $sorder,
					'hidden' => $shid,
					'titles' => $stit,
				);
			}
		}

		// Si el orden es el de WordPress, no se guarda (así los elementos nuevos caen en su sitio).
		if ( $order === $every ) {
			$set['order'] = array();
		}

		$all[ $role ] = $set;
	}

	update_option( 'fcc_admin_menu', $all, false );

	add_settings_error( 'fcc_admin_menu', 'fcc_admin_menu_saved', ! empty( $_POST['reset'] ) ? __( 'Menú de WordPress recuperado para este rol.', 'fc-core' ) : __( 'Menú guardado.', 'fc-core' ), 'success' );
	set_transient( 'settings_errors', get_settings_errors(), 30 );

	wp_safe_redirect( add_query_arg( array( 'rol' => $role, 'settings-updated' => 'true' ), fcc_module_url( 'admin-menu' ) ) );
	exit;
}

/**
 * Línea de estado.
 *
 * @return string
 */
function fcc_admin_menu_status() {
	$all = fcc_admin_menu_settings();

	if ( ! $all ) {
		return __( 'Todos los roles ven el menú de WordPress.', 'fc-core' );
	}

	$roles = fcc_admin_menu_roles();
	$names = array();

	foreach ( array_keys( $all ) as $key ) {
		if ( isset( $roles[ $key ] ) ) {
			$names[] = '_all' === $key ? __( 'Para todos', 'fc-core' ) : $roles[ $key ];
		}
	}

	/* translators: %s: lista de roles. */
	return sprintf( __( 'Menú propio: %s.', 'fc-core' ), implode( ', ', $names ) );
}

/**
 * Aviso si Adminino también cambia el menú lateral.
 *
 * @return string
 */
function fcc_admin_menu_alert() {
	if ( class_exists( 'MK_Admin_Menu', false ) && ( get_option( 'mk_ame_settings' ) || get_option( 'mk_ame_menu_scopes' ) ) ) {
		return esc_html__( 'Adminino también cambia el menú lateral: deja su editor de menú sin cambios o desactívalo, este módulo lo sustituye.', 'fc-core' );
	}

	return '';
}

if ( fcc_module_active( 'admin-menu' ) && is_admin() && ! is_network_admin() ) {
	add_action( 'admin_menu', 'fcc_admin_menu_apply', PHP_INT_MAX );
	add_filter( 'custom_menu_order', 'fcc_admin_menu_custom_order', PHP_INT_MAX );
	add_filter( 'menu_order', 'fcc_admin_menu_order', PHP_INT_MAX );
	add_action( 'admin_head', 'fcc_admin_menu_css' );
	add_action( 'current_screen', 'fcc_admin_menu_block' );
	add_action( 'admin_post_fcc_admin_menu_save', 'fcc_admin_menu_save' );
}
