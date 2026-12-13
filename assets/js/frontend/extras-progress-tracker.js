/**
 * OpenBuilder: Progress Tracker widget.
 *
 * Fills the bar or circle with the visitor's scroll progress.
 */
( function ( $, window ) {
	'use strict';

	openBuilderFrontend.addHandler( 'progress-tracker', function () {
		return elementorModules.frontend.handlers.Base.extend( {
			getDefaultElements: function () {
				return {
					$progress: this.$element.find( '.current-progress' ),
					$percentage: this.$element.find( '.current-progress-percentage' ),
				};
			},

			onInit: function () {
				elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
				this.onScroll = this.update.bind( this );
				window.addEventListener( 'scroll', this.onScroll, { passive: true } );
				window.addEventListener( 'resize', this.onScroll );
				this.setupCircle();
				this.update();
			},

			onDestroy: function () {
				elementorModules.frontend.handlers.Base.prototype.onDestroy.apply( this, arguments );
				window.removeEventListener( 'scroll', this.onScroll );
				window.removeEventListener( 'resize', this.onScroll );
			},

			onElementChange: function () {
				this.setupCircle();
				this.update();
			},

			target: function () {
				var settings = this.getElementSettings();
				var element = null;

				if ( 'post_content' === settings.relative_to ) {
					element = document.querySelector( '.elementor-widget-theme-post-content' );
				} else if ( 'selector' === settings.relative_to && settings.selector ) {
					try {
						element = document.querySelector( settings.selector );
					} catch ( e ) {
						element = null;
					}
				}
				return element;
			},

			percent: function () {
				var element = this.target();
				var rect;
				var total;
				var max;

				if ( element ) {
					rect = element.getBoundingClientRect();
					total = rect.height - window.innerHeight;
					if ( total <= 0 ) {
						return rect.top <= 0 ? 100 : 0;
					}
					return Math.min( 100, Math.max( 0, -rect.top / total * 100 ) );
				}

				max = document.documentElement.scrollHeight - window.innerHeight;
				return max > 0 ? Math.min( 100, Math.max( 0, window.scrollY / max * 100 ) ) : 0;
			},

			setupCircle: function () {
				var circle = this.$element.find( 'circle.current-progress' )[ 0 ];

				this.circle = null;
				if ( ! circle || ! circle.r ) {
					return;
				}
				this.circumference = 2 * Math.PI * circle.r.baseVal.value;
				circle.style.strokeDasharray = this.circumference + ' ' + this.circumference;
				this.circle = circle;
			},

			update: function () {
				var settings = this.getElementSettings();
				var value = this.percent();

				if ( 'circular' === settings.type ) {
					if ( this.circle ) {
						this.circle.style.strokeDashoffset = this.circumference - value / 100 * this.circumference;
					}
				} else {
					this.elements.$progress.css( 'width', value + '%' );
				}

				if ( 'yes' === settings.percentage ) {
					this.elements.$percentage.text( Math.round( value ) + '%' );
				} else {
					this.elements.$percentage.text( '' );
				}
			},
		} );
	} );
}( jQuery, window ) );
