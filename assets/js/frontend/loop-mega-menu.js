/**
 * OpenBuilder: mega menu widget.
 *
 * Switches between the horizontal and dropdown layouts at the chosen
 * breakpoint, opens item content on hover or click, stretches full width
 * content across the page and handles the keyboard.
 */
( function ( $, window, document ) {
	'use strict';

	window.openBuilderFrontend.addHandler( 'mega-menu', function () {
		return window.elementorModules.frontend.handlers.Base.extend( {
			getDefaultSettings: function () {
				return {
					selectors: {
						menu: '.e-n-menu',
						toggle: '.e-n-menu-toggle',
						wrapper: '.e-n-menu-wrapper',
						heading: '.e-n-menu-heading',
						item: '.e-n-menu-item',
						title: '.e-n-menu-title',
						titleLink: '.e-n-menu-title-container',
						dropdownButton: '.e-n-menu-dropdown-icon',
						content: '.e-n-menu-content',
					},
					classes: {
						active: 'e-active',
						scroll: 'e-scroll',
						scrollActive: 'e-scroll-active',
					},
				};
			},

			getDefaultElements: function () {
				var s = this.getSettings( 'selectors' );
				var $menu = this.$element.find( s.menu ).first();
				var $heading = $menu.find( s.heading ).first();
				return {
					$menu: $menu,
					$toggle: $menu.children( s.toggle ),
					$wrapper: $menu.children( s.wrapper ),
					$heading: $heading,
					$items: $heading.children( s.item ),
				};
			},

			isDropdownLayout: function () {
				var settings = this.getElementSettings();
				var selector = settings.breakpoint_selector;
				var breakpoints = window.elementorFrontend.config.responsive.activeBreakpoints;

				if ( 'dropdown' === settings.item_layout ) {
					return true;
				}
				if ( ! selector || 'none' === selector || ! breakpoints[ selector ] ) {
					return false;
				}
				return window.innerWidth <= breakpoints[ selector ].value;
			},

			setLayout: function () {
				var layout = this.isDropdownLayout() ? 'dropdown' : 'horizontal';
				if ( this.elements.$menu.attr( 'data-layout' ) !== layout ) {
					this.closeAll();
					this.setMenuOpen( false );
				}
				this.elements.$menu.attr( 'data-layout', layout );
				this.stretch();
				this.updateScroll();
			},

			/**
			 * Full width content spans the page: offsets measured from the menu box.
			 */
			stretch: function () {
				var menu = this.elements.$menu[ 0 ];
				var isFull = 'full_width' === this.getElementSettings( 'content_width' ) || 'dropdown' === this.elements.$menu.attr( 'data-layout' );

				if ( ! menu ) {
					return;
				}
				if ( ! isFull ) {
					menu.style.removeProperty( '--stretch-width' );
					menu.style.removeProperty( '--stretch-left' );
					menu.style.removeProperty( '--stretch-right' );
					return;
				}

				var rect = menu.getBoundingClientRect();
				var pageWidth = document.documentElement.clientWidth;
				var isRtl = window.elementorFrontend.config.is_rtl;

				menu.style.setProperty( '--stretch-width', pageWidth + 'px' );
				if ( isRtl ) {
					menu.style.setProperty( '--stretch-right', -( pageWidth - rect.right ) + 'px' );
					menu.style.setProperty( '--stretch-left', 'initial' );
				} else {
					menu.style.setProperty( '--stretch-left', -rect.left + 'px' );
					menu.style.setProperty( '--stretch-right', 'initial' );
				}
			},

			updateScroll: function () {
				var classes = this.getSettings( 'classes' );
				var heading = this.elements.$heading[ 0 ];
				var value = window.elementorFrontend.utils.controls.getResponsiveControlValue( this.getElementSettings(), 'horizontal_scroll' );
				var enabled = 'enable' === value && 'horizontal' === this.elements.$menu.attr( 'data-layout' );

				if ( ! heading ) {
					return;
				}
				this.elements.$heading.toggleClass( classes.scroll, enabled && heading.scrollWidth > heading.clientWidth );
			},

			itemParts: function ( $item ) {
				var s = this.getSettings( 'selectors' );
				var $content = $item.children( s.content );
				return {
					$title: $item.children( s.title ),
					$button: $item.children( s.title ).find( s.dropdownButton ).first(),
					$content: $content,
					$child: $content.children( '.e-con' ).first(),
				};
			},

			isOpenItem: function ( $item ) {
				return this.itemParts( $item ).$content.hasClass( this.getSettings( 'classes.active' ) );
			},

			openItem: function ( $item ) {
				var parts = this.itemParts( $item );
				var active = this.getSettings( 'classes.active' );
				var animation = this.getElementSettings( 'open_animation' );

				if ( ! parts.$content.length || ! parts.$child.length ) {
					return;
				}

				this.closeAll( $item );
				parts.$content.addClass( active );
				parts.$child.addClass( active );
				parts.$button.attr( 'aria-expanded', 'true' );

				if ( animation && 'none' !== animation ) {
					parts.$child.removeClass( 'animated ' + animation );
					// Restart the animation on every open.
					void parts.$child[ 0 ].offsetWidth;
					parts.$child.addClass( 'animated ' + animation );
				}

				this.stretch();
				this.runChildHandlers( parts.$child );
				$( window ).trigger( 'elementor/mega-menu/dropdown-open' );
			},

			closeItem: function ( $item ) {
				var parts = this.itemParts( $item );
				var active = this.getSettings( 'classes.active' );
				var animation = this.getElementSettings( 'open_animation' );

				parts.$content.removeClass( active );
				parts.$child.removeClass( active + ( animation ? ' animated ' + animation : '' ) );
				parts.$button.attr( 'aria-expanded', 'false' );
			},

			closeAll: function ( $except ) {
				var self = this;
				this.elements.$items.each( function () {
					var $item = $( this );
					if ( ! $except || $item[ 0 ] !== $except[ 0 ] ) {
						self.closeItem( $item );
					}
				} );
			},

			runChildHandlers: function ( $child ) {
				var handler = window.elementorFrontend.elementsHandler;
				if ( $child.data( 'obHandlersRun' ) || ! handler || ! handler.runReadyTrigger ) {
					return;
				}
				$child.data( 'obHandlersRun', true );
				// Carousels and similar widgets measure themselves on load; while
				// hidden they measured zero, so let them update now.
				window.elementorFrontend.elements.$window.trigger( 'resize' );
			},

			setMenuOpen: function ( open ) {
				this.elements.$toggle.attr( 'aria-expanded', open ? 'true' : 'false' );
				if ( ! open ) {
					this.closeAll();
				}
			},

			isHoverMode: function () {
				return 'hover' === this.getElementSettings( 'open_on' ) &&
					'horizontal' === this.elements.$menu.attr( 'data-layout' ) &&
					! window.elementorFrontend.isEditMode() &&
					! ( window.matchMedia && window.matchMedia( '(hover: none)' ).matches );
			},

			bindEvents: function () {
				var self = this;
				var s = this.getSettings( 'selectors' );
				var $menu = this.elements.$menu;

				this.elements.$toggle.on( 'click.obMegaMenu', function () {
					self.setMenuOpen( 'true' !== self.elements.$toggle.attr( 'aria-expanded' ) );
				} );

				$menu.on( 'click.obMegaMenu', s.dropdownButton, function ( event ) {
					var $item = $( this ).closest( s.item );
					event.preventDefault();
					event.stopPropagation();
					if ( self.isOpenItem( $item ) ) {
						self.closeItem( $item );
					} else {
						self.openItem( $item );
					}
				} );

				// A title without a link opens its content too.
				$menu.on( 'click.obMegaMenu', s.title, function ( event ) {
					var $item = $( this ).closest( s.item );
					if ( $( event.target ).closest( 'a' ).length || $( event.target ).closest( s.dropdownButton ).length ) {
						return;
					}
					if ( self.isOpenItem( $item ) ) {
						self.closeItem( $item );
					} else {
						self.openItem( $item );
					}
				} );

				$menu.on( 'mouseenter.obMegaMenu', s.item, function () {
					if ( self.isHoverMode() && $( this ).parent()[ 0 ] === self.elements.$heading[ 0 ] ) {
						clearTimeout( self.hoverTimer );
						self.openItem( $( this ) );
					}
				} ).on( 'mouseleave.obMegaMenu', s.item, function () {
					var $item = $( this );
					if ( self.isHoverMode() && $item.parent()[ 0 ] === self.elements.$heading[ 0 ] ) {
						self.hoverTimer = setTimeout( function () {
							self.closeItem( $item );
						}, 100 );
					}
				} );

				$menu.on( 'keydown.obMegaMenu', function ( event ) {
					self.onKeydown( event );
				} );

				this.onDocumentClick = function ( event ) {
					if ( ! $( event.target ).closest( self.elements.$menu ).length ) {
						self.closeAll();
						if ( 'dropdown' === self.elements.$menu.attr( 'data-layout' ) ) {
							self.setMenuOpen( false );
						}
					}
				};
				$( document ).on( 'click', this.onDocumentClick );

				this.onResize = function () {
					self.setLayout();
				};
				window.elementorFrontend.elements.$window.on( 'resize', this.onResize );
			},

			unbindEvents: function () {
				this.elements.$toggle.off( '.obMegaMenu' );
				this.elements.$menu.off( '.obMegaMenu' );
				$( document ).off( 'click', this.onDocumentClick );
				window.elementorFrontend.elements.$window.off( 'resize', this.onResize );
			},

			onKeydown: function ( event ) {
				var s = this.getSettings( 'selectors' );
				var $item = $( event.target ).closest( s.item );
				var $titles;
				var index;

				if ( 'Escape' === event.key ) {
					var $open = this.elements.$items.filter( function () {
						return $( this ).children( s.content ).hasClass( 'e-active' );
					} );
					this.closeAll();
					if ( $open.length ) {
						this.itemParts( $open.first() ).$button.trigger( 'focus' );
					} else if ( 'true' === this.elements.$toggle.attr( 'aria-expanded' ) ) {
						this.setMenuOpen( false );
						this.elements.$toggle.trigger( 'focus' );
					}
					return;
				}

				if ( ! $item.length || $( event.target ).closest( s.content ).length ) {
					return;
				}

				if ( 'ArrowRight' === event.key || 'ArrowLeft' === event.key || 'ArrowDown' === event.key || 'ArrowUp' === event.key ) {
					var horizontal = 'horizontal' === this.elements.$menu.attr( 'data-layout' );
					var forward = horizontal ? 'ArrowRight' : 'ArrowDown';
					var back = horizontal ? 'ArrowLeft' : 'ArrowUp';

					if ( window.elementorFrontend.config.is_rtl && horizontal ) {
						forward = 'ArrowLeft';
						back = 'ArrowRight';
					}
					if ( event.key !== forward && event.key !== back ) {
						return;
					}

					$titles = this.elements.$items.map( function () {
						var $link = $( this ).children( s.title ).find( 'a, ' + s.dropdownButton ).first();
						return $link[ 0 ];
					} );
					index = this.elements.$items.index( $item );
					index = ( index + ( event.key === forward ? 1 : -1 ) + $titles.length ) % $titles.length;
					event.preventDefault();
					if ( $titles[ index ] ) {
						$titles[ index ].focus();
					}
				}
			},

			onInit: function () {
				window.elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
				this.setLayout();
			},

			onElementChange: function ( setting ) {
				if ( [ 'item_layout', 'breakpoint_selector', 'content_width', 'horizontal_scroll' ].indexOf( setting.replace( /_(mobile|tablet|laptop|widescreen|mobile_extra|tablet_extra)$/, '' ) ) > -1 ) {
					this.setLayout();
				}
			},
		} );
	} );
}( jQuery, window, document ) );
