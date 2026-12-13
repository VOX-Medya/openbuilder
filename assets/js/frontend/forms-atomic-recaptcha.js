/**
 * OpenBuilder: score-based reCAPTCHA for atomic forms.
 *
 * Each `.e-form-recaptcha-score-base` placeholder gets an invisible
 * reCAPTCHA Enterprise widget. When its form is submitted, a fresh token is
 * fetched first and written to a hidden input named after the element's
 * `data-token-field`, then the submit continues.
 */
( function () {
	'use strict';

	var SELECTOR = '.e-form-recaptcha-score-base[data-sitekey]';
	var loading = null;

	function loadApi() {
		if ( loading ) {
			return loading;
		}
		loading = new Promise( function ( resolve, reject ) {
			if ( window.grecaptcha && window.grecaptcha.enterprise && window.grecaptcha.enterprise.render ) {
				resolve( window.grecaptcha.enterprise );
				return;
			}
			var callback = 'obAtomicRecaptchaReady';
			window[ callback ] = function () {
				resolve( window.grecaptcha.enterprise );
			};
			var script = document.createElement( 'script' );
			script.src = 'https://www.google.com/recaptcha/enterprise.js?render=explicit&onload=' + callback;
			script.async = true;
			script.defer = true;
			script.onerror = reject;
			document.head.appendChild( script );
		} );
		return loading;
	}

	function tokenInput( form, name ) {
		var input = form.querySelector( 'input[type="hidden"][name="' + name + '"]' );
		if ( ! input ) {
			input = document.createElement( 'input' );
			input.type = 'hidden';
			input.name = name;
			form.appendChild( input );
		}
		return input;
	}

	function setup( holder ) {
		var siteKey = holder.getAttribute( 'data-sitekey' );
		var form = holder.closest( 'form' );
		if ( ! siteKey || ! form || holder.hasAttribute( 'data-ob-ready' ) ) {
			return;
		}
		holder.setAttribute( 'data-ob-ready', '' );

		var widgetId = null;
		var passing = false;
		var action = holder.getAttribute( 'data-action' ) || 'atomic_form_submit';
		var field = holder.getAttribute( 'data-token-field' ) || 'recaptcha_score_token';

		loadApi().then( function ( api ) {
			api.ready( function () {
				widgetId = api.render( holder, {
					sitekey: siteKey,
					badge: holder.getAttribute( 'data-badge' ) || 'bottomright',
					size: 'invisible',
				} );
			} );
		} ).catch( function () {} );

		// Capture on the document runs before any listener on the form itself.
		document.addEventListener( 'submit', function ( event ) {
			if ( event.target !== form ) {
				return;
			}
			if ( passing ) {
				passing = false;
				return;
			}
			event.preventDefault();
			event.stopImmediatePropagation();

			loadApi().then( function ( api ) {
				return api.execute( null === widgetId ? siteKey : widgetId, { action: action } );
			} ).then( function ( token ) {
				tokenInput( form, field ).value = token || '';
			} ).catch( function () {
				tokenInput( form, field ).value = '';
			} ).then( function () {
				passing = true;
				if ( 'function' === typeof form.requestSubmit ) {
					form.requestSubmit();
				} else {
					form.dispatchEvent( new Event( 'submit', { bubbles: true, cancelable: true } ) );
				}
			} );
		}, true );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( SELECTOR ), setup );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
