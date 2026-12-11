<?php
/**
 * Plantilla de emails: todos los emails que manda la web (formularios,
 * WordPress, avisos…) salen con una plantilla HTML sencilla: logo arriba, el
 * mensaje en una tarjeta blanca y un pie con los datos de la web.
 *
 * - Los emails de texto (los de WordPress) pasan a HTML: se respetan los saltos
 *   de línea y los enlaces se vuelven clicables.
 * - Los emails que ya son HTML (Gravity Forms, por ejemplo) se meten dentro de
 *   la plantilla tal cual. Gravity Forms envuelve sus avisos en un documento
 *   completo (<html>…): se le pide que mande solo el contenido.
 * - Los que ya traen su propia plantilla completa (<html>…), como los de
 *   WooCommerce o los boletines, no se tocan.
 * - Cada email lleva también su versión en texto, para que no se marque como spam.
 *
 * Cabecera (logo, nombre de la web o los dos), logo, color y pie se cambian en la pestaña «Emails», con vista previa y un
 * botón para mandar un email de prueba.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ajustes guardados, con sus valores por defecto.
 *
 * @return array header (logo, name o both), logo (ID de adjunto), color (hex) y footer (texto).
 */
function fcc_email_settings() {
	$saved = get_option( 'fcc_email', array() );

	return wp_parse_args(
		is_array( $saved ) ? $saved : array(),
		array(
			'header' => 'logo',
			'logo'   => 0,
			'color'  => '#312e2b',
			'footer' => '',
		)
	);
}

/**
 * Opciones de la cabecera.
 *
 * @return array clave => etiqueta.
 */
function fcc_email_header_options() {
	return array(
		'logo' => __( 'Solo el logo', 'fc-core' ),
		'name' => __( 'Solo el nombre de la web', 'fc-core' ),
		'both' => __( 'Logo y nombre (logo a la izquierda, nombre a la derecha)', 'fc-core' ),
	);
}

/**
 * HTML de la cabecera del email, según la opción elegida. Sin logo, sale
 * siempre el nombre.
 *
 * @param string $color Color de la plantilla.
 * @return string
 */
function fcc_email_header_html( $color ) {
	$s    = fcc_email_settings();
	$mode = array_key_exists( $s['header'], fcc_email_header_options() ) ? $s['header'] : 'logo';
	$logo = 'name' === $mode ? '' : fcc_email_logo_url();
	$name = get_bloginfo( 'name' );
	$home = esc_url( home_url( '/' ) );
	$font = '-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif';

	$name_link = '<a href="' . $home . '" style="color:' . esc_attr( $color ) . ';font:700 20px/1.3 ' . $font . ';text-decoration:none">' . esc_html( $name ) . '</a>';

	if ( '' === $logo ) {
		return $name_link;
	}

	if ( 'both' !== $mode ) {
		return '<a href="' . $home . '"><img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $name ) . '" style="display:block;max-width:180px;max-height:72px;width:auto;height:auto;border:0"></a>';
	}

	// Logo a la izquierda y nombre a la derecha, en tabla (lo único fiable en todos los clientes de correo).
	$img = '<a href="' . $home . '"><img src="' . esc_url( $logo ) . '" alt="" style="display:block;max-width:120px;max-height:56px;width:auto;height:auto;border:0"></a>';

	return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
		. '<td valign="middle" align="left" style="padding:0">' . $img . '</td>'
		. '<td valign="middle" align="right" style="padding:0 0 0 16px">' . $name_link . '</td>'
		. '</tr></table>';
}

/**
 * URL del logo: el elegido o, si no hay, el logo del tema o el icono de la web.
 *
 * @return string URL o cadena vacía (entonces sale el nombre de la web).
 */
