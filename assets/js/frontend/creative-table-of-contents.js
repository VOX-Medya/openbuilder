/**
 * OpenBuilder: table of contents widget.
 *
 * Collects the page headings chosen in the widget settings, adds an anchor
 * before each one, prints the (nested) list, highlights the heading in view
 * and handles the minimize toggle.
 */
( function ( $ ) {
	'use strict';

	var DEVICES = [ 'mobile', 'mobile_extra', 'tablet', 'tablet_extra', 'laptop', 'desktop', 'widescreen' ];

	openBuilderFrontend.addHandler( 'table-of-contents', function () {
		return elementorModules.frontend.handlers.Base.extend( {
			getDefaultElements: function () {
				return {
					$body: this.$element.find( '.elementor-toc__body' ),
					$header: this.$element.find( '.elementor-toc__header' ),
					$toggles: this.$element.find( '.elementor-toc__toggle-button' ),
				};
			},

			onInit: function () {
				elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
				this.observer = null;
				this.build();
				this.setupMinimize();
			},

			onDestroy: function () {
				if ( this.observer ) {
					this.observer.disconnect();
				}
				elementorModules.frontend.handlers.Base.prototype.onDestroy.apply( this, arguments );
			},

			onElementChange: function () {
				this.build();
			},

			// Same scope as the add-on: the container setting, else the popup the widget sits in,
			// else every Elementor document except headers, footers and popups (not the theme's own headings).
			container: function ( s ) {
				if ( s.container ) {
					try {
						return $( document ).find( s.container ); // find() reads it as a selector only, never as HTML.
					} catch ( e ) {
						return $();
					}
				}
				var $document = this.$element.parents( '.elementor' );
				if ( 'popup' === $document.attr( 'data-elementor-type' ) ) {
					return $document;
				}
				return $( '.elementor:not([data-elementor-type="header"]):not([data-elementor-type="footer"]):not([data-elementor-type="popup"])' );
			},

			headings: function () {
				var s = this.getElementSettings();
				var tags = s.headings_by_tags || [];
				var exclude = [ '.elementor-widget-table-of-contents' ];
				var $container = this.container( s );

				if ( ! tags.length || ! $container.length ) {
					return $();
				}

				if ( s.exclude_headings_by_selector ) {
					exclude.push( s.exclude_headings_by_selector );
				}

				return $container.find( tags.join( ',' ) ).filter( function () {
					var $h = $( this );
					if ( ! $h.text().trim().length ) {
						return false;
					}
					for ( var i = 0; i < exclude.length; i++ ) {
						try {
							if ( $h.is( exclude[ i ] ) || $h.closest( exclude[ i ] ).length ) {
								return false;
							}
						} catch ( e ) {}
					}
					return true;
				} );
			},

			markerHtml: function () {
				var s = this.getElementSettings();
				var icon = this.getElementSettings( 'icon' );

				if ( 'bullets' !== s.marker_view || ! icon || ! icon.value ) {
					return '';
				}
				if ( icon.rendered_tag ) {
					return icon.rendered_tag;
				}
				return '<i class="' + $( '<i>' ).attr( 'class', icon.value ).attr( 'class' ) + '"></i>';
			},

			build: function () {
				var self = this;
				var s = this.getElementSettings();
				var $headings = this.headings();
				var tags = ( s.headings_by_tags || [] ).slice().sort();
				var listTag = 'numbers' === s.marker_view ? 'ol' : 'ul';
				var marker = this.markerHtml();
				var hierarchical = 'yes' === s.hierarchical_view;
				var $body = this.elements.$body;

				if ( this.observer ) {
					this.observer.disconnect();
				}

				if ( ! $headings.length ) {
					$body.empty().text( s.no_headings_message || '' );
					return;
				}

				var $root = $( '<' + listTag + ' class="elementor-toc__list-wrapper"></' + listTag + '>' );
				var stack = [ { level: -1, $list: $root } ];
				this.items = [];

				$headings.each( function ( index ) {
					var $heading = $( this );
					var id = 'elementor-toc__heading-anchor-' + index;
					var level = hierarchical ? tags.indexOf( this.tagName.toLowerCase() ) : 0;

					if ( ! $heading.prev( '#' + id ).length ) {
						$heading.prev( '.elementor-toc__heading-anchor' ).remove();
						$heading.before( $( '<span>', { id: id, class: 'elementor-toc__heading-anchor' } ) );
					}

					while ( stack.length > 1 && stack[ stack.length - 1 ].level >= level ) {
						stack.pop();
					}

					var parent = stack[ stack.length - 1 ];
					var $list = parent.$list;

					if ( parent.$item ) {
						$list = parent.$item.children( '.elementor-toc__list-wrapper' );
						if ( ! $list.length ) {
							$list = $( '<' + listTag + ' class="elementor-toc__list-wrapper"></' + listTag + '>' ).appendTo( parent.$item );
						}
					}

					var $link = $( '<a>', { href: '#' + id, class: 'elementor-toc__list-item-text' } ).text( $heading.text().trim() );
					if ( 1 === stack.length ) {
						$link.addClass( 'elementor-toc__top-level' );
					}
					var $wrap = $( '<div class="elementor-toc__list-item-text-wrapper"></div>' ).append( marker ).append( $link );
					var $item = $( '<li class="elementor-toc__list-item"></li>' ).append( $wrap ).appendTo( $list );

					stack.push( { level: level, $list: $list, $item: $item } );
					self.items.push( { heading: this, anchor: document.getElementById( id ), $item: $item, $link: $link } );
				} );

				$body.empty().append( $root );
				this.watch();
			},

			watch: function () {
				var self = this;

				if ( ! window.IntersectionObserver || ! this.items.length ) {
					return;
				}

				this.observer = new IntersectionObserver( function ( entries ) {
					entries.forEach( function ( entry ) {
						if ( entry.isIntersecting ) {
							self.activate( entry.target );
						}
					} );
				}, { rootMargin: '0px 0px -75% 0px' } );

				this.items.forEach( function ( item ) {
					self.observer.observe( item.heading );
				} );
			},

			activate: function ( heading ) {
				var $body = this.elements.$body;

				$body.find( '.elementor-item-active' ).removeClass( 'elementor-item-active' );
				this.items.forEach( function ( item ) {
					if ( item.heading === heading ) {
						item.$link.addClass( 'elementor-item-active' ); // Only the link, as the add-on does: the list item rule would bold every nested item.
					}
				} );
			},

			setupMinimize: function () {
				var self = this;
				var s = this.getElementSettings();

				if ( 'yes' !== s.minimize_box ) {
					return;
				}

				this.elements.$toggles.on( 'click keydown', function ( event ) {
					if ( 'keydown' === event.type && 'Enter' !== event.key && ' ' !== event.key ) {
						return;
					}
					event.preventDefault();
					self.setCollapsed( ! self.$element.hasClass( 'elementor-toc--collapsed' ) );
				} );

				// As the add-on: a box with no headings stays open, and "desktop" minimizes on every device.
				if ( ! this.items || ! this.items.length ) {
					return;
				}
				var device = elementorFrontend.getCurrentDeviceMode();
				var limit = s.minimized_on || 'tablet';
				self.setCollapsed( 'desktop' === limit || DEVICES.indexOf( device ) <= DEVICES.indexOf( limit ), true );
			},

			setCollapsed: function ( collapsed, instant ) {
				var $body = this.elements.$body;

				this.$element.toggleClass( 'elementor-toc--collapsed', collapsed );
				this.elements.$toggles.attr( 'aria-expanded', collapsed ? 'false' : 'true' );

				if ( instant ) {
					$body.toggle( ! collapsed );
				} else if ( collapsed ) {
					$body.slideUp();
				} else {
					$body.slideDown();
				}
				if ( collapsed && ! instant ) {
					this.elements.$toggles.filter( '.elementor-toc__toggle-button--expand' ).trigger( 'focus' );
				}
			},
		} );
	} );
}( jQuery ) );
