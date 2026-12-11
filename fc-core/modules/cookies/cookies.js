/**
 * FC Core · Cookies: aviso, panel, carga de integraciones y scripts propios
 * según el consentimiento. Sin dependencias.
 *
 * API: window.fccConsent.has( 'analitica' ), .open(), .accept(), .reject() y
 * el evento «fcc:consent» en document (detail.categories).
 */
( function () {
	'use strict';

	var config = window.fccCookiesConfig;
	var root = document.querySelector( '[data-fcc-cookies]' );

	if ( ! config || ! root ) {
		return;
	}

	var banner = root.querySelector( '[data-fcc-banner]' );
	var panel = root.querySelector( '[data-fcc-panel]' );
	var floatBtn = root.querySelector( '[data-fcc-float]' );
	var loaded = {};
	var lastFocus = null;

	/* Cookie de la elección: revisión|categorías|fecha. */

	function readChoice() {
		var m = document.cookie.match( new RegExp( '(?:^|; )' + config.name + '=([^;]*)' ) );

		if ( ! m ) {
			return null;
		}

		var parts = decodeURIComponent( m[ 1 ] ).split( '|' );

		if ( parts[ 0 ] !== config.rev ) {
			return null;
		}

		return parts[ 1 ] ? parts[ 1 ].split( ',' ) : [];
	}

	function writeChoice( categories ) {
		var value = [ config.rev, categories.join( ',' ), Math.round( Date.now() / 1000 ) ].join( '|' );
		var expires = new Date( Date.now() + config.days * 864e5 ).toUTCString();
		var secure = 'https:' === location.protocol ? '; Secure' : '';

		document.cookie = config.name + '=' + encodeURIComponent( value ) + '; expires=' + expires + '; path=/; SameSite=Lax' + secure;
	}

	/* Borra cookies propias de las categorías retiradas (en el dominio y sus padres). */
	function clearCookies( categories ) {
		var prefixes = [];

		categories.forEach( function ( cat ) {
			prefixes = prefixes.concat( config.clear[ cat ] || [] );
		} );

		if ( ! prefixes.length ) {
			return;
		}

		var host = location.hostname.split( '.' );
		var domains = [ '' ];

		for ( var i = 0; i < host.length - 1; i++ ) {
			domains.push( '; domain=.' + host.slice( i ).join( '.' ) );
		}

		document.cookie.split( '; ' ).forEach( function ( pair ) {
			var name = pair.split( '=' )[ 0 ];

			if ( prefixes.some( function ( p ) { return 0 === name.indexOf( p ); } ) ) {
				domains.forEach( function ( d ) {
					document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + d;
				} );
			}
		} );
	}

	/* Carga de scripts. */

	function addScript( src, attrs ) {
		var s = document.createElement( 'script' );

		s.async = true;
		s.src = src;
		Object.keys( attrs || {} ).forEach( function ( k ) {
			s.setAttribute( k, attrs[ k ] );
		} );
		document.head.appendChild( s );

		return s;
	}

	function gtag() {
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push( arguments );
	}

	var loaders = {
		ga4: function ( id ) {
			loadGtag( id );
			gtag( 'config', id );
		},
		gads: function ( id ) {
			loadGtag( id );
			gtag( 'config', id );
		},
		meta: function ( id ) {
			/* eslint-disable */
			!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
			/* eslint-enable */
			window.fbq( 'init', id );
			window.fbq( 'track', 'PageView' );
		},
		clarity: function ( id ) {
			window.clarity = window.clarity || function () {
				( window.clarity.q = window.clarity.q || [] ).push( arguments );
			};
			addScript( 'https://www.clarity.ms/tag/' + encodeURIComponent( id ) );
		},
		uet: function ( id ) {
			window.uetq = window.uetq || [];
			var s = addScript( 'https://bat.bing.com/bat.js' );

			s.onload = function () {
				var q = window.uetq;
				window.uetq = new window.UET( { ti: id, enableAutoSpaTracking: true, q: q } );
				window.uetq.push( 'pageLoad' );
			};
		},
		linkedin: function ( id ) {
			window._linkedin_partner_id = id;
			window._linkedin_data_partner_ids = window._linkedin_data_partner_ids || [];
			window._linkedin_data_partner_ids.push( id );
			window.lintrk = window.lintrk || function ( a, b ) {
				window.lintrk.q.push( [ a, b ] );
			};
			window.lintrk.q = window.lintrk.q || [];
			addScript( 'https://snap.licdn.com/li.lms-analytics/insight.min.js' );
		},
		tiktok: function ( id ) {
			/* eslint-disable */
			!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=d.createElement("script");o.type="text/javascript",o.async=!0,o.src=r+"?sdkid="+e+"&lib="+t;var a=d.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};}(window,document,'ttq');
			/* eslint-enable */
			window.ttq.load( id );
			window.ttq.page();
		}
	};

	var gtagLoaded = false;

	function loadGtag( id ) {
		if ( gtagLoaded ) {
			return;
		}
		gtagLoaded = true;
		addScript( 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent( id ) );
		gtag( 'js', new Date() );
	}

	var categoryOf = {
		ga4: 'analitica',
		clarity: 'analitica',
		gads: 'marketing',
		meta: 'marketing',
		uet: 'marketing',
		linkedin: 'marketing',
		tiktok: 'marketing'
	};

	/* Activa en orden los nodos de un <template> o un <script type="text/plain">. */
	function runNodes( nodes ) {
		var queue = Array.prototype.slice.call( nodes );

		( function next() {
			var node = queue.shift();

			if ( ! node ) {
				return;
			}

			if ( 'SCRIPT' !== node.nodeName ) {
				if ( 1 === node.nodeType || ( 3 === node.nodeType && node.textContent.trim() ) ) {
					document.body.appendChild( node );
				}
				next();
				return;
			}

			var s = document.createElement( 'script' );

			Array.prototype.forEach.call( node.attributes, function ( a ) {
				if ( 'type' !== a.name || 'text/plain' !== a.value ) {
					s.setAttribute( a.name, a.value );
				}
			} );
			if ( node.hasAttribute( 'data-fcc-consent' ) ) {
				s.removeAttribute( 'type' );
			}
			s.text = node.text;

			if ( s.src ) {
				s.async = false;
				s.onload = s.onerror = next;
				document.body.appendChild( s );
			} else {
				document.body.appendChild( s );
				next();
			}
		}() );
	}

	function runCustom( category ) {
		document.querySelectorAll( 'template[data-fcc-consent="' + category + '"]' ).forEach( function ( tpl ) {
			runNodes( document.importNode( tpl.content, true ).childNodes );
			tpl.remove();
		} );
		document.querySelectorAll( 'script[type="text/plain"][data-fcc-consent="' + category + '"]' ).forEach( function ( script ) {
			runNodes( [ script ] );
			script.remove();
		} );
	}

	function apply( categories ) {
		var has = function ( c ) {
			return categories.indexOf( c ) > -1;
		};
		var ads = has( 'marketing' ) ? 'granted' : 'denied';

		if ( config.ids.ga4 || config.ids.gads || config.ids.gtm ) {
			gtag( 'consent', 'update', {
				analytics_storage: has( 'analitica' ) ? 'granted' : 'denied',
				ad_storage: ads,
				ad_user_data: ads,
				ad_personalization: ads
			} );
		}

		Object.keys( config.ids ).forEach( function ( key ) {
			if ( loaders[ key ] && ! loaded[ key ] && has( categoryOf[ key ] ) ) {
				loaded[ key ] = true;
				loaders[ key ]( config.ids[ key ] );
			}
		} );

		categories.forEach( function ( c ) {
			if ( ! loaded[ 'custom-' + c ] ) {
				loaded[ 'custom-' + c ] = true;
				runCustom( c );
			}
		} );

		if ( config.ids.gtm ) {
			window.dataLayer.push( { event: 'fcc_consent', fcc_categories: categories.join( ',' ) } );
		}

		document.dispatchEvent( new CustomEvent( 'fcc:consent', { detail: { categories: categories.slice() } } ) );
	}

	/* Elección del visitante. */

	function choose( categories ) {
		var previous = readChoice();

		categories = categories.filter( function ( c ) {
			return config.categories.indexOf( c ) > -1;
		} );
		writeChoice( categories );
		hideBanner();
		closePanel();

		// Retira lo que ya estaba aceptado: se borran sus cookies y se recarga
		// para descargar los scripts que ya se ejecutaron.
		var removed = ( previous || [] ).filter( function ( c ) {
			return categories.indexOf( c ) < 0;
		} );

		if ( removed.length ) {
			clearCookies( removed );
			location.reload();
			return;
		}

		apply( categories );
	}

	function showBanner() {
		banner.hidden = false;
		if ( floatBtn ) {
			floatBtn.hidden = true;
		}
	}

	function hideBanner() {
		banner.hidden = true;
		if ( floatBtn ) {
			floatBtn.hidden = false;
		}
	}

	function openPanel() {
		var current = readChoice() || [];

		panel.querySelectorAll( '[data-fcc-category]' ).forEach( function ( box ) {
			box.checked = current.indexOf( box.getAttribute( 'data-fcc-category' ) ) > -1;
		} );
		lastFocus = document.activeElement;

		if ( 'function' === typeof panel.showModal ) {
			panel.showModal();
		} else {
			panel.setAttribute( 'open', '' );
		}
	}

	function closePanel() {
		if ( panel.open ) {
			panel.close();
		}
	}

	// Al cerrar, el foco vuelve a donde estaba o, si eso ya no se ve, al botón flotante.
	panel.addEventListener( 'close', function () {
		var target = lastFocus && document.contains( lastFocus ) && lastFocus.offsetParent ? lastFocus : floatBtn;

		if ( target && ! target.hidden ) {
			target.focus();
		}
	} );

	root.addEventListener( 'click', function ( e ) {
		var t = e.target.closest( 'button' );

		if ( ! t ) {
			return;
		}

		if ( t.hasAttribute( 'data-fcc-accept' ) ) {
			choose( config.categories.slice() );
		} else if ( t.hasAttribute( 'data-fcc-reject' ) ) {
			choose( [] );
		} else if ( t.hasAttribute( 'data-fcc-save' ) ) {
			choose( Array.prototype.map.call( panel.querySelectorAll( '[data-fcc-category]:checked' ), function ( box ) {
				return box.getAttribute( 'data-fcc-category' );
			} ) );
		} else if ( t.hasAttribute( 'data-fcc-settings' ) || t.hasAttribute( 'data-fcc-float' ) ) {
			openPanel();
		} else if ( t.hasAttribute( 'data-fcc-close' ) ) {
			closePanel();
		}
	} );

	// Enlaces a #fcc-cookies-consent o #cookies (también en menús), o con la
	// clase fcc-cookies-open, estén donde estén.
	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest( 'a[href$="#fcc-cookies-consent"], a[href$="#cookies"], .fcc-cookies-open' );

		if ( a && ! root.contains( a ) ) {
			e.preventDefault();
			openPanel();
		}
	} );

	window.fccConsent = {
		has: function ( category ) {
			var choice = readChoice();
			return !! choice && choice.indexOf( category ) > -1;
		},
		open: openPanel,
		accept: function () {
			choose( config.categories.slice() );
		},
		reject: function () {
			choose( [] );
		}
	};

	/* Arranque. */

	root.hidden = false;

	var choice = readChoice();

	if ( null === choice ) {
		showBanner();
	} else {
		hideBanner();
		// Borra lo que haya quedado de categorías no aceptadas (un script puede
		// reescribir su cookie justo antes de recargar al retirar el consentimiento).
		clearCookies( config.categories.filter( function ( c ) {
			return choice.indexOf( c ) < 0;
		} ) );
		apply( choice );
	}

	if ( '#fcc-cookies-consent' === location.hash || '#cookies' === location.hash ) {
		openPanel();
	}
}() );
