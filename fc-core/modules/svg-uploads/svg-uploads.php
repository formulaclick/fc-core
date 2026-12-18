<?php
/**
 * Subidas SVG: deja subir archivos SVG a la biblioteca de medios solo a los
 * roles que se marquen en su ficha (de serie, solo administradores).
 *
 * Opción fcc_svg_uploads:
 * - roles: roles que pueden subir SVG.
 *
 * Cada SVG se limpia al subirlo: se quitan scripts, eventos (onload, onclick…),
 * enlaces javascript:, contenido incrustado (foreignObject, iframe…) y
 * referencias externas. Si el archivo no es un SVG válido, no se sube.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ajustes guardados, con sus valores por defecto.
 *
 * @return array{roles: string[]}
 */
function fcc_svg_settings() {
	$value = get_option( 'fcc_svg_uploads', null );

	if ( ! is_array( $value ) || ! isset( $value['roles'] ) || ! is_array( $value['roles'] ) ) {
		return array( 'roles' => array( 'administrator' ) );
	}

	return array( 'roles' => array_values( array_map( 'strval', $value['roles'] ) ) );
}

/**
 * Roles que pueden subir archivos (los únicos que tiene sentido marcar).
 *
 * @return array Clave => nombre visible.
 */
function fcc_svg_upload_roles() {
	$out = array();

	foreach ( wp_roles()->roles as $key => $role ) {
		if ( ! empty( $role['capabilities']['upload_files'] ) ) {
			$out[ $key ] = translate_user_role( $role['name'] );
		}
	}

	return $out;
}

/**
 * ¿Puede el usuario subir SVG?
 *
 * @param int $user_id Usuario (0, el actual).
 * @return bool
 */
function fcc_svg_user_can( $user_id = 0 ) {
	$user = $user_id ? get_userdata( $user_id ) : wp_get_current_user();

	if ( ! $user || ! $user->exists() ) {
		return false;
	}

	$can = (bool) array_intersect( (array) $user->roles, fcc_svg_settings()['roles'] );

	// En multisitio, el superadministrador puede aunque no tenga rol en esta web.
	if ( ! $can && is_multisite() && is_super_admin( $user->ID ) ) {
		$can = true;
	}

	/**
	 * ¿Puede este usuario subir SVG?
	 *
	 * @param bool    $can  Según los roles marcados en la ficha.
	 * @param WP_User $user Usuario.
	 */
	return (bool) apply_filters( 'fcc_svg_user_can', $can, $user );
}

/**
 * Añade SVG a los tipos permitidos para quien puede subirlos.
 *
 * @param array            $mimes Extensión => tipo MIME.
 * @param int|WP_User|null $user  Usuario.
 * @return array
 */
function fcc_svg_mimes( $mimes, $user = null ) {
	$user_id = $user instanceof WP_User ? $user->ID : (int) $user;

	if ( fcc_svg_user_can( $user_id ) ) {
		$mimes['svg'] = 'image/svg+xml';
	} else {
		unset( $mimes['svg'], $mimes['svgz'] );
	}

	return $mimes;
}

/**
 * WordPress no reconoce bien el tipo real de un SVG: se lo decimos.
 *
 * @param array  $data     ext, type, proper_filename.
 * @param string $file     Ruta del archivo.
 * @param string $filename Nombre del archivo.
 * @return array
 */
function fcc_svg_check_filetype( $data, $file, $filename ) {
	if ( 'svg' === strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) ) && fcc_svg_user_can() ) {
		$data['ext']  = 'svg';
		$data['type'] = 'image/svg+xml';
	}

	return $data;
}

/**
 * Limpia el SVG antes de guardarlo. Si no se puede leer como SVG, no se sube.
 *
 * @param array $file Datos de la subida.
 * @return array
 */
