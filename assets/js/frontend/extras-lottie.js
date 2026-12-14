/**
 * OpenBuilder: Lottie widget.
 *
 * Loads the animation with lottie-web and plays it on the chosen trigger.
 */
( function ( $, window ) {
	'use strict';

	openBuilderFrontend.addHandler( 'lottie', function () {
		return elementorModules.frontend.handlers.Base.extend( {
			getDefaultSettings: function () {
				return {
					selectors: {
						container: '.e-lottie__container',
						link: '.e-lottie__container__link',
						animation: '.e-lottie__animation',
					},
				};
			},

			getDefaultElements: function () {
				var s = this.getSettings( 'selectors' );
				return {
					$container: this.$element.find( s.container ),
					$link: this.$element.find( s.link ),
					$animation: this.$element.find( s.animation ),
				};
			},

			onInit: function () {
				elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
				this.state = { played: false, hovered: false, direction: 1 };

				if ( ! window.lottie || ! this.elements.$animation.length ) {
					return;
				}

				if ( 'yes' === this.getElementSettings( 'lazyload' ) ) {
					this.whenVisible( this.start.bind( this ), true );
				} else {
					this.start();
				}
			},

			onDestroy: function () {
				elementorModules.frontend.handlers.Base.prototype.onDestroy.apply( this, arguments );
				if ( this.observer ) {
					this.observer.disconnect();
				}
				if ( this.scrollHandler ) {
					window.removeEventListener( 'scroll', this.scrollHandler );
				}
				if ( this.anim ) {
					this.anim.destroy();
				}
			},

			path: function () {
				var s = this.getElementSettings();
				var config = ( window.OpenBuilderFrontendConfig && window.OpenBuilderFrontendConfig.lottie ) || {};
				var url = '';

				if ( 'external_url' === s.source && s.source_external_url ) {
					url = s.source_external_url.url;
				} else if ( s.source_json ) {
					url = s.source_json.url;
				}
				return url || config.defaultAnimationUrl;
			},

			start: function () {
				var s = this.getElementSettings();

				this.elements.$animation.empty();
				this.anim = window.lottie.loadAnimation( {
					container: this.elements.$animation[ 0 ],
					path: this.path(),
					renderer: s.renderer || 'svg',
					autoplay: false,
					loop: this.loopValue(),
					name: 'lottie-widget',
				} );

				this.anim.addEventListener( 'DOMLoaded', this.onLoaded.bind( this ) );
			},

			loopValue: function () {
				var s = this.getElementSettings();
				var times;

				if ( 'yes' !== s.loop ) {
					return false;
				}
				times = s.number_of_times ? parseInt( s.number_of_times, 10 ) : 0;
				return times > 0 ? times - 1 : true;
			},

			onLoaded: function () {
				var s = this.getElementSettings();
				var total = this.anim.totalFrames;
				var start = s.start_point && '' !== s.start_point.size ? Number( s.start_point.size ) : 0;
				var end = s.end_point && '' !== s.end_point.size ? Number( s.end_point.size ) : 100;

				this.firstFrame = Math.round( total * start / 100 );
				this.lastFrame = Math.round( total * end / 100 );
				if ( this.lastFrame <= this.firstFrame ) {
					this.lastFrame = total;
				}

				this.anim.setSpeed( s.play_speed && s.play_speed.size ? Number( s.play_speed.size ) : 1 );
				this.state.direction = 'yes' === s.reverse_animation ? -1 : 1;
				this.anim.setDirection( this.state.direction );
				this.anim.playSegments( [ this.firstFrame, this.lastFrame ], true );
				this.anim.goToAndStop( this.state.direction > 0 ? 0 : this.lastFrame - this.firstFrame, true );

				this.anim.addEventListener( 'complete', this.onComplete.bind( this ) );

				switch ( s.trigger ) {
					case 'on_click':
						this.bindClick();
						break;
					case 'on_hover':
						this.bindHover();
						break;
					case 'bind_to_scroll':
						this.bindScroll();
						break;
					case 'none':
						this.play();
						break;
					default:
						this.whenVisible( this.play.bind( this ), false, this.pause.bind( this ) );
				}
			},

			play: function () {
				this.state.played = true;
				this.anim.setDirection( this.state.direction );
				this.anim.play();
			},

			pause: function () {
				this.anim.pause();
			},

			onComplete: function () {
				var s = this.getElementSettings();
				var link = this.elements.$link;
				var timeout;

				// The editor preview never leaves the page.
				if ( 'on_click' === s.trigger && link.length && ! elementorFrontend.isEditMode() ) {
					timeout = s.link_timeout && s.link_timeout.size ? Number( s.link_timeout.size ) : 0;
					setTimeout( function () {
						var href = link.attr( 'href' );
						if ( '_blank' === link.attr( 'target' ) ) {
							window.open( href, '_blank' );
						} else {
							window.location.href = href;
						}
					}, timeout );
				}
			},

			bindClick: function () {
				var self = this;
				var target = this.elements.$link.length ? this.elements.$link : this.elements.$container;

				target.on( 'click', function ( event ) {
					if ( self.elements.$link.length ) {
						event.preventDefault();
					}
					self.anim.goToAndStop( 0, true );
					self.play();
				} );
			},

			hoverArea: function () {
				var area = this.getElementSettings( 'hover_area' );
				var map = { column: '.elementor-column', section: '.elementor-section', container: '.e-con' };

				if ( map[ area ] ) {
					var $area = this.$element.closest( map[ area ] );
					if ( $area.length ) {
						return $area;
					}
				}
				return this.elements.$container;
			},

			bindHover: function () {
				var self = this;
				var out = this.getElementSettings( 'on_hover_out' );

				this.hoverArea().on( 'mouseenter', function () {
					self.state.hovered = true;
					self.anim.setDirection( self.state.direction );
					self.anim.play();
				} ).on( 'mouseleave', function () {
					self.state.hovered = false;
					if ( 'reverse' === out ) {
						self.anim.setDirection( -self.state.direction );
						self.anim.play();
					} else if ( 'pause' === out ) {
						self.anim.pause();
					} else {
						self.anim.goToAndStop( self.state.direction > 0 ? 0 : self.lastFrame - self.firstFrame, true );
					}
				} );
			},

			bindScroll: function () {
				var self = this;
				var s = this.getElementSettings();
				var range = s.viewport && s.viewport.sizes ? s.viewport.sizes : { start: 0, end: 100 };
				var frames = this.lastFrame - this.firstFrame;

				this.scrollHandler = function () {
					var progress;
					if ( 'page' === s.effects_relative_to ) {
						var max = document.documentElement.scrollHeight - window.innerHeight;
						progress = max > 0 ? window.scrollY / max * 100 : 0;
					} else {
						var rect = self.elements.$container[ 0 ].getBoundingClientRect();
						var total = window.innerHeight + rect.height;
						progress = ( window.innerHeight - rect.top ) / total * 100;
					}
					progress = ( progress - range.start ) / Math.max( 1, range.end - range.start );
					progress = Math.min( 1, Math.max( 0, progress ) );
					self.anim.goToAndStop( Math.round( frames * progress ), true );
				};
				window.addEventListener( 'scroll', this.scrollHandler, { passive: true } );
				this.scrollHandler();
			},

			whenVisible: function ( onEnter, once, onLeave ) {
				var self = this;
				var range = this.getElementSettings( 'viewport' );
				var margin = '0px';

				if ( ! window.IntersectionObserver ) {
					onEnter();
					return;
				}
				if ( range && range.sizes && ! once ) {
					margin = '-' + Number( range.sizes.start || 0 ) + '% 0px -' + ( 100 - Number( range.sizes.end || 100 ) ) + '% 0px';
				}

				this.observer = new IntersectionObserver( function ( entries ) {
					entries.forEach( function ( entry ) {
						if ( entry.isIntersecting ) {
							onEnter();
							if ( once ) {
								self.observer.disconnect();
							}
						} else if ( onLeave ) {
							onLeave();
						}
					} );
				}, { rootMargin: margin } );
				this.observer.observe( this.$element[ 0 ] );
			},
		} );
	} );
}( jQuery, window ) );
