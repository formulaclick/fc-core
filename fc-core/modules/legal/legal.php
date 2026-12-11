<?php
/**
 * Páginas legales: aviso legal, política de privacidad y política de cookies.
 *
 * En «Ajustes de la web» > Textos legales se ponen los datos del titular (con
 * registro mercantil solo si es empresa), qué tiene la web (newsletter, cuentas,
 * tienda, herramientas de terceros) y qué página es cada documento. La de
 * privacidad es la misma que WordPress tiene en Ajustes > Privacidad.
 *
 * El texto de cada documento va en su página y se edita con Gutenberg, así que
 * cada web puede cambiar el suyo sin tocar las demás. La base son los textos de
 * la casa (legal-texts.php) con etiquetas como {{titular}} o {{nif}}, que se
 * cambian por los datos al mostrar la página (fcc_legal_tokens()):
 * - Al crear las páginas desde los ajustes, llevan ya el texto base.
 * - En los ajustes, cada página tiene un botón para copiar el texto base y
 *   volver a pegarlo en el editor si se quiere recuperar el original.
 * - Una página vacía muestra el texto de la casa tal cual, como red de seguridad.
 *
 * El plugin no impone plantilla: las páginas asignadas salen con el page.php
 * del tema, y el plugin solo pone su contenido (filtro the_content), con las
 * etiquetas ya cambiadas y la fecha de «Última actualización» delante. Un tema
 * que quiera otro diseño puede usar fcc_legal_doc_for_page(),
 * fcc_legal_content() y fcc_legal_updated() en su propia plantilla.
 *
 * El shortcode [fcc_rgpd finalidad="…"] pone la información básica de protección
 * de datos debajo de un formulario.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

require __DIR__ . '/legal-texts.php';

/**
 * Documentos legales.
 *
 * @return array Clave => nombre.
 */
function fcc_legal_docs() {
	return array(
		'aviso'      => __( 'Aviso legal', 'fc-core' ),
		'privacidad' => __( 'Política de privacidad', 'fc-core' ),
		'cookies'    => __( 'Política de cookies', 'fc-core' ),
	);
}

/**
 * Datos de los textos legales, con los valores por defecto.
 *
 * @return array
 */
function fcc_legal_data() {
	$saved = (array) get_option( 'fcc_legal', array() );
	$data  = wp_parse_args(
		$saved,
		array(
			'tipo'             => 'empresa',
			'titular'          => '',
			'nombre_comercial' => '',
			'nif'              => '',
			'domicilio'        => '',
			'registro'         => '',
			'email'            => '',
			'telefono'         => '',
			'dpo'              => '',
			'extra'            => '',
			'newsletter'       => false,
			'cuentas'          => false,
			'tienda'           => false,
			'terceros'         => 'Google Analytics (Google Ireland Limited)',
		)
	);

	foreach ( array( 'titular', 'nombre_comercial', 'nif', 'domicilio', 'registro', 'email', 'telefono', 'dpo', 'extra' ) as $key ) {
		$data[ $key ] = trim( (string) $data[ $key ] );
	}

	// El email y el teléfono, si no se ponen aquí, son los de «Contacto y redes» (cuando exista ese módulo).
	if ( '' === $data['email'] && function_exists( 'fcc_contact_email' ) ) {
		$data['email'] = fcc_contact_email();
	}
	if ( '' === $data['telefono'] && function_exists( 'fcc_contact_phone' ) ) {
		$data['telefono'] = fcc_contact_phone();
	}

	$data['tipo']     = 'autonomo' === $data['tipo'] ? 'autonomo' : 'empresa';
	$data['nombre']   = '' !== $data['nombre_comercial'] ? $data['nombre_comercial'] : ( '' !== $data['titular'] ? $data['titular'] : get_bloginfo( 'name' ) );
	$data['dominio']  = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$data['terceros'] = array_values( array_filter( array_map( 'trim', explode( "\n", (string) $data['terceros'] ) ) ) );

	/**
	 * Datos de los textos legales, ya completos.
	 *
	 * @param array $data Datos.
	 */
	return (array) apply_filters( 'fcc_legal_data', $data );
}

/**
 * Un dato del titular, escapado. Si falta, un hueco visible entre corchetes
 * para que se note en la página.
 *
 * @param string $key Clave de fcc_legal_data().
 * @return string HTML.
 */
function fcc_legal_value( $key ) {
	$labels = array(
		'titular'          => __( 'Nombre o razón social', 'fc-core' ),
		'nombre_comercial' => __( 'Nombre comercial', 'fc-core' ),
		'nombre'           => __( 'Nombre comercial', 'fc-core' ),
		'nif'              => __( 'NIF', 'fc-core' ),
		'domicilio'        => __( 'Domicilio', 'fc-core' ),
		'registro'         => __( 'Registro Mercantil, tomo, folio y hoja', 'fc-core' ),
		'email'            => __( 'Email', 'fc-core' ),
	);

	if ( fcc_legal_token_mode() ) {
		return '{{' . ( 'nombre' === $key ? 'nombre_comercial' : $key ) . '}}';
	}

	$data  = fcc_legal_data();
	$value = isset( $data[ $key ] ) && is_string( $data[ $key ] ) ? $data[ $key ] : '';

	if ( '' !== $value ) {
		return esc_html( $value );
	}

	return '<mark class="fcc-legal-missing">[' . esc_html( isset( $labels[ $key ] ) ? $labels[ $key ] : $key ) . ']</mark>';
}

