/**
 * OpenBuilder: Code Highlight widget.
 *
 * Runs Prism over the widget once it is on the page and after edits.
 */
( function ( window ) {
	'use strict';

	openBuilderFrontend.addHandler( 'code-highlight', function () {
		return elementorModules.frontend.handlers.Base.extend( {
			onInit: function () {
				elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
				this.highlight();
			},

			onElementChange: function () {
				this.highlight();
			},

			highlight: function () {
				if ( window.Prism ) {
					window.Prism.highlightAllUnder( this.$element[ 0 ], false );
				}
			},
		} );
	} );
}( window ) );
