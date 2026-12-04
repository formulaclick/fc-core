/* FC Core: buscador y filtros del catálogo y barra de «Guardar cambios». */
( function () {
	'use strict';

	var wrap = document.querySelector( '.fcc-wrap' );

	if ( ! wrap ) {
		return;
	}

	wrap.classList.add( 'fcc-js' );

	var form = document.querySelector( '[data-fcc-catalog]' );

	if ( ! form ) {
		return;
	}

	var search = document.getElementById( 'fcc-search' );
	var chips = Array.prototype.slice.call( document.querySelectorAll( '.fcc-chip' ) );
	var cards = Array.prototype.slice.call( form.querySelectorAll( '.fcc-card' ) );
	var areas = Array.prototype.slice.call( form.querySelectorAll( '.fcc-area' ) );
	var empty = form.querySelector( '.fcc-empty' );
	var bar = form.querySelector( '[data-fcc-savebar]' );
	var filter = '';

	search.hidden = false;

	if ( form.querySelector( '.fcc-card[data-warn]' ) ) {
		chips.forEach( function ( chip ) {
			if ( 'avisos' === chip.getAttribute( 'data-filter' ) ) {
				chip.hidden = false;
			}
		} );
	}

	function norm( text ) {
		return text.toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' );
	}

	function apply() {
		var words = norm( search.value.trim() ).split( /\s+/ ).filter( Boolean );
		var shown = 0;

		cards.forEach( function ( card ) {
			var text = card.getAttribute( 'data-search' ) || '';
			var ok = words.every( function ( w ) {
				return -1 !== text.indexOf( w );
			} );

			if ( 'avisos' === filter ) {
				ok = ok && card.hasAttribute( 'data-warn' );
			} else if ( filter ) {
				ok = ok && card.getAttribute( 'data-area' ) === filter;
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

	function setFilter( value ) {
		filter = value;
		chips.forEach( function ( chip ) {
			chip.setAttribute( 'aria-pressed', String( chip.getAttribute( 'data-filter' ) === value ) );
		} );
		apply();
	}

	chips.forEach( function ( chip ) {
		chip.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			setFilter( chip.getAttribute( 'data-filter' ) || '' );
		} );
	} );

	search.addEventListener( 'input', apply );

	// Entrar con #area-x abre el catálogo filtrado por esa área.
	if ( /^#area-/.test( window.location.hash ) ) {
		setFilter( window.location.hash.slice( 6 ) );
	}

	form.addEventListener( 'change', function ( e ) {
		if ( e.target && 'checkbox' === e.target.type ) {
			var card = e.target.closest( '.fcc-card' );

			if ( card ) {
				card.classList.toggle( 'is-off', ! e.target.checked );
			}

			bar.classList.add( 'is-dirty' );
		}
	} );
} )();