/**
 * Modo etiquetas: mientras está activo, los textos de la casa llevan
 * {{titular}}, {{nif}}… en lugar de los datos (para el texto base que se
 * copia en la página).
 *
 * @param bool|null $set true o false para activarlo o desactivarlo.
 * @return bool Si está activo.
 */
function fcc_legal_token_mode( $set = null ) {
	static $mode = false;

	if ( null !== $set ) {
		$mode = (bool) $set;
	}

	return $mode;
}

/**
 * Enlace mailto: al email de los textos legales.
 *
 * @param array $d Datos.
 * @return string HTML.
 */
function fcc_legal_email_link( $d ) {
	if ( fcc_legal_token_mode() ) {
		return '<a href="mailto:{{email}}">{{email}}</a>';
	}

	if ( '' === $d['email'] ) {
		return fcc_legal_value( 'email' );
	}

	return '<a href="' . esc_url( 'mailto:' . $d['email'], array( 'mailto' ) ) . '">' . esc_html( $d['email'] ) . '</a>';
}

/**
 * Slugs habituales de cada documento, para encontrar su página si no se ha
 * asignado ninguna.
 *
 * @return array Documento => slugs.
 */
function fcc_legal_slugs() {
	return array(
		'aviso'      => array( 'aviso-legal' ),
		'privacidad' => array( 'politica-de-privacidad', 'privacidad' ),
		'cookies'    => array( 'politica-de-cookies', 'cookies' ),
	);
}

/**
 * ID de la página de un documento: la asignada en los ajustes (la de
 * privacidad, en Ajustes > Privacidad) o, si no hay ninguna publicada, la
 * página publicada con su slug habitual.
 *
 * @param string $doc aviso, privacidad o cookies.
 * @return int 0 si no hay.
 */
function fcc_legal_page_id( $doc ) {
	if ( 'privacidad' === $doc ) {
		$id = (int) get_option( 'wp_page_for_privacy_policy', 0 );
	} else {
		$pages = (array) get_option( 'fcc_legal_pages', array() );
		$id    = isset( $pages[ $doc ] ) ? (int) $pages[ $doc ] : 0;
	}

	if ( $id && 'publish' === get_post_status( $id ) ) {
		return $id;
	}

	$slugs = fcc_legal_slugs();

	foreach ( isset( $slugs[ $doc ] ) ? $slugs[ $doc ] : array() as $slug ) {
		$page = get_page_by_path( $slug );

		if ( $page && 'publish' === $page->post_status ) {
			return (int) $page->ID;
		}
	}

	return $id;
}

/**
 * Documento legal al que está asignada una página.
 *
 * @param int $post_id ID de la página.
 * @return string Clave del documento, o cadena vacía.
 */
function fcc_legal_doc_for_page( $post_id ) {
	$post_id = (int) $post_id;

	if ( ! $post_id ) {
		return '';
	}

	foreach ( array_keys( fcc_legal_docs() ) as $doc ) {
		if ( fcc_legal_page_id( $doc ) === $post_id ) {
			return $doc;
		}
	}

	return '';
}

/**
 * URL de un documento legal: la página asignada o, si no hay, la de su slug
 * habitual.
 *
 * @param string $doc aviso, privacidad o cookies.
 * @return string
 */
function fcc_legal_url( $doc ) {
	$id = fcc_legal_page_id( $doc );

	if ( $id && 'publish' === get_post_status( $id ) ) {
		return get_permalink( $id );
	}

	if ( 'privacidad' === $doc ) {
		$url = get_privacy_policy_url();

		if ( $url ) {
			return $url;
		}
	}

	return '#';
}

/**
 * ¿Tiene la página texto propio? (si no, se usa el de la casa).
 *
 * @param int $post_id ID de la página.
 * @return bool
 */
function fcc_legal_has_own_text( $post_id ) {
	$content = (string) get_post_field( 'post_content', $post_id );

	return '' !== trim( wp_strip_all_tags( strip_shortcodes( $content ) ) );
}

/**
 * Etiquetas que se pueden usar en un texto legal propio.
 *
 * @return array Etiqueta (sin llaves) => valor sin escapar.
 */
function fcc_legal_tokens() {
	$d = fcc_legal_data();

	return array(
		'titular'          => $d['titular'],
		'nombre_comercial' => $d['nombre'],
		'nif'              => $d['nif'],
		'domicilio'        => $d['domicilio'],
		'registro'         => $d['registro'],
		'email'            => $d['email'],
		'telefono'         => $d['telefono'],
		'dpo'              => $d['dpo'],
		'extra'            => $d['extra'],
		'dominio'          => $d['dominio'],
	);
}

