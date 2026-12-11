<?php
/**
 * Módulo «Cookies»: aviso de cookies propio, para no depender de GDPR Cookie
 * Compliance ni de otro plugin.
 *
 * - Catálogo cerrado de integraciones (GA4, Tag Manager, Google Ads, Meta
 *   Pixel, Clarity, Microsoft Ads, LinkedIn y TikTok): solo se pega el ID y
 *   cada una va en su categoría (Analítica o Marketing).
 * - Dos cajas de scripts propios que se cargan al aceptar Analítica o
 *   Marketing. Un tema o un snippet también puede marcar los suyos con
 *   <script type="text/plain" data-fcc-consent="analitica">.
 * - Google Consent Mode v2 en modo básico: todo denegado por defecto y las
 *   etiquetas de Google no se cargan hasta que se acepta. Tag Manager se carga
 *   siempre (con todo denegado) y respeta el consentimiento quien lo configura.
 * - Aviso en dos capas según la guía de la AEPD: Aceptar y Rechazar al mismo
 *   nivel en la primera capa, categorías desmarcadas en la segunda y se vuelve a
 *   preguntar a los 12 meses o al cambiar los servicios.
 * - Todo se decide en el navegador: funciona con caché de páginas. El aviso se
 *   pinta en el HTML (oculto), así que TranslatePress lo traduce.
 * - El tema puede poner su propio aviso con fc-core/cookies.php.
 *
 * Para reabrir el panel: cualquier enlace a #fcc-cookies-consent o #cookies (por
 * ejemplo, un enlace personalizado del menú), la clase fcc-cookies-open
 * o el shortcode [fcc_cookies_link]. En JS: fccConsent.has( 'analitica' ),
 * fccConsent.open() y el evento fcc:consent en document.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nombre de la cookie donde se guarda la elección.
 */
const FC_CORE_COOKIES_NAME = 'fcc_consent';

/**
 * Categorías que piden consentimiento.
 *
 * @return array Clave => array( label, description ).
 */
function fcc_cookies_categories() {
	return array(
		'analitica' => array(
			'label'       => __( 'Analítica', 'fc-core' ),
			'description' => __( 'Nos ayudan a saber cómo se usa la web (páginas visitadas, tiempo de visita, tipo de dispositivo) para mejorarla.', 'fc-core' ),
		),
		'marketing' => array(
			'label'       => __( 'Marketing', 'fc-core' ),
			'description' => __( 'Miden la eficacia de nuestros anuncios y permiten mostrarte publicidad relacionada con tus intereses en otras webs y redes sociales.', 'fc-core' ),
		),
	);
}

/**
 * Catálogo de integraciones.
 *
 * Campos: label, provider (empresa, para la política), category ('' si no
 * depende de una sola, como Tag Manager), pattern (formato del ID), placeholder,
 * cookies (lista de array( nombre, finalidad, duración ) para la política) y
 * clear (prefijos de cookies propias que se borran al retirar el consentimiento).
 *
 * @return array Clave => campos.
 */
