/**
 * OpenBuilder: loop carousel widget, and the carousel base the nested
 * carousel reuses (window.openBuilderLoopCarousel).
 *
 * Reads the per-device "slides to show", "slides to scroll" and spacing
 * settings and starts Swiper on the widget's own container.
 */
( function ( $, window ) {
	'use strict';

	var frontend = function () {
		return window.elementorFrontend;
	};

	/**
	 * Translated text from the localized settings (PHP), with the English text as fallback.
	 *
	 * @param {string} key      Key of the i18n settings.
	 * @param {string} fallback English text.
	 * @return {string}
	 */
	function i18n( key, fallback ) {
		var texts = ( window.OpenBuilderFrontendConfig && window.OpenBuilderFrontendConfig.i18n ) || {};
		return texts[ key ] || fallback;
	}

	/**
	 * Builds a carousel handler class.
	 *
	 * @param {Object} config Selectors: container, slide; defaultPerView.
	 * @return {Function}
	 */
	function createCarousel( config ) {
		return window.elementorModules.frontend.handlers.Base.extend( {
			swiper: null,

			getDefaultSettings: function () {
				return {
					selectors: {
						container: config.container,
						slide: config.slide,
						prev: '.elementor-swiper-button-prev',
						next: '.elementor-swiper-button-next',
						pagination: '.swiper-pagination',
					},
				};
			},

			/**
			 * Elements of this widget only, not of carousels nested in it.
			 *
			 * @param {string} selector Selector.
			 * @return {jQuery}
			 */
			own: function ( selector ) {
				var element = this.$element[ 0 ];
				return this.$element.find( selector ).filter( function () {
					return $( this ).closest( '.elementor-widget' )[ 0 ] === element;
				} );
			},

			getDefaultElements: function () {
				var s = this.getSettings( 'selectors' );
				var $container = this.own( s.container ).first();
				return {
					$container: $container,
					$slides: $container.find( '> .swiper-wrapper > ' + s.slide ),
				};
			},

			count: function () {
				return this.elements.$slides.length;
			},

			setting: function ( key, device ) {
				var settings = this.getElementSettings();
				if ( ! device || 'desktop' === device ) {
					return settings[ key ];
				}
				return frontend().utils.controls.getResponsiveControlValue( settings, key, '', device );
			},

			perView: function ( device ) {
				var value = parseInt( this.setting( 'slides_to_show', device ), 10 );
				return value || config.defaultPerView;
			},

			perGroup: function ( device ) {
				var value = parseInt( this.setting( 'slides_to_scroll', device ), 10 );
				return value || 1;
			},

			gap: function ( device ) {
				var value = frontend().utils.controls.getResponsiveControlValue( this.getElementSettings(), 'image_spacing_custom', 'size', device );
				value = Number( value );
				return isNaN( value ) ? 0 : value;
			},

			options: function () {
				var self = this;
				var s = this.getElementSettings();
				var selectors = this.getSettings( 'selectors' );
				var breakpoints = frontend().config.responsive.activeBreakpoints;
				var options = {
					slidesPerView: this.perView( 'desktop' ),
					slidesPerGroup: this.perGroup( 'desktop' ),
					spaceBetween: this.gap( 'desktop' ),
					loop: 'yes' === s.infinite,
					speed: Number( s.speed ) || 500,
					grabCursor: true,
					handleElementorBreakpoints: true,
					breakpoints: {},
					a11y: {
						enabled: true,
						prevSlideMessage: this.own( selectors.prev ).attr( 'aria-label' ) || i18n( 'carouselPrevSlide', 'Previous slide' ),
						nextSlideMessage: this.own( selectors.next ).attr( 'aria-label' ) || i18n( 'carouselNextSlide', 'Next slide' ),
						firstSlideMessage: i18n( 'carouselFirstSlide', 'This is the first slide' ),
						lastSlideMessage: i18n( 'carouselLastSlide', 'This is the last slide' ),
					},
					on: {
						slideChange: function () {
							self.onSlideChange( this );
						},
					},
				};

				Object.keys( breakpoints ).forEach( function ( device ) {
					options.breakpoints[ breakpoints[ device ].value ] = {
						slidesPerView: self.perView( device ),
						slidesPerGroup: self.perGroup( device ),
						spaceBetween: self.gap( device ),
					};
				} );

				if ( 'yes' === s.autoplay ) {
					options.autoplay = {
						delay: Number( s.autoplay_speed ) || 5000,
						disableOnInteraction: 'yes' === s.pause_on_interaction,
					};
				}

				if ( 'yes' === s.arrows ) {
					options.navigation = {
						prevEl: this.own( selectors.prev )[ 0 ],
						nextEl: this.own( selectors.next )[ 0 ],
					};
				}

				if ( s.pagination ) {
					options.pagination = {
						el: this.own( selectors.pagination )[ 0 ],
						type: s.pagination,
						clickable: true,
					};
				}

				return this.adjust( options );
			},

			adjust: function ( options ) {
				return options;
			},

			onSlideChange: function () {},

			applyOffset: function () {
				var side = this.getElementSettings( 'offset_sides' );
				var $container = this.elements.$container;
				$container.removeClass( 'offset-left offset-right offset-both' );
				if ( side && 'none' !== side && 'yes' === this.getElementSettings( 'infinite' ) ) {
					$container.addClass( 'offset-' + side );
				}
			},

			onInit: function () {
				var self = this;

				window.elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );

				if ( ! this.elements.$container.length || ! this.count() ) {
					return;
				}

				this.applyOffset();

				var SwiperClass = frontend().utils.swiper;
				Promise.resolve( new SwiperClass( this.elements.$container, this.options() ) ).then( function ( swiper ) {
					self.swiper = swiper;
					self.elements.$container.data( 'swiper', swiper );
					self.afterInit( swiper );
				} );
			},

			afterInit: function ( swiper ) {
				var s = this.getElementSettings();

				if ( 'yes' === s.autoplay && 'yes' === s.pause_on_hover && swiper.autoplay ) {
					this.elements.$container.on( 'mouseenter.obLoopCarousel', function () {
						swiper.autoplay.stop();
					} ).on( 'mouseleave.obLoopCarousel', function () {
						swiper.autoplay.start();
					} );
				}

				if ( frontend().isEditMode() && swiper.autoplay ) {
					swiper.autoplay.stop();
				}
			},

			onDestroy: function () {
				this.elements.$container.off( '.obLoopCarousel' );
				if ( this.swiper && this.swiper.destroy ) {
					this.swiper.destroy( true, true );
				}
				window.elementorModules.frontend.handlers.Base.prototype.onDestroy.apply( this, arguments );
			},

			onElementChange: function ( setting ) {
				var swiper = this.swiper;
				if ( ! swiper ) {
					return;
				}
				if ( 0 === setting.indexOf( 'image_spacing_custom' ) ) {
					swiper.params.spaceBetween = this.gap( frontend().getCurrentDeviceMode() );
					swiper.update();
				} else if ( 'speed' === setting ) {
					swiper.params.speed = Number( this.getElementSettings( 'speed' ) ) || 500;
				} else if ( 0 === setting.indexOf( 'offset_' ) ) {
					this.applyOffset();
					swiper.update();
				}
			},
		} );
	}

	window.openBuilderLoopCarousel = createCarousel;

	var loopCarouselHandler = function () {
		var Carousel = createCarousel( {
			container: '.elementor-loop-container.swiper, .elementor-loop-container.swiper-container',
			slide: '.swiper-slide',
			defaultPerView: 3,
		} );

		return Carousel.extend( {
			afterInit: function ( swiper ) {
				Carousel.prototype.afterInit.call( this, swiper );

				// Slides that Swiper copies for the infinite loop need their handlers.
				if ( frontend().elementsHandler && frontend().elementsHandler.runReadyTrigger ) {
					this.elements.$container.find( '.swiper-slide-duplicate .elementor-element' ).each( function () {
						frontend().elementsHandler.runReadyTrigger( this );
					} );
				}
			},
		} );
	};

	// Elementor runs a handler on "loop-carousel.<skin>", so it has to be attached per skin: without a skin it would
	// only run on "loop-carousel.default", which no loop widget uses.
	[ 'post', 'product', 'post_taxonomy', 'product_taxonomy' ].forEach( function ( skin ) {
		window.openBuilderFrontend.addHandler( 'loop-carousel', loopCarouselHandler, skin );
	} );
}( jQuery, window ) );
