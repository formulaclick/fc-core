<?php
/**
 * Textos legales de la casa: aviso legal, política de privacidad y política de
 * cookies. Se rellenan con los datos de «Ajustes de la web» > Textos legales y
 * se muestran cuando la página asignada está vacía (ver inc/legal.php).
 *
 * Base: los textos de wp-template.fcdev.es, revisados en octubre de 2026:
 * - Aviso legal: datos del art. 10 LSSI-CE según sea empresa o autónomo (NIF
 *   para los dos: el CIF ya no existe desde 2008), edad
 *   mínima de 14 años (art. 7 LOPDGDD) y sin la plataforma europea de
 *   resolución de litigios en línea, que cerró el 20 de julio de 2025.
 * - Privacidad: finalidades con su base legal según lo que tenga la web, sin
 *   «consentimiento por aceptar la política», derechos del RGPD (no ARCO),
 *   aviso de brechas según los arts. 33 y 34 RGPD y transferencias con el Marco
 *   de Privacidad de Datos UE-EE. UU. o cláusulas tipo (Privacy Shield ya no vale).
 * - Cookies: consentimiento según la guía de la AEPD (rechazar tan fácil como
 *   aceptar, nunca por seguir navegando) y enlace al panel del plugin de cookies.
 *
 * Cuando cambie un texto, sube FC_CORE_LEGAL_REVISION a la fecha del cambio:
 * es la fecha de «última actualización» mínima que muestran las webs.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fecha (AAAA-MM-DD) de la última revisión de los textos de la casa.
 */
const FC_CORE_LEGAL_REVISION = '2026-10-21';

/**
 * Aviso legal.
 *
 * @param array $d Datos de fcc_legal_data().
 * @return string HTML.
 */