function fcc_cookies_integrations() {
	$integrations = array(
		'ga4'      => array(
			'label'       => 'Google Analytics 4',
			'provider'    => 'Google Ireland Limited',
			'category'    => 'analitica',
			'pattern'     => '/^G-[A-Z0-9]{4,}$/',
			'placeholder' => 'G-XXXXXXXXXX',
			'cookies'     => array(
				array( '_ga', __( 'Distingue a los visitantes.', 'fc-core' ), __( '2 años', 'fc-core' ) ),
				array( '_ga_*', __( 'Guarda el estado de la sesión.', 'fc-core' ), __( '2 años', 'fc-core' ) ),
			),
			'clear'       => array( '_ga', '_gid', '_gat' ),
		),
		'gtm'      => array(
			'label'       => 'Google Tag Manager',
			'provider'    => 'Google Ireland Limited',
			'category'    => '',
			'pattern'     => '/^GTM-[A-Z0-9]{4,}$/',
			'placeholder' => 'GTM-XXXXXXX',
			'cookies'     => array(),
			'clear'       => array(),
		),
		'gads'     => array(
			'label'       => 'Google Ads',
			'provider'    => 'Google Ireland Limited',
			'category'    => 'marketing',
			'pattern'     => '/^AW-[0-9]{6,}$/',
			'placeholder' => 'AW-XXXXXXXXX',
			'cookies'     => array(
				array( '_gcl_au', __( 'Mide las conversiones de los anuncios.', 'fc-core' ), __( '3 meses', 'fc-core' ) ),
			),
			'clear'       => array( '_gcl' ),
		),
		'meta'     => array(
			'label'       => 'Meta Pixel',
			'provider'    => 'Meta Platforms Ireland Limited',
			'category'    => 'marketing',
			'pattern'     => '/^[0-9]{8,20}$/',
			'placeholder' => '123456789012345',
			'cookies'     => array(
				array( '_fbp', __( 'Mide la eficacia de los anuncios de Facebook e Instagram.', 'fc-core' ), __( '3 meses', 'fc-core' ) ),
				array( '_fbc', __( 'Recuerda el anuncio desde el que llegaste.', 'fc-core' ), __( '3 meses', 'fc-core' ) ),
			),
			'clear'       => array( '_fbp', '_fbc' ),
		),
		'clarity'  => array(
			'label'       => 'Microsoft Clarity',
			'provider'    => 'Microsoft Ireland Operations Limited',
			'category'    => 'analitica',
			'pattern'     => '/^[a-z0-9]{6,20}$/',
			'placeholder' => 'abcd1234ef',
			'cookies'     => array(
				array( '_clck', __( 'Distingue a los visitantes.', 'fc-core' ), __( '1 año', 'fc-core' ) ),
				array( '_clsk', __( 'Une las páginas de una misma visita.', 'fc-core' ), __( '1 día', 'fc-core' ) ),
			),
			'clear'       => array( '_clck', '_clsk' ),
		),
		'uet'      => array(
			'label'       => 'Microsoft Ads (UET)',
			'provider'    => 'Microsoft Ireland Operations Limited',
			'category'    => 'marketing',
			'pattern'     => '/^[0-9]{4,12}$/',
			'placeholder' => '12345678',
			'cookies'     => array(
				array( '_uetsid', __( 'Mide las conversiones de los anuncios de Microsoft.', 'fc-core' ), __( '1 día', 'fc-core' ) ),
				array( '_uetvid', __( 'Distingue a los visitantes que llegan desde anuncios.', 'fc-core' ), __( '13 meses', 'fc-core' ) ),
			),
			'clear'       => array( '_uet' ),
		),
		'linkedin' => array(
			'label'       => 'LinkedIn Insight Tag',
			'provider'    => 'LinkedIn Ireland Unlimited Company',
			'category'    => 'marketing',
			'pattern'     => '/^[0-9]{3,12}$/',
			'placeholder' => '1234567',
			'cookies'     => array(
				array( 'li_fat_id', __( 'Mide las conversiones de los anuncios de LinkedIn.', 'fc-core' ), __( '30 días', 'fc-core' ) ),
				array( 'bcookie, lidc', __( 'Cookies de linkedin.com para identificar el navegador.', 'fc-core' ), __( 'hasta 1 año', 'fc-core' ) ),
			),
			'clear'       => array( 'li_fat_id' ),
		),
		'tiktok'   => array(
			'label'       => 'TikTok Pixel',
			'provider'    => 'TikTok Technology Limited',
			'category'    => 'marketing',
			'pattern'     => '/^[A-Z0-9]{10,30}$/',
			'placeholder' => 'C1234567890ABCDEFGHI',
			'cookies'     => array(
				array( '_ttp', __( 'Mide la eficacia de los anuncios de TikTok.', 'fc-core' ), __( '13 meses', 'fc-core' ) ),
			),
			'clear'       => array( '_ttp', '_tt_enable_cookie' ),
		),
	);

	/**
	 * Catálogo de integraciones del módulo Cookies. Se pueden cambiar textos
	 * de la política, pero añadir una nueva también pide su cargador en JS.
	 *
	 * @param array $integrations Clave => campos.
	 */
	return (array) apply_filters( 'fcc_cookies_integrations', $integrations );
}

/**
 * Ajustes guardados, completos.
 *
 * @return array Claves ids (array), analitica, marketing (scripts), text y float.
 */
function fcc_cookies_settings() {
	$saved = get_option( 'fcc_cookies', array() );
	$saved = is_array( $saved ) ? $saved : array();
	$data  = wp_parse_args(
		$saved,
		array(
			'ids'       => array(),
			'analitica' => '',
			'marketing' => '',
			'text'      => '',
			'float'     => false,
			'color'     => '',
		)
	);

	$data['ids']   = is_array( $data['ids'] ) ? $data['ids'] : array();
	$data['float'] = (bool) $data['float'];
	$data['color'] = (string) sanitize_hex_color( (string) $data['color'] );

	return $data;
}

/**
 * IDs de las integraciones con un ID puesto.
 *
 * @return array Clave => ID.
 */
function fcc_cookies_active_ids() {
	$ids = fcc_cookies_settings()['ids'];
	$out = array();

	foreach ( array_keys( fcc_cookies_integrations() ) as $key ) {
		if ( ! empty( $ids[ $key ] ) ) {
			$out[ $key ] = (string) $ids[ $key ];
		}
	}

	return $out;
}

/**
 * Categorías que tienen algo que cargar (y salen en el aviso).
 *
 * @return string[] Claves de fcc_cookies_categories().
 */
