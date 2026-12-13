/**
 * OpenBuilder: fills atomic hidden form fields from the page URL.
 *
 * The value comes from a GET parameter, read in the browser so a cached page
 * never carries another visitor's value. Optional text goes before and after
 * it, and a fallback is used when the parameter is missing.
 */
( function () {
	'use strict';

	function fill( root ) {
		var params = new URLSearchParams( window.location.search );
		var fields = ( root || document ).querySelectorAll( 'input[type="hidden"][data-request-param]' );

		Array.prototype.forEach.call( fields, function ( field ) {
			var name = field.getAttribute( 'data-request-param' );
			var value = name ? params.get( name ) : null;

			if ( null === value || '' === value ) {
				field.value = field.getAttribute( 'data-request-fallback' ) || '';
				return;
			}

			field.value = ( field.getAttribute( 'data-request-before' ) || '' ) + value + ( field.getAttribute( 'data-request-after' ) || '' );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			fill();
		} );
	} else {
		fill();
	}

	window.addEventListener( 'elementor/popup/show', function () {
		fill();
	} );
}() );
