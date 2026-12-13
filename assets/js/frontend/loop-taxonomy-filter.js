/**
 * OpenBuilder: taxonomy filter widget.
 *
 * A click on a term updates the `e-filter-{grid}-{taxonomy}` address
 * parameter, loads that address and swaps in the filtered loop grid and
 * the filter bars that belong to it. The address is kept in the history so
 * the filtered page can be shared and reloaded.
 */
( function ( $, window, document ) {
	'use strict';

	var SEPARATORS = { AND: '+', OR: '~' };
	var ALL = '__all';

	/**
	 * Splits a query string into [ key, raw value ] pairs.
	 *
	 * @param {string} search Query string, with or without "?".
	 * @return {Array}
	 */
	function parseQuery( search ) {
		return search.replace( /^\?/, '' ).split( '&' ).filter( Boolean ).map( function ( pair ) {
			var at = pair.indexOf( '=' );
			return -1 === at ? [ pair, '' ] : [ pair.slice( 0, at ), pair.slice( at + 1 ) ];
		} );
	}

	/**
	 * Builds the address for a set of terms.
	 *
	 * @param {string} baseUrl  Page address without paging.
	 * @param {string} key      Parameter name.
	 * @param {Array}  terms    Term slugs.
	 * @param {string} join     AND or OR.
	 * @return {string}
	 */
	function buildUrl( baseUrl, key, terms, join ) {
		var url = new window.URL( baseUrl || window.location.href, window.location.href );
		var pairs = parseQuery( window.location.search ).filter( function ( pair ) {
			var name = decodeURIComponent( pair[ 0 ] );
			return name !== key && 'paged' !== name && 'page' !== name && 0 !== name.indexOf( 'e-page-' );
		} );

		parseQuery( url.search ).forEach( function ( pair ) {
			var exists = pairs.some( function ( other ) {
				return other[ 0 ] === pair[ 0 ];
			} );
			if ( ! exists && pair[ 0 ] !== key ) {
				pairs.push( pair );
			}
		} );

		if ( terms.length ) {
			pairs.push( [ key, terms.map( encodeURIComponent ).join( SEPARATORS[ join ] || SEPARATORS.AND ) ] );
		}

		url.search = pairs.length ? '?' + pairs.map( function ( pair ) {
			return pair[ 0 ] + ( '' === pair[ 1 ] ? '' : '=' + pair[ 1 ] );
		} ).join( '&' ) : '';

		return url.toString();
	}

	/**
	 * Filter bars that realign on window resize. One shared listener serves them
	 * all and drops bars that left the page (popups rebuild their content on every
	 * open without destroying the handlers), so nothing piles up.
	 */
	var scrollBars = [];
	var resizeTimer = null;

	function onWindowResize() {
		clearTimeout( resizeTimer );
		resizeTimer = setTimeout( function () {
			pruneScrollBars();
			scrollBars.slice().forEach( function ( handler ) {
				handler.setScrollAlignment();
			} );
		}, 100 );
	}

	function pruneScrollBars() {
		scrollBars = scrollBars.filter( function ( handler ) {
			var bar = handler.elements && handler.elements.$bar[ 0 ];
			return bar && bar.isConnected;
		} );
		if ( ! scrollBars.length ) {
			clearTimeout( resizeTimer );
			window.removeEventListener( 'resize', onWindowResize );
		}
	}

	function trackScrollBar( handler ) {
		pruneScrollBars();
		if ( -1 === scrollBars.indexOf( handler ) ) {
			scrollBars.push( handler );
		}
		window.removeEventListener( 'resize', onWindowResize ); // Never twice.
		window.addEventListener( 'resize', onWindowResize );
	}

	function untrackScrollBar( handler ) {
		scrollBars = scrollBars.filter( function ( other ) {
			return other !== handler;
		} );
		pruneScrollBars();
	}

	/**
	 * Replaces an element on the page with its copy from a fetched page and
	 * starts its handlers again.
	 *
	 * @param {Element} current Element on the page.
	 * @param {Element} fresh   Copy from the fetched page.
	 */
	function swap( current, fresh ) {
		var handler = window.elementorFrontend.elementsHandler;
		var node = document.importNode( fresh, true );

		$( current ).trigger( 'openbuilder/loop-filter/before-replace' );
		current.parentNode.replaceChild( node, current );

		if ( handler && handler.runReadyTrigger ) {
			handler.runReadyTrigger( node );
			$( node ).find( '.elementor-element' ).each( function () {
				handler.runReadyTrigger( this );
			} );
		}
	}

	window.openBuilderFrontend.addHandler( 'taxonomy-filter', function () {
		return window.elementorModules.frontend.handlers.Base.extend( {
			getDefaultSettings: function () {
				return {
					selectors: {
						bar: '.e-filter',
						item: '.e-filter-item',
					},
				};
			},

			getDefaultElements: function () {
				var s = this.getSettings( 'selectors' );
				var $bar = this.$element.find( s.bar ).first();
				return {
					$bar: $bar,
					$items: $bar.find( s.item ),
				};
			},

			gridId: function () {
				return String( this.getElementSettings( 'selected_element' ) || '' );
			},

			paramKey: function () {
				return 'e-filter-' + this.gridId() + '-' + this.getElementSettings( 'taxonomy' );
			},

			selectedTerms: function () {
				return this.elements.$items.filter( '[aria-pressed="true"]' ).map( function () {
					return String( $( this ).attr( 'data-filter' ) );
				} ).get().filter( function ( term ) {
					return ALL !== term;
				} );
			},

			/**
			 * Responsive widget setting for the current device.
			 *
			 * @param {string} name Setting name without device suffix.
			 * @return {string}
			 */
			deviceSetting: function ( name ) {
				var frontend = window.elementorFrontend;
				return frontend.utils.controls.getResponsiveControlValue( this.getElementSettings(), name, '', frontend.getCurrentDeviceMode() );
			},

			/**
			 * Width the items would take on one row.
			 *
			 * @param {Element} bar Filter row.
			 * @return {number}
			 */
			itemsWidth: function ( bar ) {
				var gap = parseFloat( window.getComputedStyle( bar ).columnGap ) || 0;
				return Array.prototype.reduce.call( bar.children, function ( total, child ) {
					return total + child.offsetWidth + gap;
				}, 0 );
			},

			/**
			 * An overflowing scroll row starts at its first item (centred or
			 * end aligned content would be cut off at the start); a row that
			 * fits goes back to the configured alignment.
			 */
			setScrollAlignment: function () {
				var bar = this.elements.$bar[ 0 ];
				if ( ! bar || ! bar.children.length ) {
					return;
				}

				if ( 'enable' === this.deviceSetting( 'horizontal_scroll' ) && bar.clientWidth < this.itemsWidth( bar ) ) {
					bar.style.setProperty( '--e-filter-justify-content', 'start' );
					if ( 'end' === this.deviceSetting( 'item_alignment_horizontal' ) ) {
						bar.scrollLeft = window.elementorFrontend.config.is_rtl ? -bar.scrollWidth : bar.scrollWidth;
					} else {
						bar.scrollLeft = 0;
					}
				} else {
					bar.style.setProperty( '--e-filter-justify-content', '' );
				}
			},

			bindScrollEvents: function () {
				var self = this;
				var bar = this.elements.$bar[ 0 ];
				var startX = null;
				var moved = false;

				if ( ! bar ) {
					return;
				}

				this.elements.$bar.on( 'mousedown.obLoopFilterScroll', function ( event ) {
					startX = event.pageX;
					moved = false; // A new press starts a new gesture.
					bar.classList.add( 'e-scroll' );
				} );

				this.elements.$bar.on( 'mousemove.obLoopFilterScroll', function ( event ) {
					if ( null === startX || 'enable' !== self.deviceSetting( 'horizontal_scroll' ) || bar.scrollWidth <= bar.clientWidth ) {
						return;
					}
					event.preventDefault();
					var delta = event.pageX - startX;
					if ( ! moved && Math.abs( delta ) < 4 ) {
						return;
					}
					moved = true;
					bar.scrollLeft -= delta;
					startX = event.pageX;
					bar.classList.add( 'e-scroll-active' );
				} );

				this.elements.$bar.on( 'mouseup.obLoopFilterScroll mouseleave.obLoopFilterScroll', function () {
					startX = null;
					bar.classList.remove( 'e-scroll', 'e-scroll-active' );
				} );

				// A drag, from the press to the release, must not count as a click on the item under the
				// pointer, however long the pointer rested before the release. Only the mouse click that
				// ends the drag is swallowed: keyboard clicks (detail 0) always pass, and a drag released
				// outside the bar leaves `moved` set until the next press or the next pointer click.
				this.onDragClick = function ( event ) {
					var wasDrag = moved && event.detail > 0;
					if ( event.detail > 0 ) {
						moved = false;
					}
					if ( wasDrag ) {
						event.preventDefault();
						event.stopImmediatePropagation();
					}
				};
				bar.addEventListener( 'click', this.onDragClick, true );

				trackScrollBar( this );
				this.setScrollAlignment();
			},

			onElementChange: function ( name ) {
				if ( 0 === name.indexOf( 'horizontal_scroll' ) || 0 === name.indexOf( 'item_alignment_horizontal' ) ) {
					this.setScrollAlignment();
				}
			},

			bindEvents: function () {
				var self = this;
				this.bindScrollEvents();
				this.elements.$bar.on( 'click.obLoopFilter', this.getSettings( 'selectors.item' ), function ( event ) {
					event.preventDefault();
					self.onItemClick( $( this ) );
				} );
			},

			unbindEvents: function () {
				this.elements.$bar.off( '.obLoopFilter .obLoopFilterScroll' );
				if ( this.onDragClick && this.elements.$bar[ 0 ] ) {
					this.elements.$bar[ 0 ].removeEventListener( 'click', this.onDragClick, true );
				}
				untrackScrollBar( this );
			},

			onItemClick: function ( $item ) {
				var term = String( $item.attr( 'data-filter' ) );
				var multiple = 'yes' === this.getElementSettings( 'multiple_selection' );
				var join = multiple ? ( this.getElementSettings( 'logical_combination' ) || 'AND' ) : 'AND';
				var terms = this.selectedTerms();
				var pressed = 'true' === $item.attr( 'aria-pressed' );

				if ( ALL === term ) {
					terms = [];
				} else if ( multiple ) {
					terms = pressed ? terms.filter( function ( other ) {
						return other !== term;
					} ) : terms.concat( [ term ] );
				} else {
					terms = pressed ? [] : [ term ];
				}

				// Show the new state at once; the page load confirms it.
				this.elements.$items.each( function () {
					var value = String( $( this ).attr( 'data-filter' ) );
					var on = ALL === value ? ! terms.length : -1 !== terms.indexOf( value );
					$( this ).attr( 'aria-pressed', on ? 'true' : 'false' );
				} );

				if ( ! this.gridId() || window.elementorFrontend.isEditMode() ) {
					return;
				}

				this.load( buildUrl( this.elements.$bar.attr( 'data-base-url' ), this.paramKey(), terms, join ) );
			},

			load: function ( url ) {
				var gridId = this.gridId();
				var $grid = $( '.elementor-widget-loop-grid[data-id="' + gridId + '"], .elementor-widget[data-id="' + gridId + '"]' ).first();

				$grid.addClass( 'e-loading-overlay' );

				window.fetch( url, { credentials: 'same-origin' } )
					.then( function ( response ) {
						return response.text();
					} )
					.then( function ( html ) {
						var doc = new window.DOMParser().parseFromString( html, 'text/html' );
						var fresh = doc.querySelector( '.elementor-widget[data-id="' + gridId + '"]' );

						if ( ! fresh || ! $grid.length ) {
							throw new Error( 'Filtered loop grid not found.' );
						}

						// Styles of loop items that only appear on the filtered page.
						$( doc ).find( 'style[id^="loop-"]' ).each( function () {
							if ( ! document.getElementById( this.id ) ) {
								document.head.appendChild( document.importNode( this, true ) );
							}
						} );

						swap( $grid[ 0 ], fresh );

						// Every filter bar of this grid shows the new state.
						$( '.elementor-widget-taxonomy-filter' ).each( function () {
							var id = this.getAttribute( 'data-id' );
							var copy = doc.querySelector( '.elementor-widget-taxonomy-filter[data-id="' + id + '"] .e-filter' );
							var bar = this.querySelector( '.e-filter' );
							if ( copy && bar ) {
								$( bar ).find( '.e-filter-item' ).each( function () {
									var value = this.getAttribute( 'data-filter' );
									var match = Array.prototype.filter.call( copy.querySelectorAll( '.e-filter-item' ), function ( item ) {
										return item.getAttribute( 'data-filter' ) === value;
									} )[ 0 ];
									if ( match ) {
										this.setAttribute( 'aria-pressed', match.getAttribute( 'aria-pressed' ) );
									}
								} );
							}
						} );

						if ( window.history && window.history.pushState ) {
							if ( ! window.history.state || ! window.history.state.openBuilderLoopFilter ) {
								window.history.replaceState( { openBuilderLoopFilter: true }, '', window.location.href );
							}
							window.history.pushState( { openBuilderLoopFilter: true }, '', url );
						}
					} )
					.catch( function () {
						window.location.href = url;
					} );
			},
		} );
	} );

	// Going back through filtered states reloads the page for that address.
	$( window ).on( 'popstate', function ( event ) {
		var state = event.originalEvent && event.originalEvent.state;
		if ( state && state.openBuilderLoopFilter ) {
			window.location.reload();
		}
	} );
}( jQuery, window, document ) );