function fcc_legal_text_aviso( $d ) {
	$v    = 'fcc_legal_value';
	$html = '';

	$html .= '<p>' . sprintf(
		/* translators: %s: dominio de la web. */
		esc_html__( 'En cumplimiento del artículo 10 de la Ley 34/2002, de 11 de julio, de servicios de la sociedad de la información y de comercio electrónico (LSSI-CE), estos son los datos del titular de %s y las condiciones de uso de la web.', 'fc-core' ),
		$v( 'dominio' )
	) . '</p>';

	$html .= '<h2 id="titular">' . esc_html__( 'Titular de la web', 'fc-core' ) . '</h2>';
	$html .= fcc_legal_owner_list( $d );

	$html .= '<h2 id="objeto">' . esc_html__( 'Objeto y aceptación', 'fc-core' ) . '</h2>';
	$html .= '<p>' . sprintf(
		/* translators: 1: dominio, 2: nombre comercial. */
		esc_html__( '%1$s es la web de %2$s, y su acceso es libre y gratuito, salvo el coste de la conexión a Internet. Al usarla aceptas este aviso legal; si no estás de acuerdo, no la utilices. El acceso a la web no supone, por sí solo, el inicio de una relación comercial.', 'fc-core' ),
		$v( 'dominio' ),
		$v( 'nombre' )
	) . '</p>';

	$html .= '<h2 id="uso">' . esc_html__( 'Uso de la web', 'fc-core' ) . '</h2>';
	$html .= '<p>' . esc_html__( 'Te comprometes a usar la web, sus servicios y sus contenidos de acuerdo con la ley, la buena fe y el orden público. En particular, no está permitido:', 'fc-core' ) . '</p>';
	$html .= '<ul>';
	$html .= '<li>' . esc_html__( 'Usarla con fines ilícitos o que puedan dañar los derechos o intereses del titular o de terceros.', 'fc-core' ) . '</li>';
	$html .= '<li>' . esc_html__( 'Realizar acciones que puedan dañar, inutilizar o sobrecargar la web o impedir su uso normal.', 'fc-core' ) . '</li>';
	$html .= '<li>' . esc_html__( 'Introducir o difundir programas maliciosos o intentar acceder a zonas restringidas.', 'fc-core' ) . '</li>';
	$html .= '</ul>';

	$html .= '<h2 id="propiedad">' . esc_html__( 'Propiedad intelectual e industrial', 'fc-core' ) . '</h2>';
	$html .= '<p>' . sprintf(
		/* translators: %s: titular. */
		esc_html__( 'Los textos, imágenes, diseño, logotipos, marcas y código de esta web pertenecen a %s o se usan con autorización de sus titulares. No se pueden reproducir, distribuir, comunicar públicamente ni transformar, total o parcialmente, sin autorización expresa, salvo para uso personal y privado. Tampoco se pueden usar con fines comerciales o publicitarios.', 'fc-core' ),
		$v( 'titular' )
	) . '</p>';

	$html .= '<h2 id="responsabilidad">' . esc_html__( 'Exclusión de garantías y responsabilidad', 'fc-core' ) . '</h2>';
	$html .= '<p>' . esc_html__( 'Cuidamos el contenido y la seguridad de la web, pero no podemos garantizar que esté libre de errores, que funcione sin interrupciones ni que no contenga programas dañinos. Salvo en lo que establezca la ley, no respondemos de los daños que puedan derivarse de:', 'fc-core' ) . '</p>';
	$html .= '<ul>';
	$html .= '<li>' . esc_html__( 'La falta de disponibilidad o de funcionamiento de la web o de sus servicios.', 'fc-core' ) . '</li>';
	$html .= '<li>' . esc_html__( 'Programas maliciosos o elementos dañinos que, pese a las medidas de seguridad, pudieran estar presentes.', 'fc-core' ) . '</li>';
	$html .= '<li>' . esc_html__( 'El uso ilícito, negligente o fraudulento de la web o contrario a este aviso legal.', 'fc-core' ) . '</li>';
	$html .= '<li>' . esc_html__( 'Los servicios o contenidos de terceros a los que se acceda desde la web.', 'fc-core' ) . '</li>';
	$html .= '</ul>';

	$html .= '<h2 id="enlaces">' . esc_html__( 'Enlaces a otras webs', 'fc-core' ) . '</h2>';
	$html .= '<p>' . esc_html__( 'Los enlaces a webs de terceros se ofrecen solo como información. No controlamos su contenido y no somos responsables de él; si tenemos conocimiento de que una web enlazada es ilícita, retiraremos el enlace.', 'fc-core' ) . '</p>';

	$html .= '<h2 id="datos">' . esc_html__( 'Protección de datos y cookies', 'fc-core' ) . '</h2>';
	$html .= '<p>' . sprintf(
		/* translators: 1: enlace a la política de privacidad, 2: enlace a la política de cookies. */
		esc_html__( 'Cómo tratamos tus datos personales se explica en la %1$s, y el uso de cookies, en la %2$s.', 'fc-core' ),
		'<a href="' . esc_url( fcc_legal_url( 'privacidad' ) ) . '">' . esc_html__( 'política de privacidad', 'fc-core' ) . '</a>',
		'<a href="' . esc_url( fcc_legal_url( 'cookies' ) ) . '">' . esc_html__( 'política de cookies', 'fc-core' ) . '</a>'
	) . '</p>';
	$html .= '<p>' . esc_html__( 'Para facilitarnos datos personales debes tener al menos 14 años (artículo 7 de la Ley Orgánica 3/2018, LOPDGDD). Si eres menor de esa edad, necesitas el consentimiento de tus padres o tutores.', 'fc-core' ) . '</p>';

	$html .= '<h2 id="ley">' . esc_html__( 'Legislación aplicable y jurisdicción', 'fc-core' ) . '</h2>';
	$html .= '<p>' . esc_html__( 'Este aviso legal se rige por la legislación española. Las controversias se resolverán ante los juzgados y tribunales que correspondan según la ley; si eres consumidor, ante los de tu domicilio.', 'fc-core' ) . '</p>';
	$html .= '<p>' . sprintf(
		/* translators: %s: email. */
		esc_html__( 'Si tienes cualquier duda sobre este aviso legal, escríbenos a %s.', 'fc-core' ),
		fcc_legal_email_link( $d )
	) . '</p>';

	return $html;
}

/**
 * Política de privacidad.
 *
 * @param array $d Datos de fcc_legal_data().
 * @return string HTML.
 */