function fcc_cookies_active_categories() {
	$settings     = fcc_cookies_settings();
	$integrations = fcc_cookies_integrations();
	$active       = array();

	foreach ( array_keys( fcc_cookies_active_ids() ) as $key ) {
		$category = $integrations[ $key ]['category'];

		// Tag Manager no tiene categoría propia: sin más, pregunta por las dos.
		$active = array_merge( $active, '' === $category ? array( 'analitica', 'marketing' ) : array( $category ) );
	}

	foreach ( array_keys( fcc_cookies_categories() ) as $category ) {
		if ( '' !== trim( (string) $settings[ $category ] ) ) {
			$active[] = $category;
		}
	}

	/**
	 * Categorías por las que pregunta el aviso. Un tema que marca sus propios
	 * scripts con data-fcc-consent puede añadir la suya aquí.
	 *
	 * @param string[] $active Claves de categoría.
	 */
	$active = (array) apply_filters( 'fcc_cookies_active_categories', $active );

	return array_values( array_intersect( array_keys( fcc_cookies_categories() ), $active ) );
}

/**
 * Servicios de una categoría, para el panel y la política.
 *
 * @param string $category Clave de la categoría.
 * @return string[] Nombres.
 */
function fcc_cookies_category_services( $category ) {
	$integrations = fcc_cookies_integrations();
	$out          = array();

	foreach ( array_keys( fcc_cookies_active_ids() ) as $key ) {
		if ( $integrations[ $key ]['category'] === $category ) {
			$out[] = $integrations[ $key ]['label'];
		}
	}

	return $out;
}

/**
 * Revisión de la configuración: si cambian las categorías o los servicios, se
 * vuelve a preguntar a quien ya eligió.
 *
 * @return string 8 caracteres.
 */
function fcc_cookies_revision() {
	$settings = fcc_cookies_settings();
	$parts    = array(
		fcc_cookies_active_categories(),
		array_keys( fcc_cookies_active_ids() ),
		'' !== trim( (string) $settings['analitica'] ),
		'' !== trim( (string) $settings['marketing'] ),
	);

	return substr( md5( (string) wp_json_encode( $parts ) ), 0, 8 );
}

/**
 * ¿Está activo GDPR Cookie Compliance (Moove)?
 *
 * @return bool
 */
function fcc_cookies_moove_active() {
	return defined( 'MOOVE_GDPR_VERSION' ) || class_exists( 'Moove_GDPR_Controller' );
}

/**
 * Plugins conocidos que meten su propia medición o píxel sin pasar por el aviso.
 *
 * @return string[] Nombres de los que están activos.
 */
function fcc_cookies_tracking_plugins() {
	$known  = array(
		'google-site-kit/google-site-kit.php'                     => 'Site Kit by Google',
		'google-analytics-for-wordpress/googleanalytics.php'      => 'MonsterInsights',
		'ga-google-analytics/ga-google-analytics.php'             => 'GA Google Analytics',
		'pixelyoursite/facebook-pixel-master.php'                 => 'PixelYourSite',
		'facebook-for-woocommerce/facebook-for-woocommerce.php'   => 'Facebook for WooCommerce',
		'official-facebook-pixel/facebook-for-wordpress.php'      => 'Meta Pixel for WordPress',
		'woocommerce-google-analytics-integration/woocommerce-google-analytics-integration.php' => 'Google Analytics for WooCommerce',
		'duracelltomi-google-tag-manager/duracelltomi-google-tag-manager-for-wordpress.php' => 'GTM4WP',
	);
	$active = (array) get_option( 'active_plugins', array() );
	$out    = array();

	foreach ( $known as $file => $name ) {
		if ( in_array( $file, $active, true ) ) {
			$out[] = $name;
		}
	}

	return $out;
}

/**
 * ¿Se muestra el aviso en esta petición?
 *
 * @return bool
 */
function fcc_cookies_should_render() {
	if ( is_admin() || wp_doing_ajax() || wp_is_json_request() || is_feed() || is_embed() ) {
		return false;
	}

	// Con el modo mantenimiento activo, la página de aviso no lleva cookies de terceros.
	if ( function_exists( 'fcc_maintenance_enabled' ) && fcc_maintenance_enabled() && function_exists( 'fcc_maintenance_user_can_bypass' ) && ! fcc_maintenance_user_can_bypass() ) {
		return false;
	}

	$render = ! fcc_cookies_moove_active() && array() !== fcc_cookies_active_categories();

	/**
	 * ¿Se pinta el aviso de cookies y se cargan las integraciones?
	 *
	 * @param bool $render Sí si hay algo que pide consentimiento.
	 */
	return (bool) apply_filters( 'fcc_cookies_render', $render );
}

/**
 * URL de la política de cookies.
 *
 * @return string
 */
function fcc_cookies_policy_url() {
	$url = function_exists( 'fcc_legal_url' ) ? fcc_legal_url( 'cookies' ) : '#';

	if ( '#' === $url ) {
		$page = get_page_by_path( 'politica-de-cookies' );
		$url  = $page ? get_permalink( $page ) : get_privacy_policy_url();
	}

	return $url ? $url : '';
}

/**
 * Texto por defecto de la primera capa, según las categorías activas.
 *
 * @return string
 */
