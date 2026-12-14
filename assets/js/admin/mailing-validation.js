/**
 * "Validate API Key" buttons on Elementor > Settings > Integrations.
 *
 * Same behaviour as the premium add-on: the button (rendered by PHP with data-action and data-nonce)
 * posts the typed key, and for ActiveCampaign the typed URL, to admin-ajax and shows loading, success
 * or error on the button itself (Elementor's .elementor-button-spinner styles). A short text beside it
 * says the same for screen readers. The key is only ever read from its field and sent; it is never
 * written back into the page. No build step needed beyond `npm run build` (plain ES2017).
 *
 * window.obMailingValidation comes from wp_localize_script: ajaxUrl, i18n { checking, valid, invalid }.
 */
( function () {
	'use strict';

	var config = window.obMailingValidation;
	if ( ! config || ! config.ajaxUrl || ! config.i18n ) {
		return;
	}

	var STATES = [ 'loading', 'success', 'error' ];

	function setState( button, answer, state, text ) {
		STATES.forEach( function ( name ) {
			button.classList.toggle( name, name === state );
		} );
		answer.textContent = text || '';
	}

	function bind( button ) {
		var key = document.getElementById( button.getAttribute( 'data-key-field' ) );
		var urlId = button.getAttribute( 'data-url-field' );
		var url = urlId ? document.getElementById( urlId ) : null;
		if ( ! key ) {
			return;
		}

		var answer = document.createElement( 'span' );
		answer.className = 'openbuilder-validate-status';
		answer.setAttribute( 'role', 'status' );
		answer.style.marginLeft = '8px';
		button.insertAdjacentElement( 'afterend', answer );

		// A changed value makes the last answer stale.
		[ key, url ].forEach( function ( field ) {
			if ( field ) {
				field.addEventListener( 'change', function () {
					setState( button, answer, '', '' );
				} );
			}
		} );

		button.addEventListener( 'click', function ( event ) {
			event.preventDefault();

			var apiKey = key.value.trim();
			if ( '' === apiKey || ( url && '' === url.value.trim() ) ) {
				setState( button, answer, '', '' );
				return;
			}
			if ( button.classList.contains( 'loading' ) ) {
				return;
			}

			var body = new window.FormData();
			body.append( 'action', button.getAttribute( 'data-action' ) );
			body.append( '_nonce', button.getAttribute( 'data-nonce' ) );
			body.append( 'api_key', apiKey );
			body.append( 'api_url', url ? url.value.trim() : '' );

			setState( button, answer, 'loading', config.i18n.checking );
			window
				.fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( result ) {
					if ( result && result.success ) {
						setState( button, answer, 'success', config.i18n.valid );
						return;
					}
					var reason = result && result.data && 'string' === typeof result.data.message ? result.data.message : config.i18n.invalid;
					setState( button, answer, 'error', reason );
				} )
				.catch( function () {
					setState( button, answer, 'error', config.i18n.invalid );
				} );
		} );
	}

	function init() {
		document.querySelectorAll( 'button.elementor-button-spinner[data-action$="_validate"][data-key-field]' ).forEach( bind );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
