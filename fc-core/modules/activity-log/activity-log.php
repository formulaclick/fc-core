<?php
/**
 * Módulo «Registro de actividad»: quién ha hecho qué en la web y cuándo.
 *
 * Apunta accesos (correctos, fallidos, salidas e IP bloqueadas), contenido
 * (crear, publicar, modificar, despublicar, papelera, borrar), medios,
 * menús, usuarios (altas, bajas, roles y contraseñas), plugins, temas,
 * actualizaciones, los ajustes principales de WordPress y los módulos de FC
 * Core. Cada línea dice también si llegó por el escritorio, la API REST
 * (MCP, Modular…), cron o WP-CLI.
 *
 * Se guarda en la tabla {prefijo}fcc_activity y se borra lo que tiene más de
 * 365 días (filtro fcc_activity_days); se puede vaciar con un botón. Se ve en FC Core > Registro de
 * actividad, solo administradores.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Versión de la tabla.
 */
const FC_CORE_ACTIVITY_DB = '1';

/**
 * Nombre de la tabla.
 *
 * @return string
 */
function fcc_activity_table() {
	global $wpdb;

	return $wpdb->prefix . 'fcc_activity';
}

/**
 * Crea la tabla y la limpieza diaria si faltan.
 */
function fcc_activity_install() {
	if ( FC_CORE_ACTIVITY_DB === get_option( 'fcc_activity_db' ) ) {
		return;
	}

	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = fcc_activity_table();
	$collate = $wpdb->get_charset_collate();

	dbDelta(
		"CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created datetime NOT NULL,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  user_login varchar(60) NOT NULL DEFAULT '',
  ip varchar(45) NOT NULL DEFAULT '',
  context varchar(10) NOT NULL DEFAULT '',
  event varchar(40) NOT NULL DEFAULT '',
  object_type varchar(20) NOT NULL DEFAULT '',
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  title varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY created (created),
  KEY event (event),
  KEY user_id (user_id)
) {$collate};"
	);

	update_option( 'fcc_activity_db', FC_CORE_ACTIVITY_DB, false );
}
add_action( 'admin_init', 'fcc_activity_install' );

/**
 * Programa la limpieza diaria.
 */
function fcc_activity_schedule() {
	if ( ! wp_next_scheduled( 'fcc_activity_prune' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'fcc_activity_prune' );
	}
}
add_action( 'admin_init', 'fcc_activity_schedule' );

/**
 * Días que se guarda el registro de actividad.
 *
 * @return int
 */
function fcc_activity_days() {
	/**
	 * Días que se guarda el registro de actividad.
	 *
	 * @param int $days 365 por defecto.
	 */
	return max( 1, (int) apply_filters( 'fcc_activity_days', 365 ) );
}

/**
 * Borra lo que tiene más de un año.
 */
function fcc_activity_prune() {
	global $wpdb;

	$days  = fcc_activity_days();
	$table = fcc_activity_table();

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tabla propia.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created < %s", gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) );
}
add_action( 'fcc_activity_prune', 'fcc_activity_prune' );

/**
 * Borra todo el registro (botón de FC Core > Registros).
 *
 * @return int Filas borradas.
 */
function fcc_activity_clear() {
	global $wpdb;

	fcc_activity_install();
	$table = fcc_activity_table();

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tabla propia.
	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	$wpdb->query( "TRUNCATE TABLE {$table}" );
	// phpcs:enable

	return $total;
}

/**
 * Acciones que se apuntan, por grupo.
 *
 * @return array Grupo => array( 'label' => nombre, 'events' => acción => texto ).
 */