/**
 * Ajusta un texto propio a los datos actuales antes de sustituir las etiquetas:
 *
 * - Autónomo: quita la línea de {{registro}} (un autónomo no tiene datos del
 *   Registro Mercantil) y cambia «Razón social» por «Titular» y «Domicilio
 *   social» por «Domicilio profesional».
 * - Quita las líneas de los datos opcionales que estén vacíos (nombre
 *   comercial, teléfono, DPD y otros datos).
 *
 * Una «línea» es el elemento de lista o el párrafo que contiene la etiqueta,
 * con su comentario de bloque si lo tiene. Así, un texto copiado cuando la web
 * era de una empresa sigue siendo correcto si pasa a ser de un autónomo.
 *
 * @param string $html Texto propio.
 * @return string
 */
function fcc_legal_adapt_owner_lines( $html ) {
	$d      = fcc_legal_data();
	$remove = array();

	if ( 'empresa' !== $d['tipo'] ) {
		$remove[] = 'registro';
	}

	$optional = array(
		'nombre_comercial' => $d['nombre_comercial'],
		'telefono'         => $d['telefono'],
		'dpo'              => $d['dpo'],
		'extra'            => $d['extra'],
	);

	foreach ( $optional as $token => $value ) {
		if ( '' === (string) $value ) {
			$remove[] = $token;
		}
	}

	foreach ( $remove as $token ) {
		$tag = preg_quote( '{{' . $token . '}}', '/' );
		// Solo líneas cortas del tipo «Etiqueta: {{dato}}», nunca un párrafo de texto.
		$html = (string) preg_replace_callback(
			'/(?:<!-- wp:(?:list-item|paragraph)[^>]*-->\s*)?<(li|p)\b[^>]*>(?:(?!<\/\1>).)*?' . $tag . '.*?<\/\1>(?:\s*<!-- \/wp:(?:list-item|paragraph) -->)?\s*/s',
			function ( $m ) {
				return strlen( wp_strip_all_tags( $m[0] ) ) < 140 ? '' : $m[0];
			},
			$html
		);
	}

	if ( 'empresa' !== $d['tipo'] ) {
		$labels = array(
			'titular'   => array( __( 'Razón social', 'fc-core' ), __( 'Titular', 'fc-core' ) ),
			'domicilio' => array( __( 'Domicilio social', 'fc-core' ), __( 'Domicilio profesional', 'fc-core' ) ),
		);

		foreach ( $labels as $token => $pair ) {
			$html = (string) preg_replace_callback(
				'/<(li|p)\b[^>]*>(?:(?!<\/\1>).)*?' . preg_quote( '{{' . $token . '}}', '/' ) . '.*?<\/\1>/s',
				function ( $m ) use ( $pair ) {
					return str_replace( $pair[0], $pair[1], $m[0] );
				},
				$html
			);
		}
	}

	return $html;
}

/**
 * Sustituye {{etiqueta}} por su valor (escapado) en un HTML.
 *
 * @param string $html Texto.
 * @return string
 */
function fcc_legal_replace_tokens( $html ) {
	$html = fcc_legal_adapt_owner_lines( $html );
	$map  = array();

	foreach ( fcc_legal_tokens() as $token => $value ) {
		$map[ '{{' . $token . '}}' ] = '' !== $value ? esc_html( $value ) : fcc_legal_value( $token );
	}

	return strtr( $html, $map );
}

/**
 * Fecha de la última actualización de un documento.
 *
 * Texto propio: la fecha en que se modificó la página. Texto de la casa: la
 * más reciente entre la última revisión de los textos y el último cambio de
 * los datos.
 *
 * @param string $doc Documento.
 * @return string Fecha formateada.
 */
function fcc_legal_updated( $doc ) {
	$id = fcc_legal_page_id( $doc );

	if ( $id && fcc_legal_has_own_text( $id ) ) {
		return get_the_modified_date( '', $id );
	}

	$dates = array_filter( array( FC_CORE_LEGAL_REVISION, (string) get_option( 'fcc_legal_saved', '' ) ) );

	return date_i18n( get_option( 'date_format' ), strtotime( max( $dates ) . ' 12:00:00' ) );
}

/**
 * Texto de un documento legal: el propio de la página o el de la casa.
 *
 * @param string $doc Documento.
 * @return string HTML.
 */
