/* FC Core: catálogo de módulos. Barra lateral con áreas y grupos, buscador e interruptores que guardan al momento. */
( function () {
	'use strict';

	var form = document.querySelector( '[data-fcc-catalog]' );

	if ( ! form ) {
		return;
	}

	var cfg = JSON.parse( form.getAttribute( 'data-fcc-config' ) || '{}' );
	var search = document.getElementById( 'fcc-search' );
	var links = Array.prototype.slice.call( document.querySelectorAll( '.fcc-side .fcc-nav-link' ) );
	var cards = Array.prototype.slice.call( form.querySelectorAll( '.fcc-card' ) );
	var areas = Array.prototype.slice.call( form.querySelectorAll( '.fcc-area' ) );
	var empty = form.querySelector( '.fcc-empty' );
	var toast = document.querySelector( '[data-fcc-toast]' );
	var bar = form.querySelector( '[data-fcc-savebar]' );
	var filter = '';
	var timer = null;

	// Con JavaScript los interruptores guardan solos: la barra de guardar sobra.
	form.classList.add( 'is-live' );

	function norm( text ) {
		return text.toLowerCase().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );
	}

	function apply() {
		var words = norm( search.value.trim() ).split( /\s+/ ).filter( Boolean );
		var shown = 0;

		cards.forEach( function ( card ) {
			var text = card.getAttribute( 'data-search' ) || '';
			var ok = words.every( function ( w ) {
				return -1 !== text.indexOf( w );
			} );

			// Al buscar se busca en todo, sin el filtro de la barra lateral.
			if ( ! words.length ) {
				if ( 'avisos' === filter ) {
					ok = card.hasAttribute( 'data-warn' );
				} else if ( -1 !== filter.indexOf( '/' ) ) {
					ok = card.getAttribute( 'data-group' ) === filter;
				} else if ( filter ) {
					ok = card.getAttribute( 'data-area' ) === filter;
				}
			}

			card.hidden = ! ok;
			shown += ok ? 1 : 0;
		} );

		areas.forEach( function ( area ) {
			area.hidden = ! area.querySelector( '.fcc-card:not([hidden])' );
			Array.prototype.forEach.call( area.querySelectorAll( '.fcc-group' ), function ( group ) {
				group.hidden = ! group.querySelector( '.fcc-card:not([hidden])' );
			} );
		} );

		empty.hidden = shown > 0;
	}

	function setFilter( value, scroll ) {
		filter = value;
		search.value = '';
		links.forEach( function ( link ) {
			var current = ( link.getAttribute( 'data-filter' ) || '' ) === value;
			link.classList.toggle( 'is-current', current );

			if ( current ) {
				link.setAttribute( 'aria-current', 'true' );
			} else {
				link.removeAttribute( 'aria-current' );
			}
		} );
		apply();

		if ( scroll ) {
			window.scrollTo( { top: 0 } );
		}
	}

	links.forEach( function ( link ) {
		link.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			setFilter( link.getAttribute( 'data-filter' ) || '', true );

			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', link.getAttribute( 'href' ) );
			}
		} );
	} );

	search.addEventListener( 'input', apply );

	// Entrar con #area-x o #grupo-x abre el catálogo filtrado.
	( function () {
		var hash = window.location.hash;
		var match = links.filter( function ( link ) {
			return hash && link.getAttribute( 'href' ) === hash;
		} )[ 0 ];

		if ( match ) {
			setFilter( match.getAttribute( 'data-filter' ) || '', false );
		}
	} )();

	function say( text, error ) {
		toast.textContent = text;
		toast.classList.toggle( 'is-error', !! error );
		toast.classList.add( 'is-shown' );
		clearTimeout( timer );
		timer = setTimeout( function () {
			toast.classList.remove( 'is-shown' );
		}, error ? 6000 : 1800 );
	}

	function save( input ) {
		var card = input.closest( '.fcc-card' );
		var body = new window.FormData();

		body.append( 'action', 'fcc_module_toggle' );
		body.append( '_wpnonce', cfg.nonce );
		body.append( 'key', input.value );
		body.append( 'on', input.checked ? '1' : '' );

		input.disabled = true;
		card.classList.add( 'is-saving' );

		window.fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( r ) {
				if ( ! r || ! r.success ) {
					throw new Error( 'fcc' );
				}

				var d = r.data;
				var link = card.querySelector( '[data-fcc-link]' );

				input.checked = d.on;
				card.classList.toggle( 'is-off', ! d.on );
				card.querySelector( '[data-fcc-state]' ).innerHTML = d.state;
				link.setAttribute( 'href', d.link[ 0 ] );
				link.textContent = d.link[ 1 ];

				if ( d.warn ) {
					card.setAttribute( 'data-warn', '1' );
				} else {
					card.removeAttribute( 'data-warn' );
				}

				Object.keys( d.areas ).forEach( function ( area ) {
					var el = document.querySelector( '[data-fcc-area-count="' + area + '"]' );

					if ( el ) {
						el.textContent = d.areas[ area ];
					}
				} );

				document.querySelector( '[data-fcc-total]' ).textContent = cfg.count.replace( '%1$d', d.total ).replace( '%2$d', d.count );
				say( cfg.saved );
			} )
			.catch( function () {
				input.checked = ! input.checked;
				card.classList.toggle( 'is-off', ! input.checked );
				say( cfg.error, true );
			} )
			.then( function () {
				input.disabled = false;
				card.classList.remove( 'is-saving' );
			} );
	}

	form.addEventListener( 'change', function ( e ) {
		if ( ! e.target || 'checkbox' !== e.target.type ) {
			return;
		}

		var card = e.target.closest( '.fcc-card' );

		if ( card ) {
			card.classList.toggle( 'is-off', ! e.target.checked );
		}

		if ( window.fetch && window.FormData && cfg.ajax ) {
			save( e.target );
			return;
		}

		bar.classList.add( 'is-dirty' );
		bar.querySelector( '[data-fcc-dirty]' ).hidden = false;
	} );
} )();
