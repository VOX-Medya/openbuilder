/**
 * Form submissions list: "select all" and the question before a permanent delete.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var form = document.querySelector( '.ob-submissions__bulk' );
		if ( ! form ) {
			return;
		}
		var all = form.querySelector( '#ob-submissions-all' );
		var boxes = function () {
			return Array.prototype.slice.call( form.querySelectorAll( 'input[name="ids[]"]' ) );
		};

		if ( all ) {
			all.addEventListener( 'change', function () {
				boxes().forEach( function ( box ) {
					box.checked = all.checked;
				} );
			} );
		}

		form.addEventListener( 'submit', function ( event ) {
			var action = form.querySelector( 'select[name="bulk"]' );
			var any = boxes().some( function ( box ) {
				return box.checked;
			} );
			if ( ! any || ! action || ! action.value ) {
				event.preventDefault();
				return;
			}
			if ( 'delete' === action.value && ! window.confirm( form.getAttribute( 'data-confirm' ) ) ) {
				event.preventDefault();
			}
		} );
	} );
}() );
