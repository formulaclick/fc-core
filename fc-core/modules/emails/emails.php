<?php
/**
 * Emails de WordPress.
 *
 * - decode-subject: el asunto llega sin entidades HTML. WordPress y algunos
 *   plugins (formularios, WooCommerce…) lo montan con el nombre de la web o
 *   textos escapados, y en el correo salen cosas como «&#8211;», «&amp;» o
 *   «&#039;» en lugar de «–», «&» o «'».
 *
 * Sustituye al snippet de WPCode «FC - Decodificar subject emails». Respecto al
 * snippet, decodifica también las comillas simples y las entidades de HTML5, con
 * UTF-8, y no toca un asunto que no sea texto.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Asunto sin entidades HTML.
 *
 * @param array $atts Argumentos de wp_mail().
 * @return array
 */
function fcc_emails_decode_subject( $atts ) {
	if ( isset( $atts['subject'] ) && is_string( $atts['subject'] ) ) {
		$atts['subject'] = html_entity_decode( $atts['subject'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	return $atts;
}

if ( fcc_module_active( 'decode-subject' ) ) {
	add_filter( 'wp_mail', 'fcc_emails_decode_subject' );
}