function fcc_legal_text_privacidad( $d ) {
	$v    = 'fcc_legal_value';
	$html = '';

	$html .= '<p>' . sprintf(
		/* translators: %s: dominio. */
		esc_html__( 'Aquí te explicamos qué datos personales tratamos en %s, para qué, durante cuánto tiempo y qué derechos tienes, de acuerdo con el Reglamento (UE) 2016/679 (RGPD) y la Ley Orgánica 3/2018, de protección de datos personales y garantía de los derechos digitales (LOPDGDD).', 'fc-core' ),
		$v( 'dominio' )
	) . '</p>';

	$html .= '<h2 id="responsable">' . esc_html__( 'Responsable del tratamiento', 'fc-core' ) . '</h2>';
	$html .= fcc_legal_owner_list( $d, true );

	$html .= '<h2 id="datos">' . esc_html__( 'Qué datos tratamos', 'fc-core' ) . '</h2>';
	$html .= '<ul>';
	$html .= '<li><strong>' . esc_html__( 'Datos identificativos y de contacto', 'fc-core' ) . ':</strong> ' . esc_html__( 'nombre, email, teléfono y lo que nos escribas en los formularios.', 'fc-core' ) . '</li>';
	if ( $d['tienda'] ) {
		$html .= '<li><strong>' . esc_html__( 'Datos de compra', 'fc-core' ) . ':</strong> ' . esc_html__( 'dirección de facturación y de envío, NIF si pides factura, pedidos y pagos. Los datos de la tarjeta los trata directamente la pasarela de pago; no los guardamos.', 'fc-core' ) . '</li>';
	}
	if ( $d['cuentas'] ) {
		$html .= '<li><strong>' . esc_html__( 'Datos de tu cuenta', 'fc-core' ) . ':</strong> ' . esc_html__( 'nombre de usuario, email y contraseña cifrada.', 'fc-core' ) . '</li>';
	}
	$html .= '<li><strong>' . esc_html__( 'Datos de navegación', 'fc-core' ) . ':</strong> ' . esc_html__( 'dirección IP, tipo de dispositivo y navegador y páginas visitadas, en los términos de la política de cookies.', 'fc-core' ) . '</li>';
	$html .= '</ul>';

	$html .= '<h2 id="finalidades">' . esc_html__( 'Para qué los usamos y con qué base legal', 'fc-core' ) . '</h2>';
	$html .= '<ul>';
	$html .= '<li><strong>' . esc_html__( 'Responder a tus consultas', 'fc-core' ) . '</strong> ' . esc_html__( 'del formulario de contacto, por email o por teléfono. Base legal: tu consentimiento y, si nos pides un presupuesto, la aplicación de medidas precontractuales (art. 6.1.a y 6.1.b RGPD).', 'fc-core' ) . '</li>';
	if ( $d['newsletter'] ) {
		$html .= '<li><strong>' . esc_html__( 'Enviarte nuestra newsletter', 'fc-core' ) . '</strong> ' . esc_html__( 'y comunicaciones comerciales, si te suscribes. Base legal: tu consentimiento (art. 6.1.a RGPD y art. 21 LSSI-CE). Puedes darte de baja en cualquier momento desde el enlace de cada envío.', 'fc-core' ) . '</li>';
	}
	if ( $d['cuentas'] ) {
		$html .= '<li><strong>' . esc_html__( 'Gestionar tu cuenta de usuario', 'fc-core' ) . '</strong> ' . esc_html__( 'y darte acceso a sus funciones. Base legal: la ejecución del contrato que aceptas al registrarte (art. 6.1.b RGPD).', 'fc-core' ) . '</li>';
	}
	if ( $d['tienda'] ) {
		$html .= '<li><strong>' . esc_html__( 'Gestionar tus pedidos', 'fc-core' ) . '</strong>' . esc_html__( ', pagos, envíos, devoluciones y facturas. Base legal: la ejecución del contrato de compra (art. 6.1.b RGPD) y el cumplimiento de obligaciones legales fiscales y contables (art. 6.1.c RGPD).', 'fc-core' ) . '</li>';
	}
	$html .= '<li><strong>' . esc_html__( 'Proteger la web', 'fc-core' ) . '</strong> ' . esc_html__( 'y a sus usuarios frente a abusos, spam y fraudes. Base legal: nuestro interés legítimo (art. 6.1.f RGPD).', 'fc-core' ) . '</li>';
	if ( $d['terceros'] ) {
		$html .= '<li><strong>' . esc_html__( 'Medir el uso de la web', 'fc-core' ) . '</strong> ' . esc_html__( 'y, si las hay, mostrar publicidad, con las cookies de terceros que aceptes. Base legal: tu consentimiento, que das o rechazas en el aviso de cookies.', 'fc-core' ) . '</li>';
	}
	$html .= '</ul>';
	$html .= '<p>' . esc_html__( 'No tomamos decisiones automatizadas ni elaboramos perfiles que produzcan efectos jurídicos sobre ti.', 'fc-core' ) . '</p>';

	$html .= '<h2 id="conservacion">' . esc_html__( 'Cuánto tiempo los conservamos', 'fc-core' ) . '</h2>';
	$html .= '<ul>';
	$html .= '<li><strong>' . esc_html__( 'Consultas y presupuestos', 'fc-core' ) . ':</strong> ' . esc_html__( 'el tiempo necesario para atenderlos y, después, hasta dos años desde el último contacto, salvo que nos pidas antes que los borremos.', 'fc-core' ) . '</li>';
	if ( $d['newsletter'] ) {
		$html .= '<li><strong>' . esc_html__( 'Suscriptores', 'fc-core' ) . ':</strong> ' . esc_html__( 'hasta que te des de baja.', 'fc-core' ) . '</li>';
	}
	if ( $d['cuentas'] ) {
		$html .= '<li><strong>' . esc_html__( 'Cuentas de usuario', 'fc-core' ) . ':</strong> ' . esc_html__( 'mientras la cuenta esté activa.', 'fc-core' ) . '</li>';
	}
	$html .= '<li><strong>' . esc_html__( 'Clientes', 'fc-core' ) . ':</strong> ' . esc_html__( 'mientras dure la relación y, después, durante los plazos que exige la ley: 4 años a efectos fiscales (Ley General Tributaria), 5 años para posibles reclamaciones (art. 1964 del Código Civil) y 6 años para la contabilidad y las facturas (art. 30 del Código de Comercio).', 'fc-core' ) . '</li>';
	$html .= '</ul>';
	$html .= '<p>' . esc_html__( 'Pasados esos plazos, los datos se bloquean y se suprimen.', 'fc-core' ) . '</p>';

	$html .= '<h2 id="destinatarios">' . esc_html__( 'A quién comunicamos los datos', 'fc-core' ) . '</h2>';
	$html .= '<p>' . esc_html__( 'No cedemos tus datos a terceros, salvo por obligación legal (por ejemplo, a la Agencia Tributaria o a los juzgados). Para prestar el servicio contamos con proveedores que tratan datos por nuestra cuenta (alojamiento web, mantenimiento, correo electrónico y las herramientas que se indican abajo), con los que tenemos firmado el contrato de encargo del tratamiento que exige el artículo 28 del RGPD.', 'fc-core' ) . '</p>';
	if ( $d['terceros'] ) {
		$html .= '<p>' . esc_html__( 'Herramientas de terceros que usa esta web:', 'fc-core' ) . '</p><ul>';
		foreach ( $d['terceros'] as $tool ) {
			$html .= '<li>' . esc_html( $tool ) . '</li>';
		}
		$html .= '</ul>';
	}
	$html .= '<p>' . esc_html__( 'Si alguno de estos proveedores trata datos fuera del Espacio Económico Europeo, lo hace con las garantías del RGPD: una decisión de adecuación de la Comisión Europea, como el Marco de Privacidad de Datos UE-EE. UU., o las cláusulas contractuales tipo aprobadas por la Comisión.', 'fc-core' ) . '</p>';

	$html .= '<h2 id="derechos">' . esc_html__( 'Tus derechos', 'fc-core' ) . '</h2>';
	$html .= '<p>' . esc_html__( 'Puedes pedirnos en cualquier momento:', 'fc-core' ) . '</p>';
	$html .= '<ul>';
	$html .= '<li>' . esc_html__( 'Acceso: saber si tratamos tus datos y obtener una copia.', 'fc-core' ) . '</li>';
	$html .= '<li>' . esc_html__( 'Rectificación de los datos inexactos o incompletos.', 'fc-core' ) . '</li>';
	$html .= '<li>' . esc_html__( 'Supresión de tus datos cuando ya no sean necesarios.', 'fc-core' ) . '</li>';
	$html .= '<li>' . esc_html__( 'Oposición al tratamiento y limitación del tratamiento.', 'fc-core' ) . '</li>';
	$html .= '<li>' . esc_html__( 'Portabilidad: recibir tus datos en un formato estructurado y de uso común.', 'fc-core' ) . '</li>';
	$html .= '<li>' . esc_html__( 'Retirar tu consentimiento, sin que eso afecte a lo tratado antes.', 'fc-core' ) . '</li>';
	$html .= '</ul>';
	$html .= '<p>' . sprintf(
		/* translators: 1: email, 2: domicilio, 3: enlace a la AEPD. */
		esc_html__( 'Escríbenos a %1$s o por correo postal a %2$s, indicando qué derecho quieres ejercer. Si no podemos identificarte con los datos que ya tenemos, te pediremos que acredites tu identidad. Puedes usar los formularios de la %3$s.', 'fc-core' ),
		fcc_legal_email_link( $d ),
		$v( 'domicilio' ),
		'<a href="https://www.aepd.es/derechos-y-deberes/conoce-tus-derechos" target="_blank" rel="noopener">' . esc_html__( 'Agencia Española de Protección de Datos', 'fc-core' ) . '</a>'
	) . '</p>';
	$html .= '<p>' . sprintf(
		/* translators: %s: enlace a la AEPD. */
		esc_html__( 'Si crees que no hemos atendido bien tu solicitud, puedes reclamar ante la %s.', 'fc-core' ),
		'<a href="https://www.aepd.es" target="_blank" rel="noopener">' . esc_html__( 'Agencia Española de Protección de Datos (aepd.es)', 'fc-core' ) . '</a>'
	) . '</p>';

	$html .= '<h2 id="seguridad">' . esc_html__( 'Seguridad de los datos', 'fc-core' ) . '</h2>';
	$html .= '<p>' . esc_html__( 'Aplicamos medidas técnicas y organizativas adecuadas al riesgo para proteger tus datos frente a pérdida, uso indebido o acceso no autorizado, y las personas que los tratan están obligadas a guardar confidencialidad. La web usa una conexión cifrada (https). Aun así, ningún sistema conectado a Internet es completamente invulnerable.', 'fc-core' ) . '</p>';
	$html .= '<p>' . esc_html__( 'Si se produjera una brecha de seguridad que afectara a datos personales, la notificaríamos a la Agencia Española de Protección de Datos en un máximo de 72 horas y, si supusiera un alto riesgo para tus derechos, te informaríamos sin dilación (artículos 33 y 34 del RGPD).', 'fc-core' ) . '</p>';

	$html .= '<h2 id="exactitud">' . esc_html__( 'Exactitud de los datos', 'fc-core' ) . '</h2>';
	$html .= '<p>' . esc_html__( 'Eres responsable de que los datos que nos facilites sean ciertos y estén actualizados. Si nos das datos de otra persona, debes haberla informado y contar con su consentimiento.', 'fc-core' ) . '</p>';

	$html .= '<h2 id="cambios">' . esc_html__( 'Cambios en esta política', 'fc-core' ) . '</h2>';
	$html .= '<p>' . esc_html__( 'Podemos actualizar esta política para adaptarla a cambios legales o del servicio. Publicaremos aquí la versión vigente, con su fecha de actualización.', 'fc-core' ) . '</p>';

	return $html;
}