function fcc_legal_content( $doc ) {
	$id = fcc_legal_page_id( $doc );

	if ( $id && fcc_legal_has_own_text( $id ) ) {
		return fcc_legal_replace_tokens( apply_filters( 'the_content', get_post_field( 'post_content', $id ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de WordPress.
	}

	$callback = 'fcc_legal_text_' . $doc;
	$data     = fcc_legal_data();
	$html     = function_exists( $callback ) ? call_user_func( $callback, $data ) : '';

	/**
	 * Texto de la casa de un documento legal, ya con los datos.
	 *
	 * @param string $html HTML.
	 * @param string $doc  aviso, privacidad o cookies.
	 * @param array  $data Datos de fcc_legal_data().
	 */
	return (string) apply_filters( 'fcc_legal_text', $html, $doc, $data );
}

/**
 * Texto base de un documento en bloques de Gutenberg, con etiquetas
 * ({{titular}}, {{nif}}…) en lugar de los datos, para ponerlo en la página y
 * personalizarlo. Las partes que dependen de los ajustes (empresa o autónomo,
 * newsletter, tienda…) salen según estén ahora.
 *
 * @param string $doc Documento.
 * @return string Marcado de bloques.
 */
function fcc_legal_base_blocks( $doc ) {
	$callback = 'fcc_legal_text_' . $doc;

	if ( ! function_exists( $callback ) ) {
		return '';
	}

	fcc_legal_token_mode( true );
	$html = (string) call_user_func( $callback, fcc_legal_data() );
	fcc_legal_token_mode( false );

	return fcc_legal_html_to_blocks( $html );
}

/**
 * Pasa el HTML sencillo de los textos de la casa (p, h2, h3, ul) a bloques.
 *
 * @param string $html HTML.
 * @return string Marcado de bloques.
 */
function fcc_legal_html_to_blocks( $html ) {
	preg_match_all( '#<(p|h2|h3|ul)\b([^>]*)>(.*?)</\1>#s', $html, $parts, PREG_SET_ORDER );

	$blocks = array();

	foreach ( $parts as $part ) {
		list( , $tag, $attrs, $inner ) = $part;

		if ( 'p' === $tag ) {
			$blocks[] = "<!-- wp:paragraph -->\n<p>{$inner}</p>\n<!-- /wp:paragraph -->";
		} elseif ( 'ul' === $tag ) {
			preg_match_all( '#<li>(.*?)</li>#s', $inner, $items );
			$list = '';
			foreach ( $items[1] as $item ) {
				$list .= "<!-- wp:list-item -->\n<li>{$item}</li>\n<!-- /wp:list-item -->\n";
			}
			$blocks[] = "<!-- wp:list -->\n<ul class=\"wp-block-list\">{$list}</ul>\n<!-- /wp:list -->";
		} else {
			$level  = (int) substr( $tag, 1 );
			$anchor = preg_match( '#id="([^"]+)"#', $attrs, $m ) ? $m[1] : '';
			$json   = array();
			if ( '' !== $anchor ) {
				$json['anchor'] = $anchor;
			}
			if ( 2 !== $level ) {
				$json['level'] = $level;
			}
			$id       = '' !== $anchor ? ' id="' . $anchor . '"' : '';
			$blocks[] = '<!-- wp:heading' . ( $json ? ' ' . wp_json_encode( $json ) : '' ) . " -->\n<{$tag} class=\"wp-block-heading\"{$id}>{$inner}</{$tag}>\n<!-- /wp:heading -->";
		}
	}

	return implode( "\n\n", $blocks );
}

/**
 * ¿Se pinta la fecha de «Última actualización» delante del texto legal?
 *
 * @param string $doc Documento.
 * @return bool
 */
function fcc_legal_show_updated( $doc ) {
	/**
	 * Fecha de «Última actualización» delante del texto de las páginas legales.
	 * Un tema que ya la pinte en su plantilla puede quitarla.
	 *
	 * @param bool   $show true por defecto.
	 * @param string $doc  aviso, privacidad o cookies.
	 */
	return (bool) apply_filters( 'fcc_legal_show_updated', true, $doc );
}

/**
 * Contenido de las páginas legales: el texto propio con las etiquetas
 * cambiadas por los datos o, si la página está vacía, el texto de la casa.
 * Solo en la página que se está viendo, dentro del bucle principal.
 *
 * @param string $content Contenido ya procesado por WordPress.
 * @return string
 */
function fcc_legal_filter_content( $content ) {
	if ( ! is_page() || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() ) {
		return $content;
	}

	$doc = fcc_legal_doc_for_page( get_the_ID() );

	if ( '' === $doc ) {
		return $content;
	}

	if ( fcc_legal_has_own_text( get_the_ID() ) ) {
		$content = fcc_legal_replace_tokens( $content );
	} else {
		$callback = 'fcc_legal_text_' . $doc;
		$data     = fcc_legal_data();
		$html     = function_exists( $callback ) ? call_user_func( $callback, $data ) : '';

		/** This filter is documented in fcc_legal_content(). */
		$content = (string) apply_filters( 'fcc_legal_text', $html, $doc, $data );
	}

	if ( fcc_legal_show_updated( $doc ) ) {
		$content = sprintf(
			'<p class="fcc-legal-updated">%s</p>',
			/* translators: %s: fecha. */
			esc_html( sprintf( __( 'Última actualización: %s', 'fc-core' ), fcc_legal_updated( $doc ) ) )
		) . $content;
	}

	return '<div class="fcc-legal">' . $content . '</div>';
}
add_filter( 'the_content', 'fcc_legal_filter_content', 99 );

/**
 * Guarda la fecha en que cambian los datos (para «última actualización»).
 */
function fcc_legal_touch() {
	update_option( 'fcc_legal_saved', current_time( 'Y-m-d' ), false );
}
add_action( 'add_option_fcc_legal', 'fcc_legal_touch' );
add_action( 'update_option_fcc_legal', 'fcc_legal_touch' );

/**
 * Shortcode [fcc_rgpd]: información básica de protección de datos para poner
 * debajo de un formulario (por ejemplo, en un campo HTML de Gravity Forms, debajo
 * de la casilla de consentimiento y antes del botón). Usa el titular y el email de los textos
 * legales y enlaza la política de privacidad.
 *
 *     [fcc_rgpd]
 *     [fcc_rgpd finalidad="enviarte el presupuesto que pides"]
 *
 * @param array|string $atts finalidad: para qué se usan los datos (por defecto, «atender tu solicitud»).
 * @return string HTML.
 */
function fcc_legal_rgpd_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'finalidad' => __( 'atender tu solicitud', 'fc-core' ),
		),
		$atts,
		'fcc_rgpd'
	);

	$purpose = trim( wp_strip_all_tags( (string) $atts['finalidad'] ) );
	$purpose = '' !== $purpose ? rtrim( $purpose, '.' ) : __( 'atender tu solicitud', 'fc-core' );
	$privacy = fcc_legal_url( 'privacidad' );
	$link    = '#' === $privacy
		? esc_html__( 'Política de privacidad', 'fc-core' )
		: '<a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Política de privacidad', 'fc-core' ) . '</a>';

	$parts = array(
		'<strong>' . esc_html__( 'Información básica sobre protección de datos.', 'fc-core' ) . '</strong>',
		/* translators: %s: titular de la web. */
		rtrim( sprintf( esc_html__( 'Responsable: %s.', 'fc-core' ), fcc_legal_value( 'titular' ) ), '.' ) . '.',
		/* translators: %s: finalidad. */
		sprintf( esc_html__( 'Finalidad: %s.', 'fc-core' ), esc_html( $purpose ) ),
		esc_html__( 'Legitimación: tu consentimiento.', 'fc-core' ),
		esc_html__( 'Destinatarios: no se ceden datos a terceros, salvo obligación legal.', 'fc-core' ),
		/* translators: %s: email del titular. */
		sprintf( esc_html__( 'Derechos: acceso, rectificación, supresión y otros, escribiendo a %s.', 'fc-core' ), fcc_legal_email_link( fcc_legal_data() ) ),
	);

	/* translators: %s: enlace a la política de privacidad. */
	$more = sprintf( esc_html__( 'Más información en la %s.', 'fc-core' ), $link );

	/**
	 * HTML de la información básica de protección de datos del shortcode [fcc_rgpd].
	 *
	 * @param string $html Párrafo.
	 * @param array  $atts Atributos del shortcode.
	 */
	return (string) apply_filters( 'fcc_legal_rgpd_html', '<p class="fcc-rgpd" style="font-size:0.8125em;line-height:1.5">' . implode( ' ', $parts ) . '<br>' . $more . '</p>', $atts );
}
add_shortcode( 'fcc_rgpd', 'fcc_legal_rgpd_shortcode' );

