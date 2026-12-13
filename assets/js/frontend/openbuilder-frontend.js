/**
 * OpenBuilder front end base.
 *
 * Widget scripts call openBuilderFrontend.addHandler( 'widget-name', HandlerClass )
 * where HandlerClass extends elementorModules.frontend.handlers.Base.
 */
( function ( $, window ) {
	'use strict';

	var queue = [];
	var api = {
		config: window.OpenBuilderFrontendConfig || {},

		/**
		 * Attaches a handler class to a widget (or element type) once the
		 * Elementor front end is ready.
		 *
		 * @param {string}   name    Widget name, e.g. "nav-menu".
		 * @param {Function} Handler Handler class or factory returning one.
		 * @param {string}   [skin]  Skin, "default" when omitted.
		 */
		addHandler: function ( name, Handler, skin ) {
			queue.push( [ name, Handler, skin ] );
			if ( window.elementorFrontend && window.elementorFrontend.elementsHandler ) {
				flush();
			}
		},

		/**
		 * Base handler class from Elementor.
		 *
		 * @return {Function}
		 */
		Base: function () {
			return window.elementorModules.frontend.handlers.Base;
		},
	};

	function flush() {
		while ( queue.length ) {
			var item = queue.shift();
			var Handler = item[ 1 ];
			if ( 'function' === typeof Handler && ! Handler.prototype.getDefaultSettings && ! Handler.prototype.onInit ) {
				Handler = Handler(); // Factory, called once Elementor's classes exist.
			}
			window.elementorFrontend.elementsHandler.attachHandler( item[ 0 ], Handler, item[ 2 ] );
		}
	}

	$( window ).on( 'elementor/frontend/init', function () {
		flush();
	} );

	window.openBuilderFrontend = api;
}( jQuery, window ) );