function fcc_activity_events() {
	return array(
		'acceso'    => array(
			'label'  => __( 'Accesos', 'fc-core' ),
			'events' => array(
				'login'        => __( 'Ha entrado', 'fc-core' ),
				'login_failed' => __( 'Acceso fallido', 'fc-core' ),
				'logout'       => __( 'Ha salido', 'fc-core' ),
				'login_locked' => __( 'IP bloqueada por intentos fallidos', 'fc-core' ),
			),
		),
		'contenido' => array(
			'label'  => __( 'Contenido', 'fc-core' ),
			'events' => array(
				'post_created'     => __( 'Ha creado', 'fc-core' ),
				'post_published'   => __( 'Ha publicado', 'fc-core' ),
				'post_updated'     => __( 'Ha modificado', 'fc-core' ),
				'post_unpublished' => __( 'Ha despublicado', 'fc-core' ),
				'post_trashed'     => __( 'Ha enviado a la papelera', 'fc-core' ),
				'post_restored'    => __( 'Ha sacado de la papelera', 'fc-core' ),
				'post_deleted'     => __( 'Ha borrado', 'fc-core' ),
				'media_added'      => __( 'Ha subido', 'fc-core' ),
				'media_deleted'    => __( 'Ha borrado el archivo', 'fc-core' ),
				'menu_updated'     => __( 'Ha modificado el menú', 'fc-core' ),
			),
		),
		'usuarios'  => array(
			'label'  => __( 'Usuarios', 'fc-core' ),
			'events' => array(
				'user_created'  => __( 'Ha creado el usuario', 'fc-core' ),
				'user_deleted'  => __( 'Ha borrado el usuario', 'fc-core' ),
				'user_role'     => __( 'Ha cambiado el rol de', 'fc-core' ),
				'user_password' => __( 'Ha cambiado la contraseña de', 'fc-core' ),
				'user_renamed'  => __( 'Ha cambiado el nombre de usuario', 'fc-core' ),
			),
		),
		'sistema'   => array(
			'label'  => __( 'Plugins, temas y actualizaciones', 'fc-core' ),
			'events' => array(
				'plugin_installed'   => __( 'Ha instalado el plugin', 'fc-core' ),
				'plugin_updated'     => __( 'Ha actualizado el plugin', 'fc-core' ),
				'plugin_activated'   => __( 'Ha activado el plugin', 'fc-core' ),
				'plugin_deactivated' => __( 'Ha desactivado el plugin', 'fc-core' ),
				'plugin_deleted'     => __( 'Ha borrado el plugin', 'fc-core' ),
				'theme_installed'    => __( 'Ha instalado el tema', 'fc-core' ),
				'theme_updated'      => __( 'Ha actualizado el tema', 'fc-core' ),
				'theme_switched'     => __( 'Ha cambiado el tema a', 'fc-core' ),
				'core_updated'       => __( 'Ha actualizado WordPress a', 'fc-core' ),
			),
		),
		'ajustes'   => array(
			'label'  => __( 'Ajustes', 'fc-core' ),
			'events' => array(
				'option_updated'  => __( 'Ha cambiado el ajuste', 'fc-core' ),
				'modules_updated' => __( 'Ha cambiado los módulos de FC Core', 'fc-core' ),
			),
		),
	);
}

/**
 * Texto de una acción.
 *
 * @param string $event Acción.
 * @return string
 */
function fcc_activity_event_label( $event ) {
	foreach ( fcc_activity_events() as $group ) {
		if ( isset( $group['events'][ $event ] ) ) {
			return $group['events'][ $event ];
		}
	}

	return $event;
}

/**
 * Apunta una acción.
 *
 * @param string       $event       Acción (ver fcc_activity_events()).
 * @param string       $object_type Tipo: post, user, plugin, theme, option, etc.
 * @param int          $object_id   ID del objeto, si tiene.
 * @param string       $title       Nombre del objeto.
 * @param WP_User|null $user        Quién (el usuario actual si no se da).
 */
