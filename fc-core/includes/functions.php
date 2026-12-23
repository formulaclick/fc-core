<?php
/**
 * Funciones comunes a varios módulos.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rangos de Cloudflare (https://www.cloudflare.com/ips/). Si la petición llega
 * desde uno de ellos, la IP del visitante va en CF-Connecting-IP.
 *
 * @return string[]
 */
function fcc_cloudflare_ranges() {
	return array(
		'173.245.48.0/20',
		'103.21.244.0/22',
		'103.22.200.0/22',
		'103.31.4.0/22',
		'141.101.64.0/18',
		'108.162.192.0/18',
		'190.93.240.0/20',
		'188.114.96.0/20',
		'197.234.240.0/22',
		'198.41.128.0/17',
		'162.158.0.0/15',
		'104.16.0.0/13',
		'104.24.0.0/14',
		'172.64.0.0/13',
		'131.0.72.0/22',
		'2400:cb00::/32',
		'2606:4700::/32',
		'2803:f800::/32',
		'2405:b500::/32',
		'2405:8100::/32',
		'2a06:98c0::/29',
		'2c0f:f248::/32',
	);
}

/**
 * ¿Está la IP dentro del rango (CIDR)? Vale para IPv4 e IPv6.
 *
 * @param string $ip    IP.
 * @param string $range Rango, como 104.16.0.0/13.
 * @return bool
 */
function fcc_ip_in_range( $ip, $range ) {
	list( $net, $bits ) = array_pad( explode( '/', $range, 2 ), 2, null );

	$ip  = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- una IP mal escrita solo debe dar false.
	$net = @inet_pton( (string) $net ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

	if ( false === $ip || false === $net || strlen( $ip ) !== strlen( $net ) ) {
		return false;
	}

	$bits  = null === $bits ? strlen( $ip ) * 8 : (int) $bits;
	$bytes = intdiv( $bits, 8 );

	if ( substr( $ip, 0, $bytes ) !== substr( $net, 0, $bytes ) ) {
		return false;
	}

	$rest = $bits % 8;

	if ( 0 === $rest ) {
		return true;
	}

	$mask = ( 0xff << ( 8 - $rest ) ) & 0xff;

	return ( ord( $ip[ $bytes ] ) & $mask ) === ( ord( $net[ $bytes ] ) & $mask );
}

/**
 * ¿Es una IP pública (ni privada ni reservada)?
 *
 * @param string $ip IP.
 * @return bool
 */
function fcc_ip_is_public( $ip ) {
	return false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
}

/**
 * Primera IP válida de una cabecera (X-Forwarded-For puede traer varias).
 *
 * @param string $key Clave de $_SERVER.
 * @return string
 */
function fcc_ip_from_header( $key ) {
	if ( empty( $_SERVER[ $key ] ) ) {
		return '';
	}

	$value = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );

	foreach ( explode( ',', $value ) as $ip ) {
		$ip = trim( $ip );

		if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return $ip;
		}
	}

	return '';
}

/**
 * IP del visitante.
 *
 * Por defecto, REMOTE_ADDR. Las cabeceras de proxy solo se creen cuando la
 * petición llega de quien puede ponerlas: de Cloudflare (CF-Connecting-IP) o
 * de un proxy del propio servidor, con IP privada (X-Forwarded-For o
 * X-Real-IP). Con otro proxy delante, se dice qué cabecera usar con
 * define( 'FC_CORE_IP_HEADER', 'X-Forwarded-For' ) en wp-config.php.
 *
 * @return string IP o cadena vacía si no se sabe.
 */
function fcc_client_ip() {
	static $ip = null;

	if ( null !== $ip ) {
		return $ip;
	}

	$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$remote = filter_var( $remote, FILTER_VALIDATE_IP ) ? $remote : '';
	$ip     = $remote;

	if ( defined( 'FC_CORE_IP_HEADER' ) && FC_CORE_IP_HEADER ) {
		$key = 'HTTP_' . strtoupper( str_replace( '-', '_', preg_replace( '/^HTTP[_-]/i', '', (string) FC_CORE_IP_HEADER ) ) );
		$ip  = fcc_ip_from_header( $key );
		$ip  = '' === $ip ? $remote : $ip;
	} elseif ( '' !== $remote ) {
		$is_cloudflare = false;

		foreach ( fcc_cloudflare_ranges() as $range ) {
			if ( fcc_ip_in_range( $remote, $range ) ) {
				$is_cloudflare = true;
				break;
			}
		}

		if ( $is_cloudflare ) {
			$ip = fcc_ip_from_header( 'HTTP_CF_CONNECTING_IP' );
		} elseif ( ! fcc_ip_is_public( $remote ) ) {
			$ip = fcc_ip_from_header( 'HTTP_X_FORWARDED_FOR' );
			$ip = '' === $ip ? fcc_ip_from_header( 'HTTP_X_REAL_IP' ) : $ip;
		}

		$ip = '' === $ip ? $remote : $ip;
	}

	/**
	 * IP del visitante.
	 *
	 * @param string $ip IP calculada.
	 */
	$ip = (string) apply_filters( 'fcc_client_ip', $ip );

	return $ip;
}

/**
 * IP para comparar o contar visitantes: en IPv6, la red (/64), porque cada equipo
 * cambia de dirección dentro de ella; en IPv4, la propia IP.
 *
 * @param string $ip IP.
 * @return string
 */
function fcc_ip_group( $ip ) {
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		return (string) $ip;
	}

	return inet_ntop( substr( inet_pton( $ip ), 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
}

/**
 * Desde dónde llega la petición: escritorio o web (''), API REST, cron o WP-CLI.
 *
 * @return string rest, cron, cli, ajax o ''.
 */
function fcc_request_context() {
	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		return 'cli';
	}

	if ( wp_doing_cron() ) {
		return 'cron';
	}

	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return 'rest';
	}

	if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
		return 'rest';
	}

	return wp_doing_ajax() ? 'ajax' : '';
}