function fcc_cookies_default_text() {
	$categories = fcc_cookies_active_categories();

	if ( array( 'analitica' ) === $categories ) {
		return __( 'Usamos cookies propias y de terceros para analizar cómo se usa la web y mejorarla. Puedes aceptarlas, rechazarlas o elegir cuáles.', 'fc-core' );
	}

	if ( array( 'marketing' ) === $categories ) {
		return __( 'Usamos cookies propias y de terceros para medir nuestros anuncios y mostrarte publicidad relacionada con tus intereses. Puedes aceptarlas, rechazarlas o elegir cuáles.', 'fc-core' );
	}

	return __( 'Usamos cookies propias y de terceros para analizar cómo se usa la web y para mostrarte publicidad relacionada con tus intereses. Puedes aceptarlas, rechazarlas o elegir cuáles.', 'fc-core' );
}

/**
 * Texto de la primera capa.
 *
 * @return string
 */
function fcc_cookies_text() {
	$text = trim( (string) fcc_cookies_settings()['text'] );

	return '' !== $text ? $text : fcc_cookies_default_text();
}

/**
 * Configuración que lee el JS.
 *
 * @return array
 */
function fcc_cookies_js_config() {
	return array(
		'name'       => FC_CORE_COOKIES_NAME,
		'rev'        => fcc_cookies_revision(),
		'days'       => 365,
		'categories' => fcc_cookies_active_categories(),
		'ids'        => fcc_cookies_active_ids(),
		'clear'      => fcc_cookies_clear_prefixes(),
		'float'      => fcc_cookies_settings()['float'],
	);
}

/**
 * Prefijos de cookies que se borran al retirar cada categoría.
 *
 * @return array Categoría => prefijos.
 */
function fcc_cookies_clear_prefixes() {
	$integrations = fcc_cookies_integrations();
	$out          = array_fill_keys( array_keys( fcc_cookies_categories() ), array() );

	foreach ( array_keys( fcc_cookies_active_ids() ) as $key ) {
		$category = $integrations[ $key ]['category'];

		if ( isset( $out[ $category ] ) ) {
			$out[ $category ] = array_merge( $out[ $category ], (array) $integrations[ $key ]['clear'] );
		}
	}

	return $out;
}

/**
 * Luminancia relativa de un color (WCAG 2.2).
 *
 * @param string $hex Color #rrggbb o #rgb.
 * @return float De 0 (negro) a 1 (blanco).
 */
function fcc_cookies_luminance( $hex ) {
	$hex = ltrim( $hex, '#' );

	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}

	$out = array();

	foreach ( str_split( $hex, 2 ) as $part ) {
		$c     = hexdec( $part ) / 255;
		$out[] = $c <= 0.04045 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
	}

	return 0.2126 * $out[0] + 0.7152 * $out[1] + 0.0722 * $out[2];
}

/**
 * Contraste entre dos colores (WCAG 2.2).
 *
 * @param string $a Color.
 * @param string $b Color.
 * @return float De 1 a 21.
 */
function fcc_cookies_contrast( $a, $b ) {
	$la = fcc_cookies_luminance( $a );
	$lb = fcc_cookies_luminance( $b );

	return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
}

/**
 * CSS del color de marca elegido: botones, interruptores, contorno de foco
 * y botón flotante. El texto sobre el color, blanco o casi negro, el que
 * contraste más. Sin color elegido, el del tema.
 *
 * @return string
 */
function fcc_cookies_color_css() {
	$color = fcc_cookies_settings()['color'];

	if ( '' === $color ) {
		return '';
	}

	$on  = fcc_cookies_contrast( $color, '#ffffff' ) >= fcc_cookies_contrast( $color, '#1d1d1b' ) ? '#ffffff' : '#1d1d1b';
	$mix = '#ffffff' === $on ? '#000' : '#fff';

	return sprintf(
		'.fcc-cookies{--fcc-c-brand:%1$s;--fcc-c-brand-2:color-mix(in srgb,%1$s 82%%,%3$s);--fcc-c-on-brand:%2$s}',
		$color,
		$on,
		$mix
	);
}

/**
 * Consent Mode v2 en la cabecera, antes que cualquier etiqueta: todo denegado y,
 * si el visitante ya eligió (y la revisión es la misma), su elección.
 */
