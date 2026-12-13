/**
 * Menu cart widget: opens and closes the side / mini cart, opens it after an
 * add to cart when asked to, and refreshes the toggle buttons when the page
 * comes back from the browser cache.
 */
( function ( $, window ) {
	'use strict';

	var SHOWN = 'elementor-menu-cart--shown';
	var refreshed = false;

	function config() {
		var c = ( window.openBuilderFrontend && window.openBuilderFrontend.config ) || window.OpenBuilderFrontendConfig || {};
		return c.woocommerce || {};
	}

	/**
	 * Asks the server for fresh toggle buttons of every menu cart on the page.
	 */
	function refreshToggles() {
		var menuCart = config().menu_cart;
		var ids = [];

		if ( ! menuCart || ! menuCart.fragments_nonce ) {
			return;
		}

		$( '[data-elementor-id]' ).each( function () {
			var id = $( this ).data( 'elementor-id' );
			if ( id && -1 === ids.indexOf( id ) ) {
				ids.push( id );
			}
		} );

		if ( ! ids.length ) {
			return;
		}

		$.post( window.OpenBuilderFrontendConfig.ajaxurl, {
			action: menuCart.fragments_action,
			_nonce: menuCart.fragments_nonce,
			templates: ids,
		} ).done( function ( response ) {
			if ( response && response.fragments ) {
				$.each( response.fragments, function ( selector, html ) {
					$( selector ).replaceWith( html );
				} );
			}
		} );
	}

	window.addEventListener( 'pageshow', function ( event ) {
		var back = event.persisted;
		if ( ! back && window.performance && window.performance.getEntriesByType ) {
			var nav = window.performance.getEntriesByType( 'navigation' )[ 0 ];
			back = nav && 'back_forward' === nav.type;
		}
		if ( back && ! refreshed ) {
			refreshed = true;
			refreshToggles();
		}
	} );

	window.openBuilderFrontend.addHandler( 'woocommerce-menu-cart', function () {
		return window.elementorModules.frontend.handlers.Base.extend( {
			getDefaultSettings: function () {
				return {
					selectors: {
						container: '.elementor-menu-cart__container',
						main: '.elementor-menu-cart__main',
						toggle: '.elementor-menu-cart__toggle .elementor-button',
						toggleWrapper: '.elementor-menu-cart__toggle_wrapper',
						closeButton: '.elementor-menu-cart__close-button, .elementor-menu-cart__close-button-custom',
					},
				};
			},

			getDefaultElements: function () {
				var s = this.getSettings( 'selectors' );
				return {
					$container: this.$element.find( s.container ),
					$main: this.$element.find( s.main ),
					$toggleWrapper: this.$element.find( s.toggleWrapper ),
					$closeButton: this.$element.find( s.closeButton ),
				};
			},

			onInit: function () {
				window.elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );

				if ( config().productAddedToCart && 'yes' === this.getElementSettings( 'automatically_open_cart' ) ) {
					this.setShown( true );
				}
			},

			getToggle: function () {
				// The toggle is replaced by cart fragments, so look it up each time.
				return this.$element.find( this.getSettings( 'selectors.toggle' ) );
			},

			bindEvents: function () {
				var self = this;
				var ns = '.obMenuCart' + this.getID();
				var openOn = this.getElementSettings( 'open_cart' ) || 'click';
				var toggleSelector = this.getSettings( 'selectors.toggle' );

				if ( 'mouseover' === openOn ) {
					this.elements.$toggleWrapper.on( 'mouseover' + ns, function ( event ) {
						if ( $( event.target ).closest( toggleSelector ).length ) {
							self.setShown( true );
						}
					} );
					this.elements.$toggleWrapper.on( 'mouseleave' + ns, function () {
						self.setShown( false );
					} );
					this.$element.on( 'click' + ns, toggleSelector, function ( event ) {
						event.preventDefault();
					} );
				} else {
					this.$element.on( 'click' + ns, toggleSelector, function ( event ) {
						event.preventDefault();
						self.setShown( ! self.isShown() );
					} );
				}

				this.$element.on( 'keydown' + ns, toggleSelector, function ( event ) {
					if ( ' ' === event.key ) {
						event.preventDefault();
						self.setShown( ! self.isShown() );
					}
				} );

				// A click on the dark overlay (not inside the cart panel) closes it.
				this.elements.$container.on( 'click' + ns, function ( event ) {
					if ( ! $( event.target ).closest( self.elements.$main ).length ) {
						self.setShown( false );
					}
				} );

				this.elements.$closeButton.on( 'click' + ns, function ( event ) {
					event.preventDefault();
					self.setShown( false );
				} );

				window.elementorFrontend.elements.$document.on( 'keyup' + ns, function ( event ) {
					if ( 'Escape' === event.key && self.isShown() ) {
						self.setShown( false );
						self.getToggle().trigger( 'focus' );
					}
				} );

				window.elementorFrontend.elements.$body.on( 'added_to_cart' + ns, function () {
					if ( 'yes' === self.getElementSettings( 'automatically_open_cart' ) ) {
						self.setShown( true );
					}
				} );

				// A cart emptied in the panel: keep the panel open with its new contents.
				window.elementorFrontend.elements.$body.on( 'wc_fragments_refreshed' + ns + ' removed_from_cart' + ns, function () {
					self.elements.$closeButton = self.$element.find( self.getSettings( 'selectors.closeButton' ) );
				} );
			},

			unbindEvents: function () {
				var ns = '.obMenuCart' + this.getID();
				this.$element.off( ns );
				this.elements.$toggleWrapper.off( ns );
				this.elements.$container.off( ns );
				this.elements.$closeButton.off( ns );
				window.elementorFrontend.elements.$document.off( ns );
				window.elementorFrontend.elements.$body.off( ns );
			},

			isShown: function () {
				return this.$element.hasClass( SHOWN );
			},

			setShown: function ( show ) {
				this.$element.toggleClass( SHOWN, show );
				this.getToggle().attr( 'aria-expanded', show ? 'true' : 'false' );
				this.elements.$container.attr( 'aria-hidden', show ? 'false' : 'true' );
				this.elements.$main.attr( 'aria-hidden', show ? 'false' : 'true' );
			},

			onElementChange: function ( name ) {
				if ( 'open_cart' === name ) {
					this.unbindEvents();
					this.bindEvents();
				}
			},
		} );
	} );
}( jQuery, window ) );
