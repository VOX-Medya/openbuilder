/**
 * Selection table of the kit components on Elementor > Tools > Website Templates.
 *
 * The PHP side prints a table of checkboxes (data-ob-kit-component, data-ob-kit-context) and a save
 * button. This script saves the choice through the REST route and tells screen readers what happened in
 * the status line (role="status"). Plain ES2017, no build step beyond `npm run build`.
 *
 * window.obKitComponents comes from wp_localize_script: url, nonce, i18n { dirty, saving, saved, failed }.
 */
( function () {
	'use strict';

	var config = window.obKitComponents;
	if ( ! config || ! config.url ) {
		return;
	}

	function init( root ) {
		var button = root.querySelector( '[data-ob-kit-save]' );
		var status = root.querySelector( '[data-ob-kit-status]' );
		var boxes = Array.prototype.slice.call( root.querySelectorAll( 'input[data-ob-kit-component]' ) );
		if ( ! button || ! status || ! boxes.length ) {
			return;
		}

		function say( text, failed ) {
			status.textContent = text;
			status.classList.toggle( 'is-error', !! failed );
		}

		function collect() {
			var selection = { export: {}, import: {} };
			boxes.forEach( function ( box ) {
				var context = box.getAttribute( 'data-ob-kit-context' );
				if ( selection[ context ] ) {
					selection[ context ][ box.getAttribute( 'data-ob-kit-component' ) ] = box.checked;
				}
			} );
			return selection;
		}

		function apply( components ) {
			( components || [] ).forEach( function ( component ) {
				boxes.forEach( function ( box ) {
					var context = box.getAttribute( 'data-ob-kit-context' );
					if ( box.getAttribute( 'data-ob-kit-component' ) === component.name && typeof component[ context ] === 'boolean' ) {
						box.checked = component[ context ];
					}
				} );
			} );
		}

		boxes.forEach( function ( box ) {
			box.addEventListener( 'change', function () {
				say( config.i18n.dirty, false );
			} );
		} );

		button.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			if ( button.disabled ) {
				return;
			}
			button.disabled = true;
			button.setAttribute( 'aria-busy', 'true' );
			say( config.i18n.saving, false );

			window
				.fetch( config.url, {
					method: 'POST',
					credentials: 'same-origin',
					headers: {
						'Content-Type': 'application/json',
						'X-WP-Nonce': config.nonce,
					},
					body: JSON.stringify( { selection: collect() } ),
				} )
				.then( function ( response ) {
					if ( ! response.ok ) {
						throw new Error( 'save failed' );
					}
					return response.json();
				} )
				.then( function ( result ) {
					apply( result.components );
					say( config.i18n.saved, false );
				} )
				.catch( function () {
					say( config.i18n.failed, true );
				} )
				.then( function () {
					button.disabled = false;
					button.removeAttribute( 'aria-busy' );
				} );
		} );
	}

	function ready() {
		var root = document.getElementById( 'openbuilder-kit-components' );
		if ( root ) {
			init( root );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', ready );
	} else {
		ready();
	}
}() );