function fcc_cookies_head() {
	if ( ! fcc_cookies_should_render() ) {
		return;
	}

	$ids    = fcc_cookies_active_ids();
	$google = array_intersect_key( $ids, array_flip( array( 'ga4', 'gads', 'gtm' ) ) );

	if ( ! $google ) {
		return;
	}

	$js = 'window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}'
		. 'gtag("consent","default",{ad_storage:"denied",ad_user_data:"denied",ad_personalization:"denied",analytics_storage:"denied",functionality_storage:"granted",security_storage:"granted",wait_for_update:500});'
		. '(function(){var m=document.cookie.match(/(?:^|; )' . FC_CORE_COOKIES_NAME . '=([^;]*)/);if(!m)return;var p=decodeURIComponent(m[1]).split("|");'
		. 'if(p[0]!==' . wp_json_encode( fcc_cookies_revision() ) . ')return;var c=(p[1]||"").split(","),a=c.indexOf("analitica")>-1?"granted":"denied",k=c.indexOf("marketing")>-1?"granted":"denied";'
		. 'gtag("consent","update",{analytics_storage:a,ad_storage:k,ad_user_data:k,ad_personalization:k});})();';

	if ( isset( $ids['gtm'] ) ) {
		$js .= '(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({"gtm.start":new Date().getTime(),event:"gtm.js"});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!="dataLayer"?"&l="+l:"";j.async=true;j.src="https://www.googletagmanager.com/gtm.js?id="+i+dl;f.parentNode.insertBefore(j,f);})(window,document,"script","dataLayer",' . wp_json_encode( $ids['gtm'] ) . ');';
	}

	wp_print_inline_script_tag( $js, array( 'id' => 'fcc-consent-default' ) );
}

/**
 * CSS y JS del aviso.
 */
