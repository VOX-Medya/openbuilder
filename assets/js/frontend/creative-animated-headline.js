/**
 * OpenBuilder: animated headline widget.
 *
 * Highlight style: draws the chosen marker shape (inline SVG) behind the
 * highlighted words, optionally in a loop. Rotate style: cycles through the
 * rotating words with the selected animation (CSS classes do the motion).
 */
( function ( $ ) {
	'use strict';

	var SHAPES = {
		circle: [ 'M325,18C228.7-8.3,118.5,8.3,78,21C22.4,38.4,4.6,54.6,5.6,77.6c1.4,32.4,52.2,54,142.6,63.7 c66.2,7.1,212.2,7.5,273.5-8.3c64.4-16.6,104.3-57.6,33.8-98.2C386.7-4.9,179.4-1.4,126.3,20.7' ],
		underline_zigzag: [ 'M9.3,127.3c49.3-3,150.7-7.6,199.7-7.4c121.9,0.4,189.9,0.4,282.3,7.2C380.1,129.6,181.2,130.6,70,139 c82.6-2.9,254.2-1,335.9,1.3c-56,1.4-137.2-0.3-197.1,9' ],
		x: [ 'M497.4,23.9C301.6,40,155.9,80.6,4,144.4', 'M14.1,27.6c204.5,20.3,393.8,74,467.3,111.7' ],
		strikethrough: [ 'M3,75h493.5' ],
		curly: [ 'M3,146.1c17.1-8.8,33.5-17.8,51.4-17.8c15.6,0,17.1,18.1,30.2,18.1c22.9,0,36-18.6,53.9-18.6 c17.1,0,21.3,18.5,37.5,18.5c21.3,0,31.8-18.6,49-18.6c22.1,0,18.8,18.8,36.8,18.8c18.8,0,37.5-18.6,49-18.6c20.4,0,17.1,19,36.8,19 c22.9,0,36.8-20.6,54.7-18.6c17.7,1.4,7.1,19.5,33.5,18.8c17.1,0,47.2-6.5,61.1-15.6' ],
		diagonal: [ 'M13.5,15.5c131,13.7,289.3,55.5,475,125.5' ],
		double: [ 'M8.4,143.1c14.2-8,97.6-8.8,200.6-9.2c122.3-0.4,287.5,7.2,287.5,7.2', 'M8,19.4c72.3-5.3,162-7.8,216-7.8c54,0,136.2,0,267,7.8' ],
		double_underline: [ 'M5,125.4c30.5-3.8,137.9-7.6,177.3-7.6c117.2,0,252.2,4.7,312.7,7.6', 'M26.9,143.8c55.1-6.1,126-6.3,162.2-6.1c46.5,0.2,203.9,3.2,268.9,6.4' ],
		underline: [ 'M7.7,145.6C109,125,299.9,116.2,401,121.3c42.1,2.2,87.6,11.8,87.3,25.7' ],
	};

	var LETTER_TYPES = [ 'typing', 'swirl', 'blinds', 'wave' ];
	var C = {
		text: 'elementor-headline-dynamic-text',
		letter: 'elementor-headline-dynamic-letter',
		active: 'elementor-headline-text-active',
		inactive: 'elementor-headline-text-inactive',
		letterIn: 'elementor-headline-animation-in',
		selected: 'elementor-headline-typing-selected',
		drawn: 'e-animated',
		hidden: 'e-hide-highlight',
	};

	openBuilderFrontend.addHandler( 'animated-headline', function () {
		return elementorModules.frontend.handlers.Base.extend( {
			timers: null,

			getDefaultElements: function () {
				return {
					$headline: this.$element.find( '.elementor-headline' ),
					$wrapper: this.$element.find( '.elementor-headline-dynamic-wrapper' ),
				};
			},

			onInit: function () {
				elementorModules.frontend.handlers.Base.prototype.onInit.apply( this, arguments );
				this.timers = [];
				this.start();
			},

			onDestroy: function () {
				this.stop();
				elementorModules.frontend.handlers.Base.prototype.onDestroy.apply( this, arguments );
			},

			onElementChange: function () {
				this.stop();
				this.elements.$wrapper.find( 'svg' ).remove();
				this.start();
			},

			later: function ( fn, ms ) {
				this.timers.push( setTimeout( fn.bind( this ), ms ) );
			},

			stop: function () {
				( this.timers || [] ).forEach( clearTimeout );
				this.timers = [];
			},

			num: function ( key, fallback ) {
				var value = this.getElementSettings( key );
				value = value && 'object' === typeof value ? value.size : value;
				value = parseFloat( value );
				return isNaN( value ) ? fallback : value;
			},

			start: function () {
				if ( 'rotate' === this.getElementSettings( 'headline_style' ) ) {
					this.startRotate();
				} else {
					this.startHighlight();
				}
			},

			/* Highlight */

			startHighlight: function () {
				var paths = SHAPES[ this.getElementSettings( 'marker' ) ];
				if ( ! paths || ! this.elements.$wrapper.length ) {
					return;
				}

				var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 500 150" preserveAspectRatio="none">';
				paths.forEach( function ( d ) {
					svg += '<path d="' + d + '"></path>';
				} );
				svg += '</svg>';
				this.elements.$wrapper.append( svg );
				this.draw();
			},

			draw: function () {
				var $headline = this.elements.$headline;
				var duration = this.num( 'highlight_animation_duration', 1200 );
				var delay = this.num( 'highlight_iteration_delay', 8000 );

				$headline.removeClass( C.hidden ).addClass( C.drawn );

				if ( ! this.getElementSettings( 'loop' ) ) {
					return;
				}

				this.later( function () {
					$headline.removeClass( C.drawn ).addClass( C.hidden );
					this.later( this.draw, 400 );
				}, duration + delay );
			},

			/* Rotate */

			startRotate: function () {
				var type = this.getElementSettings( 'animation_type' );
				var $words = this.elements.$wrapper.find( '.' + C.text );

				this.type = type;
				this.delay = this.num( 'rotate_iteration_delay', 2500 );

				if ( ! $words.length ) {
					return;
				}

				if ( -1 !== LETTER_TYPES.indexOf( type ) ) {
					$words.each( function () {
						var $word = $( this );
						if ( $word.find( '.' + C.letter ).length ) {
							return;
						}
						var isActive = $word.hasClass( C.active );
						var chars = $word.text().trim().split( '' );
						var html = chars.map( function ( ch ) {
							var span = document.createElement( 'span' );
							span.className = C.letter + ( isActive ? ' ' + C.letterIn : '' );
							span.textContent = ch;
							return span.outerHTML;
						} ).join( '' );
						$word.html( html );
					} );
				}

				if ( 'clip' === type ) {
					this.elements.$wrapper.width( this.elements.$wrapper.width() + 10 );
				}

				this.later( function () {
					this.next( $words.filter( '.' + C.active ).first() );
				}, this.delay );
			},

			following: function ( $word ) {
				var $next = $word.next( '.' + C.text );
				return $next.length ? $next : $word.siblings( '.' + C.text ).first();
			},

			isLast: function ( $word ) {
				return ! $word.next( '.' + C.text ).length;
			},

			next: function ( $word ) {
				var $next = this.following( $word );

				if ( ! $next.length || $next.is( $word ) ) {
					return;
				}

				if ( this.isLast( $word ) && ! this.getElementSettings( 'loop' ) ) {
					return;
				}

				switch ( this.type ) {
					case 'typing':
						this.typeOut( $word, $next );
						break;
					case 'clip':
						this.clip( $word, $next );
						break;
					case 'swirl':
					case 'blinds':
					case 'wave':
						this.swapLetters( $word, $next );
						break;
					default:
						this.swap( $word, $next );
						this.later( function () {
							this.next( $next );
						}, this.delay );
				}
			},

			swap: function ( $from, $to ) {
				$from.removeClass( C.active ).addClass( C.inactive );
				$to.removeClass( C.inactive ).addClass( C.active );
			},

			swapLetters: function ( $from, $to ) {
				var $out = $from.find( '.' + C.letter );
				var $in = $to.find( '.' + C.letter );
				var step = 50;
				var total = Math.max( $out.length, $in.length );

				$out.each( function ( i, el ) {
					setTimeout( function () {
						$( el ).removeClass( C.letterIn );
					}, i * step );
				} );

				this.swap( $from, $to );
				$in.removeClass( C.letterIn );
				$in.each( function ( i, el ) {
					setTimeout( function () {
						$( el ).addClass( C.letterIn );
					}, i * step );
				} );

				this.later( function () {
					this.next( $to );
				}, this.delay + total * step );
			},

			typeOut: function ( $from, $to ) {
				var $wrapper = this.elements.$wrapper;

				$wrapper.addClass( C.selected );
				this.later( function () {
					$wrapper.removeClass( C.selected );
					$from.find( '.' + C.letter ).removeClass( C.letterIn );
					this.swap( $from, $to );
					$to.find( '.' + C.letter ).removeClass( C.letterIn );
					this.typeIn( $to, 0 );
				}, 500 );
			},

			typeIn: function ( $word, index ) {
				var $letters = $word.find( '.' + C.letter );

				if ( index >= $letters.length ) {
					this.later( function () {
						this.next( $word );
					}, this.delay );
					return;
				}

				$letters.eq( index ).addClass( C.letterIn );
				this.later( function () {
					this.typeIn( $word, index + 1 );
				}, 150 );
			},

			clip: function ( $from, $to ) {
				var $wrapper = this.elements.$wrapper;
				var self = this;

				$wrapper.animate( { width: 2 }, 600, function () {
					self.swap( $from, $to );
					$wrapper.animate( { width: $to.outerWidth() + 10 }, 600, function () {
						self.later( function () {
							this.next( $to );
						}, self.delay );
					} );
				} );
			},
		} );
	} );
}( jQuery ) );