/**
 * Política de cookies.
 *
 * @param array $d Datos de fcc_legal_data().
 * @return string HTML.
 */
function fcc_legal_text_cookies( $d ) {
	$v    = 'fcc_legal_value';
	$html = '';

	$html .= '<p>' . sprintf(
		/* translators: %s: dominio. */
		esc_html__( 'Esta política explica qué cookies usa %s, para qué sirven y cómo puedes aceptarlas, rechazarlas o cambiar tu elección, de acuerdo con el artículo 22.2 de la LSSI-CE y la guía sobre el uso de las cookies de la Agencia Española de Protección de Datos.', 'fc-core' ),
		$v( 'dominio' )
	) . '</p>';

	$html .= '<h2 id="que-es">' . esc_html__( '¿Qué es una cookie?', 'fc-core' ) . '</h2>';
	$html .= '<p>' . esc_html__( 'Una cookie es un pequeño archivo que una web guarda en tu navegador cuando la visitas, para recordar información sobre tu visita. Las cookies no suelen guardar datos sensibles como tarjetas bancarias o fotografías: lo habitual son datos técnicos, estadísticos o de preferencias.', 'fc-core' ) . '</p>';

	$html .= '<h2 id="tipos">' . esc_html__( 'Tipos de cookies', 'fc-core' ) . '</h2>';
	$html .= '<ul>';
	$html .= '<li><strong>' . esc_html__( 'Técnicas o necesarias', 'fc-core' ) . ':</strong> ' . esc_html__( 'hacen funcionar la web: guardar tu elección sobre las cookies, mantener la sesión o proteger los formularios.', 'fc-core' ) . '</li>';
	$html .= '<li><strong>' . esc_html__( 'De preferencias', 'fc-core' ) . ':</strong> ' . esc_html__( 'recuerdan opciones como el idioma.', 'fc-core' ) . '</li>';
	$html .= '<li><strong>' . esc_html__( 'Analíticas', 'fc-core' ) . ':</strong> ' . esc_html__( 'miden de forma estadística cómo se usa la web para mejorarla.', 'fc-core' ) . '</li>';
	$html .= '<li><strong>' . esc_html__( 'Publicitarias', 'fc-core' ) . ':</strong> ' . esc_html__( 'muestran anuncios según tu navegación.', 'fc-core' ) . '</li>';
	$html .= '</ul>';
	$html .= '<p>' . esc_html__( 'Según quién las gestiona, son propias (de esta web) o de terceros (de otra empresa que presta un servicio a la web).', 'fc-core' ) . '</p>';

	$html .= '<h2 id="consentimiento">' . esc_html__( 'Tu consentimiento', 'fc-core' ) . '</h2>';
	$html .= '<p>' . esc_html__( 'Las cookies técnicas no necesitan consentimiento. Las demás solo se instalan si las aceptas en el aviso que aparece en tu primera visita, donde puedes aceptarlas todas, rechazarlas todas o elegir por grupos, con la misma facilidad. Seguir navegando no supone aceptarlas.', 'fc-core' ) . '</p>';

	$html .= '<h2 id="cookies-de-esta-web">' . esc_html__( 'Cookies que usa esta web', 'fc-core' ) . '</h2>';
	$html .= '<p>' . esc_html__( 'Cookies propias técnicas, para recordar tu elección sobre las cookies y, si inicias sesión, mantenerla abierta.', 'fc-core' ) . '</p>';
	if ( $d['terceros'] ) {
		$html .= '<p>' . esc_html__( 'Cookies de terceros, solo si las aceptas, de estos servicios:', 'fc-core' ) . '</p><ul>';
		foreach ( $d['terceros'] as $tool ) {
			$html .= '<li>' . esc_html( $tool ) . '</li>';
		}
		$html .= '</ul>';
	}
	if ( function_exists( 'fcc_cookies_policy_table' ) ) {
		$html .= fcc_cookies_policy_table();
	}
	$html .= '<p>' . esc_html__( 'En el panel de configuración de cookies tienes el detalle de cada grupo.', 'fc-core' ) . '</p>';

	$html .= '<h2 id="cambiar">' . esc_html__( 'Cómo cambiar o retirar tu consentimiento', 'fc-core' ) . '</h2>';
	$html .= '<p>' . sprintf(
		/* translators: %s: enlace al panel de cookies. */
		esc_html__( 'Puedes cambiar tu elección cuando quieras desde la %s. También puedes bloquear o borrar las cookies desde tu navegador:', 'fc-core' ),
		'<a href="' . ( function_exists( 'fcc_cookies_policy_table' ) ? '#fcc-cookies-consent' : '#moove_gdpr_cookie_modal' ) . '">' . esc_html__( 'configuración de cookies', 'fc-core' ) . '</a>'
	) . '</p>';
	$html .= '<ul>';
	$html .= '<li><a href="https://support.google.com/chrome/answer/95647?hl=es" target="_blank" rel="noopener">Google Chrome</a></li>';
	$html .= '<li><a href="https://support.apple.com/es-es/guide/safari/sfri11471/mac" target="_blank" rel="noopener">Safari</a></li>';
	$html .= '<li><a href="https://support.microsoft.com/es-es/microsoft-edge/eliminar-las-cookies-en-microsoft-edge-63947406-40ac-c3b8-57b9-2a946a29ae09" target="_blank" rel="noopener">Microsoft Edge</a></li>';
	$html .= '<li><a href="https://support.mozilla.org/es/kb/Borrar%20cookies" target="_blank" rel="noopener">Mozilla Firefox</a></li>';
	$html .= '</ul>';
	$html .= '<p>' . esc_html__( 'Si bloqueas las cookies técnicas, puede que alguna parte de la web no funcione bien.', 'fc-core' ) . '</p>';

	$html .= '<h2 id="mas-informacion">' . esc_html__( 'Más información', 'fc-core' ) . '</h2>';
	$html .= '<p>' . sprintf(
		/* translators: 1: enlace a la guía de la AEPD, 2: enlace a la política de privacidad. */
		esc_html__( 'Puedes consultar la %1$s. Para saber cómo tratamos tus datos, lee la %2$s.', 'fc-core' ),
		'<a href="https://www.aepd.es/guias/guia-cookies.pdf" target="_blank" rel="noopener">' . esc_html__( 'guía sobre el uso de las cookies de la AEPD', 'fc-core' ) . '</a>',
		'<a href="' . esc_url( fcc_legal_url( 'privacidad' ) ) . '">' . esc_html__( 'política de privacidad', 'fc-core' ) . '</a>'
	) . '</p>';

	return $html;
}