function fcc_cookies_assets() {
	if ( ! fcc_cookies_should_render() ) {
		return;
	}

	$url = FC_CORE_URL . 'modules/cookies/';

	wp_enqueue_style( 'fcc-cookies', $url . 'cookies.css', array(), FC_CORE_VERSION . '.' . filemtime( __DIR__ . '/cookies.css' ) );
	wp_add_inline_style( 'fcc-cookies', fcc_cookies_color_css() );
	wp_enqueue_script(
		'fcc-cookies',
		$url . 'cookies.js',
		array(),
		FC_CORE_VERSION . '.' . filemtime( __DIR__ . '/cookies.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_add_inline_script( 'fcc-cookies', 'window.fccCookiesConfig=' . wp_json_encode( fcc_cookies_js_config() ) . ';', 'before' );
}

/**
 * Pinta el aviso, el panel y los scripts propios (en el pie).
 */
function fcc_cookies_footer() {
	if ( ! fcc_cookies_should_render() ) {
		return;
	}

	$template = locate_template( 'fc-core/cookies.php' );

	if ( '' === $template ) {
		$template = __DIR__ . '/cookies-template.php';
	}

	$fcc_cookies = array(
		'text'       => fcc_cookies_text(),
		'policy_url' => fcc_cookies_policy_url(),
		'categories' => array_intersect_key( fcc_cookies_categories(), array_flip( fcc_cookies_active_categories() ) ),
		'float'      => fcc_cookies_settings()['float'],
	);

	include $template;

	$settings = fcc_cookies_settings();

	foreach ( array_keys( fcc_cookies_categories() ) as $category ) {
		$code = trim( (string) $settings[ $category ] );

		if ( '' !== $code ) {
			// Código que pega un administrador con unfiltered_html: va tal cual, dentro de <template> para que no se ejecute hasta aceptar.
			echo '<template data-fcc-consent="' . esc_attr( $category ) . '">' . $code . '</template>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
}

/**
 * Shortcode [fcc_cookies_link texto="Configurar cookies"]: enlace que abre el panel.
 *
 * @param array $atts Atributos.
 * @return string
 */
function fcc_cookies_link_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'texto' => __( 'Configurar cookies', 'fc-core' ) ), $atts, 'fcc_cookies_link' );

	return '<a href="#fcc-cookies-consent" class="fcc-cookies-open">' . esc_html( $atts['texto'] ) . '</a>';
}

/**
 * Servicios de las integraciones activas para «Herramientas de terceros» de
 * Páginas legales: se añaden los que no estén ya en la lista.
 *
 * @param array $data Datos de los textos legales.
 * @return array
 */
function fcc_cookies_legal_data( $data ) {
	$list         = isset( $data['terceros'] ) ? (array) $data['terceros'] : array();
	$integrations = fcc_cookies_integrations();

	foreach ( array_keys( fcc_cookies_active_ids() ) as $key ) {
		$name  = $integrations[ $key ]['label'];
		$found = false;

		foreach ( $list as $line ) {
			if ( false !== stripos( $line, $name ) || ( 'ga4' === $key && false !== stripos( $line, 'Google Analytics' ) ) ) {
				$found = true;
				break;
			}
		}

		if ( ! $found && 'gtm' !== $key ) {
			$list[] = $name . ' (' . $integrations[ $key ]['provider'] . ')';
		}
	}

	$data['terceros'] = $list;

	return $data;
}

/**
 * Tabla de cookies para la política de cookies (la usa Páginas legales).
 *
 * @return string HTML.
 */
function fcc_cookies_policy_table() {
	$integrations = fcc_cookies_integrations();
	$categories   = fcc_cookies_categories();
	$rows         = array(
		array( FC_CORE_COOKIES_NAME, __( 'Propia', 'fc-core' ), __( 'Necesaria', 'fc-core' ), __( 'Guarda tu elección sobre las cookies.', 'fc-core' ), __( '1 año', 'fc-core' ) ),
	);

	foreach ( array_keys( fcc_cookies_active_ids() ) as $key ) {
		$integration = $integrations[ $key ];
		$category    = isset( $categories[ $integration['category'] ] ) ? $categories[ $integration['category'] ]['label'] : '';

		foreach ( (array) $integration['cookies'] as $cookie ) {
			$rows[] = array( $cookie[0], $integration['label'] . ' (' . $integration['provider'] . ')', $category, $cookie[1], $cookie[2] );
		}
	}

	$html  = '<table class="fcc-cookies-table"><thead><tr>';
	$heads = array( __( 'Cookie', 'fc-core' ), __( 'Titular', 'fc-core' ), __( 'Tipo', 'fc-core' ), __( 'Finalidad', 'fc-core' ), __( 'Duración', 'fc-core' ) );

	foreach ( $heads as $head ) {
		$html .= '<th scope="col">' . esc_html( $head ) . '</th>';
	}
	$html .= '</tr></thead><tbody>';

	foreach ( $rows as $row ) {
		$html .= '<tr>';
		foreach ( $row as $cell ) {
			$html .= '<td>' . esc_html( $cell ) . '</td>';
		}
		$html .= '</tr>';
	}

	return $html . '</tbody></table>';
}

/*
 * Ajustes.
 */

/**
 * Pestaña de ajustes.
 *
 * @param array $tabs Pestañas.
 * @return array
 */
function fcc_cookies_settings_tab( $tabs ) {
	$tabs['cookies'] = __( 'Cookies', 'fc-core' );

	return $tabs;
}

/**
 * Sanea los ajustes. Los scripts propios solo los cambia quien puede publicar
 * HTML sin filtrar; para los demás se conservan los guardados.
 *
 * @param mixed $value Valor enviado.
 * @return array
 */
function fcc_cookies_sanitize( $value ) {
	$value = is_array( $value ) ? $value : array();
	$old   = fcc_cookies_settings();
	$out   = array(
		'ids'   => array(),
		'text'  => isset( $value['text'] ) ? sanitize_textarea_field( $value['text'] ) : '',
		'float' => ! empty( $value['float'] ),
		'color' => isset( $value['color'] ) ? (string) sanitize_hex_color( trim( (string) $value['color'] ) ) : '',
	);

	foreach ( fcc_cookies_integrations() as $key => $integration ) {
		$id = isset( $value['ids'][ $key ] ) ? strtoupper( trim( sanitize_text_field( $value['ids'][ $key ] ) ) ) : '';

		if ( 'clarity' === $key ) {
			$id = strtolower( $id );
		}

		if ( '' === $id ) {
			continue;
		}

		if ( ! preg_match( $integration['pattern'], $id ) ) {
			/* translators: 1: integración, 2: ejemplo de ID. */
			add_settings_error( 'fcc_cookies', 'fcc_cookies_' . $key, sprintf( __( 'El ID de %1$s no tiene el formato esperado (por ejemplo, %2$s): se mantiene el anterior.', 'fc-core' ), $integration['label'], $integration['placeholder'] ) );
			$id = isset( $old['ids'][ $key ] ) ? (string) $old['ids'][ $key ] : '';
		}

		if ( '' !== $id ) {
			$out['ids'][ $key ] = $id;
		}
	}

	foreach ( array_keys( fcc_cookies_categories() ) as $category ) {
		if ( current_user_can( 'unfiltered_html' ) ) {
			$out[ $category ] = isset( $value[ $category ] ) ? trim( (string) $value[ $category ] ) : '';
		} else {
			$out[ $category ] = (string) $old[ $category ];
		}
	}

	return $out;
}

/**
 * Opciones de la pestaña «Cookies».
 */
function fcc_cookies_register_settings() {
	$page = fcc_settings_page( 'cookies' );

	register_setting(
		$page,
		'fcc_cookies',
		array(
			'type'              => 'array',
			'default'           => array(),
			'sanitize_callback' => 'fcc_cookies_sanitize',
		)
	);

	add_settings_section( 'fcc_cookies_integrations', __( 'Integraciones', 'fc-core' ), 'fcc_cookies_section_integrations', $page );
	add_settings_field( 'fcc_cookies_ids', __( 'Servicios', 'fc-core' ), 'fcc_cookies_field_ids', $page, 'fcc_cookies_integrations' );

	add_settings_section( 'fcc_cookies_scripts', __( 'Scripts propios', 'fc-core' ), 'fcc_cookies_section_scripts', $page );
	foreach ( fcc_cookies_categories() as $category => $info ) {
		add_settings_field(
			'fcc_cookies_' . $category,
			/* translators: %s: categoría. */
			sprintf( __( 'Al aceptar %s', 'fc-core' ), $info['label'] ),
			'fcc_cookies_field_script',
			$page,
			'fcc_cookies_scripts',
			array(
				'label_for' => 'fcc_cookies_' . $category,
				'category'  => $category,
			)
		);
	}

	add_settings_section( 'fcc_cookies_notice', __( 'Aviso', 'fc-core' ), 'fcc_cookies_section_notice', $page );
	add_settings_field( 'fcc_cookies_text', __( 'Texto', 'fc-core' ), 'fcc_cookies_field_text', $page, 'fcc_cookies_notice', array( 'label_for' => 'fcc_cookies_text' ) );
	add_settings_field( 'fcc_cookies_color', __( 'Color de marca', 'fc-core' ), 'fcc_cookies_field_color', $page, 'fcc_cookies_notice', array( 'label_for' => 'fcc_cookies_color' ) );
	add_settings_field( 'fcc_cookies_float', __( 'Botón flotante', 'fc-core' ), 'fcc_cookies_field_float', $page, 'fcc_cookies_notice', array( 'label_for' => 'fcc_cookies_float' ) );
}

/**
 * Introducción: integraciones.
 */
function fcc_cookies_section_integrations() {
	echo '<p>' . esc_html__( 'Pega solo el ID de cada servicio que use la web; vacío, no se carga. Ninguno se carga hasta que el visitante acepta su categoría. Quita el código de estos servicios del tema, de WPCode o de otros plugins para que no se cargue dos veces.', 'fc-core' ) . '</p>';
}

/**
 * Campo: tabla de IDs.
 */
function fcc_cookies_field_ids() {
	$ids        = fcc_cookies_settings()['ids'];
	$categories = fcc_cookies_categories();

	echo '<table class="widefat striped" style="max-width:640px"><tbody>';
	foreach ( fcc_cookies_integrations() as $key => $integration ) {
		$category = isset( $categories[ $integration['category'] ] ) ? $categories[ $integration['category'] ]['label'] : __( 'Según su configuración', 'fc-core' );

		printf(
			'<tr><td><label for="fcc_cookies_id_%1$s"><strong>%2$s</strong></label><br><span class="description">%3$s</span></td><td><input type="text" class="regular-text code" id="fcc_cookies_id_%1$s" name="fcc_cookies[ids][%1$s]" value="%4$s" placeholder="%5$s" autocomplete="off" spellcheck="false"></td></tr>',
			esc_attr( $key ),
			esc_html( $integration['label'] ),
			esc_html( $category ),
			esc_attr( isset( $ids[ $key ] ) ? $ids[ $key ] : '' ),
			esc_attr( $integration['placeholder'] )
		);
	}
	echo '</tbody></table>';
	echo '<p class="description">' . esc_html__( 'Google Analytics, Google Ads y Tag Manager usan Google Consent Mode v2 en modo básico. Tag Manager se carga siempre con todo denegado: en cada etiqueta del contenedor hay que marcar qué consentimiento necesita.', 'fc-core' ) . '</p>';
}

/**
 * Introducción: scripts propios.
 */
function fcc_cookies_section_scripts() {
	echo '<p>' . esc_html__( 'Para servicios que no están en la lista: pega el código tal como lo da el proveedor (con sus etiquetas <script>, <noscript> o <img>). Se carga en el pie de la página cuando el visitante acepta la categoría, sin recargar.', 'fc-core' ) . '</p>';
	echo '<p>' . esc_html__( 'Recuerda describir sus cookies a mano en la política de cookies.', 'fc-core' ) . '</p>';
}

/**
 * Campo: script de una categoría.
 *
 * @param array $args Argumentos (category).
 */
function fcc_cookies_field_script( $args ) {
	$category = $args['category'];
	$value    = (string) fcc_cookies_settings()[ $category ];
	$readonly = current_user_can( 'unfiltered_html' ) ? '' : ' readonly';

	printf(
		'<textarea class="large-text code" rows="6" id="fcc_cookies_%1$s" name="fcc_cookies[%1$s]"%2$s spellcheck="false">%3$s</textarea>',
		esc_attr( $category ),
		esc_attr( $readonly ),
		esc_textarea( $value )
	);

	if ( '' !== $readonly ) {
		echo '<p class="description">' . esc_html__( 'Solo un administrador que pueda publicar HTML sin filtrar puede cambiar este código.', 'fc-core' ) . '</p>';
	}
}

/**
 * Introducción: aviso.
 */
function fcc_cookies_section_notice() {
	echo '<p>' . esc_html__( 'El aviso sale abajo a la izquierda con Aceptar, Rechazar y Configurar, y toma la tipografía y, si no eliges otro, el color de marca del tema. Para que el visitante pueda cambiar su elección, pon un enlace a #fcc-cookies-consent donde quieras (por ejemplo, un enlace personalizado en el menú del pie) o el shortcode [fcc_cookies_link]; la política de cookies ya lo lleva.', 'fc-core' ) . '</p>';
}

/**
 * Campo: texto del aviso.
 */
function fcc_cookies_field_text() {
	printf(
		'<textarea class="large-text" rows="3" id="fcc_cookies_text" name="fcc_cookies[text]">%s</textarea>',
		esc_textarea( (string) fcc_cookies_settings()['text'] )
	);
	/* translators: %s: texto por defecto. */
	echo '<p class="description">' . esc_html( sprintf( __( 'Vacío, se usa: «%s». Detrás sale siempre el enlace a la política de cookies.', 'fc-core' ), fcc_cookies_default_text() ) ) . '</p>';
}

/**
 * Campo: color de marca.
 */
function fcc_cookies_field_color() {
	$color = fcc_cookies_settings()['color'];

	printf(
		'<input type="text" class="fcc-color-field" id="fcc_cookies_color" name="fcc_cookies[color]" value="%s" data-default-color="">',
		esc_attr( $color )
	);
	echo '<p class="description">' . esc_html__( 'Color de los botones, los interruptores y el botón flotante del aviso y del panel. Vacío, se usa el color de marca del tema. El texto de los botones se pone blanco o negro según contraste mejor.', 'fc-core' ) . '</p>';

	if ( '' !== $color && fcc_cookies_contrast( $color, '#ffffff' ) < 3 ) {
		echo '<p class="description" style="color:#b32d2e">' . esc_html__( 'Este color destaca poco sobre el fondo blanco del aviso (contraste menor de 3:1): los botones sin relleno y los interruptores se verán poco. Mejor uno más oscuro.', 'fc-core' ) . '</p>';
	}
}

/**
 * Selector de color de WordPress en la ficha del módulo.
 */
function fcc_cookies_admin_assets() {
	if ( ! function_exists( 'fcc_admin_is_settings_screen' ) || ! fcc_admin_is_settings_screen( 'cookies' ) ) {
		return;
	}

	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'wp-color-picker' );
	wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".fcc-color-field").wpColorPicker();});' );
}

