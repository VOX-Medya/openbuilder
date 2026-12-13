/**
 * Post listings: image fitting, masonry, "load more" (on click or on scroll)
 * and the portfolio filter bar.
 */
( function ( $ ) {
	'use strict';

	var frontend = function () {
		return window.elementorFrontend;
	};

	/**
	 * Number value of a responsive setting for the current device.
	 */
	function deviceValue( handler, key ) {
		var value = frontend().utils.controls.getResponsiveControlValue( handler.getElementSettings(), key, 'size' );
		return value === '' || value === undefined ? null : Number( value );
	}

	/**
	 * Pixel value of a CSS custom property on an element.
	 */
	function cssNumber( element, property ) {
		var value = parseFloat( window.getComputedStyle( element ).getPropertyValue( property ) );
		return isNaN( value ) ? 0 : value;
	}

	/**
	 * Places items in columns with a running offset, like a masonry layout.
	 */
	function layoutMasonry( $container, $items, columns, gap ) {
		if ( window.elementorModules.utils && window.elementorModules.utils.Masonry ) {
			new window.elementorModules.utils.Masonry( {
				container: $container,
				items: $items,
				columnsCount: columns,
				verticalSpaceBetween: gap,
			} ).run();
			return;
		}

		var heights = [];
		$items.css( 'margin-top', '' );
		$items.each( function ( index ) {
			var column = index % columns;
			var row = Math.floor( index / columns );
			var $item = $( this );
			if ( row > 0 ) {
				var rowTop = Math.max.apply( null, heights.slice( 0, columns ) );
				$item.css( 'margin-top', -( rowTop - heights[ column ] ) + gap );
			}
			heights[ column ] = ( heights[ column ] || 0 ) + $item.outerHeight() + gap;
		} );
	}

	/**
	 * Shared listing behaviour.
	 */
	var listing = {
		getDefaultSettings: function () {
			return {
				selectors: {
					container: '.elementor-posts-container',
					post: '.elementor-post',
					thumbnail: '.elementor-post__thumbnail',
					anchor: '.e-load-more-anchor',
					button: '.elementor-button-wrapper .elementor-button',
				},
				classes: {
					fitHeight: 'elementor-fit-height',
					hasItemRatio: 'elementor-has-item-ratio',
					masonry: 'elementor-posts-masonry',
					loading: 'e-load-more-pagination-loading',
					end: 'e-load-more-pagination-end',
					noSpinner: 'e-load-more-no-spinner',
				},
			};
		},

		getDefaultElements: function () {
			var s = this.getSettings( 'selectors' );
			var $container = this.$element.find( s.container ).first();
			return {
				$container: $container,
				$posts: $container.children( s.post ),
				$anchor: this.$element.find( s.anchor ),
				$button: this.$element.find( s.button ),
			};
		},

		settingKey: function ( key ) {
			var skin = this.getElementSettings( '_skin' );
			return skin ? skin + '_' + key : key;
		},

		columns: function () {
			var value = frontend().utils.controls.getResponsiveControlValue( this.getElementSettings(), this.settingKey( 'columns' ) );
			return parseInt( value, 10 ) || 1;
		},

		isMasonry: function () {
			return !! this.getElementSettings( this.settingKey( 'masonry' ) ) && this.columns() > 1;
		},

		fitImages: function () {
			var self = this;
			var classes = this.getSettings( 'classes' );
			var ratio = window.getComputedStyle( this.$element[ 0 ], ':after' ).content;

			this.elements.$container.toggleClass( classes.hasItemRatio, !! ratio.match( /\d/ ) );

			if ( this.isMasonry() ) {
				return;
			}

			this.elements.$posts.each( function () {
				var $thumb = $( this ).find( self.getSettings( 'selectors.thumbnail' ) );
				var img = $thumb.find( 'img' )[ 0 ];
				if ( ! img || ! img.naturalWidth ) {
					return;
				}
				var boxRatio = $thumb.outerHeight() / $thumb.outerWidth();
				var imageRatio = img.naturalHeight / img.naturalWidth;
				$thumb.toggleClass( classes.fitHeight, imageRatio < boxRatio );
			} );
		},

		runMasonry: function () {
			var classes = this.getSettings( 'classes' );
			var $posts = this.elements.$posts;

			$posts.css( { marginTop: '', transitionDuration: '' } );

			if ( ! this.isMasonry() ) {
				this.elements.$container.removeClass( classes.masonry );
				return;
			}

			var gap = deviceValue( this, this.settingKey( 'row_gap' ) );
			if ( null === gap ) {
				gap = cssNumber( this.$element[ 0 ], '--grid-row-gap' );
			}

			this.elements.$container.addClass( classes.masonry );
			layoutMasonry( this.elements.$container, $posts.filter( ':visible' ), this.columns(), gap );
		},

		run: function () {
			var self = this;
			setTimeout( function () {
				self.fitImages();
			}, 0 );
			this.runMasonry();
		},

		bindEvents: function () {
			var self = this;
			this.onResize = function () {
				self.run();
			};
			frontend().elements.$window.on( 'resize', this.onResize );
			this.bindLoadMore();
		},

		unbindEvents: function () {
			frontend().elements.$window.off( 'resize', this.onResize );
			this.elements.$button.off( 'click.obLoadMore' );
			if ( this.observer ) {
				this.observer.disconnect();
			}
		},

		onInit: function () {
			var self = this;
			window.elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );

			if ( ! this.getElementSettings( 'load_more_spinner' ) || ! this.getElementSettings( 'load_more_spinner' ).value ) {
				this.$element.addClass( this.getSettings( 'classes' ).noSpinner );
			}

			this.run();

			if ( $.fn.imagesLoaded ) {
				this.elements.$container.imagesLoaded().always( function () {
					self.run();
				} );
			}
		},

		onElementChange: function () {
			this.run();
		},

		/**
		 * Load more.
		 */
		bindLoadMore: function () {
			var self = this;
			var type = this.getElementSettings( 'pagination_type' );

			if ( ! this.elements.$anchor.length ) {
				return;
			}

			if ( 'load_more_on_click' === type ) {
				this.elements.$button.on( 'click.obLoadMore', function ( event ) {
					event.preventDefault();
					self.loadNextPage();
				} );
			} else if ( 'load_more_infinite_scroll' === type && 'IntersectionObserver' in window ) {
				this.observer = new IntersectionObserver( function ( entries ) {
					if ( entries[ 0 ].isIntersecting ) {
						self.loadNextPage();
					}
				} );
				this.observer.observe( this.elements.$anchor[ 0 ] );
			}
		},

		loadNextPage: function () {
			var self = this;
			var classes = this.getSettings( 'classes' );
			var $anchor = this.elements.$anchor;
			var page = parseInt( $anchor.attr( 'data-page' ), 10 );
			var max = parseInt( $anchor.attr( 'data-max-page' ), 10 );
			var url = $anchor.attr( 'data-next-page' );

			if ( this.loading || ! url || page >= max ) {
				return;
			}

			this.loading = true;
			this.$element.addClass( classes.loading );

			window.fetch( url, { credentials: 'same-origin' } )
				.then( function ( response ) {
					return response.text();
				} )
				.then( function ( html ) {
					var doc = new window.DOMParser().parseFromString( html, 'text/html' );
					var widget = doc.querySelector( '[data-id="' + self.getID() + '"]' );
					if ( ! widget ) {
						throw new Error( 'Listing not found on the next page.' );
					}
					var $next = $( widget );
					var $newPosts = $next.find( self.getSettings( 'selectors.container' ) ).first().children( self.getSettings( 'selectors.post' ) );
					var $newAnchor = $next.find( self.getSettings( 'selectors.anchor' ) );

					self.elements.$container.append( $newPosts );
					self.elements.$posts = self.elements.$container.children( self.getSettings( 'selectors.post' ) );

					$anchor.attr( 'data-page', $newAnchor.attr( 'data-page' ) || page + 1 );
					$anchor.attr( 'data-next-page', $newAnchor.attr( 'data-next-page' ) || '' );

					if ( frontend().elementsHandler && frontend().elementsHandler.runReadyTrigger ) {
						$newPosts.find( '.elementor-element' ).each( function () {
							frontend().elementsHandler.runReadyTrigger( this );
						} );
					}

					if ( parseInt( $anchor.attr( 'data-page' ), 10 ) >= max ) {
						self.$element.addClass( classes.end );
						if ( self.observer ) {
							self.observer.disconnect();
						}
					} else if ( self.observer ) {
						// Observe again, as the add-on does: an anchor that is still in view after the insert
						// reports again and loads the next page; a still observed one never fires a new entry.
						self.observer.unobserve( $anchor[ 0 ] );
						self.observer.observe( $anchor[ 0 ] );
					}

					self.run();
				} )
				.catch( function () {
					self.$element.addClass( classes.end );
				} )
				.then( function () {
					self.loading = false;
					self.$element.removeClass( classes.loading );
				} );
		},
	};

	var makeListing = function () {
		return window.elementorModules.frontend.handlers.Base.extend( listing );
	};

	[ 'classic', 'cards', 'full_content' ].forEach( function ( skin ) {
		window.openBuilderFrontend.addHandler( 'posts', makeListing, skin );
		window.openBuilderFrontend.addHandler( 'archive-posts', makeListing, 'archive_' + skin );
	} );

	/**
	 * Portfolio: same layout helpers plus the filter bar.
	 */
	window.openBuilderFrontend.addHandler( 'portfolio', function () {
		var Listing = makeListing();

		return Listing.extend( {
			getDefaultSettings: function () {
				var settings = Listing.prototype.getDefaultSettings.apply( this, arguments );
				settings.selectors.container = '.elementor-portfolio';
				settings.selectors.post = '.elementor-portfolio-item';
				settings.selectors.filter = '.elementor-portfolio__filter';
				settings.classes.active = 'elementor-active';
				settings.classes.ghost = 'elementor-portfolio-ghost-item';
				settings.transitionDuration = 450;
				return settings;
			},

			getDefaultElements: function () {
				var elements = Listing.prototype.getDefaultElements.apply( this, arguments );
				elements.$filters = this.$element.find( this.getSettings( 'selectors.filter' ) );
				return elements;
			},

			settingKey: function ( key ) {
				return key;
			},

			isMasonry: function () {
				return !! this.getElementSettings( 'masonry' );
			},

			fitImage: function ( $post ) {
				var $thumb = $post.find( this.getSettings( 'selectors.thumbnail' ) );
				var image = $thumb.find( 'img' )[ 0 ];
				if ( ! image ) {
					return;
				}
				$thumb.toggleClass( this.getSettings( 'classes.fitHeight' ), image.naturalHeight / image.naturalWidth < $thumb.outerHeight() / $thumb.outerWidth() );
			},

			fitImages: function () {
				var self = this;
				var ratio = window.getComputedStyle( this.$element[ 0 ], ':after' ).content;
				this.elements.$container.toggleClass( this.getSettings( 'classes.hasItemRatio' ), ! this.isMasonry() && !! ratio.match( /\d/ ) );
				if ( this.isMasonry() ) {
					return;
				}
				this.elements.$posts.each( function () {
					var $post = $( this );
					self.fitImage( $post );
					// Native lazy images can finish long after the initial layout.
					$post.find( self.getSettings( 'selectors.thumbnail' ) + ' img' ).off( 'load.obPortfolio' ).on( 'load.obPortfolio', function () {
						self.fitImage( $post );
					} );
				} );
			},

			runMasonry: function () {
				var $posts = this.elements.$posts;
				var columns = this.columns();
				var enabled = this.isMasonry() && columns >= 2;
				$posts.css( { marginTop: '', transitionDuration: '' } );
				this.elements.$container.toggleClass( this.getSettings( 'classes.masonry' ), enabled );
				if ( ! enabled ) {
					this.elements.$container.height( '' );
					return;
				}
				var gap = deviceValue( this, 'row_gap' );
				if ( null === gap ) {
					var itemGap = this.getElementSettings( 'item_gap' );
					gap = itemGap && itemGap.size;
				}
				layoutMasonry( this.elements.$container, $posts.filter( ':visible' ), columns, gap || 0 );
			},

			run: function () {
				var self = this;
				setTimeout( function () {
					self.fitImages();
				}, 0 );
				if ( $.fn.imagesLoaded ) {
					this.elements.$posts.imagesLoaded().always( function () {
						self.runMasonry();
					} );
				} else {
					this.runMasonry();
				}
				this.setFilter( '__all' );
			},

			onInit: function () {
				window.elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
				this.run();
			},

			bindEvents: function () {
				var self = this;
				Listing.prototype.bindEvents.apply( this, arguments );
				frontend().elements.$window.off( 'resize', this.onResize );
				// Resizing must preserve the selected filter.
				this.onResize = function () {
					self.fitImages();
					self.runMasonry();
					self.arrangeGrid();
				};
				frontend().elements.$window.on( 'resize', this.onResize );
				this.elements.$filters.on( 'click.obPortfolio', function () {
					self.applyFilter( $( this ) );
				} ).on( 'keyup.obPortfolio', function ( event ) {
					if ( 'Enter' === event.key || ' ' === event.key ) {
						self.applyFilter( $( this ) );
					}
				} );
			},

			unbindEvents: function () {
				Listing.prototype.unbindEvents.apply( this, arguments );
				this.elements.$filters.off( '.obPortfolio' );
				this.elements.$posts.find( 'img' ).off( '.obPortfolio' );
				this.clearFilterTimers();
			},

			onElementChange: function ( setting ) {
				var self = this;
				this.fitImages();
				setTimeout( function () {
					self.runMasonry();
					if ( 'classic_item_ratio' === setting ) {
						self.arrangeGrid();
					}
				}, 0 );
			},

			fillColumns: function () {
				var ghostClass = this.getSettings( 'classes.ghost' );
				var columns = this.columns();
				var visible = this.elements.$posts.filter( ':visible' ).length;
				var missing = ( columns - visible % columns ) % columns;
				var $ghosts = this.elements.$container.children( '.' + ghostClass );
				$ghosts.slice( missing ).remove();
				for ( var index = $ghosts.length; index < missing; index++ ) {
					this.elements.$container.append( $( '<div>', { 'class': 'elementor-portfolio-item ' + ghostClass } ) );
				}
			},

			itemOffset: function ( index, width, height ) {
				var columns = this.columns();
				var gap = columns > 1 ? ( this.elements.$container.width() - columns * width ) / ( columns - 1 ) : 0;
				return { start: ( width + gap ) * ( index % columns ), top: ( height + gap ) * Math.floor( index / columns ) };
			},

			clearFilterTimers: function () {
				$.each( this.filterTimers || [], function ( index, timer ) {
					clearTimeout( timer );
				} );
				this.filterTimers = [];
			},

			deferFilter: function ( callback, delay ) {
				this.filterTimers.push( setTimeout( callback, delay || 0 ) );
			},

			arrangeGrid: function () {
				var self = this;
				var $posts = this.elements.$posts;
				var $active = $posts.filter( '.' + this.getSettings( 'classes.active' ) );
				var $leaving = $posts.not( $active ).filter( ':visible' );
				var $entering = $active.filter( ':hidden' );
				var duration = this.getSettings( 'transitionDuration' );

				this.clearFilterTimers();
				$posts.css( 'transition-duration', duration + 'ms' );
				$entering.show();
				this.deferFilter( function () {
					$active.css( 'opacity', 1 );
				} );
				if ( this.isEdit ) {
					this.fitImages();
				}
				this.fillColumns();
				if ( this.isMasonry() ) {
					$leaving.hide();
					this.fillColumns();
					this.runMasonry();
					return;
				}

				$leaving.css( { opacity: 0, transform: 'scale3d(0.2, 0.2, 1)' } );
				var $visible = $posts.filter( ':visible' );
				var $combined = $active.add( $visible );
				var width = $visible.outerWidth();
				var height = $visible.outerHeight();
				var translate = function ( $item, targetIndex ) {
					var from = self.itemOffset( $combined.index( $item ), width, height );
					var to = self.itemOffset( targetIndex, width, height );
					var x = ( to.start - from.start ) * ( frontend().config.is_rtl ? -1 : 1 );
					return 'translate3d(' + x + 'px, ' + ( to.top - from.top ) + 'px, 0)';
				};
				$active.filter( ':visible' ).each( function () {
					var $item = $( this );
					$item.css( { transitionDuration: '', transform: translate( $item, $visible.index( $item ) ) } );
				} );
				this.deferFilter( function () {
					$active.each( function ( index ) {
						var $item = $( this );
						$item.css( 'transition-duration', duration + 'ms' );
						self.deferFilter( function () {
							$item.css( 'transform', translate( $item, index ) );
						} );
					} );
				} );
				this.deferFilter( function () {
					$leaving.hide();
					$active.css( { transitionDuration: '', transform: 'translate3d(0px, 0px, 0px)' } );
					self.fillColumns();
				}, duration );
			},

			setFilter: function ( term ) {
				var active = this.getSettings( 'classes.active' );
				var $posts = this.elements.$posts;
				var $show = '__all' === term ? $posts : $posts.filter( '.elementor-filter-' + term );
				this.elements.$filters.removeClass( active ).filter( function () {
					return String( $( this ).data( 'filter' ) ) === term;
				} ).addClass( active );
				$posts.not( $show ).removeClass( active );
				$show.addClass( active );
				this.arrangeGrid();
			},

			applyFilter: function ( $filter ) {
				this.setFilter( String( $filter.data( 'filter' ) ) );
			},
		} );
	} );
}( jQuery ) );
