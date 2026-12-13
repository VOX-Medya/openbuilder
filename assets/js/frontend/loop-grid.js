/**
 * OpenBuilder: loop grid widget.
 *
 * Masonry layout, "load more" on click or on scroll, and page links that load
 * the next page in place (when the pagination load type is AJAX).
 */
( function ( $ ) {
	'use strict';

	var frontend = function () {
		return window.elementorFrontend;
	};

	/**
	 * Fetches a page and returns the copy of this widget found in it.
	 *
	 * @param {string} url Page address.
	 * @param {string} id  Widget id.
	 * @return {Promise<jQuery>}
	 */
	function fetchWidget( url, id ) {
		return window.fetch( url, { credentials: 'same-origin' } )
			.then( function ( response ) {
				return response.text();
			} )
			.then( function ( html ) {
				var doc = new window.DOMParser().parseFromString( html, 'text/html' );
				var widget = doc.querySelector( '.elementor-widget-loop-grid[data-id="' + id + '"]' ) || doc.querySelector( '[data-id="' + id + '"]' );
				if ( ! widget ) {
					throw new Error( 'Loop grid not found on the requested page.' );
				}
				return $( widget );
			} );
	}

	/**
	 * Runs the ready handlers of the elements inside freshly added items.
	 *
	 * @param {jQuery} $items Items.
	 */
	function runHandlers( $items ) {
		var handler = frontend().elementsHandler;
		if ( ! handler || ! handler.runReadyTrigger ) {
			return;
		}
		$items.find( '.elementor-element' ).addBack( '.elementor-element' ).each( function () {
			handler.runReadyTrigger( this );
		} );
	}

	/**
	 * Moves the styles of loop items printed in a fetched page that this page
	 * does not have yet into the document, so new items keep their look.
	 *
	 * @param {jQuery} $from Fetched widget.
	 */
	function adoptStyles( $from ) {
		$from.find( 'style[id]' ).each( function () {
			if ( ! document.getElementById( this.id ) ) {
				document.head.appendChild( this.cloneNode( true ) );
			}
		} );
	}

	var loopGridHandler = function () {
		return window.elementorModules.frontend.handlers.Base.extend( {
			getDefaultSettings: function () {
				return {
					selectors: {
						container: '.elementor-loop-container',
						item: '.e-loop-item',
						anchor: '.e-load-more-anchor',
						button: '.elementor-button-wrapper .elementor-button',
						pagination: '.elementor-pagination',
						links: '.elementor-pagination a.page-numbers',
					},
					classes: {
						masonry: 'elementor-posts-masonry',
						loading: 'e-load-more-pagination-loading',
						end: 'e-load-more-pagination-end',
						noSpinner: 'e-load-more-no-spinner',
						overlay: 'e-loading-overlay',
					},
				};
			},

			getDefaultElements: function () {
				var s = this.getSettings( 'selectors' );
				var $container = this.$element.find( s.container ).first();
				return {
					$container: $container,
					$items: $container.children( s.item ),
					$anchor: this.$element.find( s.anchor ).first(),
					$button: this.$element.find( s.button ).first(),
				};
			},

			refreshItems: function () {
				this.elements.$items = this.elements.$container.children( this.getSettings( 'selectors.item' ) );
			},

			columns: function () {
				var value = frontend().utils.controls.getResponsiveControlValue( this.getElementSettings(), 'columns' );
				return parseInt( value, 10 ) || 1;
			},

			rowGap: function () {
				var value = frontend().utils.controls.getResponsiveControlValue( this.getElementSettings(), 'row_gap', 'size' );
				if ( '' === value || undefined === value || null === value ) {
					value = parseFloat( window.getComputedStyle( this.$element[ 0 ] ).getPropertyValue( '--grid-row-gap' ) );
				}
				value = Number( value );
				return isNaN( value ) ? 0 : value;
			},

			isMasonry: function () {
				return 'yes' === this.getElementSettings( 'masonry' ) && this.columns() > 1;
			},

			runMasonry: function () {
				var classes = this.getSettings( 'classes' );
				var $items = this.elements.$items;
				var columns = this.columns();
				var gap = this.rowGap();
				var heights = [];

				$items.css( 'margin-top', '' );

				if ( ! this.isMasonry() ) {
					this.elements.$container.removeClass( classes.masonry );
					return;
				}

				this.elements.$container.addClass( classes.masonry );

				if ( window.elementorModules.utils && window.elementorModules.utils.Masonry ) {
					new window.elementorModules.utils.Masonry( {
						container: this.elements.$container,
						items: $items.filter( ':visible' ),
						columnsCount: columns,
						verticalSpaceBetween: gap,
					} ).run();
					return;
				}

				// Same idea without the core helper: pull each item up under the
				// shortest point of its column.
				$items.filter( ':visible' ).each( function ( index ) {
					var column = index % columns;
					var $item = $( this );
					if ( index >= columns ) {
						var rowTop = Math.max.apply( null, heights.slice( 0, columns ) );
						$item.css( 'margin-top', -( rowTop - heights[ column ] ) + gap );
					}
					heights[ column ] = ( heights[ column ] || 0 ) + $item.outerHeight() + gap;
				} );
			},

			layout: function () {
				var self = this;
				this.runMasonry();
				if ( $.fn.imagesLoaded && this.isMasonry() ) {
					this.elements.$container.imagesLoaded().always( function () {
						self.runMasonry();
					} );
				}
			},

			onInit: function () {
				window.elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );

				var spinner = this.getElementSettings( 'load_more_spinner' );
				if ( ! spinner || ! spinner.value ) {
					this.$element.addClass( this.getSettings( 'classes.noSpinner' ) );
				}

				this.layout();
			},

			bindEvents: function () {
				var self = this;
				var type = this.getElementSettings( 'pagination_type' );

				this.onResize = function () {
					self.runMasonry();
				};
				frontend().elements.$window.on( 'resize', this.onResize );

				if ( 'load_more_on_click' === type ) {
					this.$element.on( 'click.obLoopGrid', this.getSettings( 'selectors.button' ), function ( event ) {
						event.preventDefault();
						self.loadMore();
					} );
				} else if ( 'load_more_infinite_scroll' === type ) {
					this.observeAnchor();
				} else if ( 'ajax' === this.getElementSettings( 'pagination_load_type' ) && type ) {
					this.$element.on( 'click.obLoopGrid', this.getSettings( 'selectors.links' ), function ( event ) {
						var href = this.getAttribute( 'href' );
						if ( ! href || event.ctrlKey || event.metaKey || event.shiftKey ) {
							return;
						}
						event.preventDefault();
						self.loadPage( href );
					} );
				}
			},

			unbindEvents: function () {
				frontend().elements.$window.off( 'resize', this.onResize );
				this.$element.off( '.obLoopGrid' );
				if ( this.observer ) {
					this.observer.disconnect();
					this.observer = null;
				}
			},

			observeAnchor: function () {
				var self = this;
				if ( ! this.elements.$anchor.length || ! ( 'IntersectionObserver' in window ) || frontend().isEditMode() ) {
					return;
				}
				this.observer = new window.IntersectionObserver( function ( entries ) {
					if ( entries[ 0 ].isIntersecting ) {
						self.loadMore();
					}
				} );
				this.observer.observe( this.elements.$anchor[ 0 ] );
			},

			/**
			 * Appends the items of the next page.
			 */
			loadMore: function () {
				var self = this;
				var classes = this.getSettings( 'classes' );
				var selectors = this.getSettings( 'selectors' );
				var $anchor = this.elements.$anchor;
				var page = parseInt( $anchor.attr( 'data-page' ), 10 ) || 1;
				var max = parseInt( $anchor.attr( 'data-max-page' ), 10 ) || 1;
				var url = $anchor.attr( 'data-next-page' );

				if ( this.loading || ! url || page >= max ) {
					return;
				}

				this.loading = true;
				this.$element.addClass( classes.loading );

				fetchWidget( url, this.getID() )
					.then( function ( $widget ) {
						var $newItems = $widget.find( selectors.container ).first().children( selectors.item );
						var $newAnchor = $widget.find( selectors.anchor ).first();

						adoptStyles( $widget );
						self.elements.$container.append( $newItems );
						self.refreshItems();
						runHandlers( $newItems );

						$anchor.attr( 'data-page', $newAnchor.attr( 'data-page' ) || page + 1 );
						$anchor.attr( 'data-next-page', $newAnchor.attr( 'data-next-page' ) || '' );

						if ( ( parseInt( $anchor.attr( 'data-page' ), 10 ) || max ) >= max ) {
							self.finish();
						} else if ( self.observer ) {
							// Observe again, as the add-on does: an anchor still in view after the insert loads the next page.
							self.observer.unobserve( $anchor[ 0 ] );
							self.observer.observe( $anchor[ 0 ] );
						}

						self.layout();
					} )
					.catch( function () {
						self.finish();
					} )
					.then( function () {
						self.loading = false;
						self.$element.removeClass( classes.loading );
					} );
			},

			finish: function () {
				this.$element.addClass( this.getSettings( 'classes.end' ) );
				if ( this.observer ) {
					this.observer.disconnect();
					this.observer = null;
				}
			},

			/**
			 * Replaces the items and the page links with those of another page.
			 *
			 * @param {string} url Page address.
			 */
			/**
			 * Puts the page's query arguments in the address bar, so a reload or a shared link opens the same page.
			 *
			 * @param {string} url Page URL.
			 */
			updateUrl: function ( url ) {
				var pageKey = 'e-page-' + this.getID();
				var current;
				var target;

				if ( ! window.history || ! window.history.pushState || 'function' !== typeof window.URL ) {
					return;
				}
				current = new window.URL( window.location.href );
				target = new window.URL( url, window.location.href );
				target.searchParams.forEach( function ( value, key ) {
					current.searchParams.set( key, value );
				} );
				if ( ! target.searchParams.has( pageKey ) ) {
					current.searchParams.delete( pageKey );
				}
				window.history.pushState( null, '', current.href );
			},

			loadPage: function ( url ) {
				var self = this;
				var selectors = this.getSettings( 'selectors' );
				var overlay = this.getSettings( 'classes.overlay' );

				if ( this.loading ) {
					return;
				}

				this.loading = true;
				this.$element.addClass( overlay );
				this.updateUrl( url );

				fetchWidget( url, this.getID() )
					.then( function ( $widget ) {
						var $newContainer = $widget.find( selectors.container ).first();
						var $newNav = $widget.find( selectors.pagination ).first();
						var $nav = self.$element.find( selectors.pagination ).first();

						adoptStyles( $widget );
						self.elements.$container.empty().append( $newContainer.children() );
						self.refreshItems();
						runHandlers( self.elements.$items );

						if ( $nav.length && $newNav.length ) {
							$nav.replaceWith( $newNav );
						}

						self.layout();

						if ( 'yes' === self.getElementSettings( 'auto_scroll' ) ) {
							self.$element[ 0 ].scrollIntoView( { behavior: 'smooth', block: 'start' } );
						}
					} )
					.catch( function () {
						window.location.href = url;
					} )
					.then( function () {
						self.loading = false;
						self.$element.removeClass( overlay );
					} );
			},

			onElementChange: function ( setting ) {
				if ( 0 === setting.indexOf( 'columns' ) || 0 === setting.indexOf( 'row_gap' ) || 'masonry' === setting ) {
					this.runMasonry();
				}
			},
		} );
	};

	// Elementor runs a handler on "loop-grid.<skin>", so it has to be attached per skin: without a skin it would
	// only run on "loop-grid.default", which no loop widget uses.
	[ 'post', 'product', 'post_taxonomy', 'product_taxonomy' ].forEach( function ( skin ) {
		window.openBuilderFrontend.addHandler( 'loop-grid', loopGridHandler, skin );
	} );
}( jQuery ) );