/**
 * Lista con los datos del titular, según sea empresa o autónomo.
 *
 * @param array $d       Datos.
 * @param bool  $privacy true en la política de privacidad (añade el DPD).
 * @return string HTML.
 */
function fcc_legal_owner_list( $d, $privacy = false ) {
	$v       = 'fcc_legal_value';
	$empresa = 'empresa' === $d['tipo'];
	$rows    = array();

	$rows[] = array( $empresa ? __( 'Razón social', 'fc-core' ) : __( 'Titular', 'fc-core' ), $v( 'titular' ) );

	if ( '' !== $d['nombre_comercial'] && $d['nombre_comercial'] !== $d['titular'] ) {
		$rows[] = array( __( 'Nombre comercial', 'fc-core' ), $v( 'nombre_comercial' ) );
	}

	$rows[] = array( __( 'NIF', 'fc-core' ), $v( 'nif' ) );
	$rows[] = array( $empresa ? __( 'Domicilio social', 'fc-core' ) : __( 'Domicilio profesional', 'fc-core' ), $v( 'domicilio' ) );

	if ( $empresa ) {
		$rows[] = array( __( 'Datos registrales', 'fc-core' ), $v( 'registro' ) );
	}

	$rows[] = array( __( 'Email', 'fc-core' ), fcc_legal_email_link( $d ) );

	if ( '' !== $d['telefono'] ) {
		$rows[] = array( __( 'Teléfono', 'fc-core' ), $v( 'telefono' ) );
	}

	if ( '' !== $d['extra'] ) {
		$rows[] = array( __( 'Otros datos', 'fc-core' ), $v( 'extra' ) );
	}

	if ( $privacy && '' !== $d['dpo'] ) {
		$rows[] = array( __( 'Delegado de protección de datos', 'fc-core' ), $v( 'dpo' ) );
	}

	$html = '<ul>';
	foreach ( $rows as $row ) {
		$html .= '<li><strong>' . esc_html( $row[0] ) . ':</strong> ' . $row[1] . '</li>';
	}

	return $html . '</ul>';
}