/*
 * ---------------------------------------------------------------------------
 * Pestaña «Textos legales»
 * ---------------------------------------------------------------------------
 */

/**
 * Pestaña en «Ajustes de la web».
 *
 * @param array $tabs Pestañas.
 * @return array
 */
function fcc_legal_settings_tab( $tabs ) {
	$tabs['legal'] = __( 'Textos legales', 'fc-core' );

	return $tabs;
}
add_filter( 'fcc_settings_tabs', 'fcc_legal_settings_tab', 7 );

/**
 * Limpia los datos.
 *
 * @param mixed $value Datos del formulario.
 * @return array
 */
function fcc_legal_sanitize( $value ) {
	$value = is_array( $value ) ? $value : array();
	$out   = array( 'tipo' => isset( $value['tipo'] ) && 'autonomo' === $value['tipo'] ? 'autonomo' : 'empresa' );

	foreach ( array( 'titular', 'nombre_comercial', 'nif', 'domicilio', 'registro', 'telefono', 'dpo', 'extra' ) as $key ) {
		$out[ $key ] = isset( $value[ $key ] ) ? sanitize_text_field( $value[ $key ] ) : '';
	}

	$out['nif']   = strtoupper( str_replace( array( ' ', '-', '.' ), '', $out['nif'] ) );
	$out['email'] = isset( $value['email'] ) ? sanitize_email( $value['email'] ) : '';

	foreach ( array( 'newsletter', 'cuentas', 'tienda' ) as $key ) {
		$out[ $key ] = ! empty( $value[ $key ] );
	}

	$out['terceros'] = isset( $value['terceros'] ) ? sanitize_textarea_field( $value['terceros'] ) : '';

	return $out;
}

/**
 * Limpia las páginas asignadas (aviso y cookies).
 *
 * @param mixed $value Documento => ID.
 * @return array
 */
function fcc_legal_sanitize_pages( $value ) {
	$value = is_array( $value ) ? $value : array();

	return array(
		'aviso'   => isset( $value['aviso'] ) ? absint( $value['aviso'] ) : 0,
		'cookies' => isset( $value['cookies'] ) ? absint( $value['cookies'] ) : 0,
	);
}

/**
 * Opciones de la pestaña «Textos legales».
 */
