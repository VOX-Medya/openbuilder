/**
 * OpenBuilder: slides widget.
 *
 * Starts Swiper (Elementor's bundled copy) with the options saved in the
 * widget settings, animates the slide contents and runs the Ken Burns zoom
 * on the visible slide.
 */
( function ( $ ) {
	'use strict';

	openBuilderFrontend.addHandler( 'slides', function () {
		return elementorModules.frontend.handlers.Base.extend( {
			swiper: null,

			getDefaultSettings: function () {
				return {
					selectors: {
						container: '.elementor-slides-wrapper',
						slide: '.swiper-slide:not(.swiper-slide-duplicate)',
						contents: '.swiper-slide-contents',
					},
					classes: {
						animated: 'animated',
						kenBurnsActive: 'elementor-ken-burns--active',
					},
				};
			},

			getDefaultElements: function () {
				var sel = this.getSettings( 'selectors' );
				var $container = this.$element.find( sel.container );
				return {
					$container: $container,
					$slides: $container.find( sel.slide ),
				};
			},

			options: function () {
				var s = this.getElementSettings();
				var nav = s.navigation;
				var self = this;
				var options = {
					grabCursor: true,
					initialSlide: 0,
					slidesPerView: 1,
					slidesPerGroup: 1,
					loop: 'yes' === s.infinite,
					speed: s.transition_speed,
					effect: s.transition,
					observeParents: true,
					observer: true,
					handleElementorBreakpoints: true,
					on: {
						slideChange: function () {
							self.kenBurns();
						},
					},
				};

				if ( 'arrows' === nav || 'both' === nav ) {
					options.navigation = {
						prevEl: this.$element.find( '.elementor-swiper-button-prev' )[ 0 ],
						nextEl: this.$element.find( '.elementor-swiper-button-next' )[ 0 ],
					};
				}

				if ( 'dots' === nav || 'both' === nav ) {
					options.pagination = {
						el: this.$element.find( '.swiper-pagination' )[ 0 ],
						type: 'bullets',
						clickable: true,
					};
				}

				if ( options.loop ) {
					options.loopedSlides = this.elements.$slides.length;
				}

				if ( 'fade' === options.effect ) {
					options.fadeEffect = { crossFade: true };
				}

				if ( s.autoplay ) {
					options.autoplay = {
						delay: s.autoplay_speed,
						disableOnInteraction: !! s.pause_on_interaction,
					};
				}

				options.a11y = { enabled: true };

				return options;
			},

			onInit: function () {
				var self = this;

				elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );

				if ( this.elements.$slides.length < 2 ) {
					this.kenBurns();
					return;
				}

				var SwiperClass = elementorFrontend.utils.swiper;
				Promise.resolve( new SwiperClass( this.elements.$container, this.options() ) ).then( function ( swiper ) {
					self.swiper = swiper;
					self.elements.$container.data( 'swiper', swiper );
					self.kenBurns();
					self.bindSwiper();
				} );
			},

			onDestroy: function () {
				if ( this.swiper && this.swiper.destroy ) {
					this.swiper.destroy( true, true );
				}
				elementorModules.frontend.handlers.Base.prototype.onDestroy.apply( this, arguments );
			},

			bindSwiper: function () {
				var s = this.getElementSettings();
				var swiper = this.swiper;
				var $container = this.elements.$container;
				var animation = $container.data( 'animation' );
				var animated = this.getSettings( 'classes.animated' );
				var contents = this.getSettings( 'selectors.contents' );

				if ( s.autoplay && s.pause_on_hover ) {
					$container.on( 'mouseenter', function () {
						swiper.autoplay.stop();
					} ).on( 'mouseleave', function () {
						swiper.autoplay.start();
					} );
				}

				if ( ! animation ) {
					return;
				}

				swiper.on( 'slideChangeTransitionStart', function () {
					$container.find( contents ).removeClass( animated + ' ' + animation ).hide();
				} );
				swiper.on( 'slideChangeTransitionEnd', function () {
					$( swiper.slides[ swiper.activeIndex ] ).find( contents ).show().addClass( animated + ' ' + animation );
				} );
			},

			kenBurns: function () {
				var active = this.getSettings( 'classes.kenBurnsActive' );
				var $slides = this.$element.find( '.swiper-slide' );
				var index = this.swiper ? this.swiper.activeIndex : 0;

				$slides.find( '.elementor-ken-burns' ).removeClass( active );
				$slides.eq( index ).find( '.elementor-ken-burns' ).addClass( active );
			},

			onElementChange: function ( setting ) {
				if ( ! this.swiper ) {
					return;
				}
				if ( 0 === setting.indexOf( 'transition_speed' ) ) {
					this.swiper.params.speed = this.getElementSettings( 'transition_speed' );
				}
				if ( 0 === setting.indexOf( 'autoplay_speed' ) && this.swiper.params.autoplay ) {
					this.swiper.params.autoplay.delay = this.getElementSettings( 'autoplay_speed' );
					this.swiper.update();
				}
			},
		} );
	} );
}( jQuery ) );
