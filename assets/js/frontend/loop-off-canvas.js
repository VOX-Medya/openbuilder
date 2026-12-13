/**
 * OpenBuilder: off-canvas widget.
 *
 * Opens, closes or toggles the panel from "off_canvas:*" link actions (the
 * Off-Canvas dynamic tag), plays the entrance and exit animations, and closes
 * on overlay click or Escape unless the widget turns that off.
 */
( function ( $, window, document ) {
	'use strict';

	var EVENT = 'openbuilder/off-canvas/action';
	var FOCUSABLE = 'a[href], area[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), iframe, [tabindex]:not([tabindex="-1"]), [contenteditable="true"]';
	var actionsAdded = false;

	/**
	 * Registers the link actions once; each widget listens for the event.
	 */
	function addActions() {
		var urlActions = window.elementorFrontend.utils && window.elementorFrontend.utils.urlActions;
		if ( actionsAdded || ! urlActions ) {
			return;
		}
		actionsAdded = true;
		[ 'open', 'close', 'toggle' ].forEach( function ( mode ) {
			urlActions.addAction( 'off_canvas:' + mode, function ( settings ) {
				settings = settings || {};
				$( window ).trigger( EVENT, [ mode, String( settings.id || '' ) ] );
			} );
		} );
	}

	window.openBuilderFrontend.addHandler( 'off-canvas', function () {
		return window.elementorModules.frontend.handlers.Base.extend( {
			isOpen: false,

			getDefaultSettings: function () {
				return {
					selectors: {
						wrapper: '.e-off-canvas',
						overlay: '.e-off-canvas__overlay',
						main: '.e-off-canvas__main',
						content: '.e-off-canvas__content',
					},
					classes: {
						noScroll: 'e-off-canvas__no-scroll',
						before: 'e-element-before-off-canvas',
					},
				};
			},

			getDefaultElements: function () {
				var s = this.getSettings( 'selectors' );
				var $wrapper = this.$element.find( s.wrapper ).first();
				return {
					$wrapper: $wrapper,
					$overlay: $wrapper.children( s.overlay ),
					$main: $wrapper.children( s.main ),
					$content: $wrapper.children( s.main ).children( s.content ),
				};
			},

			onInit: function () {
				window.elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
				addActions();

				if ( ! window.elementorFrontend.isEditMode() ) {
					this.$element.prev( '.elementor-element' ).addClass( this.getSettings( 'classes.before' ) );
				}
			},

			bindEvents: function () {
				var self = this;

				this.onAction = function ( event, mode, id ) {
					if ( ! id || 'off-canvas-' + id !== self.elements.$wrapper.attr( 'id' ) ) {
						return;
					}
					if ( 'toggle' === mode ) {
						mode = self.isOpen ? 'close' : 'open';
					}
					if ( 'open' === mode ) {
						self.open();
					} else if ( 'close' === mode ) {
						self.close();
					}
				};
				$( window ).on( EVENT, this.onAction );

				this.elements.$overlay.on( 'click.obOffCanvas', function () {
					if ( 'yes' !== self.getElementSettings( 'is_not_close_on_overlay' ) ) {
						self.close();
					}
				} );

				this.onKeydown = function ( event ) {
					if ( ! self.isOpen ) {
						return;
					}
					if ( 'Escape' === event.key && 'yes' !== self.getElementSettings( 'is_not_close_on_esc_overlay' ) ) {
						self.close();
					} else if ( 'Tab' === event.key ) {
						self.trapFocus( event );
					}
				};
				$( document ).on( 'keydown', this.onKeydown );
			},

			unbindEvents: function () {
				$( window ).off( EVENT, this.onAction );
				$( document ).off( 'keydown', this.onKeydown );
				this.elements.$overlay.off( '.obOffCanvas' );
			},

			animation: function ( key ) {
				var value = window.elementorFrontend.utils.controls.getResponsiveControlValue( this.getElementSettings(), key );
				return value || '';
			},

			setMainClasses: function ( classes ) {
				this.elements.$main.attr( 'class', ( 'e-off-canvas__main ' + classes ).trim() );
			},

			/**
			 * Runs the handlers of child elements the first time the panel opens.
			 */
			runChildHandlers: function () {
				var $wrapper = this.elements.$wrapper;
				var handler = window.elementorFrontend.elementsHandler;

				if ( 'true' !== $wrapper.attr( 'data-delay-child-handlers' ) ) {
					return;
				}
				$wrapper.removeAttr( 'data-delay-child-handlers' );
				if ( handler && handler.runReadyTrigger ) {
					$wrapper.find( '.elementor-element' ).each( function () {
						handler.runReadyTrigger( this );
					} );
				}
			},

			open: function () {
				var entrance = this.animation( 'entrance_animation' );
				var $wrapper = this.elements.$wrapper;

				if ( this.isOpen ) {
					return;
				}

				this.isOpen = true;
				this.lastFocus = document.activeElement;
				clearTimeout( this.closeTimer );

				$wrapper.removeAttr( 'inert' ).attr( 'aria-hidden', 'false' );
				this.setMainClasses( 'animated ' + ( entrance || 'none' ) );

				if ( 'yes' === this.getElementSettings( 'prevent_scroll' ) && ! window.elementorFrontend.isEditMode() ) {
					$( document.body ).addClass( this.getSettings( 'classes.noScroll' ) );
				}

				this.runChildHandlers();
				this.focusFirst();
				$wrapper.trigger( 'openbuilder/off-canvas/opened' );
			},

			close: function () {
				var self = this;
				var exit = this.animation( 'exit_animation' );
				var $wrapper = this.elements.$wrapper;

				if ( ! this.isOpen ) {
					return;
				}

				this.isOpen = false;
				this.setMainClasses( 'animated reversed ' + ( exit || 'none' ) );
				$( document.body ).removeClass( this.getSettings( 'classes.noScroll' ) );

				this.closeTimer = setTimeout( function () {
					$wrapper.attr( { 'aria-hidden': 'true', inert: '' } );
					self.setMainClasses( '' );
				}, exit ? this.duration() : 0 );

				if ( this.lastFocus && this.lastFocus.focus ) {
					this.lastFocus.focus();
				}
				$wrapper.trigger( 'openbuilder/off-canvas/closed' );
			},

			/**
			 * Exit animation length in milliseconds.
			 *
			 * @return {number}
			 */
			duration: function () {
				var value = window.getComputedStyle( this.elements.$main[ 0 ] ).animationDuration || '';
				var ms = parseFloat( value ) * ( /ms$/.test( value ) ? 1 : 1000 );
				return isNaN( ms ) ? 0 : ms;
			},

			focusables: function () {
				return this.elements.$content.find( FOCUSABLE ).filter( ':visible' );
			},

			focusFirst: function () {
				var $items = this.focusables();
				var target = $items.length ? $items[ 0 ] : this.elements.$content[ 0 ];
				if ( target ) {
					if ( ! $items.length ) {
						this.elements.$content.attr( 'tabindex', '-1' );
					}
					target.focus( { preventScroll: true } );
				}
			},

			trapFocus: function ( event ) {
				var $items = this.focusables();
				var first = $items[ 0 ];
				var last = $items[ $items.length - 1 ];

				if ( ! $items.length ) {
					event.preventDefault();
					return;
				}
				if ( event.shiftKey && document.activeElement === first ) {
					event.preventDefault();
					last.focus();
				} else if ( ! event.shiftKey && document.activeElement === last ) {
					event.preventDefault();
					first.focus();
				}
			},

			onDestroy: function () {
				$( document.body ).removeClass( this.getSettings( 'classes.noScroll' ) );
				window.elementorModules.frontend.handlers.Base.prototype.onDestroy.apply( this, arguments );
			},
		} );
	} );
}( jQuery, window, document ) );