function fcc_legal_settings() {
	$page = fcc_settings_page( 'legal' );

	register_setting(
		$page,
		'fcc_legal',
		array(
			'type'              => 'array',
			'default'           => array(),
			'sanitize_callback' => 'fcc_legal_sanitize',
		)
	);
	register_setting(
		$page,
		'fcc_legal_pages',
		array(
			'type'              => 'array',
			'default'           => array(),
			'sanitize_callback' => 'fcc_legal_sanitize_pages',
		)
	);
	// La página de privacidad es la misma que la de Ajustes > Privacidad.
	register_setting(
		$page,
		'wp_page_for_privacy_policy',
		array(
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
		)
	);

	add_settings_section( 'fcc_legal_owner', __( 'Titular de la web', 'fc-core' ), 'fcc_legal_owner_intro', $page );

	$fields = array(
		'tipo'             => array( __( 'Tipo', 'fc-core' ), '' ),
		'titular'          => array( __( 'Nombre o razón social', 'fc-core' ), '' ),
		'nombre_comercial' => array( __( 'Nombre comercial', 'fc-core' ), '' ),
		'nif'              => array( __( 'NIF', 'fc-core' ), '' ),
		'domicilio'        => array( __( 'Domicilio', 'fc-core' ), '' ),
		'registro'         => array( __( 'Datos registrales', 'fc-core' ), 'fc-legal-empresa' ),
		'email'            => array( __( 'Email', 'fc-core' ), '' ),
		'telefono'         => array( __( 'Teléfono', 'fc-core' ), '' ),
		'dpo'              => array( __( 'Delegado de protección de datos', 'fc-core' ), '' ),
		'extra'            => array( __( 'Otros datos', 'fc-core' ), '' ),
	);
	$data   = fcc_legal_data();

	foreach ( $fields as $key => $field ) {
		$class = $field[1];

		if ( 'fc-legal-empresa' === $class && 'empresa' !== $data['tipo'] ) {
			$class .= ' hidden';
		}

		add_settings_field(
			'fcc_legal_' . $key,
			$field[0],
			'fcc_legal_field',
			$page,
			'fcc_legal_owner',
			array(
				'label_for' => 'tipo' === $key ? '' : 'fcc_legal_' . $key,
				'key'       => $key,
				'class'     => $class,
			)
		);
	}

	add_settings_section( 'fcc_legal_site', __( 'Qué tiene la web', 'fc-core' ), 'fcc_legal_site_intro', $page );
	add_settings_field( 'fcc_legal_servicios', __( 'Datos que recoge', 'fc-core' ), 'fcc_legal_field_services', $page, 'fcc_legal_site' );
	add_settings_field( 'fcc_legal_terceros', __( 'Herramientas de terceros', 'fc-core' ), 'fcc_legal_field_tools', $page, 'fcc_legal_site', array( 'label_for' => 'fcc_legal_terceros' ) );

	add_settings_section( 'fcc_legal_pages', __( 'Páginas', 'fc-core' ), 'fcc_legal_pages_intro', $page );

	foreach ( fcc_legal_docs() as $doc => $label ) {
		add_settings_field( 'fcc_legal_page_' . $doc, $label, 'fcc_legal_field_page', $page, 'fcc_legal_pages', array( 'label_for' => 'fcc_legal_page_' . $doc, 'doc' => $doc ) );
	}
}
add_action( 'fcc_register_settings', 'fcc_legal_settings' );

/**
 * Texto de la sección del titular.
 */
function fcc_legal_owner_intro() {
	echo '<p>' . esc_html__( 'Estos datos rellenan el aviso legal y la política de privacidad. Lo que falte se verá en la página entre corchetes.', 'fc-core' ) . '</p>';
}

/**
 * Texto de la sección «Qué tiene la web».
 */
function fcc_legal_site_intro() {
	echo '<p>' . esc_html__( 'Según lo que marques, la política de privacidad explica unos tratamientos u otros. El formulario de contacto se da siempre por incluido.', 'fc-core' ) . '</p>';
}

/**
 * Texto de la sección de páginas.
 */
function fcc_legal_pages_intro() {
	echo '<p>' . esc_html__( 'El texto de cada página se edita en la propia página, así que puedes adaptarlo para esta web. Las etiquetas entre llaves se cambian solas por los datos de arriba:', 'fc-core' ) . ' <code>' . esc_html( implode( ' ', array_map( function ( $token ) {
		return '{{' . $token . '}}';
	}, array_keys( fcc_legal_tokens() ) ) ) ) . '</code></p>';
	echo '<p>' . esc_html__( 'Para volver al texto original, copia el texto base de esa página y pégalo en el editor en lugar del actual. El texto base sale según lo elegido arriba (empresa o autónomo, newsletter, tienda…): si lo cambias, vuelve a copiarlo. Una página vacía muestra el texto de la casa.', 'fc-core' ) . '</p>';

	$missing = array_filter(
		array_keys( fcc_legal_docs() ),
		function ( $doc ) {
			$id = fcc_legal_page_id( $doc );
			return ! $id || 'publish' !== get_post_status( $id );
		}
	);

	// El botón solo hace falta en una web nueva, mientras falte alguna página.
	if ( ! $missing ) {
		return;
	}

	$url = wp_nonce_url( admin_url( 'admin-post.php?action=fcc_legal_create' ), 'fcc_legal_create' );

	printf(
		'<p><a class="button" href="%s">%s</a></p>',
		esc_url( $url ),
		esc_html__( 'Crear las páginas que faltan, con el texto base', 'fc-core' )
	);
}

/**
 * Campos del titular.
 *
 * @param array $args key: clave del dato.
 */
