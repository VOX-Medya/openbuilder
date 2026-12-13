/**
 * OpenBuilder: score-based reCAPTCHA for atomic forms.
 *
 * Each `.e-form-recaptcha-score-base` placeholder gets an invisible
 * reCAPTCHA Enterprise widget. Elementor's form script builds its request
 * from the form fields only, so the token is handed over through its
 * `elementor/atomic-form/before-submit` event: a fresh token is fetched and
 * sent as an extra field named after the element's `data-token-field`.
 */
( function () {
	'use strict';

	var SELECTOR = '.e-form-recaptcha-score-base[data-sitekey]';
	var BEFORE_SUBMIT_EVENT = 'elementor/atomic-form/before-submit';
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

	function setup( holder ) {
		var siteKey = holder.getAttribute( 'data-sitekey' );
		var form = holder.closest( 'form' );
		if ( ! siteKey || ! form || holder.hasAttribute( 'data-ob-ready' ) ) {
			return;
		}
		holder.setAttribute( 'data-ob-ready', '' );

		var action = holder.getAttribute( 'data-action' ) || 'atomic_form_submit';
		var field = holder.getAttribute( 'data-token-field' ) || 'recaptcha_score_token';

		// The invisible widget, drawn once the API is ready.
		var widget = loadApi().then( function ( api ) {
			return new Promise( function ( resolve ) {
				api.ready( function () {
					resolve( {
						api: api,
						id: api.render( holder, {
							sitekey: siteKey,
							badge: holder.getAttribute( 'data-badge' ) || 'bottomright',
							size: 'invisible',
						} ),
					} );
				} );
			} );
		} );
		widget.catch( function () {} );

		form.addEventListener( BEFORE_SUBMIT_EVENT, function ( event ) {
			if ( ! event.detail || 'function' !== typeof event.detail.addFields ) {
				return;
			}
			event.detail.addFields(
				widget.then( function ( ready ) {
					return ready.api.execute( ready.id, { action: action } );
				} ).then( function ( token ) {
					var extra = {};
					extra[ field ] = token || '';
					return extra;
				}, function () {
					var extra = {};
					extra[ field ] = '';
					return extra;
				} )
			);
		} );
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
