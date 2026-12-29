/**
 * Cart, checkout, my account, purchase summary and notices widgets:
 * hover animations on buttons the store renders, the sticky totals column,
 * automatic cart updates, the checkout login and coupon boxes, editor tab
 * switching, the product tabs and gallery in the editor, and moving store
 * notices into the notices widget.
 */
( function ( $, window ) {
	'use strict';

	var add = window.openBuilderFrontend.addHandler;

	function base() {
		return window.elementorModules.frontend.handlers.Base;
	}

	function cfg() {
		return window.OpenBuilderFrontendConfig || {};
	}

	/**
	 * Common parts: hover animations and the sticky right column.
	 *
	 * @param {Object} animations Map of setting name to button selector.
	 * @return {Object} Handler prototype.
	 */
	function common( animations ) {
		return {
			animations: animations,

			applyAnimations: function () {
				var self = this;
				$.each( this.animations, function ( setting, selector ) {
					var value = self.getElementSettings( setting );
					var $buttons = self.$element.find( selector );
					$buttons.removeClass( function ( i, className ) {
						return ( className.match( /(^|\s)elementor-animation-\S+/g ) || [] ).join( ' ' );
					} );
					if ( value ) {
						$buttons.addClass( 'elementor-animation-' + value );
					}
				} );
			},

			stickyColumn: function () {
				var $column = this.$element.find( '.e-sticky-right-column' );
				// The layout is not sent to the script; its prefix class tells it.
				var oneColumn = this.$element.is( '.e-cart-layout-one-column, .e-checkout-layout-one-column' );
				var on = 'yes' === this.getElementSettings( 'sticky_right_column' ) && ! oneColumn;
				var desktop = window.innerWidth > ( window.elementorFrontend.config.responsive.activeBreakpoints.tablet || { value: 1024 } ).value;
				var offset = parseInt( this.getElementSettings( 'sticky_right_column_offset' ), 10 ) || 0;
				var $bar = $( '#wpadminbar' );

				if ( on && desktop ) {
					if ( $bar.length && 'fixed' === $bar.css( 'position' ) ) {
						offset += $bar.outerHeight();
					}
					$column.addClass( 'e-sticky-right-column--active' ).css( { position: 'sticky', top: offset + 'px' } );
				} else {
					$column.removeClass( 'e-sticky-right-column--active' ).css( { position: '', top: '' } );
				}
			},

			onInit: function () {
				base().prototype.onInit.apply( this, arguments );
				this.applyAnimations();
				this.stickyColumn();
			},

			onElementChange: function ( name ) {
				if ( 0 === name.indexOf( 'sticky_right_column' ) ) {
					this.stickyColumn();
				}
				if ( this.animations[ name ] ) {
					this.applyAnimations();
				}
			},
		};
	}

	add( 'woocommerce-cart', function () {
		return base().extend( $.extend( common( {
			forms_buttons_hover_animation: '.shop_table .button',
			checkout_button_hover_animation: '.checkout-button',
		} ), {
			bindEvents: function () {
				var self = this;
				var timer;
				var ns = '.obCart' + this.getID();

				window.elementorFrontend.elements.$body.on( 'updated_wc_div' + ns + ' updated_cart_totals' + ns + ' wc_fragments_refreshed' + ns, function () {
					self.applyAnimations();
					self.stickyColumn();
				} );

				this.$element.on( 'change' + ns + ' input' + ns, 'input.qty', function () {
					if ( 'yes' !== self.getElementSettings( 'update_cart_automatically' ) ) {
						return;
					}
					clearTimeout( timer );
					timer = setTimeout( function () {
						self.$element.find( '[name="update_cart"]' ).prop( 'disabled', false ).trigger( 'click' );
					}, 600 );
				} );

				$( window ).on( 'resize' + ns, function () {
					self.stickyColumn();
				} );
			},

			unbindEvents: function () {
				var ns = '.obCart' + this.getID();
				window.elementorFrontend.elements.$body.off( ns );
				this.$element.off( ns );
				$( window ).off( ns );
			},
		} ) );
	} );

	add( 'woocommerce-checkout-page', function () {
		return base().extend( $.extend( common( {
			purchase_button_hover_animation: '#place_order',
		} ), {
			bindEvents: function () {
				var self = this;
				var ns = '.obCheckout' + this.getID();

				this.$element.on( 'click' + ns, '.e-show-login', function ( event ) {
					event.preventDefault();
					self.$element.find( '.e-woocommerce-login-anchor' ).slideToggle();
				} );

				this.$element.on( 'click' + ns, '.e-show-coupon-form', function ( event ) {
					event.preventDefault();
					self.$element.find( '.e-coupon-anchor' ).slideToggle();
				} );

				this.$element.on( 'click' + ns, '.e-woocommerce-form-login-submit', function ( event ) {
					event.preventDefault();
					self.login();
				} );

				this.$element.on( 'click' + ns, '.e-apply-coupon', function ( event ) {
					event.preventDefault();
					self.applyCoupon();
				} );

				this.$element.on( 'keydown' + ns, '.e-coupon-anchor input[name="coupon_code"]', function ( event ) {
					if ( 'Enter' === event.key ) {
						event.preventDefault();
						self.applyCoupon();
					}
				} );

				window.elementorFrontend.elements.$body.on( 'updated_checkout' + ns, function () {
					self.applyAnimations();
				} );

				$( window ).on( 'resize' + ns, function () {
					self.stickyColumn();
				} );
			},

			unbindEvents: function () {
				var ns = '.obCheckout' + this.getID();
				this.$element.off( ns );
				window.elementorFrontend.elements.$body.off( ns );
				$( window ).off( ns );
			},

			login: function () {
				var $box = this.$element.find( '.e-woocommerce-login-section' );
				var $messages = $box.find( '.elementor-woocommerce-login-messages' );
				var woo = cfg().woocommerce || {};

				$box.addClass( 'processing' );
				$.post( cfg().ajaxurl, {
					action: woo.checkout_login_action,
					username: $box.find( 'input[name="username"]' ).val(),
					password: $box.find( 'input[name="password"]' ).val(),
					nonce: $box.find( 'input[name="woocommerce-login-nonce"]' ).val(),
					remember: $box.find( 'input#rememberme' ).prop( 'checked' ) ? 'forever' : '',
				} ).done( function ( response ) {
					var data = 'string' === typeof response ? JSON.parse( response ) : response;
					if ( data && data.logged_in ) {
						window.location.reload();
						return;
					}
					$messages.html( data && data.message ? data.message : '' );
					$box.removeClass( 'processing' );
				} ).fail( function () {
					$box.removeClass( 'processing' );
				} );
			},

			applyCoupon: function () {
				var $box = this.$element.find( '.e-coupon-box' );
				var params = window.wc_checkout_params;

				if ( ! params ) {
					return;
				}
				$box.addClass( 'processing' );
				$.post( params.wc_ajax_url.toString().replace( '%%endpoint%%', 'apply_coupon' ), {
					security: params.apply_coupon_nonce,
					coupon_code: $box.find( 'input[name="coupon_code"]' ).val(),
				} ).done( function ( html ) {
					$( '.woocommerce-error, .woocommerce-message' ).remove();
					$box.removeClass( 'processing' );
					if ( html ) {
						$box.before( html );
						$box.find( '.e-coupon-anchor' ).slideUp();
						window.elementorFrontend.elements.$body.trigger( 'applied_coupon_in_checkout', [ $box.find( 'input[name="coupon_code"]' ).val() ] );
						window.elementorFrontend.elements.$body.trigger( 'update_checkout', { update_shipping_method: false } );
					}
				} ).fail( function () {
					$box.removeClass( 'processing' );
				} );
			},
		} ) );
	} );

	add( 'woocommerce-my-account', function () {
		return base().extend( $.extend( common( {
			forms_buttons_hover_animation: '.woocommerce button.button, #add_payment_method #payment #place_order',
			tables_button_hover_animation: '.order-again .button, td .button, .woocommerce-pagination .button',
		} ), {
			onInit: function () {
				common( {} ).onInit.apply( this, arguments );
				this.equalizeAddresses();
				if ( window.elementorFrontend.isEditMode() ) {
					this.showTab( 'dashboard' );
				}
			},

			bindEvents: function () {
				var self = this;
				var ns = '.obAccount' + this.getID();

				if ( window.elementorFrontend.isEditMode() ) {
					// In the editor every tab is printed; the menu switches between them.
					this.$element.on( 'click' + ns, '.woocommerce-MyAccount-navigation-link a', function ( event ) {
						var match = ( $( this ).closest( 'li' ).attr( 'class' ) || '' ).match( /woocommerce-MyAccount-navigation-link--(\S+)/ );
						event.preventDefault();
						if ( match && 'customer-logout' !== match[ 1 ] ) {
							self.showTab( match[ 1 ] );
						}
					} );
				}

				$( window ).on( 'resize' + ns, function () {
					self.equalizeAddresses();
				} );
			},

			unbindEvents: function () {
				var ns = '.obAccount' + this.getID();
				this.$element.off( ns );
				$( window ).off( ns );
			},

			showTab: function ( page ) {
				var $tab = this.$element.find( '.e-my-account-tab' );
				var $pages = this.$element.find( '.woocommerce-MyAccount-content[e-my-account-page]' );

				$pages.hide().filter( '[e-my-account-page="' + page + '"]' ).show();
				$tab.attr( 'class', ( $tab.attr( 'class' ) || '' ).replace( /e-my-account-tab__\S+/, 'e-my-account-tab__' + page ) );
				this.$element.find( '.woocommerce-MyAccount-navigation-link' ).removeClass( 'is-active' )
					.filter( '.woocommerce-MyAccount-navigation-link--' + page ).addClass( 'is-active' );
				this.equalizeAddresses();
			},

			equalizeAddresses: function () {
				var $boxes = this.$element.find( '.woocommerce-Addresses .woocommerce-Address address' );
				var max = 0;

				$boxes.css( 'min-height', '' );
				if ( $boxes.length < 2 || window.innerWidth <= 767 ) {
					return;
				}
				$boxes.each( function () {
					max = Math.max( max, $( this ).outerHeight() );
				} );
				$boxes.css( 'min-height', max + 'px' );
			},
		} ) );
	} );

	add( 'woocommerce-purchase-summary', function () {
		return base().extend( common( {
			order_details_button_hover_animation: '.order-again .button, td .button, .woocommerce-pagination .button',
		} ) );
	} );

	/**
	 * Loop item add to cart: the quantity box beside the AJAX button decides how
	 * many units the button adds. The store's script reads data-quantity on click.
	 */
	add( 'woocommerce-product-add-to-cart', function () {
		var inputSelector = '.e-loop-add-to-cart-form input.qty';
		var buttonSelector = '.e-loop-add-to-cart-form .ajax_add_to_cart';
		var addedSelector = '.added_to_cart';
		var containerSelector = '.e-loop-add-to-cart-form-container';

		return base().extend( {
			updateButtonQuantity: function () {
				var $input = this.$element.find( inputSelector );
				var $button = this.$element.find( buttonSelector );
				var quantity = $input.val();
				// The attribute feeds the store's script; the data cache must not keep an older value.
				$button.attr( 'data-quantity', quantity ).data( 'quantity', quantity );
			},

			handleAddedToCart: function ( $button ) {
				var $added = $button.siblings( addedSelector );
				var $container = $added.parents( containerSelector );
				$container.children( addedSelector ).remove();
				$container.append( $added );
			},

			bindEvents: function () {
				var self = this;
				base().prototype.bindEvents.apply( this, arguments );
				this.$element.on( 'change input', inputSelector, function () {
					self.updateButtonQuantity();
				} );
				window.elementorFrontend.elements.$body
					.off( 'added_to_cart.elementor-woocommerce-product-add-to-cart' )
					.on( 'added_to_cart.elementor-woocommerce-product-add-to-cart', function ( e, fragments, cartHash, $button ) {
						self.handleAddedToCart( $button );
					} );
			},
		} );
	} );

	/**
	 * A handler that starts the store's script on freshly rendered markup. Only the editor needs
	 * it: on the site the store's script starts itself when the page is ready.
	 *
	 * @param {Function} start Receives the widget element.
	 * @return {Function} Handler factory.
	 */
	function editorOnly( start ) {
		return function () {
			return base().extend( {
				onInit: function () {
					base().prototype.onInit.apply( this, arguments );
					if ( window.elementorFrontend.isEditMode() ) {
						start( this.$element );
					}
				},
			} );
		};
	}

	add( 'woocommerce-product-data-tabs', editorOnly( function ( $element ) {
		$element.find( '.wc-tabs-wrapper, .woocommerce-tabs, #rating' ).trigger( 'init' );
	} ) );

	add( 'woocommerce-product-images', editorOnly( function ( $element ) {
		$element.find( '.woocommerce-product-gallery' ).each( function () {
			var $gallery = $( this );
			if ( $.fn.wc_product_gallery && ! $gallery.data( 'product_gallery' ) ) {
				$gallery.wc_product_gallery();
			}
		} );
	} ) );

	add( 'woocommerce-notices', function () {
		return base().extend( {
			onInit: function () {
				var $wrapper = this.$element.find( '.e-woocommerce-notices-wrapper' );
				base().prototype.onInit.apply( this, arguments );

				if ( window.elementorFrontend.isEditMode() || ! $wrapper.length ) {
					return;
				}
				// Collect the store's notices from the page into this widget, then show them.
				$( '.woocommerce-notices-wrapper, .woocommerce-message, .woocommerce-error, .woocommerce-info' ).not( $wrapper.find( '*' ) ).each( function () {
					var $notice = $( this );
					if ( $notice.closest( '.e-woocommerce-notices-wrapper' ).length ) {
						return;
					}
					if ( $notice.is( '.woocommerce-notices-wrapper' ) ) {
						$wrapper.append( $notice.children() );
					} else {
						$wrapper.append( $notice );
					}
				} );
				$wrapper.removeClass( 'e-woocommerce-notices-wrapper-loading' );
			},
		} );
	} );
}( jQuery, window ) );