function fcc_activity_add( $event, $object_type = '', $object_id = 0, $title = '', $user = null ) {
	global $wpdb;

	$user = $user instanceof WP_User ? $user : wp_get_current_user();
	$row  = array(
		'created'     => gmdate( 'Y-m-d H:i:s' ),
		'user_id'     => $user && $user->exists() ? (int) $user->ID : 0,
		'user_login'  => $user && $user->exists() ? substr( (string) $user->user_login, 0, 60 ) : '',
		'ip'          => substr( (string) fcc_client_ip(), 0, 45 ),
		'context'     => fcc_request_context(),
		'event'       => substr( (string) $event, 0, 40 ),
		'object_type' => substr( (string) $object_type, 0, 20 ),
		'object_id'   => (int) $object_id,
		'title'       => mb_substr( wp_strip_all_tags( (string) $title ), 0, 255 ),
	);

	/**
	 * ¿Se deja sin apuntar esta acción?
	 *
	 * @param bool  $skip false.
	 * @param array $row  Lo que se va a guardar.
	 */
	if ( apply_filters( 'fcc_activity_skip', false, $row ) ) {
		return;
	}

	// Guardar dos veces seguidas lo mismo (el editor de bloques guarda en dos peticiones) cuenta una vez.
	$key = 'fcc_act_' . md5( $row['user_id'] . '|' . $row['event'] . '|' . $row['object_type'] . '|' . $row['object_id'] . '|' . $row['title'] );

	if ( in_array( $row['event'], array( 'post_updated', 'menu_updated', 'option_updated' ), true ) ) {
		if ( get_transient( $key ) ) {
			return;
		}

		set_transient( $key, 1, MINUTE_IN_SECONDS );
	}

	fcc_activity_install();

	$wpdb->insert( fcc_activity_table(), $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- tabla propia.
}

/*
 * Accesos.
 */

/**
 * Acceso correcto (sin doble autenticación; con ella se apunta al pasarla).
 *
 * @param string  $login Usuario.
 * @param WP_User $user  Usuario.
 */
function fcc_activity_login( $login, $user ) {
	fcc_activity_add( 'login', 'user', $user->ID, $login, $user );
}
add_action( 'wp_login', 'fcc_activity_login', 10, 2 );

/**
 * Acceso tras la doble autenticación.
 *
 * @param WP_User $user Usuario.
 */
function fcc_activity_login_2fa( $user ) {
	fcc_activity_add( 'login', 'user', $user->ID, $user->user_login, $user );
}
add_action( 'fcc_2fa_verified', 'fcc_activity_login_2fa' );

/**
 * Acceso fallido. Mientras la IP está bloqueada no se apunta cada intento.
 *
 * @param string        $username Usuario escrito.
 * @param WP_Error|null $error    Error.
 */
function fcc_activity_login_failed( $username, $error = null ) {
	if ( is_wp_error( $error ) && in_array( 'fcc_login_locked', $error->get_error_codes(), true ) ) {
		return;
	}

	fcc_activity_add( 'login_failed', 'user', 0, $username, new WP_User() );
}
add_action( 'wp_login_failed', 'fcc_activity_login_failed', 10, 2 );

/**
 * Salida.
 *
 * @param int $user_id Usuario.
 */
function fcc_activity_logout( $user_id = 0 ) {
	$user = get_userdata( (int) $user_id );

	if ( $user ) {
		fcc_activity_add( 'logout', 'user', $user->ID, $user->user_login, $user );
	}
}
add_action( 'wp_logout', 'fcc_activity_logout' );

/**
 * IP bloqueada por el módulo «Límite de intentos de acceso».
 *
 * @param string $ip       IP.
 * @param int    $until    Hasta cuándo.
 * @param string $username Último usuario probado.
 */
function fcc_activity_login_locked( $ip, $until, $username ) {
	fcc_activity_add( 'login_locked', 'ip', 0, $ip . ' (' . $username . ')', new WP_User() );
}
add_action( 'fcc_login_locked', 'fcc_activity_login_locked', 10, 3 );

/*
 * Contenido.
 */

/**
 * ¿Se apunta este tipo de contenido?
 *
 * @param string $type Tipo.
 * @return bool
 */
function fcc_activity_post_type_logged( $type ) {
	$skip = array( 'revision', 'nav_menu_item', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_global_styles', 'wp_font_family', 'wp_font_face', 'attachment', 'acf-field', 'scheduled-action' );

	/**
	 * Tipos de contenido que no se apuntan.
	 *
	 * @param string[] $skip Tipos.
	 */
	return ! in_array( $type, (array) apply_filters( 'fcc_activity_skip_post_types', $skip ), true );
}

/**
 * Título de una entrada para el registro.
 *
 * @param WP_Post $post Entrada.
 * @return string
 */
function fcc_activity_post_title( $post ) {
	$type  = get_post_type_object( $post->post_type );
	$title = '' !== $post->post_title ? $post->post_title : __( '(sin título)', 'fc-core' );

	return ( $type ? $type->labels->singular_name . ': ' : '' ) . $title;
}

/**
 * Cambios de estado: crear, publicar, despublicar, papelera.
 *
 * @param string  $new_status Estado nuevo.
 * @param string  $old_status Estado anterior.
 * @param WP_Post $post       Entrada.
 */
function fcc_activity_transition( $new_status, $old_status, $post ) {
	$new = $new_status;
	$old = $old_status;

	if ( $new === $old || 'auto-draft' === $new || 'inherit' === $new || ! fcc_activity_post_type_logged( $post->post_type ) || wp_is_post_autosave( $post ) ) {
		return;
	}

	if ( 'trash' === $new ) {
		$event = 'post_trashed';
	} elseif ( 'trash' === $old ) {
		$event = 'post_restored';
	} elseif ( 'publish' === $new ) {
		$event = 'post_published';
	} elseif ( in_array( $old, array( 'new', 'auto-draft' ), true ) ) {
		$event = 'post_created';
	} elseif ( 'publish' === $old ) {
		$event = 'post_unpublished';
	} else {
		return;
	}

	fcc_activity_add( $event, 'post', $post->ID, fcc_activity_post_title( $post ) );
}
add_action( 'transition_post_status', 'fcc_activity_transition', 10, 3 );

/**
 * Cambios sin cambiar de estado.
 *
 * @param int     $post_id Entrada.
 * @param WP_Post $after   Después.
 * @param WP_Post $before  Antes.
 */
function fcc_activity_post_updated( $post_id, $after, $before ) {
	if ( $after->post_status !== $before->post_status || in_array( $after->post_status, array( 'auto-draft', 'trash', 'inherit' ), true ) ) {
		return;
	}

	if ( ! fcc_activity_post_type_logged( $after->post_type ) || wp_is_post_autosave( $after ) || wp_is_post_revision( $after ) ) {
		return;
	}

	fcc_activity_add( 'post_updated', 'post', $post_id, fcc_activity_post_title( $after ) );
}
add_action( 'post_updated', 'fcc_activity_post_updated', 10, 3 );

/**
 * Borrado definitivo.
 *
 * @param int     $post_id Entrada.
 * @param WP_Post $post    Entrada.
 */
function fcc_activity_post_deleted( $post_id, $post = null ) {
	$post = $post instanceof WP_Post ? $post : get_post( $post_id );

	if ( ! $post || 'auto-draft' === $post->post_status || ! fcc_activity_post_type_logged( $post->post_type ) ) {
		return;
	}

	fcc_activity_add( 'post_deleted', 'post', $post_id, fcc_activity_post_title( $post ) );
}
add_action( 'before_delete_post', 'fcc_activity_post_deleted', 10, 2 );

/**
 * Archivo subido.
 *
 * @param int $id Adjunto.
 */
function fcc_activity_media_added( $id ) {
	fcc_activity_add( 'media_added', 'attachment', $id, basename( (string) get_attached_file( $id ) ) );
}
add_action( 'add_attachment', 'fcc_activity_media_added' );

/**
 * Archivo borrado.
 *
 * @param int $id Adjunto.
 */
function fcc_activity_media_deleted( $id ) {
	fcc_activity_add( 'media_deleted', 'attachment', $id, basename( (string) get_attached_file( $id ) ) );
}
add_action( 'delete_attachment', 'fcc_activity_media_deleted' );

/**
 * Menú guardado.
 *
 * @param int $menu_id Menú.
 */
function fcc_activity_menu_updated( $menu_id ) {
	$menu = wp_get_nav_menu_object( $menu_id );

	fcc_activity_add( 'menu_updated', 'menu', $menu_id, $menu ? $menu->name : '' );
}
add_action( 'wp_update_nav_menu', 'fcc_activity_menu_updated' );

/*
 * Usuarios.
 */

/**
 * Usuario creado.
 *
 * @param int $user_id Usuario.
 */
function fcc_activity_user_created( $user_id ) {
	$user = get_userdata( $user_id );

	fcc_activity_add( 'user_created', 'user', $user_id, $user ? $user->user_login . ' (' . implode( ', ', $user->roles ) . ')' : '' );
}
add_action( 'user_register', 'fcc_activity_user_created' );

/**
 * Usuario borrado.
 *
 * @param int $user_id Usuario.
 */
function fcc_activity_user_deleted( $user_id ) {
	$user = get_userdata( $user_id );

	fcc_activity_add( 'user_deleted', 'user', $user_id, $user ? $user->user_login : '' );
}
add_action( 'delete_user', 'fcc_activity_user_deleted' );

/**
 * Rol cambiado (no al crear el usuario).
 *
 * @param int      $user_id   Usuario.
 * @param string   $role      Rol nuevo.
 * @param string[] $old_roles Roles anteriores.
 */
function fcc_activity_user_role( $user_id, $role, $old_roles ) {
	if ( empty( $old_roles ) ) {
		return;
	}

	$user = get_userdata( $user_id );

	fcc_activity_add( 'user_role', 'user', $user_id, ( $user ? $user->user_login : '' ) . ': ' . implode( ', ', (array) $old_roles ) . ' → ' . $role );
}
add_action( 'set_user_role', 'fcc_activity_user_role', 10, 3 );

/**
 * Contraseña cambiada desde el perfil o por un administrador.
 *
 * @param int     $user_id  Usuario.
 * @param WP_User $old_user Datos anteriores.
 */
function fcc_activity_profile_update( $user_id, $old_user ) {
	$user = get_userdata( $user_id );

	if ( $user && $old_user instanceof WP_User && $user->user_pass !== $old_user->user_pass ) {
		fcc_activity_add( 'user_password', 'user', $user_id, $user->user_login );
	}
}
add_action( 'profile_update', 'fcc_activity_profile_update', 10, 2 );

/**
 * Contraseña cambiada con «He olvidado mi contraseña».
 *
 * @param WP_User $user Usuario.
 */
function fcc_activity_password_reset( $user ) {
	fcc_activity_add( 'user_password', 'user', $user->ID, $user->user_login, $user );
}
add_action( 'after_password_reset', 'fcc_activity_password_reset' );

/*
 * Plugins, temas y actualizaciones.
 */

/**
 * Nombre de un plugin a partir de su archivo.
 *
 * @param string $plugin plugin/plugin.php.
 * @return string
 */
function fcc_activity_plugin_name( $plugin ) {
	$file = WP_PLUGIN_DIR . '/' . $plugin;

	if ( is_readable( $file ) ) {
		$data = get_file_data( $file, array( 'name' => 'Plugin Name' ) );

		if ( ! empty( $data['name'] ) ) {
			return $data['name'];
		}
	}

	return dirname( $plugin ) !== '.' ? dirname( $plugin ) : $plugin;
}

/**
 * Plugin activado.
 *
 * @param string $plugin Plugin.
 */
function fcc_activity_plugin_activated( $plugin ) {
	fcc_activity_add( 'plugin_activated', 'plugin', 0, fcc_activity_plugin_name( $plugin ) );
}
add_action( 'activated_plugin', 'fcc_activity_plugin_activated' );

/**
 * Plugin desactivado.
 *
 * @param string $plugin Plugin.
 */
function fcc_activity_plugin_deactivated( $plugin ) {
	fcc_activity_add( 'plugin_deactivated', 'plugin', 0, fcc_activity_plugin_name( $plugin ) );
}
add_action( 'deactivated_plugin', 'fcc_activity_plugin_deactivated' );

/**
 * Plugin borrado.
 *
 * @param string $plugin  Plugin.
 * @param bool   $deleted Si se ha borrado.
 */
function fcc_activity_plugin_deleted( $plugin, $deleted ) {
	if ( $deleted ) {
		fcc_activity_add( 'plugin_deleted', 'plugin', 0, dirname( $plugin ) !== '.' ? dirname( $plugin ) : $plugin );
	}
}
add_action( 'deleted_plugin', 'fcc_activity_plugin_deleted', 10, 2 );

/**
 * Instalaciones y actualizaciones.
 *
 * @param WP_Upgrader $upgrader Instalador.
 * @param array       $extra    Qué se ha hecho.
 */
function fcc_activity_upgrader( $upgrader, $extra ) {
	$type   = isset( $extra['type'] ) ? $extra['type'] : '';
	$action = isset( $extra['action'] ) ? $extra['action'] : '';

	if ( 'core' === $type && 'update' === $action ) {
		fcc_activity_add( 'core_updated', 'core', 0, get_bloginfo( 'version' ) );
		return;
	}

	if ( ! in_array( $type, array( 'plugin', 'theme' ), true ) ) {
		return;
	}

	if ( 'install' === $action ) {
		$data = 'plugin' === $type ? ( isset( $upgrader->new_plugin_data ) ? $upgrader->new_plugin_data : array() ) : ( isset( $upgrader->new_theme_data ) ? $upgrader->new_theme_data : array() );
		$name = ! empty( $data['Name'] ) ? $data['Name'] : ( isset( $upgrader->result['destination_name'] ) ? $upgrader->result['destination_name'] : '' );

		fcc_activity_add( $type . '_installed', $type, 0, $name );
		return;
	}

	if ( 'update' !== $action ) {
		return;
	}

	$items = 'plugin' === $type ? ( isset( $extra['plugins'] ) ? (array) $extra['plugins'] : ( isset( $extra['plugin'] ) ? array( $extra['plugin'] ) : array() ) ) : ( isset( $extra['themes'] ) ? (array) $extra['themes'] : ( isset( $extra['theme'] ) ? array( $extra['theme'] ) : array() ) );

	foreach ( $items as $item ) {
		if ( 'plugin' === $type ) {
			$name    = fcc_activity_plugin_name( $item );
			$data    = get_file_data( WP_PLUGIN_DIR . '/' . $item, array( 'version' => 'Version' ) );
			$version = isset( $data['version'] ) ? $data['version'] : '';
		} else {
			$theme   = wp_get_theme( $item );
			$name    = $theme->exists() ? $theme->get( 'Name' ) : $item;
			$version = $theme->exists() ? $theme->get( 'Version' ) : '';
		}

		fcc_activity_add( $type . '_updated', $type, 0, trim( $name . ' ' . $version ) );
	}
}
add_action( 'upgrader_process_complete', 'fcc_activity_upgrader', 10, 2 );

/**
 * Tema cambiado.
 *
 * @param string $name Nombre del tema nuevo.
 */
function fcc_activity_theme_switched( $name ) {
	fcc_activity_add( 'theme_switched', 'theme', 0, $name );
}
add_action( 'switch_theme', 'fcc_activity_theme_switched' );

/*
 * Ajustes.
 */

/**
 * Ajustes de WordPress que se apuntan.
 *
 * @return array Opción => nombre.
 */
function fcc_activity_options() {
	/**
	 * Ajustes que se apuntan al cambiar.
	 *
	 * @param array $options Opción => nombre visible.
	 */
	return (array) apply_filters(
		'fcc_activity_options',
		array(
			'blogname'            => __( 'Título del sitio', 'fc-core' ),
			'blogdescription'     => __( 'Descripción corta', 'fc-core' ),
			'siteurl'             => __( 'Dirección de WordPress', 'fc-core' ),
			'home'                => __( 'Dirección del sitio', 'fc-core' ),
			'admin_email'         => __( 'Email de administración', 'fc-core' ),
			'users_can_register'  => __( 'Cualquiera puede registrarse', 'fc-core' ),
			'default_role'        => __( 'Rol por defecto de los nuevos usuarios', 'fc-core' ),
			'permalink_structure' => __( 'Enlaces permanentes', 'fc-core' ),
			'blog_public'         => __( 'Visibilidad en buscadores', 'fc-core' ),
			'show_on_front'       => __( 'Tu página de inicio muestra', 'fc-core' ),
			'page_on_front'       => __( 'Página de inicio', 'fc-core' ),
			'WPLANG'              => __( 'Idioma', 'fc-core' ),
			'fcc_maintenance'     => __( 'Modo mantenimiento', 'fc-core' ),
		)
	);
}

/**
 * Ajuste cambiado.
 *
 * @param string $option Opción.
 * @param mixed  $old    Valor anterior.
 * @param mixed  $value  Valor nuevo.
 */
function fcc_activity_option_updated( $option, $old, $value ) {
	if ( 'fcc_modules' === $option ) {
		$old   = array_filter( array_map( 'strval', (array) $old ) );
		$value = array_filter( array_map( 'strval', (array) $value ) );
		$parts = array();

		foreach ( array_diff( $value, $old ) as $key ) {
			$parts[] = '+' . $key;
		}

		foreach ( array_diff( $old, $value ) as $key ) {
			$parts[] = '−' . $key;
		}

		if ( $parts ) {
			fcc_activity_add( 'modules_updated', 'option', 0, implode( ' ', $parts ) );
		}

		return;
	}

	$options = fcc_activity_options();

	if ( ! isset( $options[ $option ] ) || $old === $value ) {
		return;
	}

	$show = is_scalar( $value ) && is_scalar( $old ) && strlen( (string) $value ) < 80;

	fcc_activity_add( 'option_updated', 'option', 0, $options[ $option ] . ( $show ? ': ' . $old . ' → ' . $value : '' ) );
}
add_action( 'updated_option', 'fcc_activity_option_updated', 10, 3 );

/*
 * Pantalla del registro.
 */

/**
 * Pestaña «Actividad» en FC Core > Registros.
 *
 * @param array $tabs Registros.
 * @return array
 */
function fcc_activity_log_tab( $tabs ) {
	$tabs['registro-actividad'] = array(
		'label'  => __( 'Actividad', 'fc-core' ),
		'render' => 'fcc_activity_render',
		'clear'  => 'fcc_activity_clear',
	);

	return $tabs;
}
add_filter( 'fcc_log_tabs', 'fcc_activity_log_tab', 10 );

/**
 * Texto de dónde llegó la acción.
 *
 * @param string $context Contexto guardado.
 * @return string
 */
function fcc_activity_context_label( $context ) {
	$labels = array(
		'rest' => __( 'API', 'fc-core' ),
		'cron' => __( 'Automático', 'fc-core' ),
		'cli'  => __( 'WP-CLI', 'fc-core' ),
	);

	return isset( $labels[ $context ] ) ? $labels[ $context ] : '';
}

/**
 * Pinta el registro.
 */
function fcc_activity_render() {
	global $wpdb;

	if ( ! current_user_can( fcc_section_capability( 'registro-actividad' ) ) ) {
		return;
	}

	fcc_activity_install();

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- filtros de una pantalla de solo lectura.
	$group  = isset( $_GET['grupo'] ) ? sanitize_key( wp_unslash( $_GET['grupo'] ) ) : '';
	$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	// phpcs:enable

	$groups = fcc_activity_events();
	$table  = fcc_activity_table();
	$where  = array( '1=1' );
	$args   = array();

	if ( isset( $groups[ $group ] ) ) {
		$events  = array_keys( $groups[ $group ]['events'] );
		$where[] = 'event IN (' . implode( ',', array_fill( 0, count( $events ), '%s' ) ) . ')';
		$args    = array_merge( $args, $events );
	}

	if ( '' !== $search ) {
		$like    = '%' . $wpdb->esc_like( $search ) . '%';
		$where[] = '(title LIKE %s OR user_login LIKE %s OR ip LIKE %s)';
		$args    = array_merge( $args, array( $like, $like, $like ) );
	}

	$per   = 50;
	$sql   = implode( ' AND ', $where );
	$count = "SELECT COUNT(*) FROM {$table} WHERE {$sql}";
	$list  = "SELECT * FROM {$table} WHERE {$sql} ORDER BY id DESC LIMIT %d OFFSET %d";

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- tabla propia; la consulta se arma con marcadores.
	$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( $count, $args ) ) : $wpdb->get_var( $count ) );
	$rows  = $wpdb->get_results( $wpdb->prepare( $list, array_merge( $args, array( $per, ( $paged - 1 ) * $per ) ) ) );
	// phpcs:enable

	$days = fcc_activity_days();
	?>
		<p class="description">
			<?php
			/* translators: %d: días. */
			echo esc_html( sprintf( __( 'Quién ha hecho qué en la web. Se guardan los últimos %d días.', 'fc-core' ), $days ) );
			?>
		</p>

		<form method="get" style="margin:12px 0">
			<?php fcc_logs_filter_fields( 'registro-actividad' ); ?>
			<select name="grupo">
				<option value=""><?php esc_html_e( 'Todo', 'fc-core' ); ?></option>
				<?php foreach ( $groups as $key => $data ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $group, $key ); ?>><?php echo esc_html( $data['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Usuario, IP o texto', 'fc-core' ); ?>">
			<?php submit_button( __( 'Filtrar', 'fc-core' ), 'secondary', '', false ); ?>
		</form>

		<table class="widefat striped">
			<thead>
				<tr>
					<th style="width:150px"><?php esc_html_e( 'Fecha', 'fc-core' ); ?></th>
					<th style="width:180px"><?php esc_html_e( 'Usuario', 'fc-core' ); ?></th>
					<th><?php esc_html_e( 'Acción', 'fc-core' ); ?></th>
					<th style="width:140px"><?php esc_html_e( 'IP', 'fc-core' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="4"><?php esc_html_e( 'No hay nada apuntado.', 'fc-core' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( (array) $rows as $row ) : ?>
					<?php
					$title = esc_html( $row->title );

					if ( 'post' === $row->object_type && $row->object_id && get_edit_post_link( (int) $row->object_id ) ) {
						$title = '<a href="' . esc_url( (string) get_edit_post_link( (int) $row->object_id ) ) . '">' . $title . '</a>';
					}

					$via = fcc_activity_context_label( $row->context );
					?>
					<tr>
						<td><?php echo esc_html( wp_date( 'd/m/Y H:i:s', strtotime( $row->created . ' UTC' ) ) ); ?></td>
						<td>
							<?php echo $row->user_login ? esc_html( $row->user_login ) : '—'; ?>
							<?php if ( $via ) : ?>
								<span class="description">(<?php echo esc_html( $via ); ?>)</span>
							<?php endif; ?>
						</td>
						<td><strong><?php echo esc_html( fcc_activity_event_label( $row->event ) ); ?></strong> <?php echo $title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado arriba. ?></td>
						<td><?php echo esc_html( $row->ip ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<?php
		$links = paginate_links(
			array(
				'base'    => add_query_arg( 'paged', '%#%' ),
				'format'  => '',
				'current' => $paged,
				'total'   => (int) ceil( $total / $per ),
			)
		);

		if ( $links ) {
			echo '<div class="tablenav"><div class="tablenav-pages" style="margin:12px 0">' . wp_kses_post( $links ) . '</div></div>';
		}
		?>
	<?php
}

/**
 * Línea de estado en su tarjeta.
 *
 * @return string HTML.
 */
function fcc_activity_status() {
	return '<a href="' . esc_url( fcc_logs_url( 'registro-actividad' ) ) . '">' . esc_html__( 'Ver el registro', 'fc-core' ) . '</a>';
}

/**
 * Últimas entradas del registro.
 *
 * @param int    $limit  Cuántas.
 * @param string $search Texto que tiene que llevar el título (opcional).
 * @return array Filas.
 */
function fcc_activity_latest( $limit = 6, $search = '' ) {
	global $wpdb;

	if ( ! get_option( 'fcc_activity_db' ) ) {
		return array();
	}

	$table = fcc_activity_table();

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tabla propia.
	if ( '' !== $search ) {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE title LIKE %s ORDER BY id DESC LIMIT %d", '%' . $wpdb->esc_like( $search ) . '%', $limit ) );
	} else {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", $limit ) );
	}
	// phpcs:enable

	return (array) $rows;
}

/**
 * Lista corta de entradas (portada y fichas).
 *
 * @param array $rows Filas.
 */
function fcc_activity_feed( $rows ) {
	echo '<ul class="fcc-feed">';

	foreach ( $rows as $row ) {
		$time = strtotime( $row->created . ' UTC' );
		$when = wp_date( 'Y-m-d', $time ) === wp_date( 'Y-m-d' ) ? wp_date( 'H:i', $time ) : wp_date( 'd/m', $time );
		$who  = $row->user_login ? $row->user_login : ( $row->ip ? $row->ip : '—' );
		$via  = fcc_activity_context_label( $row->context );

		printf(
			'<li><span class="fcc-feed-time">%s</span><span><strong>%s</strong>%s %s %s</span></li>',
			esc_html( $when ),
			esc_html( $who ),
			$via ? ' <span class="fcc-muted">(' . esc_html( $via ) . ')</span>' : '',
			esc_html( lcfirst( fcc_activity_event_label( $row->event ) ) ),
			esc_html( $row->title )
		);
	}

	echo '</ul>';
}

/**
 * Panel «Última actividad» en FC Core > Inicio.
 */
function fcc_activity_dashboard_panel() {
	if ( ! current_user_can( fcc_section_capability( 'registro-actividad' ) ) ) {
		return;
	}

	$rows = fcc_activity_latest( 8 );
	?>
	<div class="fcc-panel">
		<h2><?php esc_html_e( 'Última actividad', 'fc-core' ); ?> <a href="<?php echo esc_url( fcc_logs_url( 'registro-actividad' ) ); ?>"><?php esc_html_e( 'Registro completo', 'fc-core' ); ?></a></h2>
		<?php if ( $rows ) : ?>
			<?php fcc_activity_feed( $rows ); ?>
		<?php else : ?>
			<p class="fcc-muted"><?php esc_html_e( 'Todavía no hay nada apuntado.', 'fc-core' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}
add_action( 'fcc_dashboard_panels', 'fcc_activity_dashboard_panel', 10 );

/**
 * Panel «Actividad de este módulo» en la ficha: cuándo se encendió o apagó y,
 * si sus ajustes se apuntan, cuándo cambiaron.
 *
 * @param string $key    Clave del módulo.
 * @param array  $module Campos del módulo.
 */
function fcc_activity_module_panel( $key, $module ) {
	global $wpdb;

	if ( ! current_user_can( fcc_section_capability( 'registro-actividad' ) ) || ! get_option( 'fcc_activity_db' ) ) {
		return;
	}

	$table = fcc_activity_table();

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tabla propia.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM {$table} WHERE ( event = 'modules_updated' AND ( CONCAT( ' ', title, ' ' ) LIKE %s OR CONCAT( ' ', title, ' ' ) LIKE %s ) ) OR ( event = 'option_updated' AND title LIKE %s ) ORDER BY id DESC LIMIT 5",
			'% +' . $wpdb->esc_like( $key ) . ' %',
			'% −' . $wpdb->esc_like( $key ) . ' %',
			$wpdb->esc_like( $module['label'] ) . '%'
		)
	);
	// phpcs:enable

	if ( ! $rows ) {
		return;
	}
	?>
	<div class="fcc-panel">
		<h2><?php esc_html_e( 'Actividad de este módulo', 'fc-core' ); ?></h2>
		<?php fcc_activity_feed( $rows ); ?>
	</div>
	<?php
}
add_action( 'fcc_module_detail_side', 'fcc_activity_module_panel', 10, 2 );

/**
 * Nombre de usuario cambiado (módulo «Cambiar el nombre de usuario»).
 *
 * @param int    $user_id Usuario.
 * @param string $old     Nombre anterior.
 * @param string $login   Nombre nuevo.
 */
function fcc_activity_user_renamed( $user_id, $old, $login ) {
	fcc_activity_add( 'user_renamed', 'user', $user_id, $old . ' → ' . $login );
}
add_action( 'fcc_username_changed', 'fcc_activity_user_renamed', 10, 3 );
