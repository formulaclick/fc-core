/**
 * FC Core · Diagnóstico hosting: lanza las pruebas en serie y pinta la tabla,
 * el veredicto y el informe para el ticket. Datos en window.fccHostProbe.
 */
( function () {
	'use strict';

	const CFG = window.fccHostProbe;
	const $ = ( id ) => document.getElementById( id );

	if ( ! CFG || ! $( 'fcc-hp-run' ) ) {
		return;
	}

	const MODES = [
		{ id: 'info', type: 'ajax', label: 'Servidor / load', hint: 'Load average y CPUs del servidor' },
		{ id: 'cpu', type: 'ajax', label: 'CPU PHP', hint: 'Bucle corto de cálculo' },
		{ id: 'disk', type: 'ajax', label: 'Disco', hint: 'Lectura de ficheros de wp-includes' },
		{ id: 'mysql', type: 'ajax', label: 'MySQL', hint: 'SELECT 1 + tamaño autoload' },
		{ id: 'static', type: 'http', url: CFG.static, label: 'Estático (servidor web)', hint: 'jquery.min.js, sin WordPress' },
		{ id: 'rest', type: 'http', url: CFG.rest, label: 'REST API', hint: 'wp-json carga WordPress' },
		{ id: 'front', type: 'http', url: CFG.home, label: 'Portada WordPress', hint: 'HTML público con plugins y tema' },
	];

	function esc( value ) {
		return String( value ).replace( /[&<>"']/g, ( c ) => ( { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ] ) );
	}
	function badge( level, text ) {
		return '<span class="badge ' + level + '">' + esc( text ) + '</span>';
	}
	function num( v ) {
		return typeof v === 'number' && isFinite( v ) ? v : null;
	}
	function fmt( v ) {
		const n = num( v );
		return n === null ? '—' : n.toFixed( n >= 100 ? 0 : 2 ) + ' ms';
	}
	function internalOf( id, d ) {
		if ( id === 'cpu' ) {
			return d.cpu_ms;
		}
		if ( id === 'disk' ) {
			return d.disk_ms;
		}
		if ( id === 'mysql' ) {
			return d.mysql_select1_ms;
		}
		return d.probe_ms;
	}

	function statusFor( id, data, client ) {
		data = data || {};

		if ( id === 'info' ) {
			const r = data.load_ratio;
			if ( r === null || r === undefined ) {
				return [ 'warn', 'SIN DATOS', 'No se pudo leer el load average.' ];
			}
			if ( r >= 4 ) {
				return [ 'bad', 'SATURADO', 'Load ' + r + '× CPU. El servidor está ahogado.' ];
			}
			if ( r >= 1.5 ) {
				return [ 'bad', 'ALTO', 'Load por encima de las CPUs.' ];
			}
			if ( r >= 0.8 ) {
				return [ 'warn', 'JUSTO', 'El servidor va cargado.' ];
			}
			return [ 'ok', 'OK', 'Load razonable respecto a las CPUs.' ];
		}

		const internal = num( internalOf( id, data ) );
		const queue = num( client ) !== null && internal !== null ? Math.max( 0, client - internal ) : null;
		let i = num( client );
		let badI = 1500;
		let warnI = 700;

		if ( id === 'cpu' || id === 'disk' || id === 'mysql' ) {
			i = internal;
			badI = { cpu: 250, disk: 300, mysql: 80 }[ id ];
			warnI = { cpu: 80, disk: 80, mysql: 20 }[ id ];
		}
		if ( id === 'static' ) {
			warnI = 800;
		}
		if ( id === 'rest' || id === 'front' ) {
			badI = 3000;
			warnI = 1200;
		}

		let level = 'ok';
		let label = 'OK';
		let why = 'Dentro de rangos sanos.';

		if ( i !== null && i >= badI ) {
			level = 'bad';
			label = 'LENTO';
			why = 'Tarda demasiado.';
		} else if ( i !== null && i >= warnI ) {
			level = 'warn';
			label = 'REVISAR';
			why = 'Más lento de lo ideal.';
		}
		if ( ( id === 'cpu' || id === 'disk' || id === 'mysql' ) && queue !== null && queue >= 1500 ) {
			level = 'bad';
			label = 'COLA';
			why = 'WordPress/PHP espera ~' + Math.round( queue ) + ' ms. Típico de hosting saturado.';
		}
		if ( id === 'mysql' && data.mysql && data.mysql !== 'ok' ) {
			level = 'bad';
			label = 'ERROR';
			why = String( data.mysql );
		}
		if ( data.error ) {
			level = 'bad';
			label = 'ERROR';
			why = String( data.error );
		}
		return [ level, label, why ];
	}

	function verdict( results ) {
		const info = ( results.info && results.info.data ) || {};
		const ratio = num( info.load_ratio );
		const st = results.static ? num( results.static.client_ms ) : null;
		const front = results.front ? num( results.front.client_ms ) : null;
		const infoSt = results.info ? statusFor( 'info', info, results.info.client_ms ) : [ 'wait', '…', '' ];

		if ( infoSt[ 0 ] === 'bad' || ( ratio !== null && ratio >= 1.5 ) ) {
			return { level: 'bad', title: 'Es el servidor', text: 'El load average del servidor está disparado. Por eso WordPress se ahoga aunque los plugins sean los de siempre.' };
		}
		if ( st !== null && st < 900 && front !== null && front >= 3000 ) {
			return { level: 'warn', title: 'WordPress (plugins / tema / sin caché)', text: 'El estático va bien y la portada no. El servidor web está sano; el coste está en PHP/WordPress.' };
		}
		if ( st !== null && st >= 1500 ) {
			return { level: 'bad', title: 'Servidor web / red', text: 'Hasta un fichero estático tarda demasiado.' };
		}
		if ( front !== null && front >= 3000 ) {
			return { level: 'warn', title: 'Mixto', text: 'La portada es lenta. Cruza load, MySQL y la diferencia entre estático y HTML.' };
		}
		return { level: 'ok', title: 'Entorno sano', text: 'Load, estático y WordPress responden en rangos normales.' };
	}

	async function runAjax( id ) {
		const url = CFG.ajax + '?action=fcc_host_probe_run&mode=' + encodeURIComponent( id ) + '&nonce=' + encodeURIComponent( CFG.nonce );
		const t0 = performance.now();
		const res = await fetch( url, { credentials: 'same-origin', cache: 'no-store' } );
		const clientMs = performance.now() - t0;
		const json = await res.json();
		if ( json && json.success === false ) {
			throw new Error( ( json.data && json.data.message ) || 'HTTP ' + res.status );
		}
		// wp_send_json_success envuelve en { success, data }.
		const data = json && typeof json === 'object' && 'data' in json && 'success' in json ? json.data : json;
		return { data: data || {}, client_ms: clientMs };
	}

	async function runHttp( url ) {
		const t0 = performance.now();
		const res = await fetch( url, { credentials: 'omit', cache: 'no-store', method: 'GET' } );
		await res.arrayBuffer();
		return { data: { http_status: res.status }, client_ms: performance.now() - t0 };
	}

	function row( m, cells ) {
		return '<td>' + cells[ 0 ] + '</td><td>' + esc( m.hint ) + '</td><td>' + cells[ 1 ] + '</td><td>' + cells[ 2 ] + '</td><td>' + cells[ 3 ] + '</td>';
	}

	async function runAll() {
		const btn = $( 'fcc-hp-run' );
		const box = $( 'fcc-hp-verdict' );
		btn.disabled = true;
		$( 'fcc-hp-copied' ).textContent = '';
		$( 'fcc-hp-rows' ).innerHTML = MODES.map( ( m ) => '<tr id="fcc-r-' + m.id + '">' + row( m, [ esc( m.label ), '—', '—', badge( 'wait', '…' ) ] ) + '</tr>' ).join( '' );
		box.className = 'verdict wait';
		box.innerHTML = '<strong>Ejecutando pruebas…</strong><span>Van en serie para no distorsionar la CPU.</span>';

		const results = {};

		for ( const m of MODES ) {
			const tr = $( 'fcc-r-' + m.id );
			try {
				results[ m.id ] = m.type === 'ajax' ? await runAjax( m.id ) : await runHttp( m.url );
				const d = results[ m.id ].data;
				const st = statusFor( m.id, d, results[ m.id ].client_ms );
				let extra = '';

				if ( m.id === 'info' ) {
					const parts = [];
					if ( Array.isArray( d.load ) ) {
						parts.push( 'load ' + d.load.join( ' / ' ) );
					}
					if ( d.cpus ) {
						parts.push( d.cpus + ' CPU' );
					}
					if ( d.load_ratio !== null && d.load_ratio !== undefined ) {
						parts.push( 'ratio ' + d.load_ratio );
					}
					if ( d.active_plugins !== null && d.active_plugins !== undefined ) {
						parts.push( d.active_plugins + ' plugins' );
					}
					extra = parts.join( ' · ' );
				}
				if ( m.id === 'mysql' && d.autoload_kb !== null && d.autoload_kb !== undefined ) {
					extra = 'autoload ' + d.autoload_kb + ' KB';
				}

				let internalCell = fmt( internalOf( m.id, d ) );
				if ( m.type === 'http' ) {
					internalCell = 'HTTP ' + esc( d.http_status );
				} else if ( m.id === 'info' ) {
					internalCell = esc( extra || '—' );
				}

				tr.innerHTML = row( m, [
					esc( m.label ) + ( extra ? '<br><small>' + esc( extra ) + '</small>' : '' ),
					internalCell,
					fmt( results[ m.id ].client_ms ),
					badge( st[ 0 ], st[ 1 ] ) + '<br><small>' + esc( st[ 2 ] ) + '</small>',
				] );
			} catch ( err ) {
				tr.innerHTML = row( m, [ esc( m.label ), '—', '—', badge( 'bad', 'ERROR' ) + '<br><small>' + esc( err && err.message ? err.message : err ) + '</small>' ] );
			}
		}

		const v = verdict( results );
		box.className = 'verdict ' + v.level;
		box.innerHTML = '<strong>' + esc( v.title ) + '</strong><span>' + esc( v.text ) + '</span>';

		const info = ( results.info && results.info.data ) || {};
		const lines = [
			'FC Diagnóstico hosting — ' + ( info.host || location.host ),
			'Fecha: ' + ( info.time || new Date().toISOString() ),
			'PHP: ' + ( info.php || '' ) + ' · SAPI: ' + ( info.sapi || '' ) + ' · ' + ( info.software || '' ),
			'Veredicto: ' + v.title,
			v.text,
			'Load: ' + ( ( info.load || [] ).join( ', ' ) || 'n/d' ) + ' · CPUs: ' + ( info.cpus || 'n/d' ) + ' · ratio: ' + ( info.load_ratio || 'n/d' ),
			'Opcache: ' + ( info.opcache ? 'sí' : 'no' ) + ' · memory_limit: ' + ( info.memory_limit || '' ) + ' · plugins: ' + ( info.active_plugins || 'n/d' ),
		];

		for ( const m of MODES ) {
			const r = results[ m.id ];
			if ( ! r ) {
				continue;
			}
			const internal = num( internalOf( m.id, r.data ) );
			lines.push( m.label + ': interno ' + ( internal !== null ? internal : '—' ) + ' ms · HTTP ' + Math.round( r.client_ms ) + ' ms' );
		}
		if ( results.mysql && results.mysql.data ) {
			const d = results.mysql.data;
			lines.push( 'MySQL: ' + ( d.mysql || '' ) + ' · autoload ' + ( d.autoload_kb || 'n/d' ) + ' KB · ' + ( d.mysql_version || '' ) );
		}

		$( 'fcc-hp-ticket' ).textContent = lines.join( '\n' );
		btn.disabled = false;
	}

	$( 'fcc-hp-run' ).addEventListener( 'click', runAll );
	$( 'fcc-hp-copy' ).addEventListener( 'click', async function () {
		try {
			await navigator.clipboard.writeText( $( 'fcc-hp-ticket' ).textContent );
			$( 'fcc-hp-copied' ).textContent = 'Copiado';
		} catch ( e ) {
			$( 'fcc-hp-copied' ).textContent = 'No se pudo copiar: selecciona el texto a mano.';
		}
	} );

	runAll();
}() );