function fcc_svg_prefilter( $file ) {
	$name = isset( $file['name'] ) ? (string) $file['name'] : '';

	if ( 'svg' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
		return $file;
	}

	if ( ! fcc_svg_user_can() ) {
		$file['error'] = __( 'No tienes permiso para subir archivos SVG.', 'fc-core' );
		return $file;
	}

	$path = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
	$svg  = '' !== $path && is_readable( $path ) ? file_get_contents( $path ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- archivo temporal de la subida.
	$svg  = false === $svg ? null : fcc_svg_sanitize( $svg );

	if ( null === $svg ) {
		$file['error'] = __( 'Este archivo SVG no se puede leer o no es un SVG válido.', 'fc-core' );
		return $file;
	}

	file_put_contents( $path, $svg ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- archivo temporal de la subida.

	return $file;
}

/**
 * Elementos que se conservan en un SVG (en minúsculas).
 *
 * @return string[]
 */
function fcc_svg_allowed_elements() {
	return array(
		'svg', 'g', 'a', 'defs', 'symbol', 'use', 'title', 'desc', 'metadata',
		'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
		'text', 'tspan', 'textpath',
		'lineargradient', 'radialgradient', 'stop', 'pattern', 'clippath', 'mask', 'marker',
		'filter', 'feblend', 'fecolormatrix', 'fecomponenttransfer', 'fecomposite', 'feconvolvematrix',
		'fediffuselighting', 'fedisplacementmap', 'fedistantlight', 'fedropshadow', 'feflood',
		'fefunca', 'fefuncb', 'fefuncg', 'fefuncr', 'fegaussianblur', 'feimage', 'femerge',
		'femergenode', 'femorphology', 'feoffset', 'fepointlight', 'fespecularlighting',
		'fespotlight', 'fetile', 'feturbulence',
		'image', 'style', 'switch', 'view',
	);
}

/**
 * Limpia un SVG: quita scripts, eventos, enlaces peligrosos y referencias
 * externas. Devuelve null si no es un SVG válido.
 *
 * @param string $svg Contenido.
 * @return string|null
 */
function fcc_svg_sanitize( $svg ) {
	// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- propiedades de la API DOM de PHP.
	$svg = (string) $svg;

	// SVG comprimido (svgz).
	if ( 0 === strpos( $svg, "\x1f\x8b" ) && function_exists( 'gzdecode' ) ) {
		$svg = (string) gzdecode( $svg );
	}

	// Sin DOCTYPE ni entidades: cierran la puerta a XXE y a la «bomba» de entidades.
	if ( '' === trim( $svg ) || preg_match( '/<!(DOCTYPE|ENTITY)/i', $svg ) || ! class_exists( 'DOMDocument' ) ) {
		return null;
	}

	$dom      = new DOMDocument();
	$internal = libxml_use_internal_errors( true );
	$loaded   = $dom->loadXML( $svg, LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );

	if ( ! $loaded || ! $dom->documentElement || 'svg' !== strtolower( $dom->documentElement->localName ) ) {
		return null;
	}

	$allowed = fcc_svg_allowed_elements();
	$nodes   = array();

	foreach ( $dom->getElementsByTagName( '*' ) as $node ) {
		$nodes[] = $node;
	}

	foreach ( $nodes as $node ) {
		if ( ! $node->parentNode ) {
			continue;
		}

		if ( ! in_array( strtolower( $node->localName ), $allowed, true ) ) {
			$node->parentNode->removeChild( $node );
			continue;
		}

		$attrs = array();

		foreach ( $node->attributes as $attr ) {
			$attrs[] = $attr;
		}

		foreach ( $attrs as $attr ) {
			$name  = strtolower( $attr->nodeName );
			$value = strtolower( preg_replace( '/[\s\x00-\x1f]+/', '', (string) $attr->nodeValue ) );

			$bad = 0 === strpos( $name, 'on' )
				|| false !== strpos( $value, 'javascript:' )
				|| false !== strpos( $value, 'vbscript:' )
				|| ( false !== strpos( $value, 'data:' ) && false === strpos( $value, 'data:image/' ) )
				|| ( in_array( $name, array( 'href', 'xlink:href' ), true ) && '' !== $value && '#' !== $value[0] && 0 !== strpos( $value, 'data:image/' ) )
				|| ( 'style' === $name && preg_match( '/expression\(|url\((?!["\']?#)/', $value ) );

			if ( $bad ) {
				$node->removeAttributeNode( $attr );
			}
		}

		// Las hojas de estilo internas no pueden traer nada de fuera.
		if ( 'style' === strtolower( $node->localName ) && preg_match( '/@import|url\((?!["\']?#)|expression\(/i', $node->textContent ) ) {
			$node->parentNode->removeChild( $node );
		}
	}

	// Fuera las instrucciones de proceso, como xml-stylesheet.
	$xpath = new DOMXPath( $dom );

	foreach ( iterator_to_array( $xpath->query( '//processing-instruction()' ) ) as $pi ) {
		$pi->parentNode->removeChild( $pi );
	}

	$out = $dom->saveXML( $dom->documentElement );

	// phpcs:enable

	return false === $out ? null : '<' . '?xml version="1.0" encoding="UTF-8"?' . ">\n" . $out;
}

/**
 * Tamaño del SVG (de width/height o del viewBox), para la biblioteca de medios.
 *
 * @param string $path Ruta.
 * @return array{0: int, 1: int}
 */
function fcc_svg_dimensions( $path ) {
	$svg = is_readable( $path ) ? file_get_contents( $path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- archivo local.
	$w   = 0;
	$h   = 0;

	if ( $svg && preg_match( '/<svg[^>]*>/is', $svg, $tag ) ) {
		if ( preg_match( '/\swidth=["\']([\d.]+)(px)?["\']/i', $tag[0], $m ) ) {
			$w = (int) round( (float) $m[1] );
		}

		if ( preg_match( '/\sheight=["\']([\d.]+)(px)?["\']/i', $tag[0], $m ) ) {
			$h = (int) round( (float) $m[1] );
		}

		if ( ( ! $w || ! $h ) && preg_match( '/viewBox=["\']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)\s*["\']/i', $tag[0], $m ) ) {
			$w = (int) round( (float) $m[1] );
			$h = (int) round( (float) $m[2] );
		}
	}

	return array( $w, $h );
}

/**
 * Guarda el tamaño del SVG al subirlo (WordPress no lo sabe calcular).
 *
 * @param array $data          Metadatos.
 * @param int   $attachment_id Adjunto.
 * @return array
 */
function fcc_svg_metadata( $data, $attachment_id ) {
	if ( 'image/svg+xml' !== get_post_mime_type( $attachment_id ) ) {
		return $data;
	}

	$path = get_attached_file( $attachment_id );

	list( $w, $h ) = fcc_svg_dimensions( (string) $path );

	$data = is_array( $data ) ? $data : array();

	if ( $w && $h ) {
		$data['width']  = $w;
		$data['height'] = $h;
	}

	if ( empty( $data['file'] ) ) {
		$data['file'] = _wp_relative_upload_path( (string) $path );
	}

	return $data;
}

/**
 * Vista previa de los SVG en la biblioteca de medios.
 *
 * @param array   $response   Datos para JavaScript.
 * @param WP_Post $attachment Adjunto.
 * @return array
 */
function fcc_svg_media_js( $response, $attachment ) {
	if ( 'image/svg+xml' !== $response['mime'] ) {
		return $response;
	}

	$w = ! empty( $response['width'] ) ? (int) $response['width'] : 0;
	$h = ! empty( $response['height'] ) ? (int) $response['height'] : 0;

	if ( ! $w || ! $h ) {
		list( $w, $h ) = fcc_svg_dimensions( (string) get_attached_file( $attachment->ID ) );
	}

	$w = $w ? $w : 300;
	$h = $h ? $h : 300;

	$response['image'] = array(
		'src'    => $response['url'],
		'width'  => $w,
		'height' => $h,
	);
	$response['thumb'] = $response['image'];
	$response['sizes'] = array(
		'full' => array(
			'url'         => $response['url'],
			'width'       => $w,
			'height'      => $h,
			'orientation' => $h > $w ? 'portrait' : 'landscape',
		),
	);

	return $response;
}

/**
 * Los SVG de la lista de medios con un tamaño visible.
 */
function fcc_svg_admin_css() {
	echo '<style>.media-icon img[src$=".svg"],img.attachment-thumbnail[src$=".svg"]{width:60px;height:auto}.attachment-preview .thumbnail img[src$=".svg"]{width:100%;height:100%;object-fit:contain}</style>';
}

/**
 * Línea de estado.
 *
 * @return string
 */
function fcc_svg_status() {
	$roles = array_intersect_key( fcc_svg_upload_roles(), array_flip( fcc_svg_settings()['roles'] ) );

	if ( ! $roles ) {
		return __( 'Nadie puede subir SVG: marca algún rol en la ficha.', 'fc-core' );
	}

	/* translators: %s: lista de roles. */
	return sprintf( __( 'Pueden subir SVG: %s.', 'fc-core' ), implode( ', ', $roles ) );
}

/**
 * Aviso si otro plugin también se ocupa de los SVG.
 *
 * @return string
 */
function fcc_svg_alert() {
	if ( defined( 'SAFE_SVG_VERSION' ) || class_exists( 'safe_svg', false ) || class_exists( 'SVG_Support', false ) || function_exists( 'bodhi_svgs_init' ) ) {
		return esc_html__( 'Hay otro plugin de SVG activo (Safe SVG o SVG Support): desactívalo, este módulo lo sustituye.', 'fc-core' );
	}

	return '';
}

/*
 * Pestaña «Subidas SVG».
 */

/**
 * Pestaña.
 *
 * @param array $tabs Pestañas.
 * @return array
 */
function fcc_svg_settings_tab( $tabs ) {
	$tabs['svg'] = __( 'Subidas SVG', 'fc-core' );

	return $tabs;
}

/**
 * Limpia los ajustes.
 *
 * @param mixed $value Datos del formulario.
 * @return array
 */
function fcc_svg_sanitize_settings( $value ) {
	$value = is_array( $value ) ? $value : array();
	$roles = isset( $value['roles'] ) && is_array( $value['roles'] ) ? array_map( 'sanitize_key', $value['roles'] ) : array();

	return array( 'roles' => array_values( array_intersect( $roles, array_keys( fcc_svg_upload_roles() ) ) ) );
}

/**
 * Registra los ajustes.
 */
function fcc_svg_register_settings() {
	$page = fcc_settings_page( 'svg' );

	register_setting(
		$page,
		'fcc_svg_uploads',
		array(
			'type'              => 'array',
			'default'           => array( 'roles' => array( 'administrator' ) ),
			'sanitize_callback' => 'fcc_svg_sanitize_settings',
		)
	);

	add_settings_section( 'fcc_svg_uploads', __( 'Quién puede subir SVG', 'fc-core' ), 'fcc_svg_section_intro', $page );
	add_settings_field( 'fcc_svg_roles', __( 'Roles', 'fc-core' ), 'fcc_svg_field_roles', $page, 'fcc_svg_uploads' );
}

/**
 * Introducción de la sección.
 */
function fcc_svg_section_intro() {
	echo '<p>' . esc_html__( 'Un SVG es código y puede llevar scripts. Cada archivo se limpia al subirlo, pero da permiso solo a quien de verdad lo necesite.', 'fc-core' ) . '</p>';
}

/**
 * Campo: roles.
 */
function fcc_svg_field_roles() {
	$settings = fcc_svg_settings();
	?>
	<fieldset>
		<legend class="screen-reader-text"><?php esc_html_e( 'Roles', 'fc-core' ); ?></legend>
		<input type="hidden" name="fcc_svg_uploads[roles][]" value="">
		<?php foreach ( fcc_svg_upload_roles() as $key => $label ) : ?>
			<p>
				<label>
					<input type="checkbox" name="fcc_svg_uploads[roles][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $settings['roles'], true ) ); ?>>
					<?php echo esc_html( $label ); ?>
				</label>
			</p>
		<?php endforeach; ?>
		<p class="description"><?php esc_html_e( 'Solo salen los roles que pueden subir archivos. Los demás no pueden subir nada.', 'fc-core' ); ?></p>
	</fieldset>
	<?php
}

if ( fcc_module_active( 'svg-uploads' ) ) {
	add_filter( 'upload_mimes', 'fcc_svg_mimes', 20, 2 );
	add_filter( 'wp_check_filetype_and_ext', 'fcc_svg_check_filetype', 20, 3 );
	add_filter( 'wp_handle_upload_prefilter', 'fcc_svg_prefilter', 5 );
	add_filter( 'wp_handle_sideload_prefilter', 'fcc_svg_prefilter', 5 );
	add_filter( 'wp_generate_attachment_metadata', 'fcc_svg_metadata', 10, 2 );
	add_filter( 'wp_prepare_attachment_for_js', 'fcc_svg_media_js', 10, 2 );
	add_action( 'admin_head', 'fcc_svg_admin_css' );
	add_filter( 'fcc_settings_tabs', 'fcc_svg_settings_tab', 8 );
	add_action( 'fcc_register_settings', 'fcc_svg_register_settings' );
}
