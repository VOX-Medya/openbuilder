/**
 * "Validate" button of the score-based reCAPTCHA section on Elementor > Settings > Integrations, and the jump to that
 * section from the form element's setup notice (?elementor_settings_section=recaptcha_score).
 *
 * The typed project ID, API key and key ID are posted to admin-ajax and the answer shows on the button and in a
 * short status line. The values are only read from their fields and sent; they are never written back to the page.
 *
 * window.obAtomicRecaptcha comes from wp_localize_script: ajaxUrl, buttonId, fields, sectionArg, sectionId, anchorId.
 */
( function () {
	'use strict';

	var config = window.obAtomicRecaptcha;
	if ( ! config || ! config.ajaxUrl ) {
		return;
	}

	var STATES = [ 'loading', 'success', 'error' ];

	function field( name ) {
		return document.getElementById( config.fields[ name ] );
	}

	function setState( button, message, state, text ) {
		STATES.forEach( function ( name ) {
			button.classList.toggle( name, name === state );
		} );
		message.textContent = text || '';
		message.classList.toggle( 'hidden', ! text );
		message.classList.toggle( 'error', 'error' === state );
	}

	function scrollToSection() {
		var params = new window.URLSearchParams( window.location.search );
		if ( params.get( config.sectionArg ) !== config.sectionId ) {
			return;
		}
		var anchor = document.getElementById( config.anchorId );
		if ( anchor && anchor.scrollIntoView ) {
			anchor.scrollIntoView( { block: 'start' } );
		}
	}

	function init() {
		scrollToSection();

		var button = document.getElementById( config.buttonId );
		if ( ! button ) {
			return;
		}
		var message = button.parentNode.querySelector( '.openbuilder-recaptcha-score-validation-message' );
		if ( ! message ) {
			return;
		}

		button.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			if ( button.classList.contains( 'loading' ) ) {
				return;
			}
			var siteKey = field( 'site_key' );
			var projectId = field( 'project_id' );
			var apiKey = field( 'api_key' );
			if ( ! siteKey || ! projectId || ! apiKey || '' === siteKey.value.trim() || '' === projectId.value.trim() || '' === apiKey.value.trim() ) {
				setState( button, message, 'error', button.getAttribute( 'data-error-message' ) );
				return;
			}

			var body = new window.FormData();
			body.append( 'action', button.getAttribute( 'data-action' ) );
			body.append( '_nonce', button.getAttribute( 'data-nonce' ) );
			body.append( 'site_key', siteKey.value.trim() );
			body.append( 'project_id', projectId.value.trim() );
			body.append( 'api_key', apiKey.value.trim() );

			setState( button, message, 'loading', '' );
			window
				.fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( result ) {
					if ( result && result.success ) {
						setState( button, message, 'success', button.getAttribute( 'data-success-message' ) );
						return;
					}
					setState( button, message, 'error', button.getAttribute( 'data-error-message' ) );
				} )
				.catch( function () {
					setState( button, message, 'error', button.getAttribute( 'data-error-message' ) );
				} );
		} );

		// A changed value makes the last answer stale.
		[ 'site_key', 'project_id', 'api_key' ].forEach( function ( name ) {
			var input = field( name );
			if ( input ) {
				input.addEventListener( 'change', function () {
					setState( button, message, '', '' );
				} );
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