function fcc_email_logo_url() {
	$s  = fcc_email_settings();
	$id = (int) $s['logo'];

	if ( ! $id ) {
		$id = (int) get_theme_mod( 'custom_logo' );
	}

	if ( ! $id ) {
		$id = (int) get_option( 'site_icon' );
	}

	$url = $id ? fcc_email_image_url( $id ) : '';

	/**
	 * Logo de la plantilla de emails.
	 *
	 * @param string $url URL de la imagen.
	 */
	return (string) apply_filters( 'fcc_email_logo_url', $url );
}

/**
 * URL de una imagen apta para email. WebP y AVIF se convierten a PNG (una vez, en
 * uploads/fcc-email/): muchos clientes de correo no los muestran o pintan de negro
 * la transparencia.
 *
 * @param int $id ID del adjunto.
 * @return string
 */
function fcc_email_image_url( $id ) {
	$url  = (string) wp_get_attachment_image_url( $id, 'medium' );
	$mime = (string) get_post_mime_type( $id );

	if ( '' === $url || ! in_array( $mime, array( 'image/webp', 'image/avif' ), true ) ) {
		return $url;
	}

	$file    = get_attached_file( $id );
	$uploads = wp_upload_dir();

	if ( ! $file || ! file_exists( $file ) || ! empty( $uploads['error'] ) ) {
		return $url;
	}

	$name = 'logo-' . $id . '-' . filemtime( $file ) . '.png';
	$dir  = trailingslashit( $uploads['basedir'] ) . 'fcc-email/';

	if ( ! file_exists( $dir . $name ) ) {
		$editor = wp_get_image_editor( $file );

		if ( is_wp_error( $editor ) ) {
			return $url;
		}

		$editor->resize( 400, 400 );
		wp_mkdir_p( $dir );

		// Que el PNG no vuelva a pasar a WebP (módulo «Imágenes optimizadas» u otro plugin).
		$keep_png = static function ( $formats ) {
			unset( $formats['image/png'] );
			return $formats;
		};
		add_filter( 'image_editor_output_format', $keep_png, PHP_INT_MAX );
		$saved = $editor->save( $dir . $name, 'image/png' );
		remove_filter( 'image_editor_output_format', $keep_png, PHP_INT_MAX );

		if ( is_wp_error( $saved ) || ! file_exists( $dir . $name ) ) {
			return $url;
		}
	}

	return trailingslashit( $uploads['baseurl'] ) . 'fcc-email/' . $name;
}

/**
 * Texto del pie: el escrito en la pestaña o, si está vacío, el nombre de la web.
 *
 * @return string HTML.
 */
function fcc_email_footer_html() {
	$s    = fcc_email_settings();
	$text = trim( (string) $s['footer'] );

	if ( '' === $text ) {
		$text = get_bloginfo( 'name' );
	}

	$home = home_url( '/' );
	$host = (string) wp_parse_url( $home, PHP_URL_HOST );

	return nl2br( esc_html( $text ) ) . '<br><a href="' . esc_url( $home ) . '" style="color:#6e6a63;text-decoration:underline">' . esc_html( $host ) . '</a>';
}

/**
 * ¿Es HTML el contenido del email?
 *
 * @param array $atts Argumentos de wp_mail().
 * @return bool
 */
