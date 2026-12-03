/**
 * Lead tracking for Google Analytics 4.
 *
 * Sends three events through MonsterInsights' gtag wrapper, so they reach the
 * site's GA4 property and respect its opt-out and "don't track admins" rules:
 *
 *   generate_lead   a Ninja Forms form was submitted without errors
 *   click_to_call   a tel: link was tapped
 *   click_to_email  a mailto: link was clicked
 *
 * Each carries `link_location` (header, footer, or the page section) so GA4
 * can show which part of which page produces leads. Mark these three as key
 * events in GA4 (Admin > Events) so they count as conversions.
 */
( function () {
	'use strict';

	function send( name, params ) {
		var tracker = typeof window.__gtagTracker === 'function' ? window.__gtagTracker
			: typeof window.gtag === 'function' ? window.gtag
			: null;
		if ( tracker ) {
			tracker( 'event', name, params || {} );
		}
	}

	function locationOf( el ) {
		if ( el.closest( 'header' ) ) return 'header';
		if ( el.closest( 'footer' ) ) return 'footer';
		var section = el.closest( 'section[class], [class*="dch-"]' );
		if ( section ) {
			var cls = ( section.className || '' ).toString().split( /\s+/ ).filter( function ( c ) {
				return c.indexOf( 'dch-' ) === 0;
			} )[ 0 ];
			// "dch-contact-page__label" -> "contact-page"
			if ( cls ) return cls.replace( /^dch-/, '' ).split( '__' )[ 0 ];
		}
		return 'content';
	}

	document.addEventListener( 'click', function ( e ) {
		var link = e.target.closest && e.target.closest( 'a[href^="tel:"], a[href^="mailto:"]' );
		if ( ! link ) return;
		var isTel = link.getAttribute( 'href' ).indexOf( 'tel:' ) === 0;
		send( isTel ? 'click_to_call' : 'click_to_email', { link_location: locationOf( link ) } );
	}, true );

	// Ninja Forms announces every AJAX submit response on the document.
	if ( window.jQuery ) {
		window.jQuery( document ).on( 'nfFormSubmitResponse', function ( e, data ) {
			var response = ( data && data.response ) || {};
			var errors = response.errors;
			var failed = errors && ( Array.isArray( errors ) ? errors.length : Object.keys( errors ).length );
			if ( failed ) return;
			var wrap = document.getElementById( 'nf-form-' + data.id + '-cont' );
			send( 'generate_lead', {
				form_id: String( data.id ),
				link_location: wrap ? locationOf( wrap ) : 'content',
			} );
		} );
	}
}() );
