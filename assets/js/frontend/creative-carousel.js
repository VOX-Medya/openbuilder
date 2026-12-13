/**
 * OpenBuilder: media carousel, testimonial carousel and reviews widgets.
 */
( function ( $ ) {
	'use strict';

	function createCarousel( testimonial ) {
		return elementorModules.frontend.handlers.Base.extend( {
			swipers: null,

			getDefaultSettings: function () {
				return {
					selectors: {
						main: '.elementor-main-swiper',
						thumbs: '.elementor-thumbnails-swiper',
						slide: '.swiper-slide',
					},
					slidesPerView: {
						widescreen: 3, desktop: 3, laptop: 3, tablet_extra: 3,
						tablet: 2, mobile_extra: 2, mobile: 1,
					},
					thumbsPerView: {
						widescreen: 5, desktop: 5, laptop: 5, tablet_extra: 5,
						tablet: 4, mobile_extra: 4, mobile: 3,
					},
				};
			},

			getDefaultElements: function () {
				var sel = this.getSettings( 'selectors' );
				var $main = this.$element.find( sel.main ).not( sel.thumbs ).first();
				return {
					$main: $main,
					$thumbs: this.$element.find( sel.thumbs ),
					$slides: $main.find( sel.slide ),
				};
			},

			count: function () {
				return this.elements.$slides.length;
			},

			suffix: function ( device ) {
				return ! device || 'desktop' === device ? '' : '_' + device;
			},

			isSlideshow: function () {
				return ! testimonial && 'slideshow' === this.getElementSettings( 'skin' );
			},

			devicePerView: function ( device, thumbs ) {
				var key = ( thumbs ? 'slideshow_' : '' ) + 'slides_per_view' + this.suffix( device );
				var defaults = this.getSettings( thumbs ? 'thumbsPerView' : 'slidesPerView' );
				var fallback = testimonial ? 1 : defaults[ device ];
				return Math.min( this.count(), +this.getElementSettings( key ) || fallback );
			},

			perView: function ( device ) {
				if ( this.isSlideshow() ) {
					return 1;
				}
				return 'slide' === this.effect() || ( ! testimonial && 'coverflow' === this.getElementSettings( 'skin' ) ) ? this.devicePerView( device ) : 1;
			},

			perGroup: function ( device ) {
				if ( 'slide' !== this.effect() ) {
					return 1;
				}
				return Math.min( this.count(), +this.getElementSettings( 'slides_to_scroll' + this.suffix( device ) ) || 1 );
			},

			gap: function ( device ) {
				var value = this.getElementSettings( 'space_between' + this.suffix( device ) );
				return value && value.size || 0;
			},

			effect: function () {
				if ( testimonial ) {
					return 'slide';
				}
				return 'coverflow' === this.getElementSettings( 'skin' ) ? 'coverflow' : this.getElementSettings( 'effect' );
			},

			initialSlide: function () {
				var active = this.getEditSettings( 'activeItemIndex' );
				return active ? active - 1 : 0;
			},

			responsiveOptions: function ( thumbs ) {
				var self = this;
				var points = elementorFrontend.config.responsive.activeBreakpoints;
				var options = {};
				Object.keys( points ).forEach( function ( device ) {
					var point = {
						slidesPerView: thumbs ? self.devicePerView( device, true ) : self.perView( device ),
						spaceBetween: self.gap( device ),
					};
					if ( ! thumbs ) {
						point.slidesPerGroup = self.perGroup( device );
					}
					options[ points[ device ].value ] = point;
				} );
				return options;
			},

			options: function () {
				var s = this.getElementSettings();
				var options = {
					grabCursor: true,
					initialSlide: this.initialSlide(),
					slidesPerView: this.perView( 'desktop' ),
					slidesPerGroup: this.perGroup( 'desktop' ),
					spaceBetween: this.gap(),
					loop: 'yes' === s.loop,
					speed: s.speed,
					effect: this.effect(),
					preventClicksPropagation: false,
					slideToClickedSlide: true,
					handleElementorBreakpoints: true,
				};

				// Swiper's lazy module handles data-background and disables image preloading.
				if ( 'yes' === s.lazyload ) {
					options.lazy = { loadPrevNext: true, loadPrevNextAmount: 1 };
				}
				if ( s.show_arrows ) {
					options.navigation = {
						prevEl: '.elementor-swiper-button-prev',
						nextEl: '.elementor-swiper-button-next',
					};
				}
				if ( s.pagination ) {
					options.pagination = { el: '.swiper-pagination', type: s.pagination, clickable: true };
				}
				if ( 'cube' !== this.effect() && ! this.isSlideshow() ) {
					options.breakpoints = this.responsiveOptions( false );
				}
				if ( ! this.isEdit && s.autoplay ) {
					options.autoplay = { delay: s.autoplay_speed, disableOnInteraction: !! s.pause_on_interaction };
				}
				if ( this.isSlideshow() ) {
					options.loopedSlides = this.count();
					delete options.pagination;
				}

				// Leave coverflow geometry and centering at Swiper's defaults.
				return options;
			},

			thumbsOptions: function () {
				var s = this.getElementSettings();
				var options = {
					slidesPerView: this.devicePerView( 'desktop', true ),
					initialSlide: this.initialSlide(),
					centeredSlides: s.centered_slides,
					slideToClickedSlide: true,
					spaceBetween: this.gap(),
					loopedSlides: this.count(),
					loop: 'yes' === s.loop,
					breakpoints: this.responsiveOptions( true ),
					handleElementorBreakpoints: true,
				};
				if ( 'yes' === s.lazyload ) {
					options.lazy = { loadPrevNext: true, loadPrevNextAmount: 1 };
				}
				return options;
			},

			make: function ( $container, options ) {
				var SwiperClass = elementorFrontend.utils.swiper;
				return Promise.resolve( new SwiperClass( $container, options ) );
			},

			onInit: function () {
				var self = this;
				elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
				this.swipers = {};
				if ( this.count() < 2 || ! this.elements.$main.length ) {
					return;
				}

				return this.make( this.elements.$main, this.options() ).then( function ( swiper ) {
					self.swipers.main = swiper;
					self.pauseOnHover();
					self.elements.$main.data( 'swiper', swiper );
					if ( self.isSlideshow() && self.elements.$thumbs.length ) {
						return self.make( self.elements.$thumbs, self.thumbsOptions() ).then( function ( thumbs ) {
							self.swipers.thumbs = thumbs;
							swiper.controller.control = thumbs;
							self.elements.$thumbs.data( 'swiper', thumbs );
							thumbs.controller.control = swiper;
						} );
					}
				} );
			},

			pauseOnHover: function () {
				var swiper = this.swipers.main;
				this.elements.$main.off( '.obCarousel' );
				if ( 'yes' !== this.getElementSettings( 'pause_on_hover' ) || ! swiper || ! swiper.autoplay ) {
					return;
				}
				this.elements.$main.on( 'mouseenter.obCarousel', function () {
					swiper.autoplay.stop();
				} ).on( 'mouseleave.obCarousel', function () {
					swiper.autoplay.start();
				} );
			},

			onDestroy: function () {
				this.elements.$main.off( '.obCarousel' );
				$.each( this.swipers || {}, function ( key, swiper ) {
					if ( swiper && swiper.destroy ) {
						swiper.destroy( true, true );
					}
				} );
				elementorModules.frontend.handlers.Base.prototype.onDestroy.apply( this, arguments );
			},

			onElementChange: function ( setting ) {
				var swiper = this.swipers && this.swipers.main;
				var s = this.getElementSettings();
				if ( ! swiper ) {
					return;
				}
				if ( 0 === setting.indexOf( 'width' ) ) {
					swiper.update();
					if ( this.swipers.thumbs ) {
						this.swipers.thumbs.update();
					}
					return;
				}
				if ( 0 === setting.indexOf( 'space_between' ) ) {
					var device = setting.replace( 'space_between', '' ).replace( /^_/, '' ) || 'desktop';
					var point = elementorFrontend.config.responsive.activeBreakpoints[ device ];
					if ( point && swiper.params.breakpoints ) {
						swiper.params.breakpoints[ point.value ].spaceBetween = this.gap( device );
					}
					swiper.params.spaceBetween = this.gap( device );
				} else if ( 'pause_on_hover' === setting ) {
					this.pauseOnHover();
				} else if ( 'autoplay' === setting || 'autoplay_speed' === setting ) {
					swiper.params.autoplay = 'autoplay' === setting && ! s.autoplay ? false : {
						delay: s.autoplay_speed,
						disableOnInteraction: 'yes' === s.pause_on_interaction,
					};
				} else if ( 'pause_on_interaction' === setting ) {
					swiper.params.disableOnInteraction = 'yes' === s.pause_on_interaction;
				} else if ( 'speed' === setting ) {
					swiper.params.speed = s.speed;
				} else {
					return;
				}
				swiper.update();
			},

			onEditSettingsChange: function ( setting ) {
				if ( 'activeItemIndex' === setting && this.swipers && this.swipers.main ) {
					this.swipers.main.slideToLoop( this.initialSlide() );
				}
			},
		} );
	}

	openBuilderFrontend.addHandler( 'media-carousel', function () {
		return createCarousel( false );
	} );
	[ 'testimonial-carousel', 'reviews' ].forEach( function ( name ) {
		openBuilderFrontend.addHandler( name, function () {
			return createCarousel( true );
		} );
	} );
}( jQuery ) );