function fcc_email_is_html( $atts ) {
	$headers = isset( $atts['headers'] ) ? $atts['headers'] : array();
	$headers = is_array( $headers ) ? implode( "\n", $headers ) : (string) $headers;

	if ( preg_match( '/content-type:\s*text\/html/i', $headers ) ) {
		return true;
	}

	return 'text/html' === apply_filters( 'wp_mail_content_type', 'text/plain' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de WordPress.
}

/**
 * Convierte un email de texto en HTML.
 *
 * @param string $text Mensaje.
 * @return string
 */
function fcc_email_text_to_html( $text ) {
	// WordPress pone los enlaces entre < > (recuperar contraseña…).
	$text = (string) preg_replace( '/<(https?:\/\/[^>\s]+)>/', '$1', $text );

	return wpautop( make_clickable( esc_html( $text ) ) );
}

/**
 * Plantilla completa con un contenido.
 *
 * @param string $content HTML del mensaje.
 * @param string $subject Asunto (para el título del documento).
 * @return string
 */
function fcc_email_wrap( $content, $subject = '' ) {
	$s      = fcc_email_settings();
	$color  = sanitize_hex_color( $s['color'] ) ? $s['color'] : '#312e2b';
	$header = fcc_email_header_html( $color );

	$html  = '<!DOCTYPE html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( $subject ) . '</title></head>';
	$html .= '<body style="margin:0;padding:0;background:#f3f2ef">';
	$html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f2ef"><tr><td align="center" style="padding:32px 12px">';
	$html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px">';
	$html .= '<tr><td style="padding:0 4px 20px">' . $header . '</td></tr>';
	$html .= '<tr><td style="background:#ffffff;border-top:4px solid ' . esc_attr( $color ) . ';border-radius:6px;padding:32px 32px 28px;font:16px/1.6 -apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;color:#2b2926">';
	$html .= '<div class="fcc-email-body">' . $content . '</div>';
	$html .= '</td></tr>';
	$html .= '<tr><td style="padding:20px 4px 0;font:13px/1.5 -apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;color:#6e6a63">' . fcc_email_footer_html() . '</td></tr>';
	$html .= '</table></td></tr></table></body></html>';

	// Enlaces del mensaje con el color de la plantilla (los que no traen color propio).
	$html = (string) preg_replace( '/<a (?![^>]*style=)/i', '<a style="color:' . esc_attr( $color ) . '" ', $html );

	/**
	 * HTML final del email.
	 *
	 * @param string $html    Plantilla con el contenido.
	 * @param string $content Contenido.
	 */
	return (string) apply_filters( 'fcc_email_html', $html, $content );
}

/**
 * Mete el email en la plantilla.
 *
 * @param array $atts Argumentos de wp_mail().
 * @return array
 */
function fcc_email_filter( $atts ) {
	if ( ! isset( $atts['message'] ) || ! is_string( $atts['message'] ) || '' === trim( $atts['message'] ) ) {
		return $atts;
	}

	$message = $atts['message'];

	// Ya trae su propia plantilla completa: no se toca.
	if ( preg_match( '/<html[\s>]|<!DOCTYPE/i', $message ) ) {
		return $atts;
	}

	/**
	 * Para dejar algún email sin plantilla.
	 *
	 * @param bool  $skip false.
	 * @param array $atts Argumentos de wp_mail().
	 */
	if ( apply_filters( 'fcc_email_template_skip', false, $atts ) ) {
		return $atts;
	}

	$is_html = fcc_email_is_html( $atts );
	$content = $is_html ? $message : fcc_email_text_to_html( $message );
	$subject = isset( $atts['subject'] ) && is_string( $atts['subject'] ) ? $atts['subject'] : '';

	$atts['message'] = fcc_email_wrap( $content, $subject );

	if ( ! $is_html ) {
		$headers = isset( $atts['headers'] ) ? $atts['headers'] : array();

		if ( ! is_array( $headers ) ) {
			$headers = '' === trim( (string) $headers ) ? array() : explode( "\n", str_replace( "\r\n", "\n", (string) $headers ) );
		}

		$headers = array_filter(
			$headers,
			function ( $line ) {
				return ! preg_match( '/^\s*content-type:/i', (string) $line );
			}
		);

		$headers[]       = 'Content-Type: text/html; charset=UTF-8';
		$atts['headers'] = array_values( $headers );
	}

	$GLOBALS['fcc_email_plain'] = $is_html ? '' : $message;

	return $atts;
}

/**
 * Versión en texto del email (AltBody), para los programas que no muestran HTML
 * y para no parecer spam.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $mailer PHPMailer.
 */
function fcc_email_alt_body( $mailer ) {
	if ( 'text/html' !== $mailer->ContentType || false === strpos( (string) $mailer->Body, 'fcc-email-body' ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- propiedad de PHPMailer.
		return;
	}

	$plain = isset( $GLOBALS['fcc_email_plain'] ) ? (string) $GLOBALS['fcc_email_plain'] : '';

	if ( '' === $plain ) {
		$body  = (string) preg_replace( '/<(br|\/p|\/div|\/tr|\/h[1-6]|\/li)[^>]*>/i', "\n", (string) $mailer->Body ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- propiedad de PHPMailer.
		$plain = trim( (string) preg_replace( "/\n{3,}/", "\n\n", html_entity_decode( wp_strip_all_tags( $body ), ENT_QUOTES, 'UTF-8' ) ) );
	}

	$mailer->AltBody = $plain; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- propiedad de PHPMailer.
	unset( $GLOBALS['fcc_email_plain'] );
}

add_filter( 'wp_mail', 'fcc_email_filter', 999 );
add_action( 'phpmailer_init', 'fcc_email_alt_body' );

/**
 * Gravity Forms: sin su envoltorio <html>, que haría que la plantilla dejara el
 * aviso sin tocar (lo tomaría por un email con diseño propio).
 *
 * @param string $template Plantilla de Gravity Forms, con {message}.
 * @return string
 */
function fcc_email_gravity_template( $template ) {
	if ( ! is_string( $template ) || false === strpos( $template, '{message}' ) ) {
		return $template;
	}

	return '{message}';
}
add_filter( 'gform_html_message_template_pre_send_email', 'fcc_email_gravity_template' );

/*
 * Pestaña «Emails».
 */

/**
 * Pestaña.
 *
 * @param array $tabs Pestañas.
 * @return array
 */
function fcc_email_settings_tab( $tabs ) {
	$tabs['emails'] = __( 'Emails', 'fc-core' );

	return $tabs;
}
add_filter( 'fcc_settings_tabs', 'fcc_email_settings_tab', 8 );

/**
 * Limpia los ajustes.
 *
 * @param mixed $value Datos del formulario.
 * @return array
 */
function fcc_email_sanitize( $value ) {
	$value  = is_array( $value ) ? $value : array();
	$color  = isset( $value['color'] ) ? sanitize_hex_color( $value['color'] ) : '';
	$header = isset( $value['header'] ) ? sanitize_key( $value['header'] ) : 'logo';

	return array(
		'header' => array_key_exists( $header, fcc_email_header_options() ) ? $header : 'logo',
		'logo'   => isset( $value['logo'] ) ? absint( $value['logo'] ) : 0,
		'color'  => $color ? $color : '#312e2b',
		'footer' => isset( $value['footer'] ) ? sanitize_textarea_field( $value['footer'] ) : '',
	);
}

/**
 * Registra los ajustes.
 */
function fcc_email_register_settings() {
	$page = fcc_settings_page( 'emails' );

	register_setting(
		$page,
		'fcc_email',
		array(
			'type'              => 'array',
			'default'           => array(),
			'sanitize_callback' => 'fcc_email_sanitize',
		)
	);

	add_settings_section( 'fcc_email', __( 'Plantilla de los emails', 'fc-core' ), 'fcc_email_section_intro', $page );
	add_settings_field( 'fcc_email_header', __( 'Cabecera', 'fc-core' ), 'fcc_email_field_header', $page, 'fcc_email' );
	add_settings_field( 'fcc_email_logo', __( 'Logo', 'fc-core' ), 'fcc_email_field_logo', $page, 'fcc_email' );
	add_settings_field( 'fcc_email_color', __( 'Color', 'fc-core' ), 'fcc_email_field_color', $page, 'fcc_email', array( 'label_for' => 'fcc_email_color' ) );
	add_settings_field( 'fcc_email_footer', __( 'Pie', 'fc-core' ), 'fcc_email_field_footer', $page, 'fcc_email', array( 'label_for' => 'fcc_email_footer' ) );
	add_settings_field( 'fcc_email_preview', __( 'Vista previa', 'fc-core' ), 'fcc_email_field_preview', $page, 'fcc_email' );
}
add_action( 'fcc_register_settings', 'fcc_email_register_settings' );

/**
 * Texto de la sección.
 */
function fcc_email_section_intro() {
	echo '<p>' . esc_html__( 'Todos los emails que manda la web salen con esta plantilla. Los que ya traen su propio diseño completo (WooCommerce, boletines…) no se tocan.', 'fc-core' ) . '</p>';
}

/**
 * Campo: qué sale encima del mensaje.
 */
function fcc_email_field_header() {
	$s = fcc_email_settings();

	echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Cabecera', 'fc-core' ) . '</legend>';

	foreach ( fcc_email_header_options() as $key => $label ) {
		printf(
			'<label style="display:block;margin-bottom:6px"><input type="radio" name="fcc_email[header]" value="%s"%s> %s</label>',
			esc_attr( $key ),
			checked( $s['header'], $key, false ),
			esc_html( $label )
		);
	}

	echo '</fieldset><p class="description">' . esc_html__( 'Lo que sale encima del mensaje. Si la web no tiene logo, sale el nombre.', 'fc-core' ) . '</p>';
}

/**
 * Campo: logo.
 */
function fcc_email_field_logo() {
	$s   = fcc_email_settings();
	$id  = (int) $s['logo'];
	$url = $id ? (string) wp_get_attachment_image_url( $id, 'medium' ) : '';

	printf( '<input type="hidden" id="fcc_email_logo" name="fcc_email[logo]" value="%d">', (int) $id );
	printf(
		'<div id="fcc-email-logo-preview" style="margin-bottom:8px">%s</div>',
		$url ? '<img src="' . esc_url( $url ) . '" alt="" style="max-width:180px;max-height:72px">' : ''
	);
	printf( '<button type="button" class="button" id="fcc-email-logo-choose">%s</button> ', esc_html__( 'Elegir imagen', 'fc-core' ) );
	printf( '<button type="button" class="button-link" id="fcc-email-logo-remove"%s>%s</button>', $id ? '' : ' hidden', esc_html__( 'Quitar', 'fc-core' ) );
	echo '<p class="description">' . esc_html__( 'Sin imagen elegida se usa el logo del tema o, si no hay, el icono de la web. Sin ninguno, sale el nombre de la web.', 'fc-core' ) . '</p>';
}

/**
 * Campo: color.
 */
function fcc_email_field_color() {
	$s = fcc_email_settings();

	printf( '<input type="text" id="fcc_email_color" name="fcc_email[color]" value="%s" class="fcc-color" data-default-color="#312e2b">', esc_attr( $s['color'] ) );
	echo '<p class="description">' . esc_html__( 'Línea de arriba de la tarjeta y color de los enlaces. Mejor un color oscuro de la marca, para que se lea bien.', 'fc-core' ) . '</p>';
}

/**
 * Campo: pie.
 */
function fcc_email_field_footer() {
	$s = fcc_email_settings();

	printf(
		'<textarea id="fcc_email_footer" name="fcc_email[footer]" rows="3" class="large-text" placeholder="%s">%s</textarea>',
		esc_attr( get_bloginfo( 'name' ) . "\n" . __( 'Calle, número · Ciudad · Teléfono', 'fc-core' ) ),
		esc_textarea( $s['footer'] )
	);
	echo '<p class="description">' . esc_html__( 'Debajo va siempre el enlace a la web. Vacío, sale solo el nombre de la web.', 'fc-core' ) . '</p>';
}

/**
 * Campo: vista previa y email de prueba.
 */
function fcc_email_field_preview() {
	$sample = fcc_email_text_to_html(
		__( "Hola, Marta:\n\nGracias por escribirnos. Hemos recibido tu mensaje y te responderemos lo antes posible.\n\nPuedes ver más información en https://example.com/contacto\n\nUn saludo.", 'fc-core' )
	);

	printf(
		'<iframe title="%s" srcdoc="%s" style="width:100%%;max-width:680px;height:520px;border:1px solid #dcdcde;border-radius:4px;background:#fff"></iframe>',
		esc_attr__( 'Vista previa del email', 'fc-core' ),
		esc_attr( fcc_email_wrap( $sample, __( 'Ejemplo', 'fc-core' ) ) )
	);
	echo '<p class="description">' . esc_html__( 'Ejemplo con los ajustes guardados. Guarda los cambios para ver los nuevos.', 'fc-core' ) . '</p>';

	$url = wp_nonce_url( admin_url( 'admin-post.php?action=fcc_email_test' ), 'fcc_email_test' );
	$to  = wp_get_current_user()->user_email;

	printf(
		'<p><a class="button" href="%s">%s</a></p>',
		esc_url( $url ),
		/* translators: %s: email del usuario. */
		esc_html( sprintf( __( 'Mandar un email de prueba a %s', 'fc-core' ), $to ) )
	);
}

/**
 * Email de prueba.
 */
function fcc_email_send_test() {
	if ( ! current_user_can( fcc_section_capability( 'emails' ) ) ) {
		wp_die( esc_html__( 'No tienes permiso para hacer esto.', 'fc-core' ) );
	}

	check_admin_referer( 'fcc_email_test' );

	$sent = wp_mail(
		wp_get_current_user()->user_email,
		/* translators: %s: nombre de la web. */
		sprintf( __( 'Prueba de la plantilla de emails de %s', 'fc-core' ), get_bloginfo( 'name' ) ),
		__( "Hola:\n\nEste es un email de prueba de la plantilla de FC Core. Así se verán los emails que manda la web.\n\nUn saludo.", 'fc-core' )
	);

	wp_safe_redirect( add_query_arg( 'fcc_email_test', $sent ? 'ok' : 'error', fcc_settings_url( '', 'emails' ) ) );
	exit;
}
add_action( 'admin_post_fcc_email_test', 'fcc_email_send_test' );

/**
 * Aviso tras mandar la prueba.
 */
function fcc_email_test_notice() {
	$result = isset( $_GET['fcc_email_test'] ) ? sanitize_key( wp_unslash( $_GET['fcc_email_test'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( '' === $result ) {
		return;
	}

	if ( 'ok' === $result ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Email de prueba enviado. Si no llega en unos minutos, revisa la carpeta de spam y la configuración de envío (SMTP).', 'fc-core' ) . '</p></div>';
	} else {
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'WordPress no ha podido mandar el email de prueba. Revisa la configuración de envío (SMTP).', 'fc-core' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'fcc_email_test_notice' );

/**
 * Selector de imagen y de color en su ficha.
 */
function fcc_email_admin_assets() {
	if ( ! fcc_admin_is_settings_screen( 'emails' ) ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'wp-color-picker' );
	wp_add_inline_script(
		'wp-color-picker',
		'jQuery(function($){'
		. '$(".fcc-color").wpColorPicker();'
		. 'var frame,id=$("#fcc_email_logo"),prev=$("#fcc-email-logo-preview"),rm=$("#fcc-email-logo-remove");'
		. '$("#fcc-email-logo-choose").on("click",function(e){e.preventDefault();if(!frame){frame=wp.media({title:' . wp_json_encode( __( 'Logo de los emails', 'fc-core' ) ) . ',library:{type:"image"},multiple:false});'
		. 'frame.on("select",function(){var a=frame.state().get("selection").first().toJSON();var u=(a.sizes&&a.sizes.medium)?a.sizes.medium.url:a.url;id.val(a.id);prev.empty().append($("<img>",{src:u,alt:"",css:{maxWidth:"180px",maxHeight:"72px"}}));rm.prop("hidden",false);});}frame.open();});'
		. 'rm.on("click",function(e){e.preventDefault();id.val("0");prev.empty();rm.prop("hidden",true);});'
		. '});'
	);
}
add_action( 'admin_enqueue_scripts', 'fcc_email_admin_assets' );