function fcc_legal_field( $args ) {
	$key   = $args['key'];
	$saved = wp_parse_args( (array) get_option( 'fcc_legal', array() ), array( 'tipo' => 'empresa' ) );
	$value = isset( $saved[ $key ] ) ? (string) $saved[ $key ] : '';
	$name  = 'fcc_legal[' . $key . ']';
	$id    = 'fcc_legal_' . $key;

	switch ( $key ) {
		case 'tipo':
			echo '<fieldset>';
			foreach ( array(
				'empresa'  => __( 'Empresa (sociedad)', 'fc-core' ),
				'autonomo' => __( 'Autónomo (persona física)', 'fc-core' ),
			) as $option => $label ) {
				printf(
					'<label style="margin-right:1.5em"><input type="radio" name="%s" value="%s" %s> %s</label>',
					esc_attr( $name ),
					esc_attr( $option ),
					checked( $saved['tipo'], $option, false ),
					esc_html( $label )
				);
			}
			echo '</fieldset><p class="description">' . esc_html__( 'Una empresa debe indicar sus datos del Registro Mercantil; un autónomo, no.', 'fc-core' ) . '</p>';
			break;

		case 'registro':
			printf( '<input type="text" class="large-text" id="%s" name="%s" value="%s" placeholder="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), esc_attr__( 'Registro Mercantil de La Rioja, tomo 000, folio 00, hoja LO-0000', 'fc-core' ) );
			break;

		case 'email':
		case 'telefono':
			$fallback = '';
			if ( function_exists( 'fcc_contact_email' ) && function_exists( 'fcc_contact_phone' ) ) {
				$fallback = 'email' === $key ? fcc_contact_email() : fcc_contact_phone();
			}
			printf(
				'<input type="%s" class="regular-text" id="%s" name="%s" value="%s" placeholder="%s">',
				'email' === $key ? 'email' : 'tel',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value ),
				esc_attr( $fallback )
			);
			if ( function_exists( 'fcc_contact_email' ) ) {
				echo '<p class="description">' . esc_html__( 'Vacío: se usa el de «Contacto y redes».', 'fc-core' ) . '</p>';
			}
			break;

		case 'dpo':
			printf( '<input type="text" class="large-text" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
			echo '<p class="description">' . esc_html__( 'Solo si lo hay: nombre y forma de contacto.', 'fc-core' ) . '</p>';
			break;

		case 'extra':
			printf( '<input type="text" class="large-text" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
			echo '<p class="description">' . esc_html__( 'Opcional: colegio profesional y número de colegiado, autorización administrativa…', 'fc-core' ) . '</p>';
			break;

		default:
			printf( '<input type="text" class="regular-text" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
			if ( 'nombre_comercial' === $key ) {
				echo '<p class="description">' . esc_html__( 'Si es distinto del nombre o la razón social.', 'fc-core' ) . '</p>';
			}
	}
}

/**
 * Campo: datos que recoge la web.
 */
function fcc_legal_field_services() {
	$d       = fcc_legal_data();
	$options = array(
		'newsletter' => __( 'Suscripción a newsletter o comunicaciones comerciales', 'fc-core' ),
		'cuentas'    => __( 'Registro de usuarios (cuentas)', 'fc-core' ),
		'tienda'     => __( 'Venta online (pedidos y pagos)', 'fc-core' ),
	);

	echo '<fieldset>';
	foreach ( $options as $key => $label ) {
		printf(
			'<label><input type="checkbox" name="fcc_legal[%s]" value="1" %s> %s</label><br>',
			esc_attr( $key ),
			checked( (bool) $d[ $key ], true, false ),
			esc_html( $label )
		);
	}
	echo '</fieldset>';
}

/**
 * Campo: herramientas de terceros.
 */
function fcc_legal_field_tools() {
	$saved = (array) get_option( 'fcc_legal', array() );
	$value = isset( $saved['terceros'] ) ? (string) $saved['terceros'] : 'Google Analytics (Google Ireland Limited)';

	printf( '<textarea class="large-text" rows="4" id="fcc_legal_terceros" name="fcc_legal[terceros]">%s</textarea>', esc_textarea( $value ) );
	echo '<p class="description">' . esc_html__( 'Una por línea, con la empresa que la presta. Salen en la política de privacidad y en la de cookies. Las que tenga puestas el módulo Cookies se añaden solas.', 'fc-core' ) . '</p>';
}

/**
 * Campo: página de un documento.
 *
 * @param array $args doc: documento.
 */
function fcc_legal_field_page( $args ) {
	$doc  = $args['doc'];
	$id   = fcc_legal_page_id( $doc );
	$name = 'privacidad' === $doc ? 'wp_page_for_privacy_policy' : 'fcc_legal_pages[' . $doc . ']';

	wp_dropdown_pages(
		array(
			'name'              => esc_attr( $name ),
			'id'                => esc_attr( 'fcc_legal_page_' . $doc ),
			'selected'          => absint( $id ),
			'show_option_none'  => esc_html__( '— Sin asignar —', 'fc-core' ),
			'option_none_value' => '0',
			'post_status'       => array( 'publish', 'draft', 'private' ),
		)
	);

	if ( ! $id || ! get_post( $id ) ) {
		fcc_legal_copy_button( $doc );
		return;
	}

	$status = 'publish' === get_post_status( $id ) ? '' : ' ' . __( '(sin publicar: no se ve en la web)', 'fc-core' );
	$text   = fcc_legal_has_own_text( $id ) ? __( 'Con su texto.', 'fc-core' ) : __( 'Vacía: muestra el texto de la casa.', 'fc-core' );

	printf(
		'<p class="description">%s%s <a href="%s">%s</a> · <a href="%s">%s</a></p>',
		esc_html( $text ),
		esc_html( $status ),
		esc_url( get_permalink( $id ) ),
		esc_html__( 'Ver', 'fc-core' ),
		esc_url( (string) get_edit_post_link( $id ) ),
		esc_html__( 'Editar', 'fc-core' )
	);

	fcc_legal_copy_button( $doc );
}

/**
 * Botón para copiar el texto base de un documento (debajo de su página).
 *
 * @param string $doc Documento.
 */
function fcc_legal_copy_button( $doc ) {
	$id = 'fc-legal-base-' . $doc;

	printf(
		'<p><button type="button" class="button fc-legal-copy" data-target="%1$s">%2$s</button> <span class="fc-legal-copied" aria-live="polite"></span></p><textarea id="%1$s" class="screen-reader-text" readonly tabindex="-1">%3$s</textarea>',
		esc_attr( $id ),
		esc_html__( 'Copiar el texto base', 'fc-core' ),
		esc_textarea( fcc_legal_base_blocks( $doc ) )
	);
}

/**
 * Muestra u oculta los datos registrales según el tipo.
 */
function fcc_legal_settings_script() {
	if ( ! isset( $_GET['page'] ) || FC_CORE_SETTINGS_SLUG !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo lectura.
		return;
	}
	?>
	<script>
	(function () {
		var radios = document.querySelectorAll('input[name="fcc_legal[tipo]"]');
		if (!radios.length) { return; }
		function sync() {
			var empresa = document.querySelector('input[name="fcc_legal[tipo]"]:checked').value === 'empresa';
			document.querySelectorAll('.fc-legal-empresa').forEach(function (row) { row.classList.toggle('hidden', !empresa); });
		}
		radios.forEach(function (r) { r.addEventListener('change', sync); });
	})();
	document.querySelectorAll('.fc-legal-copy').forEach(function (button) {
		button.addEventListener('click', function () {
			var area = document.getElementById(button.dataset.target);
			var note = button.parentNode.querySelector('.fc-legal-copied');
			function done(ok) { note.textContent = ok ? '<?php echo esc_js( __( 'Copiado. Pégalo en el editor de la página.', 'fc-core' ) ); ?>' : '<?php echo esc_js( __( 'No se ha podido copiar.', 'fc-core' ) ); ?>'; }
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(area.value).then(function () { done(true); }, function () { done(false); });
			} else {
				area.select();
				done(document.execCommand('copy'));
			}
		});
	});
	</script>
	<?php
}
add_action( 'admin_footer', 'fcc_legal_settings_script' );

/**
 * Crea las páginas legales que falten, con el texto base, y las asigna. Si ya hay una página publicada con el slug habitual,
 * la asigna en vez de crear otra.
 */
function fcc_legal_create_pages() {
	if ( ! current_user_can( fcc_section_capability( 'legal' ) ) || ! current_user_can( 'publish_pages' ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ) );
	}

	check_admin_referer( 'fcc_legal_create' );

	$slugs   = fcc_legal_slugs();
	$pages   = (array) get_option( 'fcc_legal_pages', array() );
	$created = 0;

	foreach ( fcc_legal_docs() as $doc => $title ) {
		$id = fcc_legal_page_id( $doc );

		if ( $id && 'publish' === get_post_status( $id ) ) {
			continue;
		}

		$id = 0;
		foreach ( $slugs[ $doc ] as $slug ) {
			$found = get_page_by_path( $slug );
			if ( $found && 'publish' === $found->post_status ) {
				$id = (int) $found->ID;
				break;
			}
		}

		if ( ! $id ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $title,
					'post_name'    => $slugs[ $doc ][0],
					'post_content' => wp_slash( fcc_legal_base_blocks( $doc ) ),
				)
			);
			if ( is_wp_error( $id ) || ! $id ) {
				continue;
			}
			++$created;
		}

		if ( 'privacidad' === $doc ) {
			update_option( 'wp_page_for_privacy_policy', (int) $id );
		} else {
			$pages[ $doc ] = (int) $id;
		}
	}

	update_option( 'fcc_legal_pages', fcc_legal_sanitize_pages( $pages ) );

	add_settings_error(
		'fcc_legal_pages',
		'fcc_legal_created',
		/* translators: %d: páginas creadas. */
		sprintf( _n( 'Páginas legales asignadas (%d creada).', 'Páginas legales asignadas (%d creadas).', $created, 'fc-core' ), $created ),
		'success'
	);
	set_transient( 'settings_errors', get_settings_errors(), 30 );

	wp_safe_redirect( add_query_arg( 'settings-updated', 'true', fcc_settings_url( '', 'legal' ) ) );
	exit;
}
add_action( 'admin_post_fcc_legal_create', 'fcc_legal_create_pages' );
