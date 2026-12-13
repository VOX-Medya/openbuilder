/**
 * OpenBuilder: nested carousel widget.
 *
 * Uses the carousel base from loop-carousel.js on the widget's own
 * `.e-n-carousel` container; its slides hold child containers.
 */
( function ( window ) {
	'use strict';

	window.openBuilderFrontend.addHandler( 'nested-carousel', function () {
		var Carousel = window.openBuilderLoopCarousel( {
			container: '.e-n-carousel',
			slide: '.swiper-slide',
			defaultPerView: 3,
		} );

		return Carousel.extend( {
			adjust: function ( options ) {
				// Copies of child containers would confuse the editor.
				if ( window.elementorFrontend.isEditMode() ) {
					options.loop = false;
				}
				return options;
			},
		} );
	} );
}( window ) );
