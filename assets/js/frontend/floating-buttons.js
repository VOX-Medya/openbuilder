/**
 * OpenBuilder: floating contact buttons and floating bars (variants).
 *
 * Opens and closes the contact box, plays the entrance animations, fills in
 * the message time, counts link clicks (Elementor's click tracking), runs
 * the ticker's pause/play and close controls and copies coupon codes.
 */
( function ( $, window ) {
	'use strict';

	var clicks = [];
	var clickTimer = null;

	function sendClicks() {
		var config = window.elementorFrontend && elementorFrontend.config;
		var data;

		clickTimer = null;
		if ( ! clicks.length || ! config || ! config.urls || ! config.nonces || ! config.nonces.floatingButtonsClickTracking ) {
			return;
		}
		data = new FormData();
		data.append( 'action', 'elementor_send_clicks' );
		data.append( '_nonce', config.nonces.floatingButtonsClickTracking );
		clicks.forEach( function ( id ) {
			data.append( 'clicks[]', id );
		} );
		clicks = [];
		fetch( config.urls.ajaxurl, { method: 'POST', body: data, keepalive: true } );
	}

	function trackClick( id ) {
		if ( ! id ) {
			return;
		}
		clicks.push( id );
		if ( ! clickTimer ) {
			clickTimer = setTimeout( sendClicks, 1000 );
		}
	}

	function animationClass( name ) {
		return name && 'none' !== name ? name : '';
	}

	var ContactButtons = function () {
		return elementorModules.frontend.handlers.Base.extend( {
			getDefaultElements: function () {
				var $main = this.$element.find( '.e-contact-buttons' );
				return {
					$main: $main,
					$wrapper: $main.find( '.e-contact-buttons__content-wrapper' ),
					$content: $main.find( '.e-contact-buttons__content' ),
					$chatButton: $main.find( '.e-contact-buttons__chat-button' ),
					$toggle: $main.find( 'button.e-contact-buttons__chat-button' ),
					$close: $main.find( '.e-contact-buttons__close-button' ),
					$time: $main.find( '.e-contact-buttons__message-bubble-time' ),
				};
			},

			onInit: function () {
				elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
				this.elements.$toggle.attr( 'aria-expanded', 'false' );
				this.elements.$close.filter( '[aria-expanded]' ).attr( 'aria-expanded', 'false' );
				this.fillTime();
				this.showChatButton();
			},

			bindEvents: function () {
				var self = this;

				this.elements.$toggle.on( 'click', function () {
					self.toggle();
				} );
				this.elements.$close.on( 'click', function () {
					self.close();
				} );
				this.elements.$main.on( 'click', 'a', function () {
					trackClick( self.elements.$main.attr( 'data-document-id' ) );
				} );
				$( document ).on( 'keyup.obContact' + this.getID(), function ( event ) {
					if ( 'Escape' === event.key && self.isOpen() ) {
						self.close();
					}
				} );
			},

			unbindEvents: function () {
				$( document ).off( 'keyup.obContact' + this.getID() );
			},

			fillTime: function () {
				this.elements.$time.each( function () {
					var now = new Date();
					var format = $( this ).attr( 'data-time-format' );
					var hours = now.getHours();
					var minutes = ( '0' + now.getMinutes() ).slice( -2 );
					var text;

					if ( '24h' === format ) {
						text = hours + ':' + minutes;
					} else {
						text = ( hours % 12 || 12 ) + ':' + minutes + ' ' + ( hours >= 12 ? 'PM' : 'AM' );
					}
					$( this ).text( text );
				} );
			},

			showChatButton: function () {
				var settings = this.getElementSettings();
				var animation = animationClass( settings.style_chat_button_animation );
				var delay = parseInt( settings.style_chat_button_animation_delay, 10 ) || 0;
				var $button = this.elements.$chatButton;

				if ( ! animation ) {
					$button.addClass( 'visible' );
					return;
				}
				setTimeout( function () {
					$button.addClass( 'visible animated ' + animation );
				}, delay * 1000 );
			},

			isOpen: function () {
				return ! this.elements.$wrapper.hasClass( 'hidden' );
			},

			toggle: function () {
				if ( this.isOpen() ) {
					this.close();
				} else {
					this.open();
				}
			},

			open: function () {
				var settings = this.getElementSettings();
				var entrance = animationClass( settings.style_chat_box_entrance_animation );
				var exit = animationClass( settings.style_chat_box_exit_animation );

				this.elements.$wrapper.removeClass( 'hidden animated-wrapper' ).attr( 'aria-hidden', 'false' );
				this.elements.$content.addClass( 'visible' );
				if ( exit ) {
					this.elements.$content.removeClass( 'animated ' + exit );
				}
				if ( entrance ) {
					this.elements.$content.addClass( 'animated ' + entrance );
				}
				this.elements.$toggle.attr( 'aria-expanded', 'true' );
				this.elements.$close.filter( '[aria-expanded]' ).attr( 'aria-expanded', 'true' );
				this.elements.$wrapper.find( 'a, button' ).first().trigger( 'focus' );
			},

			close: function () {
				var self = this;
				var settings = this.getElementSettings();
				var entrance = animationClass( settings.style_chat_box_entrance_animation );
				var exit = animationClass( settings.style_chat_box_exit_animation );
				var finish = function () {
					self.elements.$wrapper.addClass( 'hidden' ).attr( 'aria-hidden', 'true' );
					self.elements.$content.removeClass( 'visible animated ' + exit );
				};

				this.elements.$toggle.attr( 'aria-expanded', 'false' );
				this.elements.$close.filter( '[aria-expanded]' ).attr( 'aria-expanded', 'false' );
				if ( entrance ) {
					this.elements.$content.removeClass( 'animated ' + entrance );
				}
				if ( exit ) {
					this.elements.$content.addClass( 'animated ' + exit );
					setTimeout( finish, 1000 );
				} else {
					finish();
				}
				this.elements.$toggle.trigger( 'focus' );
			},
		} );
	};

	var FloatingBars = function () {
		return elementorModules.frontend.handlers.Base.extend( {
			getDefaultElements: function () {
				var $main = this.$element.find( '.e-floating-bars' );

				return {
					$main: $main,
					$close: $main.find( '.e-floating-bars__close-button' ),
					$pause: $main.find( '.e-floating-bars__pause-button' ),
					$play: $main.find( '.e-floating-bars__play-button' ),
					$headlines: $main.find( '.e-floating-bars__headlines' ),
					$inner: $main.find( '.e-floating-bars__headlines-inner' ).first(),
					$headline: $main.find( '.e-floating-bars__headline' ),
					$overlay: $main.find( '.e-floating-bars__overlay' ),
					$coupon: $main.find( '.e-floating-bars__coupon-button' ),
					$code: $main.find( '.e-floating-bars__coupon-code' ),
					$success: $main.find( '.e-floating-bars__coupon-success' ),
				};
			},

			getResponsiveSetting: function ( name ) {
				return elementorFrontend.utils.controls.getResponsiveControlValue(
					this.getElementSettings(), name, '', elementorFrontend.getCurrentDeviceMode()
				);
			},

			isCouponBar: function () {
				return this.elements.$main.hasClass( 'e-floating-bars-var-3' ) || 'floating-bars-var-3.default' === this.$element.attr( 'data-widget_type' );
			},

			isStickyTop: function () {
				return this.elements.$main.hasClass( 'is-sticky' ) && this.elements.$main.hasClass( 'has-vertical-position-top' );
			},

			isStickyBottom: function () {
				return this.elements.$main.hasClass( 'is-sticky' ) && this.elements.$main.hasClass( 'has-vertical-position-bottom' );
			},

			hasStickyElements: function () {
				return !! document.querySelector( '.elementor-sticky' );
			},

			maybeMoveToTop: function () {
				var $document = this.$element.closest( '.elementor' );
				var $admin = $( '#wpadminbar' );

				if ( elementorFrontend.isEditMode() ) {
					this.elements.$main.addClass( 'is-sticky' );
					return;
				}
				if ( this.elements.$main.hasClass( 'has-vertical-position-top' ) && ! this.elements.$main.hasClass( 'is-sticky' ) ) {
					if ( $admin.length ) {
						$document.insertAfter( $admin );
					} else {
						$document.prependTo( document.body );
					}
				}
			},

			bindEvents: function () {
				var self = this;
				var namespace = '.obFloatingBars' + this.getID();

				this.eventNamespace = namespace;
				this.elements.$close.on( 'click' + namespace, this.closeFloatingBar.bind( this ) );
				this.elements.$pause.on( 'click' + namespace, this.pauseCarousel.bind( this ) );
				this.elements.$play.on( 'click' + namespace, this.playCarousel.bind( this ) );
				this.elements.$coupon.on( 'click' + namespace, this.handleCouponButtonClick.bind( this ) );
				this.elements.$coupon.on( 'animationend' + namespace, this.handleAnimationEnd.bind( this ) );
				if ( this.isCouponBar() ) {
					$( window ).on( 'keyup' + namespace, this.onDocumentKeyup.bind( this ) );
				}
				if ( this.hasStickyElements() ) {
					$( window ).on( 'resize' + namespace, this.handleStickyElements.bind( this ) );
				}
				this.elements.$main.on( 'click' + namespace, 'a', function () {
					trackClick( self.elements.$main.attr( 'data-document-id' ) );
				} );
			},

			unbindEvents: function () {
				$( window ).off( this.eventNamespace );
				$( document ).off( this.eventNamespace );
				this.elements.$main.add( this.elements.$main.find( '*' ) ).off( this.eventNamespace );
				clearTimeout( this.entranceTimer );
				clearTimeout( this.couponTimer );
			},

			handleWPAdminBar: function () {
				var $admin = elementorFrontend.elements.$wpAdminBar;

				if ( $admin.length ) {
					this.elements.$main[ 0 ].style.top = $admin.height() + 'px';
				}
			},

			applyBodyPadding: function () {
				document.body.style.paddingTop = this.elements.$main[ 0 ].offsetHeight + 'px';
			},

			removeBodyPadding: function () {
				document.body.style.paddingTop = '0';
			},

			handleStickyElements: function () {
				var self = this;
				var height = this.elements.$main[ 0 ].offsetHeight;
				var $admin = elementorFrontend.elements.$wpAdminBar;
				var $sticky = $( '.elementor-sticky:not(.elementor-sticky__spacer)' );

				if ( ! $sticky.length ) {
					return;
				}
				$sticky.each( function () {
					var settings = JSON.parse( this.getAttribute( 'data-settings' ) );
					var position = settings && settings.sticky;
					var top = '0px' === this.style.top || 'top' === position;
					var bottom = '0px' === this.style.bottom || 'bottom' === position;

					if ( self.isStickyTop() && top ) {
						this.style.top = height + ( $admin.length ? $admin.height() : 0 ) + 'px';
					} else if ( self.isStickyBottom() && bottom ) {
						this.style.bottom = height + 'px';
					}
					if ( elementorFrontend.isEditMode() ) {
						if ( top ) {
							this.style.top = ( self.isStickyTop() ? height : 0 ) + 'px';
						} else if ( bottom ) {
							this.style.bottom = ( self.isStickyBottom() ? height : 0 ) + 'px';
						}
					}
				} );
				$( '.elementor-sticky__spacer' ).each( function () {
					var settings = JSON.parse( this.getAttribute( 'data-settings' ) );
					var top = '0px' === this.style.top || ( settings && 'top' === settings.sticky );

					if ( self.isStickyTop() && top ) {
						this.style.marginBottom = height + 'px';
					}
				} );
			},

			closeFloatingBar: function () {
				if ( elementorFrontend.isEditMode() ) {
					return;
				}
				this.elements.$main.addClass( 'is-hidden' );
				if ( this.hasStickyElements() ) {
					this.handleStickyElements();
				} else if ( this.isStickyTop() ) {
					this.removeBodyPadding();
				}
			},

			focusOnLoad: function () {
				this.elements.$main.attr( 'tabindex', '0' );
				this.elements.$main[ 0 ].focus( { focusVisible: true } );
			},

			pauseCarousel: function () {
				this.elements.$headlines.addClass( 'is-paused' );
				if ( this.elements.$play.length && this.elements.$pause.length ) {
					this.elements.$play.attr( 'aria-hidden', 'false' );
					this.elements.$pause.attr( 'aria-hidden', 'true' );
				}
			},

			playCarousel: function () {
				this.elements.$headlines.removeClass( 'is-paused' );
				if ( this.elements.$play.length && this.elements.$pause.length ) {
					this.elements.$pause.attr( 'aria-hidden', 'false' );
					this.elements.$play.attr( 'aria-hidden', 'true' );
				}
			},

			cloneScrollerContent: function () {
				this.elements.$inner.children().each( function () {
					$( this ).clone().attr( 'aria-hidden', 'true' ).addClass( 'e-floating-bars__headline--clone' ).appendTo( this.parentNode );
				} );
			},

			cloneHeadlinesToFillContainer: function () {
				var inner = this.elements.$inner[ 0 ];
				var width = inner.offsetWidth;
				var containerWidth = this.elements.$headlines[ 0 ].offsetWidth;
				var previousWidth;

				while ( width < containerWidth ) {
					previousWidth = width;
					this.cloneScrollerContent();
					width = inner.offsetWidth;
					// Hidden or empty tickers cannot grow to fill the container.
					if ( width <= previousWidth ) {
						break;
					}
				}
			},

			cloneHeadlinesInner: function () {
				var clone = this.elements.$inner[ 0 ].cloneNode( true );

				clone.classList.add( 'e-floating-bars__headlines-inner--clone' );
				clone.setAttribute( 'aria-hidden', 'true' );
				this.elements.$headlines[ 0 ].insertBefore( clone, this.elements.$overlay[ 0 ] || null );
			},

			handleBrowserScrollAnimation: function () {
				var self = this;

				$( document ).off( 'scroll' + this.eventNamespace ).on( 'scroll' + this.eventNamespace, function () {
					var inner = self.elements.$inner[ 0 ];
					var last = inner.lastElementChild;
					var rtl = elementorFrontend.config.is_rtl;
					var edge;
					var bounds;

					inner.style.transform = 'translateX(' + ( rtl ? '' : '-' ) + window.scrollY + 'px)';
					if ( ! last || ! last.lastElementChild ) {
						return;
					}
					edge = last.lastElementChild.getBoundingClientRect();
					bounds = self.elements.$headlines[ 0 ].getBoundingClientRect();
					if ( rtl ? edge.left >= bounds.left : edge.right <= bounds.right ) {
						self.cloneScrollerContent();
					}
				} );
			},

			handleTickerClick: function ( event ) {
				var href = event.currentTarget.getAttribute( 'href' );
				var target = event.currentTarget.getAttribute( 'target' );

				event.preventDefault();
				// The reference never sets an is-playing class; a tap follows the link, except in the editor preview.
				if ( elementorFrontend.isEditMode() ) {
					this.playCarousel();
					return;
				}
				if ( target ) {
					window.open( href, target );
				} else if ( href ) {
					window.location.href = href;
				}
				this.playCarousel();
			},

			handleClickOutside: function () {
				var self = this;

				$( document ).off( 'click' + this.eventNamespace ).on( 'click' + this.eventNamespace, function ( event ) {
					if ( ! self.elements.$main[ 0 ].contains( event.target ) ) {
						self.playCarousel();
					}
				} );
			},

			initScrollingAnimation: function () {
				var device = elementorFrontend.getCurrentDeviceMode();

				if ( 'autoplay' === this.getResponsiveSetting( 'style_ticker_animation_type' ) ) {
					this.cloneHeadlinesInner();
					this.elements.$headlines.attr( 'data-animated', 'true' );
					this.playCarousel();
					if ( 'mobile' === device || 'mobile_extra' === device ) {
						this.elements.$headline.off( 'click' + this.eventNamespace ).on( 'click' + this.eventNamespace, this.handleTickerClick.bind( this ) );
						this.handleClickOutside();
					}
				} else {
					this.handleBrowserScrollAnimation();
				}
			},

			initEntranceAnimation: function () {
				var self = this;
				var animation = this.getResponsiveSetting( 'style_coupon_animation' );
				var delay = ( this.getResponsiveSetting( 'style_coupon_animation_delay' ) || 0 ) + 500;

				this.elements.$coupon.addClass( 'animated' ).addClass( animation );
				this.entranceTimer = setTimeout( function () {
					self.elements.$coupon.removeClass( 'has-entrance-animation' );
				}, delay );
			},

			removeEntranceAnimationClasses: function () {
				this.elements.$coupon.removeClass( 'animated' ).removeClass( this.getResponsiveSetting( 'style_coupon_animation' ) ).addClass( 'visible' );
			},

			handleAnimationEnd: function () {
				this.removeEntranceAnimationClasses();
				this.focusOnLoad();
			},

			onDocumentKeyup: function ( event ) {
				if ( 27 === event.keyCode && this.elements.$main[ 0 ].contains( document.activeElement ) ) {
					this.closeFloatingBar();
				}
			},

			getDuration: function ( duration ) {
				var seconds = 's' === duration.unit;
				var size = '' !== duration.size ? duration.size : ( seconds ? '1.5' : '1500' );

				return seconds ? size * 1000 : size;
			},

			handleCouponButtonClick: function ( event ) {
				var self = this;
				var main = this.elements.$main[ 0 ];
				var bounds = event.currentTarget.getBoundingClientRect();
				var duration = this.getDuration( this.getResponsiveSetting( 'style_coupon_success_message_duration' ) );

				main.style.setProperty( '--e-floating-bars-coupon-width', bounds.width + 'px' );
				main.style.setProperty( '--e-floating-bars-coupon-height', bounds.height + 'px' );
				if ( ! navigator.clipboard ) {
					throw new Error( 'Clipboard access requires a secure connection.' );
				}
				navigator.clipboard.writeText( this.elements.$code[ 0 ].innerText );
				this.elements.$code.addClass( 'is-hidden' );
				this.elements.$success.removeClass( 'is-hidden' );
				this.couponTimer = setTimeout( function () {
					self.elements.$code.removeClass( 'is-hidden' );
					self.elements.$success.addClass( 'is-hidden' );
					main.style.setProperty( '--e-floating-bars-coupon-width', 'initial' );
					main.style.setProperty( '--e-floating-bars-coupon-height', 'initial' );
				}, duration );
			},

			initDefaultState: function () {
				if ( this.isStickyTop() ) {
					this.handleWPAdminBar();
				}
				if ( this.hasStickyElements() ) {
					this.handleStickyElements();
				} else if ( this.isStickyTop() ) {
					this.applyBodyPadding();
				}
				if ( ! elementorFrontend.isEditMode() && ( ! this.isCouponBar() || ! this.elements.$coupon.hasClass( 'has-entrance-animation' ) ) ) {
					this.focusOnLoad();
				}
				if ( ! this.isCouponBar() && this.elements.$inner.length ) {
					this.cloneHeadlinesToFillContainer();
					if ( ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
						this.initScrollingAnimation();
					}
				}
			},

			onElementChange: function ( property ) {
				var controls = [
					'style_headline_text_typography_font_size',
					'style_headlines_icon_size',
					'style_floating_bar_padding',
					'style_floating_bar_controls_size',
					'style_floating_bar_element_spacing',
				];

				if ( ! this.isCouponBar() && -1 !== controls.indexOf( property ) ) {
					this.initDefaultState();
				}
			},

			setupInnerContainer: function () {
				this.elements.$main.closest( '.e-con-inner' ).addClass( 'e-con-inner--floating-bars' );
				this.elements.$main.closest( '.e-con' ).addClass( 'e-con--floating-bars' );
			},

			onInit: function () {
				elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
				this.maybeMoveToTop();
				if ( this.isCouponBar() && this.elements.$coupon.hasClass( 'has-entrance-animation' ) ) {
					this.initEntranceAnimation();
				}
				this.initDefaultState();
				this.setupInnerContainer();
			},
		} );
	};

	[ 1, 3, 4, 5, 6, 7, 8, 9, 10 ].forEach( function ( number ) {
		openBuilderFrontend.addHandler( 'contact-buttons-var-' + number, ContactButtons );
	} );
	[ 2, 3 ].forEach( function ( number ) {
		openBuilderFrontend.addHandler( 'floating-bars-var-' + number, FloatingBars );
	} );
}( jQuery, window ) );
