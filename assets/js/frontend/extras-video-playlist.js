/**
 * OpenBuilder: Video Playlist widget.
 *
 * Switches videos, builds the players (YouTube, Vimeo, self hosted), marks
 * watched videos, plays the next one, and runs the inner tabs.
 */
( function ( $, window ) {
	'use strict';

	openBuilderFrontend.addHandler( 'video-playlist', function () {
		return elementorModules.frontend.handlers.Base.extend( {
			getDefaultSettings: function () {
				return {
					selectors: {
						titles: '.e-tabs-items .e-tab-title',
						panels: '.e-tabs-content-wrapper > .e-tab-content',
						innerPanels: '.e-tabs-inner-tabs > .e-tab-content',
						itemsWrapper: '.e-tabs-items-wrapper',
						items: '.e-tabs-items',
						toggle: '.e-tabs-toggle-videos-display-button',
					},
				};
			},

			getDefaultElements: function () {
				var s = this.getSettings( 'selectors' );
				return {
					$titles: this.$element.find( s.titles ),
					$panels: this.$element.find( s.panels ),
					$innerPanels: this.$element.find( s.innerPanels ),
					$itemsWrapper: this.$element.find( s.itemsWrapper ),
					$items: this.$element.find( s.items ),
					$toggle: this.$element.find( s.toggle ),
				};
			},

			onInit: function () {
				var self = this;
				var settings;
				var start = 1;

				elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
				settings = this.getElementSettings();
				this.players = {};
				this.storageKey = 'openbuilder-video-playlist-' + this.getID();
				this.restoreWatched();
				this.updateShadows();
				this.initInnerTabs();

				start = this.tabFromUrl() || 1;
				this.activate( start, false );

				if ( 'yes' === settings.lazy_load && window.IntersectionObserver ) {
					var observer = new IntersectionObserver( function ( entries ) {
						if ( entries[ 0 ].isIntersecting ) {
							observer.disconnect();
							self.loadFirst( start );
						}
					} );
					observer.observe( this.$element[ 0 ] );
				} else {
					this.loadFirst( start );
				}
			},

			bindEvents: function () {
				var self = this;

				this.elements.$titles.on( 'click', function () {
					self.activate( parseInt( $( this ).attr( 'data-tab' ), 10 ), true );
				} ).on( 'keydown', function ( event ) {
					self.onKeyDown( event, $( this ) );
				} );

				this.$element.on( 'click', '.elementor-custom-embed-image-overlay', function () {
					$( this ).remove();
					self.play( self.current, true );
				} );

				this.elements.$toggle.on( 'click', function () {
					$( this ).toggleClass( 'rotate-up rotate-down' );
					self.elements.$itemsWrapper.slideToggle( 'fast' );
				} );

				this.elements.$items.on( 'scroll', this.updateShadows.bind( this ) );
			},

			onKeyDown: function ( event, $title ) {
				var $all = this.elements.$titles;
				var index = $all.index( $title );
				var next = null;

				if ( 'ArrowDown' === event.key || 'ArrowRight' === event.key ) {
					next = $all.eq( ( index + 1 ) % $all.length );
				} else if ( 'ArrowUp' === event.key || 'ArrowLeft' === event.key ) {
					next = $all.eq( ( index - 1 + $all.length ) % $all.length );
				} else if ( 'Enter' === event.key || ' ' === event.key ) {
					event.preventDefault();
					this.activate( parseInt( $title.attr( 'data-tab' ), 10 ), true );
					return;
				}
				if ( next ) {
					event.preventDefault();
					next.trigger( 'focus' );
				}
			},

			tabFromUrl: function () {
				var params;
				var wanted;
				var found = 0;

				if ( ! window.URLSearchParams ) {
					return 0;
				}
				params = new URLSearchParams( window.location.search );
				if ( params.get( 'playlist' ) !== this.getID() ) {
					return 0;
				}
				wanted = ( params.get( 'video' ) || '' ).toLowerCase();
				this.elements.$panels.each( function () {
					var title = String( $( this ).attr( 'data-video-title' ) || '' ).toLowerCase().replace( /\s+/g, '+' );
					if ( ! found && wanted && title === wanted ) {
						found = parseInt( $( this ).attr( 'data-tab' ), 10 );
					}
				} );
				return found;
			},

			panel: function ( number ) {
				return this.elements.$panels.filter( '[data-tab="' + number + '"]' );
			},

			activate: function ( number, autoplay ) {
				var $title = this.elements.$titles.filter( '[data-tab="' + number + '"]' );
				var $panel = this.panel( number );

				// A playlist can start with a section, which has a panel but no title: the add-on still opens that panel.
				if ( ! $title.length && ! $panel.length ) {
					return;
				}
				if ( this.current && this.current !== number ) {
					this.pause( this.current );
				}
				this.current = number;

				this.elements.$titles.removeClass( 'e-active' ).attr( { 'aria-selected': 'false', tabindex: '-1' } );
				$title.addClass( 'e-active' ).attr( { 'aria-selected': 'true', tabindex: '0' } );

				this.elements.$panels.removeClass( 'e-active' ).attr( 'hidden', 'hidden' ).hide();
				$panel.addClass( 'e-active' ).prop( 'hidden', false ).show();

				this.elements.$innerPanels.removeClass( 'e-active' ).attr( 'hidden', 'hidden' ).hide();
				this.elements.$innerPanels.filter( '[data-tab="' + number + '"]' ).addClass( 'e-active' ).prop( 'hidden', false ).show();
				this.measureInnerTabs();

				if ( autoplay ) {
					$panel.find( '.elementor-custom-embed-image-overlay' ).remove();
					this.play( number, true );
				}
			},

			loadFirst: function ( number ) {
				var settings = this.getElementSettings();
				var $panel = this.panel( number );

				if ( $panel.find( '.elementor-custom-embed-image-overlay' ).length ) {
					return;
				}
				this.play( number, 'yes' === settings.autoplay_on_load );
			},

			play: function ( number, start ) {
				var player = this.players[ number ];

				if ( player ) {
					if ( start ) {
						player.play();
					}
					return;
				}
				this.players[ number ] = this.createPlayer( this.panel( number ), number, start );
			},

			pause: function ( number ) {
				if ( this.players[ number ] ) {
					this.players[ number ].pause();
				}
			},

			createPlayer: function ( $panel, number, autoplay ) {
				var self = this;
				var type = $panel.attr( 'data-video-type' );
				var url = $panel.attr( 'data-video-url' );
				var host = $panel.children( 'div' ).first();
				var onEnd = function () {
					self.onEnded( number );
				};
				var utils = window.elementorFrontend && elementorFrontend.utils;

				if ( ! url || 'section' === type ) {
					return null;
				}

				if ( 'youtube' === type && utils && utils.youtube ) {
					return this.youtubePlayer( host, url, autoplay, onEnd );
				}
				if ( 'vimeo' === type && utils && utils.vimeo ) {
					return this.vimeoPlayer( host, url, autoplay, onEnd );
				}
				return this.videoPlayer( host, url, autoplay, onEnd );
			},

			youtubePlayer: function ( $host, url, autoplay, onEnd ) {
				var api = elementorFrontend.utils.youtube;
				var id = api.getVideoIDFromURL( url );
				var wrapper = { yt: null, wanted: autoplay };
				var $target = $( '<div>' ).appendTo( $host.empty() );

				api.onApiReady( function ( YT ) {
					wrapper.yt = new YT.Player( $target[ 0 ], {
						videoId: id,
						width: '100%',
						playerVars: { autoplay: autoplay ? 1 : 0, rel: 0, playsinline: 1 },
						events: {
							onReady: function ( event ) {
								if ( wrapper.wanted ) {
									event.target.playVideo();
								}
							},
							onStateChange: function ( event ) {
								if ( YT.PlayerState.ENDED === event.data ) {
									onEnd();
								}
							},
						},
					} );
				} );

				return {
					play: function () {
						wrapper.wanted = true;
						if ( wrapper.yt && wrapper.yt.playVideo ) {
							wrapper.yt.playVideo();
						}
					},
					pause: function () {
						wrapper.wanted = false;
						if ( wrapper.yt && wrapper.yt.pauseVideo ) {
							wrapper.yt.pauseVideo();
						}
					},
				};
			},

			vimeoPlayer: function ( $host, url, autoplay, onEnd ) {
				var wrapper = { player: null, wanted: autoplay };

				elementorFrontend.utils.vimeo.onApiReady( function ( Vimeo ) {
					wrapper.player = new Vimeo.Player( $host.empty()[ 0 ], { url: url, autoplay: autoplay, width: 640 } );
					wrapper.player.on( 'ended', onEnd );
					if ( wrapper.wanted ) {
						wrapper.player.play();
					}
				} );

				return {
					play: function () {
						wrapper.wanted = true;
						if ( wrapper.player ) {
							wrapper.player.play();
						}
					},
					pause: function () {
						wrapper.wanted = false;
						if ( wrapper.player ) {
							wrapper.player.pause();
						}
					},
				};
			},

			videoPlayer: function ( $host, url, autoplay, onEnd ) {
				var video = document.createElement( 'video' );

				video.src = url;
				video.controls = true;
				video.setAttribute( 'playsinline', '' );
				video.style.width = '100%';
				video.addEventListener( 'ended', onEnd );
				$host.empty().append( video );
				if ( autoplay ) {
					video.play();
				}

				return {
					play: function () {
						video.play();
					},
					pause: function () {
						video.pause();
					},
				};
			},

			onEnded: function ( number ) {
				var settings = this.getElementSettings();
				var numbers = this.elements.$titles.map( function () {
					return parseInt( $( this ).attr( 'data-tab' ), 10 );
				} ).get();
				var position = numbers.indexOf( number );

				if ( 'yes' === settings.show_watched_indication ) {
					this.markWatched( number );
				}
				if ( 'yes' === settings.autoplay_next && position > -1 && position < numbers.length - 1 ) {
					this.activate( numbers[ position + 1 ], true );
				}
			},

			markWatched: function ( number ) {
				var watched = this.readWatched();

				this.elements.$titles.filter( '[data-tab="' + number + '"]' ).addClass( 'watched-video' );
				if ( watched.indexOf( number ) < 0 ) {
					watched.push( number );
				}
				try {
					window.localStorage.setItem( this.storageKey, JSON.stringify( watched ) );
				} catch ( e ) {}
			},

			readWatched: function () {
				try {
					return JSON.parse( window.localStorage.getItem( this.storageKey ) || '[]' ) || [];
				} catch ( e ) {
					return [];
				}
			},

			restoreWatched: function () {
				var self = this;

				if ( 'yes' !== this.getElementSettings( 'show_watched_indication' ) ) {
					return;
				}
				this.readWatched().forEach( function ( number ) {
					self.elements.$titles.filter( '[data-tab="' + number + '"]' ).addClass( 'watched-video' );
				} );
			},

			updateShadows: function () {
				var items = this.elements.$items[ 0 ];

				if ( ! items ) {
					return;
				}
				this.elements.$itemsWrapper.toggleClass( 'top-shadow', items.scrollTop > 0 );
				this.elements.$itemsWrapper.toggleClass( 'bottom-shadow', items.scrollTop + items.clientHeight < items.scrollHeight - 1 );
			},

			initInnerTabs: function () {
				var self = this;

				this.elements.$innerPanels.each( function () {
					var $panel = $( this );
					var $titles = $panel.find( '.e-inner-tabs-wrapper .e-inner-tab-title' );
					var $mobileTitles = $panel.find( '.e-tab-mobile-title' );
					var $contents = $panel.find( '.e-inner-tab-content' );
					var select = function ( index ) {
						$titles.removeClass( 'e-inner-tab-active' ).eq( index ).addClass( 'e-inner-tab-active' );
						$mobileTitles.removeClass( 'e-inner-tab-active' ).eq( index ).addClass( 'e-inner-tab-active' );
						$contents.removeClass( 'e-inner-tab-active' ).attr( 'hidden', 'hidden' );
						$contents.eq( index ).addClass( 'e-inner-tab-active' ).prop( 'hidden', false );
						self.measureInnerTabs();
					};

					$titles.on( 'click keydown', function ( event ) {
						if ( 'keydown' === event.type && 'Enter' !== event.key && ' ' !== event.key ) {
							return;
						}
						event.preventDefault();
						select( $titles.index( this ) );
					} );
					$mobileTitles.on( 'click', function () {
						select( $mobileTitles.index( this ) );
					} );
					$contents.find( '.e-inner-tab-buttons button' ).on( 'click', function () {
						var $content = $( this ).closest( '.e-inner-tab-content' );
						var expand = $( this ).hasClass( 'show-button' );
						$content.toggleClass( 'show-full-height', expand );
						$content.find( '.e-inner-tab-buttons button' ).each( function () {
							$( this ).toggle( $( this ).hasClass( 'show-button' ) !== expand );
						} );
					} );
				} );
			},

			measureInnerTabs: function () {
				this.elements.$innerPanels.find( '.e-inner-tab-content.collapsible.e-inner-tab-active' ).each( function () {
					var $content = $( this );
					var text = $content.find( '.e-inner-tab-text' )[ 0 ];
					if ( text ) {
						$content.toggleClass( 'show-inner-tab-buttons', text.scrollHeight > text.clientHeight + 1 );
					}
				} );
			},
		} );
	} );
}( jQuery, window ) );
