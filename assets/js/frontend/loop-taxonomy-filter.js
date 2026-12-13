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

			bindEvents: function () {
				var self = this;
				this.elements.$bar.on( 'click.obLoopFilter', this.getSettings( 'selectors.item' ), function ( event ) {
					event.preventDefault();
					self.onItemClick( $( this ) );
				} );
			},

			unbindEvents: function () {
				this.elements.$bar.off( '.obLoopFilter' );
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
