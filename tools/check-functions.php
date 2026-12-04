<?php
/**
 * Comprueba que ninguna función, clase o constante global se declara dos veces
 * en el plugin. `php -l` no lo detecta y en WordPress es un error crítico.
 *
 * Uso: php tools/check-functions.php
 *
 * @package FC_Core
 */

$dir   = dirname( __DIR__ ) . '/fc-core';
$seen  = array();
$fails = 0;
$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );

foreach ( $files as $file ) {
	if ( 'php' !== $file->getExtension() || false !== strpos( $file->getPathname(), '/vendor/' ) ) {
		continue;
	}

	$tokens = token_get_all( file_get_contents( $file->getPathname() ) );
	$depth  = 0;
	$count  = count( $tokens );

	for ( $i = 0; $i < $count; $i++ ) {
		$t = $tokens[ $i ];

		if ( '{' === $t || ( is_array( $t ) && in_array( $t[0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) ) {
			++$depth;
			continue;
		}

		if ( '}' === $t ) {
			--$depth;
			continue;
		}

		// Funciones y clases declaradas fuera de otras (las de dentro de un if también cuentan).
		if ( is_array( $t ) && in_array( $t[0], array( T_FUNCTION, T_CLASS ), true ) ) {
			$j = $i + 1;

			while ( $j < $count && is_array( $tokens[ $j ] ) && T_WHITESPACE === $tokens[ $j ][0] ) {
				++$j;
			}

			if ( $j < $count && is_array( $tokens[ $j ] ) && T_STRING === $tokens[ $j ][0] ) {
				$prev = $i - 1;

				while ( $prev >= 0 && is_array( $tokens[ $prev ] ) && T_WHITESPACE === $tokens[ $prev ][0] ) {
					--$prev;
				}

				// Métodos de una clase: no son globales.
				if ( $depth > 0 && T_FUNCTION === $t[0] && is_array( $tokens[ $prev ] ) && in_array( $tokens[ $prev ][0], array( T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_ABSTRACT, T_FINAL ), true ) ) {
					continue;
				}

				$name = strtolower( $tokens[ $j ][1] );
				$key  = ( T_CLASS === $t[0] ? 'clase ' : 'función ' ) . $name;
				$here = str_replace( dirname( __DIR__ ) . '/', '', $file->getPathname() ) . ':' . $tokens[ $j ][2];

				if ( isset( $seen[ $key ] ) && 0 === $depth ) {
					fwrite( STDERR, "Declarada dos veces: {$key} ({$seen[ $key ]} y {$here})\n" );
					++$fails;
				} elseif ( 0 === $depth ) {
					$seen[ $key ] = $here;
				}
			}
		}
	}
}

if ( $fails ) {
	exit( 1 );
}

echo 'Sin declaraciones repetidas (' . count( $seen ) . " funciones y clases).\n";