/**
 * Campo: botón flotante.
 */
function fcc_cookies_field_float() {
	printf(
		'<label><input type="checkbox" id="fcc_cookies_float" name="fcc_cookies[float]" value="1" %s> %s</label>',
		checked( fcc_cookies_settings()['float'], true, false ),
		esc_html__( 'Mostrar un botón pequeño abajo a la izquierda para cambiar la elección (para webs sin enlace en el pie)', 'fc-core' )
	);
}

/**
 * Línea de estado en su tarjeta.
 *
 * @return string
 */
function fcc_cookies_status() {
	$integrations = fcc_cookies_integrations();
	$names        = array();

	foreach ( array_keys( fcc_cookies_active_ids() ) as $key ) {
		$names[] = $integrations[ $key ]['label'];
	}

	$settings = fcc_cookies_settings();

	foreach ( fcc_cookies_categories() as $category => $info ) {
		if ( '' !== trim( (string) $settings[ $category ] ) ) {
			/* translators: %s: categoría. */
			$names[] = sprintf( __( 'scripts de %s', 'fc-core' ), strtolower( $info['label'] ) );
		}
	}

	if ( ! $names ) {
		return esc_html__( 'Sin servicios: no se muestra ningún aviso.', 'fc-core' );
	}

	/* translators: %s: lista de servicios. */
	return esc_html( sprintf( __( 'Aviso activo con: %s.', 'fc-core' ), implode( ', ', $names ) ) );
}

