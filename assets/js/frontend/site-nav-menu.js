/**
 * Menu widget: SmartMenus submenus, the mobile toggle, the full width
 * dropdown and active states for in-page anchor links.
 */
( function ( $ ) {
	'use strict';

	window.openBuilderFrontend.addHandler( 'nav-menu', function () {
		return window.elementorModules.frontend.handlers.Base.extend( {
			getDefaultSettings: function () {
				return {
					selectors: {
						menu: '.elementor-nav-menu',
						anchorLinks: '.elementor-nav-menu--main .elementor-item-anchor',
						dropdown: '.elementor-nav-menu__container.elementor-nav-menu--dropdown',
						toggle: '.elementor-menu-toggle',
					},
				};
			},

			getDefaultElements: function () {
				var s = this.getSettings( 'selectors' );
				return {
					$menu: this.$element.find( s.menu ),
					$anchorLinks: this.$element.find( s.anchorLinks ),
					$dropdown: this.$element.find( s.dropdown ),
					$dropdownLinks: this.$element.find( s.dropdown ).find( 'a' ),
					$toggle: this.$element.find( s.toggle ),
				};
			},

			bindEvents: function () {
				var self = this;

				if ( ! this.elements.$menu.length ) {
					return;
				}

				this.elements.$toggle.on( 'click', function () {
					self.setOpen();
				} ).on( 'keydown', function ( event ) {
					if ( 'Enter' === event.key || ' ' === event.key ) {
						event.preventDefault();
						self.setOpen();
					}
				} );

				// Picking an in-page anchor in the mobile dropdown closes it.
				this.elements.$dropdown.on( 'click', 'a[href*="#"]', function () {
					self.setOpen( false );
				} );

				this.$element.on( 'keyup', function ( event ) {
					if ( 'Escape' === event.key && self.isOpen() ) {
						self.setOpen( false );
						self.elements.$toggle.trigger( 'focus' );
					}
				} );

				this.onResize = this.stretchDropdown.bind( this );
				window.elementorFrontend.elements.$window.on( 'resize', this.onResize );
			},

			unbindEvents: function () {
				this.elements.$toggle.off( 'click keydown' );
				this.elements.$dropdown.off( 'click' );
				this.$element.off( 'keyup' );
				if ( this.onResize ) {
					window.elementorFrontend.elements.$window.off( 'resize', this.onResize );
				}
			},

			isOpen: function () {
				return this.elements.$toggle.hasClass( 'elementor-active' );
			},

			setOpen: function ( open ) {
				if ( 'boolean' !== typeof open ) {
					open = ! this.isOpen();
				}

				this.elements.$toggle.attr( 'aria-expanded', open ? 'true' : 'false' ).toggleClass( 'elementor-active', open );
				this.elements.$dropdown.attr( 'aria-hidden', open ? 'false' : 'true' );
				this.elements.$dropdownLinks.attr( 'tabindex', open ? '0' : '-1' );

				if ( open ) {
					this.stretchDropdown();
				}
			},

			stretchDropdown: function () {
				var $dropdown = this.elements.$dropdown;

				if ( ! this.getElementSettings( 'full_width' ) ) {
					if ( this.stretcher ) {
						this.stretcher.reset();
					}
					$dropdown.css( 'top', '' );
					return;
				}

				if ( ! this.stretcher ) {
					this.stretcher = new window.elementorModules.frontend.tools.StretchElement( {
						element: $dropdown,
						selectors: { container: this.getStretchContainer() },
					} );
				}

				this.stretcher.stretch();
				$dropdown.css( 'top', this.elements.$toggle.outerHeight() );
			},

			getStretchContainer: function () {
				var selector = window.elementorFrontend.getKitSettings( 'stretched_section_container' );
				var $container = selector ? $( selector ) : $();
				return $container.length ? $container : window.elementorFrontend.elements.$window;
			},

			startSmartMenus: function () {
				var $menu = this.elements.$menu;
				var rtl = window.elementorFrontend.config.is_rtl;

				if ( ! $.fn.smartmenus || ! $menu.length ) {
					return;
				}

				// The indicators are printed by the server, so SmartMenus adds none.
				$menu.smartmenus( {
					subIndicators: false,
					subMenusMaxWidth: '1000px',
					rightToLeftSubMenus: !! rtl,
				} );

				// Keyboard users can open a submenu with the arrow keys.
				$menu.on( 'keydown.obNavMenu', 'a.has-submenu', function ( event ) {
					var $sub = $( this ).next( 'ul' );
					if ( 'ArrowDown' === event.key && $sub.length ) {
						event.preventDefault();
						$menu.smartmenus( 'itemActivate', $( this ) );
						$sub.find( 'a' ).first().trigger( 'focus' );
					}
				} );
			},

			watchAnchors: function () {
				var self = this;

				if ( ! window.elementorFrontend.waypoint ) {
					return;
				}

				this.elements.$anchorLinks.each( function () {
					var link = this;
					var hash = link.hash;
					var $target;

					if ( ! hash || link.pathname.replace( /\/$/, '' ) !== window.location.pathname.replace( /\/$/, '' ) ) {
						return;
					}

					try {
						$target = $( decodeURIComponent( hash ) );
					} catch ( e ) {
						return;
					}

					if ( ! $target.length || $target.hasClass( 'elementor-menu-anchor' ) ) {
						return;
					}

					var toggleActive = function ( direction, entering ) {
						var active = 'down' === direction ? entering : ! entering;
						self.elements.$anchorLinks.removeClass( 'elementor-item-active' );
						$( link ).toggleClass( 'elementor-item-active', active );
					};

					window.elementorFrontend.waypoint( $target, function ( direction ) {
						toggleActive( direction, true );
					}, { offset: '50%', triggerOnce: false } );

					window.elementorFrontend.waypoint( $target, function ( direction ) {
						toggleActive( direction, false );
					}, {
						offset: function () {
							return -this.element.clientHeight / 2;
						},
						triggerOnce: false,
					} );
				} );
			},

			onInit: function () {
				window.elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );

				if ( ! this.elements.$menu.length ) {
					return;
				}

				this.startSmartMenus();
				this.watchAnchors();
				this.stretchDropdown();
			},

			onElementChange: function ( setting ) {
				if ( 'full_width' === setting ) {
					this.stretchDropdown();
				}
			},

			onDestroy: function () {
				if ( $.fn.smartmenus && this.elements.$menu.data( 'smartmenus' ) ) {
					this.elements.$menu.off( 'keydown.obNavMenu' ).smartmenus( 'destroy' );
				}
				window.elementorModules.frontend.handlers.Base.prototype.onDestroy.apply( this, arguments );
			},
		} );
	} );
}( jQuery ) );
