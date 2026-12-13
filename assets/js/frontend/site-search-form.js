/**
 * Search form widget: focus state on the field, and the full screen skin's
 * open and close behaviour.
 */
( function ( $ ) {
	'use strict';

	window.openBuilderFrontend.addHandler( 'search-form', function () {
		return window.elementorModules.frontend.handlers.Base.extend( {
			getDefaultSettings: function () {
				return {
					selectors: {
						wrapper: '.elementor-search-form',
						container: '.elementor-search-form__container',
						icon: '.elementor-search-form__icon',
						input: '.elementor-search-form__input',
						toggle: '.elementor-search-form__toggle',
						submit: '.elementor-search-form__submit',
						closeButton: '.dialog-close-button',
					},
					classes: {
						focus: 'elementor-search-form--focus',
						fullScreen: 'elementor-search-form--full-screen',
						lightbox: 'elementor-lightbox',
						isOpen: 'e-search-form-open',
					},
				};
			},

			getDefaultElements: function () {
				var s = this.getSettings( 'selectors' );
				return {
					$wrapper: this.$element.find( s.wrapper ),
					$container: this.$element.find( s.container ),
					$input: this.$element.find( s.input ),
					$icon: this.$element.find( s.icon ),
					$toggle: this.$element.find( s.toggle ),
					$submit: this.$element.find( s.submit ),
					$closeButton: this.$element.find( s.closeButton ),
				};
			},

			isFullScreen: function () {
				return 'full_screen' === this.getElementSettings( 'skin' );
			},

			bindEvents: function () {
				var self = this,
					classes = this.getSettings( 'classes' ),
					$input = this.elements.$input,
					$wrapper = this.elements.$wrapper;

				$input.on( {
					focus: function () {
						$wrapper.addClass( classes.focus );
					},
					blur: function () {
						$wrapper.removeClass( classes.focus );
					},
				} );

				if ( ! this.isFullScreen() ) {
					return;
				}

				this.onKeyUp = function ( event ) {
					if ( 27 === event.keyCode && self.isOpen() ) {
						self.close();
					}
				};

				this.elements.$toggle.on( {
					click: function () {
						self.open();
					},
					keydown: function ( event ) {
						if ( 13 === event.keyCode || 32 === event.keyCode ) {
							event.preventDefault();
							self.open();
						}
					},
				} );

				this.elements.$closeButton.on( {
					click: function () {
						self.close();
					},
					keydown: function ( event ) {
						if ( 13 === event.keyCode || 32 === event.keyCode ) {
							event.preventDefault();
							self.close();
						}
					},
				} );

				// A click on the dark backdrop, outside the field, closes it.
				this.elements.$container.on( 'click', function ( event ) {
					if ( event.target === this ) {
						self.close();
					}
				} );

				window.elementorFrontend.elements.$document.on( 'keyup', this.onKeyUp );
			},

			unbindEvents: function () {
				if ( this.onKeyUp ) {
					window.elementorFrontend.elements.$document.off( 'keyup', this.onKeyUp );
				}
			},

			isOpen: function () {
				return this.elements.$container.hasClass( this.getSettings( 'classes' ).fullScreen );
			},

			open: function () {
				var classes = this.getSettings( 'classes' ),
					$input = this.elements.$input;

				this.elements.$container.addClass( classes.fullScreen + ' ' + classes.lightbox );
				this.$element.addClass( classes.isOpen );
				this.elements.$toggle.attr( 'aria-expanded', 'true' );

				// Focus once the overlay has been drawn.
				setTimeout( function () {
					$input.trigger( 'focus' );
				}, 0 );
			},

			close: function () {
				var classes = this.getSettings( 'classes' );

				this.elements.$container.removeClass( classes.fullScreen + ' ' + classes.lightbox );
				this.$element.removeClass( classes.isOpen );
				this.elements.$toggle.attr( 'aria-expanded', 'false' ).trigger( 'focus' );
			},
		} );
	} );
}( jQuery ) );