/**
 * Avisos en su tarjeta y en «Revisar».
 *
 * @return string
 */
function fcc_cookies_alert() {
	$out = array();

	if ( fcc_cookies_moove_active() ) {
		$out[] = esc_html__( 'GDPR Cookie Compliance sigue activo, así que el aviso de FC Core no se muestra. Pasa sus IDs aquí y desactiva ese plugin.', 'fc-core' );
	}

	$plugins = fcc_cookies_tracking_plugins();

	if ( $plugins ) {
		/* translators: %s: lista de plugins. */
		$out[] = esc_html( sprintf( __( 'Estos plugins cargan su propia medición o píxel sin pasar por el aviso de cookies: %s. Pon los IDs aquí y quítalos de ellos.', 'fc-core' ), implode( ', ', $plugins ) ) );
	}

	return implode( '<br>', $out );
}

/**
 * Engancha el módulo.
 */
function fcc_cookies_init() {
	add_action( 'wp_head', 'fcc_cookies_head', 1 );
	add_action( 'wp_enqueue_scripts', 'fcc_cookies_assets' );
	add_action( 'wp_footer', 'fcc_cookies_footer', 5 );
	add_shortcode( 'fcc_cookies_link', 'fcc_cookies_link_shortcode' );
	add_filter( 'fcc_legal_data', 'fcc_cookies_legal_data' );
	add_filter( 'fcc_settings_tabs', 'fcc_cookies_settings_tab' );
	add_action( 'fcc_register_settings', 'fcc_cookies_register_settings' );
	add_action( 'admin_enqueue_scripts', 'fcc_cookies_admin_assets' );
}
fcc_cookies_init();
